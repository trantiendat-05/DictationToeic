<?php
/**
 * User Identity & Session Service
 * Provides unique, persistent device/user isolation via Auth session or cookie
 */

require_once __DIR__ . '/AuthService.php';

class UserService {
    private const COOKIE_NAME = 'dictaflow_uid';
    private const COOKIE_LIFETIME = 31536000; // 365 days

    /**
     * Get unique User ID:
     * - If user is logged in, returns their account ID: "usr_acc_{id}" or "{id}"
     * - Otherwise returns device UUID from cookie / header
     */
    public static function getUserId(): string {
        // 1. Nếu người dùng đã đăng nhập, ưu tiên dùng ID tài khoản
        $authId = AuthService::id();
        if ($authId !== null) {
            return (string)$authId;
        }

        // 2. Check HTTP header from fetch/AJAX
        if (!empty($_SERVER['HTTP_X_USER_ID'])) {
            $headerUid = trim($_SERVER['HTTP_X_USER_ID']);
            if (self::isValidUid($headerUid)) {
                return $headerUid;
            }
        }

        // 3. Check Cookie
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            $cookieUid = trim($_COOKIE[self::COOKIE_NAME]);
            if (self::isValidUid($cookieUid)) {
                return $cookieUid;
            }
        }

        // 4. Check JSON payload if POST
        $raw = file_get_contents('php://input');
        if (!empty($raw)) {
            $data = json_decode($raw, true);
            if (!empty($data['user_id']) && self::isValidUid($data['user_id'])) {
                return trim($data['user_id']);
            }
        }

        // 5. Generate new UUID cho khách
        $newUid = 'usr_' . bin2hex(random_bytes(12));

        if (!headers_sent()) {
            setcookie(self::COOKIE_NAME, $newUid, [
                'expires' => time() + self::COOKIE_LIFETIME,
                'path' => '/',
                'httponly' => false,
                'samesite' => 'Lax'
            ]);
        }
        $_COOKIE[self::COOKIE_NAME] = $newUid;

        return $newUid;
    }

    private static function isValidUid(string $uid): bool {
        return (bool)preg_match('/^[a-zA-Z0-9_\-]{1,64}$/', $uid);
    }
}
