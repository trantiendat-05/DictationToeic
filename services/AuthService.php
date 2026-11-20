<?php
/**
 * Authentication Service
 * Manages login sessions, authentication state, and user identity
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/UserProgress.php';

class AuthService {
    private const SESSION_USER_KEY = 'dictaflow_auth_user';
    private const REMEMBER_COOKIE = 'dictaflow_auth_token';

    public static function init(): void {
        if (session_status() === PHP_SESSION_NONE) {
            // Cấu hình session an toàn
            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_only_cookies', '1');
            session_start();
        }
    }

    public static function login(array $user, bool $remember = true): void {
        self::init();

        // 1. Lưu thông tin an toàn vào session
        $_SESSION[self::SESSION_USER_KEY] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'] ?? 'user'
        ];

        // 2. Cookie ghi nhớ đăng nhập (nếu chọn Remember Me)
        if ($remember && !headers_sent()) {
            $tokenPayload = base64_encode(json_encode([
                'id' => (int)$user['id'],
                'email' => $user['email'],
                'sig' => hash_hmac('sha256', (string)$user['id'] . $user['email'], 'dictaflow_secret_salt_2026')
            ]));
            setcookie(self::REMEMBER_COOKIE, $tokenPayload, [
                'expires' => time() + (86400 * 30), // 30 ngày
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }

        // 3. Đồng bộ tiến độ từ tài khoản khách (dictaflow_uid) sang tài khoản user vừa đăng nhập
        $guestUid = $_COOKIE['dictaflow_uid'] ?? '';
        if (!empty($guestUid)) {
            UserProgress::migrateGuestToUser($guestUid, (string)$user['id']);
        }
    }

    public static function logout(): void {
        self::init();
        unset($_SESSION[self::SESSION_USER_KEY]);
        if (isset($_COOKIE[self::REMEMBER_COOKIE]) && !headers_sent()) {
            setcookie(self::REMEMBER_COOKIE, '', time() - 3600, '/');
        }
        session_regenerate_id(true);
    }

    public static function check(): bool {
        return self::user() !== null;
    }

    public static function user(): ?array {
        self::init();

        // 1. Kiểm tra session
        if (!empty($_SESSION[self::SESSION_USER_KEY])) {
            return $_SESSION[self::SESSION_USER_KEY];
        }

        // 2. Kiểm tra remember cookie
        if (!empty($_COOKIE[self::REMEMBER_COOKIE])) {
            $raw = base64_decode($_COOKIE[self::REMEMBER_COOKIE]);
            if ($raw) {
                $payload = json_decode($raw, true);
                if (!empty($payload['id']) && !empty($payload['email']) && !empty($payload['sig'])) {
                    $expected = hash_hmac('sha256', (string)$payload['id'] . $payload['email'], 'dictaflow_secret_salt_2026');
                    if (hash_equals($expected, $payload['sig'])) {
                        $user = User::findById((int)$payload['id']);
                        if ($user) {
                            $_SESSION[self::SESSION_USER_KEY] = [
                                'id' => (int)$user['id'],
                                'name' => $user['name'],
                                'email' => $user['email'],
                                'role' => $user['role'] ?? 'user'
                            ];
                            return $_SESSION[self::SESSION_USER_KEY];
                        }
                    }
                }
            }
        }

        return null;
    }

    public static function id(): ?int {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }
}
