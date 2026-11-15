<?php
/**
 * User Progress Model
 * Stores per-sentence in-progress state for each user and lesson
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
}
