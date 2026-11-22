<?php
/**
 * Practice Record Model
 * Manages user-isolated practice session results and statistics
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Lesson.php';

class PracticeRecord {
    public static function create(array $data): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO practice_records 
            (user_id, lesson_id, mode, accuracy_rate, correct_words, incorrect_words, missing_words, time_spent_seconds, user_transcript) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $data['user_id'] ?? null,
            $data['lesson_id'],
            $data['mode'] ?? 'sentence_by_sentence',
            $data['accuracy_rate'],
            $data['correct_words'],
            $data['incorrect_words'],
            $data['missing_words'],
            $data['time_spent_seconds'],
            $data['user_transcript'] ?? ''
        ]);

        return (int)$db->lastInsertId();
    }

    public static function getRecent(?string $userId = null, int $limit = 30): array {
        $db = Database::getConnection();
        if (empty($userId)) {
            return [];
        }

        $stmt = $db->prepare("SELECT r.*, l.title as lesson_title, l.slug as lesson_slug, l.level as lesson_level 
                              FROM practice_records r 
                              JOIN lessons l ON r.lesson_id = l.id 
                              WHERE r.user_id = ? 
                              ORDER BY r.completed_at DESC 
                              LIMIT ?");
        $stmt->bindValue(1, $userId, PDO::PARAM_STR);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getStats(?string $userId = null): array {
        $db = Database::getConnection();
        
        if (!empty($userId)) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM practice_records WHERE user_id = ?");
            $stmt->execute([$userId]);
            $totalSessions = (int)$stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COALESCE(SUM(correct_words + incorrect_words), 0) FROM practice_records WHERE user_id = ?");
            $stmt->execute([$userId]);
            $totalWords = (int)$stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COALESCE(AVG(accuracy_rate), 0) FROM practice_records WHERE user_id = ?");
            $stmt->execute([$userId]);
            $avgAccuracy = (float)$stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COALESCE(SUM(time_spent_seconds), 0) FROM practice_records WHERE user_id = ?");
            $stmt->execute([$userId]);
            $totalSeconds = (int)$stmt->fetchColumn();
        } else {
            $totalSessions = 0;
            $totalWords = 0;
            $avgAccuracy = 0.0;
            $totalSeconds = 0;
        }

        return [
            'total_sessions' => $totalSessions,
            'total_words' => $totalWords,
            'average_accuracy' => round($avgAccuracy, 1),
            'total_time_minutes' => round($totalSeconds / 60, 1),
            'total_lessons' => Lesson::getCount()
        ];
    }
}
