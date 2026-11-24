<?php
/**
 * Lesson Model
 */

require_once __DIR__ . '/../config/database.php';

class Lesson {
    public static function getAll(?string $level = null, ?int $categoryId = null, ?string $search = null, ?string $part = null): array {
        $db = Database::getConnection();
        $sql = "SELECT l.*, c.name as category_name, c.slug as category_slug 
                FROM lessons l 
                LEFT JOIN categories c ON l.category_id = c.id 
                WHERE 1=1";
        $params = [];

        if (!empty($level) && $level !== 'ALL') {
            $sql .= " AND l.level = ?";
            $params[] = $level;
        }

        if (!empty($categoryId)) {
            $sql .= " AND l.category_id = ?";
            $params[] = $categoryId;
        }

        if (!empty($part)) {
            if ($part === '1' || strtolower($part) === 'part 1') {
                $sql .= " AND (l.title LIKE '%Part 1%' OR l.slug LIKE '%part-1%')";
            } elseif ($part === '2' || strtolower($part) === 'part 2') {
                $sql .= " AND (l.title LIKE '%Part 2%' OR l.slug LIKE '%part-2%')";
            }
        }

        if (!empty($search)) {
            // Hỗ trợ tìm kiếm theo Test (khớp cả Test 1 lẫn Test 01)
            if (preg_match('/^Test\s*(\d+)$/i', trim($search), $tm)) {
                $num = (int)$tm[1];
                $numPad = sprintf('%02d', $num);
                $sql .= " AND (l.title LIKE ? OR l.title LIKE ? OR l.slug LIKE ? OR l.slug LIKE ?)";
                $params[] = "%Test $num -%";
                $params[] = "%Test $numPad -%";
                $params[] = "%test-$num-%";
                $params[] = "%test-$numPad-%";
            } else {
                $sql .= " AND (l.title LIKE ? OR l.description LIKE ? OR l.content LIKE ? OR c.name LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
        }

        $sql .= " ORDER BY l.id ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function cleanSentenceText(?string $text): string {
        if ($text === null || $text === '') return '';
        $s = trim($text);

        // 1. Remove bracketed option letters: (A), (B), (C), (D), [A], [B], [C], [D], {A}, etc.
        $s = preg_replace('/^[\(\[\{]\s*[A-Da-d]\s*[\)\]\}][\.\:\,\-\s]*/u', '', $s);

        // 2. Remove option letters with punctuation: A., B., C., D., A:, B:, C:, D:, A-, B-, C-, D-, A), B), C), D)
        $s = preg_replace('/^[A-Da-d]\s*[\.\:\,\-\)][\s\xC2\xA0]*/u', '', $s);

        // 3. Remove standalone B, C, D (not A, because 'A' is an article: 'A woman', 'A book')
        // e.g. "B She's holding..." -> "She's holding..."
        $s = preg_replace('/^[B-Db-d]\b[\s\xC2\xA0\-\:]*/u', '', $s);

        // 4. Also handle if there's any stray leading punctuation left like "- " or ". "
        $s = preg_replace('/^[.\-:\s]+/u', '', $s);

        return trim($s);
    }

    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT l.*, c.name as category_name 
                              FROM lessons l 
                              LEFT JOIN categories c ON l.category_id = c.id 
                              WHERE l.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $sents = json_decode($row['sentences'], true) ?? [];
            foreach ($sents as &$s) {
                if (!empty($s['text'])) {
                    $s['text'] = self::cleanSentenceText($s['text']);
                }
            }
            unset($s);
            $row['sentences_data'] = $sents;
        }
        return $row ?: null;
    }

    public static function findBySlug(string $slug): ?array {
        $slug = trim($slug);
        if (is_numeric($slug)) {
            return self::findById((int)$slug);
        }

        $db = Database::getConnection();

        // 1. Khớp chính xác slug trong database
        $stmt = $db->prepare("SELECT l.*, c.name as category_name 
                              FROM lessons l 
                              LEFT JOIN categories c ON l.category_id = c.id 
                              WHERE l.slug = ?");
        $stmt->execute([$slug]);
        $row = $stmt->fetch();

        // 2. Nếu không thấy, thử bỏ tiền tố ets- (hoặc ngược lại)
        if (!$row) {
            $altSlug = preg_replace('/^ets[-_]/i', '', $slug);
            if ($altSlug !== $slug) {
                $stmt->execute([$altSlug]);
                $row = $stmt->fetch();
            }
        }

        // 3. Khớp mờ theo đuôi (ví dụ: ets-2023-test-10-part-2 -> 2023-test-10-part-2)
        if (!$row) {
            $normalized = preg_replace('/^ets[-_]/i', '', $slug);
            $stmt2 = $db->prepare("SELECT l.*, c.name as category_name 
                                   FROM lessons l 
                                   LEFT JOIN categories c ON l.category_id = c.id 
                                   WHERE l.slug LIKE ?");
            $stmt2->execute(['%' . $normalized]);
            $row = $stmt2->fetch();
        }

        if ($row) {
            $sents = json_decode($row['sentences'], true) ?? [];
            foreach ($sents as &$s) {
                if (!empty($s['text'])) {
                    $s['text'] = self::cleanSentenceText($s['text']);
                }
            }
            unset($s);
            $row['sentences_data'] = $sents;
        }
        return $row ?: null;
    }

    public static function create(array $data): int {
        $db = Database::getConnection();
        
        $title = trim($data['title']);
        $slug = self::slugify($title) . '-' . time();
        $level = in_array($data['level'], ['A1', 'A2', 'B1', 'B2', 'C1', 'C2']) ? $data['level'] : 'B1';
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : 1;
        $description = trim($data['description'] ?? '');
        $content = trim($data['content']);
        $audioSource = $data['audio_source'] ?? 'tts';
        $audioUrl = !empty($data['audio_url']) ? trim($data['audio_url']) : null;

        $sentences = Database::splitSentences($content);
        $totalWords = str_word_count($content);

        $stmt = $db->prepare("INSERT INTO lessons 
            (category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $categoryId,
            $title,
            $slug,
            $level,
            $description,
            $content,
            json_encode($sentences, JSON_UNESCAPED_UNICODE),
            $audioSource,
            $audioUrl,
            $totalWords
        ]);

        return (int)$db->lastInsertId();
    }

    public static function incrementViews(int $id): void {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE lessons SET views_count = views_count + 1 WHERE id = ?");
        $stmt->execute([$id]);
    }

    public static function getCount(): int {
        $db = Database::getConnection();
        return (int)$db->query("SELECT COUNT(*) FROM lessons")->fetchColumn();
    }

    private static function slugify(string $text): string {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);
        return empty($text) ? 'lesson' : $text;
    }
}

