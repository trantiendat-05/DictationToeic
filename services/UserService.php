<?php
/**
 * User Identity & Session Service
 * Provides unique, persistent device/user isolation via cookie and localStorage
 */

class UserService {
    private const COOKIE_NAME = 'dictaflow_uid';
    private const COOKIE_LIFETIME = 31536000; // 365 days

    /**
     * Get or create a unique User ID for the current browser/device
     */
    public static function getUserId(): string {
        // 1. Check HTTP header from fetch/AJAX
        if (!empty($_SERVER['HTTP_X_USER_ID'])) {
            $headerUid = trim($_SERVER['HTTP_X_USER_ID']);
            if (self::isValidUid($headerUid)) {
                return $headerUid;
            }
        }

        // 2. Check Cookie
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            $cookieUid = trim($_COOKIE[self::COOKIE_NAME]);
            if (self::isValidUid($cookieUid)) {
                return $cookieUid;
            }
        }

        // 3. Check JSON payload if POST
        $raw = file_get_contents('php://input');
        if (!empty($raw)) {
            $data = json_decode($raw, true);
            if (!empty($data['user_id']) && self::isValidUid($data['user_id'])) {
                return trim($data['user_id']);
            }
        }

        // 4. Generate new UUID
        $newUid = 'usr_' . bin2hex(random_bytes(12));

        if (!headers_sent()) {
            setcookie(self::COOKIE_NAME, $newUid, [
                'expires' => time() + self::COOKIE_LIFETIME,
                'path' => '/',
                'httponly' => false, // Cho phép JavaScript đọc để đồng bộ với localStorage
                'samesite' => 'Lax'
            ]);
        }
        $_COOKIE[self::COOKIE_NAME] = $newUid;

        return $newUid;
    }

    private static function isValidUid(string $uid): bool {
        return (bool)preg_match('/^[a-zA-Z0-9_\-]{8,64}$/', $uid);
    }
}
