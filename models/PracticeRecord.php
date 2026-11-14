<?php
/**
 * Practice Record Model
 */

require_once __DIR__ . '/../config/database.php';

class PracticeRecord {
    public static function create(array $data): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO practice_records 
            (lesson_id, mode, accuracy_rate, correct_words, incorrect_words, missing_words, time_spent_seconds, user_transcript) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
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

    public static function getRecent(int $limit = 10): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT r.*, l.title as lesson_title, l.level as lesson_level 
                              FROM practice_records r 
                              JOIN lessons l ON r.lesson_id = l.id 
                              ORDER BY r.completed_at DESC 
                              LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getStats(): array {
        $db = Database::getConnection();
        
        $totalSessions = (int)$db->query("SELECT COUNT(*) FROM practice_records")->fetchColumn();
        $totalWords = (int)$db->query("SELECT COALESCE(SUM(correct_words + incorrect_words), 0) FROM practice_records")->fetchColumn();
        $avgAccuracy = (float)$db->query("SELECT COALESCE(AVG(accuracy_rate), 0) FROM practice_records")->fetchColumn();
        $totalSeconds = (int)$db->query("SELECT COALESCE(SUM(time_spent_seconds), 0) FROM practice_records")->fetchColumn();

        return [
            'total_sessions' => $totalSessions,
            'total_words' => $totalWords,
            'average_accuracy' => round($avgAccuracy, 1),
            'total_time_minutes' => round($totalSeconds / 60, 1),
            'total_lessons' => Lesson::getCount()
        ];
    }
}

