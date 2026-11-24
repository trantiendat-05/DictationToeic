<?php
/**
 * Vocabulary Controller
 * Manages English vocabulary learning, flashcard practice, topic filtering and review
 */

require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/AuthService.php';

class VocabularyController {
    private static function loadData(): array {
        $jsonPath = __DIR__ . '/../data/vocabulary_data.json';
        if (file_exists($jsonPath)) {
            $content = file_get_contents($jsonPath);
            $data = json_decode($content, true);
            if (is_array($data)) return $data;
        }
        return ['topics' => [], 'words' => []];
    }

    /**
     * Main Vocabulary Hub & Practice Page
     */
    public function index(): void {
        // YÊU CẦU ĐĂNG NHẬP ĐỂ VÀO KHU VỰC TỪ VỰNG
        if (!AuthService::check()) {
            AuthService::init();
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để truy cập bộ thẻ từ vựng Flashcards và lưu từ đã thuộc.';
            header('Location: /dang-nhap?redirect=' . urlencode('/tu-vung'));
            exit;
        }

        $data = self::loadData();
        $topics = $data['topics'] ?? [];
        $words = $data['words'] ?? [];

        // Count words per topic
        $topicCounts = [];
        foreach ($topics as $t) {
            $topicCounts[$t['id']] = 0;
        }
        foreach ($words as $w) {
            $tid = $w['topic_id'] ?? '';
            if (isset($topicCounts[$tid])) {
                $topicCounts[$tid]++;
            }
        }

        $pageTitle = 'Từ Vựng Tiếng Anh - Học & Ôn Tập Từ Vựng';
        $pageDescription = 'Khu vực học và ôn tập từ vựng tiếng Anh thông dụng theo chủ đề với Flashcard tương tác, phát âm chuẩn và ví dụ câu thực tế.';
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/tu-vung';

        require __DIR__ . '/../views/vocabulary/index.php';
    }

    /**
     * API endpoint returning vocabulary list (with optional topic and level filters)
     */
    public function apiGetWords(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (!AuthService::check()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Vui lòng đăng nhập để truy cập từ vựng.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $data = self::loadData();
        $topic = $_GET['topic'] ?? 'all';
        $level = $_GET['level'] ?? 'all';
        $search = trim($_GET['q'] ?? '');

        $words = $data['words'] ?? [];

        if ($topic !== 'all' && !empty($topic)) {
            $words = array_values(array_filter($words, fn($w) => ($w['topic_id'] ?? '') === $topic));
        }

        if ($level !== 'all' && !empty($level)) {
            $words = array_values(array_filter($words, fn($w) => ($w['level'] ?? '') === $level));
        }

        if (!empty($search)) {
            $s = mb_strtolower($search, 'UTF-8');
            $words = array_values(array_filter($words, function($w) use ($s) {
                return str_contains(mb_strtolower($w['word'] ?? '', 'UTF-8'), $s)
                    || str_contains(mb_strtolower($w['meaning_vi'] ?? '', 'UTF-8'), $s)
                    || str_contains(mb_strtolower($w['example_en'] ?? '', 'UTF-8'), $s);
            }));
        }

        echo json_encode([
            'success' => true,
            'total' => count($words),
            'words' => $words,
            'topics' => $data['topics'] ?? []
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
