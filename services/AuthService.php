<?php
/**
 * Authentication Service
 * DictaFlow - Minimalist English Dictation Platform
 * Manages user authentication state via signed JWT (JSON Web Token - HS256)
 * Strictly 2 credentials: username and password
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/UserProgress.php';
require_once __DIR__ . '/JwtService.php';

class AuthService {
    public const JWT_COOKIE = 'dictaflow_jwt';

    public static function init(): void {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @ini_set('session.cookie_httponly', '1');
            @ini_set('session.use_only_cookies', '1');
            @session_start();
        }
    }

    /**
     * Authenticate user, issue a signed JWT and store in HttpOnly cookie
     */
    public static function login(array $user, bool $remember = true): string {
        self::init();

        $ttl = $remember ? (86400 * 30) : 86400; // 30 days or 24 hours
        $token = JwtService::encode([
            'sub' => (int)$user['id'],
            'username' => $user['username'] ?? $user['name'],
            'role' => $user['role'] ?? 'user'
        ], $ttl);

        // Store JWT token in secure HTTP-only Cookie
        if (!headers_sent()) {
            setcookie(self::JWT_COOKIE, $token, [
                'expires' => time() + $ttl,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            ]);
        }

        // Keep in session for fast current-request verification
        $_SESSION['dictaflow_jwt_token'] = $token;

        // Migrate any anonymous/guest progress to this user account
        $guestUid = $_COOKIE['dictaflow_uid'] ?? '';
        if (!empty($guestUid)) {
            UserProgress::migrateGuestToUser($guestUid, (string)$user['id']);
        }

        return $token;
    }

    /**
     * Invalidate authentication and destroy JWT cookie
     */
    public static function logout(): void {
        self::init();
        unset($_SESSION['dictaflow_jwt_token']);
        unset($_SESSION['dictaflow_auth_user']);

        if (!headers_sent()) {
            setcookie(self::JWT_COOKIE, '', time() - 86400, '/');
            // Clean legacy cookies if any
            if (isset($_COOKIE['dictaflow_auth_token'])) {
                setcookie('dictaflow_auth_token', '', time() - 86400, '/');
            }
        }
        session_regenerate_id(true);
    }

    /**
     * Decode JWT and verify authenticity
     * Returns user information array or null if unauthenticated
     */
    public static function user(): ?array {
        self::init();

        // 1. Check JWT in Cookie
        $jwt = $_COOKIE[self::JWT_COOKIE] ?? null;

        // 2. Check Session fallback
        if (!$jwt && !empty($_SESSION['dictaflow_jwt_token'])) {
            $jwt = $_SESSION['dictaflow_jwt_token'];
        }

        // 3. Check Authorization header (Bearer <token>)
        if (!$jwt) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
            if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
                $jwt = $matches[1];
            }
        }

        if (!$jwt) {
            return null;
        }

        // Verify signature and expiry with JwtService
        $payload = JwtService::decode($jwt);
        if (!$payload || empty($payload['sub'])) {
            return null;
        }

        return [
            'id' => (int)$payload['sub'],
            'username' => $payload['username'] ?? 'User',
            'name' => $payload['username'] ?? 'User',
            'role' => $payload['role'] ?? 'user'
        ];
    }

    public static function check(): bool {
        return self::user() !== null;
    }

    public static function id(): ?int {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function requireAuth(?string $redirectUrl = null): void {
        if (!self::check()) {
            self::init();
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để bắt đầu làm bài luyện nghe TOEIC và lưu lại tiến độ học tập của bạn.';
            $target = 'index.php?route=login';
            if (!empty($redirectUrl)) {
                $target .= '&redirect=' . urlencode($redirectUrl);
            }
            header('Location: ' . $target);
            exit;
        }
    }
}
