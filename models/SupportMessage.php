<?php
/**
 * SupportMessage Model
 * Manages support messages between Users and Admins
 * Strictly validates user boundaries and read/unread states
 * Self-healing schema ensures table is always created automatically
 */

require_once __DIR__ . '/../config/database.php';

class SupportMessage {
    private static bool $tableEnsured = false;

    /**
     * Tự động kiểm tra và khởi tạo bảng support_messages nếu chưa có
     */
    public static function ensureTableExists(bool $force = false): void {
        if (self::$tableEnsured && !$force) return;
        try {
            $db = Database::getConnection();
            $driver = Database::getDriver();
            if ($driver === 'sqlite') {
                $db->exec("CREATE TABLE IF NOT EXISTS support_messages (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    sender_id INTEGER NOT NULL,
                    sender_role VARCHAR(20) NOT NULL DEFAULT 'user',
                    message TEXT NOT NULL,
                    is_read INTEGER DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    read_at DATETIME NULL
                )");
                $db->exec("CREATE INDEX IF NOT EXISTS idx_support_user ON support_messages(user_id, sender_role, is_read)");
            } else {
                $db->exec("CREATE TABLE IF NOT EXISTS support_messages (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    sender_id INT NOT NULL,
                    sender_role VARCHAR(20) NOT NULL DEFAULT 'user',
                    message TEXT NOT NULL,
                    is_read TINYINT DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    read_at DATETIME NULL,
                    INDEX idx_user_id (user_id),
                    INDEX idx_sender_role_read (sender_role, is_read),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            }
            self::$tableEnsured = true;
        } catch (Throwable $e) {
            error_log("SupportMessage::ensureTableExists failed: " . $e->getMessage());
        }
    }

    /**
     * Create and store a new message
     */
    public static function create(int $userId, int $senderId, string $senderRole, string $message): int {
        self::ensureTableExists();
        $db = Database::getConnection();
        try {
            $stmt = $db->prepare("
                INSERT INTO support_messages (user_id, sender_id, sender_role, message, is_read, created_at)
                VALUES (?, ?, ?, ?, 0, NOW())
            ");
            $stmt->execute([$userId, $senderId, $senderRole, trim($message)]);
            return (int)$db->lastInsertId();
        } catch (PDOException $e) {
            self::ensureTableExists(true);
            $stmt = $db->prepare("
                INSERT INTO support_messages (user_id, sender_id, sender_role, message, is_read, created_at)
                VALUES (?, ?, ?, ?, 0, NOW())
            ");
            $stmt->execute([$userId, $senderId, $senderRole, trim($message)]);
            return (int)$db->lastInsertId();
        }
    }

    /**
     * Get all messages in a user's conversation thread in chronological order
     */
    public static function getConversation(int $userId): array {
        self::ensureTableExists();
        $db = Database::getConnection();
        try {
            $stmt = $db->prepare("
                SELECT m.*, u.username as sender_username, u.name as sender_name
                FROM support_messages m
                LEFT JOIN users u ON m.sender_id = u.id
                WHERE m.user_id = ?
                ORDER BY m.created_at ASC, m.id ASC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            self::ensureTableExists(true);
            $stmt = $db->prepare("
                SELECT m.*, u.username as sender_username, u.name as sender_name
                FROM support_messages m
                LEFT JOIN users u ON m.sender_id = u.id
                WHERE m.user_id = ?
                ORDER BY m.created_at ASC, m.id ASC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    /**
     * Mark messages as read based on reader role
     */
    public static function markAsRead(int $userId, string $readerRole): void {
        self::ensureTableExists();
        $db = Database::getConnection();
        $targetSenderRole = ($readerRole === 'admin') ? 'user' : 'admin';
        try {
            $stmt = $db->prepare("
                UPDATE support_messages
                SET is_read = 1, read_at = NOW()
                WHERE user_id = ? AND sender_role = ? AND is_read = 0
            ");
            $stmt->execute([$userId, $targetSenderRole]);
        } catch (PDOException $e) {
            self::ensureTableExists(true);
            $stmt = $db->prepare("
                UPDATE support_messages
                SET is_read = 1, read_at = NOW()
                WHERE user_id = ? AND sender_role = ? AND is_read = 0
            ");
            $stmt->execute([$userId, $targetSenderRole]);
        }
    }

    /**
     * Get unread count for a user (admin messages that user hasn't read)
     */
    public static function getUnreadCountForUser(int $userId): int {
        self::ensureTableExists();
        $db = Database::getConnection();
        try {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM support_messages
                WHERE user_id = ? AND sender_role = 'admin' AND is_read = 0
            ");
            $stmt->execute([$userId]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            self::ensureTableExists(true);
            return 0;
        }
    }

    /**
     * Get total unread count for admin (across all users)
     */
    public static function getTotalUnreadCountForAdmin(): int {
        self::ensureTableExists();
        $db = Database::getConnection();
        try {
            $stmt = $db->query("
                SELECT COUNT(*) FROM support_messages
                WHERE sender_role = 'user' AND is_read = 0
            ");
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            self::ensureTableExists(true);
            return 0;
        }
    }

    /**
     * Get list of all conversation threads for Admin
     */
    public static function getConversationsForAdmin(): array {
        self::ensureTableExists();
        $db = Database::getConnection();
        try {
            $stmt = $db->query("
                SELECT 
                    u.id as user_id,
                    u.username,
                    u.name,
                    u.email,
                    MAX(m.created_at) as last_message_at,
                    (SELECT message FROM support_messages WHERE user_id = u.id ORDER BY created_at DESC, id DESC LIMIT 1) as last_message,
                    (SELECT sender_role FROM support_messages WHERE user_id = u.id ORDER BY created_at DESC, id DESC LIMIT 1) as last_sender_role,
                    (SELECT COUNT(*) FROM support_messages WHERE user_id = u.id AND sender_role = 'user' AND is_read = 0) as unread_count
                FROM users u
                INNER JOIN support_messages m ON u.id = m.user_id
                WHERE u.role != 'admin'
                GROUP BY u.id, u.username, u.name, u.email
                ORDER BY unread_count DESC, last_message_at DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            self::ensureTableExists(true);
            return [];
        }
    }
}
