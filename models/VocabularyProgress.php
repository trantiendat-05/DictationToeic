<?php
/**
 * VocabularyProgress Model
 * Stores mastered vocabulary word IDs per authenticated user account in MySQL.
 */

require_once __DIR__ . '/../config/database.php';

class VocabularyProgress {
    private static bool $tableEnsured = false;

    public static function ensureTableExists(bool $force = false): void {
        if (self::$tableEnsured && !$force) {
            return;
        }
        try {
            $db = Database::getConnection();
            $db->exec("CREATE TABLE IF NOT EXISTS user_vocabulary_mastered (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                word_id INT NOT NULL,
                mastered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_word (user_id, word_id),
                INDEX idx_user_id (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            self::$tableEnsured = true;
        } catch (Throwable $e) {
            error_log('VocabularyProgress::ensureTableExists failed: ' . $e->getMessage());
        }
    }

    /**
     * Lấy danh sách ID các từ vựng đã thuộc của riêng tài khoản
     *
     * @return int[]
     */
    public static function getMasteredWordIds(int $userId): array {
        if ($userId <= 0) {
            return [];
        }
        try {
            self::ensureTableExists();
            $db = Database::getConnection();
            $stmt = $db->prepare('SELECT word_id FROM user_vocabulary_mastered WHERE user_id = ? ORDER BY id ASC');
            $stmt->execute([$userId]);
            return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        } catch (Throwable $e) {
            error_log('VocabularyProgress::getMasteredWordIds failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Đánh dấu Đã thuộc hoặc Bỏ đánh dấu từ vựng cho đúng tài khoản
     *
     * @return int[]
     */
    public static function setWordMastered(int $userId, int $wordId, bool $mastered): array {
        self::ensureTableExists();
        $db = Database::getConnection();

        if ($mastered) {
            $stmt = $db->prepare('
                INSERT IGNORE INTO user_vocabulary_mastered (user_id, word_id, mastered_at)
                VALUES (?, ?, NOW())
            ');
            $stmt->execute([$userId, $wordId]);
        } else {
            $stmt = $db->prepare('DELETE FROM user_vocabulary_mastered WHERE user_id = ? AND word_id = ?');
            $stmt->execute([$userId, $wordId]);
        }

        return self::getMasteredWordIds($userId);
    }
}
