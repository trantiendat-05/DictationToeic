<?php
/**
 * User Progress Model
 * Stores per-sentence in-progress state for each user and lesson in MySQL / SQLite
 */

require_once __DIR__ . '/../config/database.php';

class UserProgress {
    public static function saveProgress(
        string $userId,
        int $lessonId,
        int $currentIndex,
        int $totalSentences,
        int $completedCount,
        string $savedState,
        string $resultsJson,
        int $isFinished = 0
    ): bool {
        $db = Database::getConnection();
        $driver = Database::getDriver();

        if ($driver === 'mysql') {
            $sql = "INSERT INTO user_progress 
                    (user_id, lesson_id, current_index, total_sentences, completed_count, saved_state, results_json, is_finished, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE
                        current_index = VALUES(current_index),
                        total_sentences = VALUES(total_sentences),
                        completed_count = VALUES(completed_count),
                        saved_state = VALUES(saved_state),
                        results_json = VALUES(results_json),
                        is_finished = VALUES(is_finished),
                        updated_at = NOW()";
        } else {
            $sql = "INSERT INTO user_progress 
                    (user_id, lesson_id, current_index, total_sentences, completed_count, saved_state, results_json, is_finished, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ON CONFLICT(user_id, lesson_id) DO UPDATE SET
                        current_index = excluded.current_index,
                        total_sentences = excluded.total_sentences,
                        completed_count = excluded.completed_count,
                        saved_state = excluded.saved_state,
                        results_json = excluded.results_json,
                        is_finished = excluded.is_finished,
                        updated_at = CURRENT_TIMESTAMP";
        }

        $stmt = $db->prepare($sql);
        return $stmt->execute([
            $userId,
            $lessonId,
            $currentIndex,
            $totalSentences,
            $completedCount,
            $savedState,
            $resultsJson,
            $isFinished
        ]);
    }

    public static function getProgress(string $userId, int $lessonId): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM user_progress WHERE user_id = ? AND lesson_id = ?");
        $stmt->execute([$userId, $lessonId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function clearProgress(string $userId, int $lessonId): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM user_progress WHERE user_id = ? AND lesson_id = ?");
        return $stmt->execute([$userId, $lessonId]);
    }

    /**
     * Chuyển toàn bộ tiến độ và kết quả từ tài khoản khách sang tài khoản vừa đăng nhập/đăng ký
     */
    public static function migrateGuestToUser(string $guestUid, string $userId): void {
        if ($guestUid === $userId || empty($guestUid)) {
            return;
        }

        $db = Database::getConnection();
        try {
            // Cập nhật practice_records
            $stmt = $db->prepare("UPDATE practice_records SET user_id = ? WHERE user_id = ?");
            $stmt->execute([$userId, $guestUid]);

            // Lấy toàn bộ tiến độ của khách
            $stmt = $db->prepare("SELECT * FROM user_progress WHERE user_id = ?");
            $stmt->execute([$guestUid]);
            $guestRows = $stmt->fetchAll();

            foreach ($guestRows as $row) {
                self::saveProgress(
                    $userId,
                    (int)$row['lesson_id'],
                    (int)$row['current_index'],
                    (int)$row['total_sentences'],
                    (int)$row['completed_count'],
                    $row['saved_state'] ?? '',
                    $row['results_json'] ?? '',
                    (int)($row['is_finished'] ?? 0)
                );
            }

            // Xóa progress cũ của guest
            $stmt = $db->prepare("DELETE FROM user_progress WHERE user_id = ?");
            $stmt->execute([$guestUid]);
        } catch (Exception $e) {
            // Không chặn login nếu migration có lỗi
        }
    }
}
