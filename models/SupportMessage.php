<?php
/**
 * SupportMessage Model
 * Manages support messages between Users and Admins
 * Strictly validates user boundaries and read/unread states
 */

require_once __DIR__ . '/../config/database.php';

class SupportMessage {
    /**
     * Create and store a new message
     */
    public static function create(int $userId, int $senderId, string $senderRole, string $message): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO support_messages (user_id, sender_id, sender_role, message, is_read, created_at)
            VALUES (?, ?, ?, ?, 0, NOW())
        ");
        $stmt->execute([$userId, $senderId, $senderRole, trim($message)]);
        return (int)$db->lastInsertId();
    }

    /**
     * Get all messages in a user's conversation thread in chronological order
     */
    public static function getConversation(int $userId): array {
        $db = Database::getConnection();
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

    /**
     * Mark messages as read based on reader role
     * If user reads: mark admin messages as read
     * If admin reads: mark user messages as read
     */
    public static function markAsRead(int $userId, string $readerRole): void {
        $db = Database::getConnection();
        $targetSenderRole = ($readerRole === 'admin') ? 'user' : 'admin';
        $stmt = $db->prepare("
            UPDATE support_messages
            SET is_read = 1, read_at = NOW()
            WHERE user_id = ? AND sender_role = ? AND is_read = 0
        ");
        $stmt->execute([$userId, $targetSenderRole]);
    }

    /**
     * Get unread count for a user (admin messages that user hasn't read)
     */
    public static function getUnreadCountForUser(int $userId): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM support_messages
            WHERE user_id = ? AND sender_role = 'admin' AND is_read = 0
        ");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Get total unread count for admin (across all users)
     */
    public static function getTotalUnreadCountForAdmin(): int {
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT COUNT(*) FROM support_messages
            WHERE sender_role = 'user' AND is_read = 0
        ");
        return (int)$stmt->fetchColumn();
    }

    /**
     * Get list of all conversation threads for Admin in profile
     * Includes user info, last message snippet, last active timestamp, and unread count
     */
    public static function getConversationsForAdmin(): array {
        $db = Database::getConnection();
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
    }
}
