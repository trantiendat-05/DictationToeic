<?php
/**
 * Authentication Service
 * DictaFlow - Minimalist English Dictation Platform
 * Manages user authentication state via signed JWT (HttpOnly/SameSite/Secure cookie)
 * plus PHP session CSRF protection and API authentication middleware.
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/UserProgress.php';
require_once __DIR__ . '/JwtService.php';

class AuthService {
    public const JWT_COOKIE = 'dictaflow_jwt';

    public static function isHttps(): bool {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }
        if ((string)($_SERVER['SERVER_PORT'] ?? '') === '443') {
            return true;
        }
        return false;
    }

    public static function init(): void {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @ini_set('session.cookie_httponly', '1');
            @ini_set('session.use_only_cookies', '1');
            @session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'secure' => self::isHttps(),
                'samesite' => 'Lax',
            ]);
            @session_start();
        }
    }

    /**
     * Lấy hoặc sinh CSRF token gắn với session hiện tại
     */
    public static function getCsrfToken(): string {
        self::init();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool {
        self::init();
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($sessionToken, trim($token));
    }

    public static function extractCsrfFromRequest(?array $jsonBody = null): ?string {
        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (is_string($headerToken) && trim($headerToken) !== '') {
            return trim($headerToken);
        }
        if (is_array($jsonBody) && !empty($jsonBody['csrf_token'])) {
            return trim((string)$jsonBody['csrf_token']);
        }
        if (!empty($_POST['csrf_token'])) {
            return trim((string)$_POST['csrf_token']);
        }
        return null;
    }

    public static function requireCsrfJson(?array $jsonBody = null): bool {
        $token = self::extractCsrfFromRequest($jsonBody);
        if (!self::verifyCsrfToken($token)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Phiên bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang và thử lại.'
            ]);
            return false;
        }
        return true;
    }

    /**
     * Authenticate user, rotate session ID, issue signed JWT & set secure HttpOnly cookie
     */
    public static function login(array $user, bool $remember = true): string {
        self::init();

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_regenerate_id(true);
        }

        $ttl = $remember ? (86400 * 30) : 86400; // 30 days or 24 hours
        $token = JwtService::encode([
            'sub' => (int)$user['id'],
            'username' => $user['username'] ?? $user['name'],
            'role' => $user['role'] ?? 'user'
        ], $ttl);

        // Store JWT token in secure HttpOnly Cookie
        if (!headers_sent()) {
            setcookie(self::JWT_COOKIE, $token, [
                'expires' => time() + $ttl,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => self::isHttps()
            ]);
        }

        // Keep in session for fast current-request verification
        $_SESSION['dictaflow_jwt_token'] = $token;
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        // Migrate any anonymous/guest progress to this user account
        $guestUid = $_COOKIE['dictaflow_uid'] ?? '';
        if (!empty($guestUid)) {
            UserProgress::migrateGuestToUser($guestUid, (string)$user['id']);
        }

        return $token;
    }

    /**
     * Invalidate authentication, destroy JWT cookie and session cleanly
     */
    public static function logout(): void {
        self::init();
        unset($_SESSION['dictaflow_jwt_token']);
        unset($_SESSION['dictaflow_auth_user']);
        unset($_SESSION['csrf_token']);

        if (!headers_sent()) {
            $cookieOpts = [
                'expires' => time() - 86400,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => self::isHttps(),
            ];
            setcookie(self::JWT_COOKIE, '', $cookieOpts);
            if (isset($_COOKIE['dictaflow_auth_token'])) {
                setcookie('dictaflow_auth_token', '', $cookieOpts);
            }
            if (session_status() === PHP_SESSION_ACTIVE && session_name() !== '') {
                setcookie(session_name(), '', $cookieOpts);
            }
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (!headers_sent()) {
                @session_destroy();
            }
        }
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
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để bắt đầu bài luyện nghe và lưu lại tiến độ học tập của bạn.';
            $target = 'index.php?route=login';
            if (!empty($redirectUrl)) {
                $target .= '&redirect=' . urlencode($redirectUrl);
            }
            header('Location: ' . $target);
            exit;
        }
    }

    /**
     * Middleware xác thực API trả về HTTP 401 JSON nếu chưa đăng nhập hoặc token hết hạn
     */
    public static function requireApiAuth(): ?array {
        $user = self::user();
        if (!$user || (int)($user['id'] ?? 0) <= 0) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'require_login' => true,
                'message' => 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn. Vui lòng đăng nhập lại.'
            ]);
            return null;
        }
        return $user;
    }
}
