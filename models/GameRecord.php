<?php
/**
 * Game Record Model
 * Manages Entertainment module scores, play history, and user statistics
 */

require_once __DIR__ . '/../config/database.php';

class GameRecord {
    /**
     * Save a completed game session record
     */
    public static function create(array $data): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO game_records 
            (user_id, game_type, level, score, total_questions, correct_answers, wrong_answers, accuracy_rate, time_spent_seconds, details_json) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $detailsJson = is_array($data['details'] ?? null) 
            ? json_encode($data['details'], JSON_UNESCAPED_UNICODE) 
            : ($data['details_json'] ?? null);

        $stmt->execute([
            $data['user_id'],
            $data['game_type'], // 'sound_quiz' or 'sentence_puzzle'
            $data['level'] ?? 'easy',
            (int)($data['score'] ?? 0),
            (int)($data['total_questions'] ?? 10),
            (int)($data['correct_answers'] ?? 0),
            (int)($data['wrong_answers'] ?? 0),
            (float)($data['accuracy_rate'] ?? 0.0),
            (int)($data['time_spent_seconds'] ?? 0),
            $detailsJson
        ]);

        return (int)$db->lastInsertId();
    }

    /**
     * Get recent games for a specific user
     */
    public static function getRecent(string $userId, ?string $gameType = null, int $limit = 20): array {
        $db = Database::getConnection();
        if (empty($userId)) {
            return [];
        }

        $sql = "SELECT * FROM game_records WHERE user_id = ?";
        $params = [$userId];

        if (!empty($gameType)) {
            $sql .= " AND game_type = ?";
            $params[] = $gameType;
        }

        $sql .= " ORDER BY created_at DESC LIMIT " . (int)$limit;

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            if (!empty($r['details_json'])) {
                $r['details'] = json_decode($r['details_json'], true) ?? [];
            } else {
                $r['details'] = [];
            }
        }

        return $rows;
    }

    /**
     * Get aggregate statistics for a user
     */
    public static function getStats(string $userId, ?string $gameType = null): array {
        $db = Database::getConnection();
        if (empty($userId)) {
            return [
                'total_games' => 0,
                'total_score' => 0,
                'best_score' => 0,
                'avg_accuracy' => 0.0,
                'total_time_seconds' => 0
            ];
        }

        $sql = "SELECT 
                    COUNT(*) as total_games,
                    COALESCE(SUM(score), 0) as total_score,
                    COALESCE(MAX(score), 0) as best_score,
                    COALESCE(AVG(accuracy_rate), 0) as avg_accuracy,
                    COALESCE(SUM(time_spent_seconds), 0) as total_time_seconds
                FROM game_records 
                WHERE user_id = ?";
        $params = [$userId];

        if (!empty($gameType)) {
            $sql .= " AND game_type = ?";
            $params[] = $gameType;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return [
            'total_games' => (int)($row['total_games'] ?? 0),
            'total_score' => (int)($row['total_score'] ?? 0),
            'best_score' => (int)($row['best_score'] ?? 0),
            'avg_accuracy' => round((float)($row['avg_accuracy'] ?? 0.0), 1),
            'total_time_seconds' => (int)($row['total_time_seconds'] ?? 0)
        ];
    }

    /**
     * Fetch all valid sentences from lessons table to build question pools
     */
    public static function getAllPoolSentences(): array {
        static $cachedPool = null;
        if ($cachedPool !== null) {
            return $cachedPool;
        }

        $db = Database::getConnection();
        $stmt = $db->query("SELECT id, title, sentences FROM lessons ORDER BY id ASC");
        $rows = $stmt->fetchAll();

        $pool = [];
        foreach ($rows as $row) {
            $sentences = json_decode($row['sentences'], true);
            if (!is_array($sentences)) continue;

            foreach ($sentences as $s) {
                $text = trim($s['text'] ?? '');
                $audioUrl = trim($s['audio_url'] ?? '');
                $vi = trim($s['vi_translation'] ?? '');
                $wc = (int)($s['word_count'] ?? count(explode(' ', $text)));

                // Bỏ qua các câu quá ngắn hoặc không có audio / không hợp lệ hoặc dính tiền tố A/B/C/D
                if (empty($text) || empty($audioUrl) || mb_strlen($text) < 5) {
                    continue;
                }
                if (preg_match('/^(?:[A-D]\s*[\.\:\,\-\)]|[B-D]\b)|go on to the next page/i', $text)) {
                    continue;
                }

                $pool[] = [
                    'lesson_id' => (int)$row['id'],
                    'lesson_title' => $row['title'],
                    'text' => $text,
                    'audio_url' => $audioUrl,
                    'vi_translation' => $vi,
                    'word_count' => $wc
                ];
            }
        }

        $cachedPool = $pool;
        return $cachedPool;
    }
}
