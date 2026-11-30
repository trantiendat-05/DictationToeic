<?php
/**
 * Vocabulary Controller
 * Manages English vocabulary learning, flashcard practice, topic filtering and review
 */

require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../models/VocabularyProgress.php';

class VocabularyController {
    private static function loadData(): array {
        $jsonPath = __DIR__ . '/../data/vocabulary_data.json';
        if (file_exists($jsonPath)) {
            $content = file_get_contents($jsonPath);
            $data = json_decode($content, true);
            if (is_array($data)) return $data;
        }
        return ['groups' => [], 'topics' => [], 'words' => []];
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
        $groups = $data['groups'] ?? [];
        $topics = $data['topics'] ?? [];
        $words = $data['words'] ?? [];

        // Count words per topic and per macro group
        $topicCounts = [];
        foreach ($topics as $t) {
            $topicCounts[$t['id']] = 0;
        }
        $groupCounts = [];
        foreach ($groups as $g) {
            $groupCounts[$g['id']] = 0;
        }

        foreach ($words as $w) {
            $tid = $w['topic_id'] ?? '';
            $gid = $w['group_id'] ?? '';
            if (isset($topicCounts[$tid])) {
                $topicCounts[$tid]++;
            }
            if (isset($groupCounts[$gid])) {
                $groupCounts[$gid]++;
            }
        }

        $authUser = AuthService::user();
        $userId = (int)($authUser['id'] ?? 0);
        $masteredWordIds = VocabularyProgress::getMasteredWordIds($userId);

        $pageTitle = '600 Từ Vựng Tiếng Anh Theo 50 Chủ Đề - TOEIC Dictation';
        $pageDescription = 'Hệ thống 600 từ vựng tiếng Anh thương mại chia theo 10 nhóm và 50 chủ đề với Flashcard 3D, phát âm IPA chuẩn bản xứ, câu ví dụ và trắc nghiệm ghi nhớ nhanh.';
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/tu-vung';

        require __DIR__ . '/../views/vocabulary/index.php';
    }

    /**
     * API endpoint returning vocabulary list (with optional group, topic, level and search filters)
     */
    public function apiGetWords(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (!AuthService::check()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Vui lòng đăng nhập để truy cập từ vựng.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $data = self::loadData();
        $group = $_GET['group'] ?? 'all';
        $topic = $_GET['topic'] ?? 'all';
        $level = $_GET['level'] ?? 'all';
        $search = trim($_GET['q'] ?? '');

        $words = $data['words'] ?? [];

        if ($group !== 'all' && !empty($group)) {
            $words = array_values(array_filter($words, fn($w) => ($w['group_id'] ?? '') === $group));
        }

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
            'groups' => $data['groups'] ?? [],
            'topics' => $data['topics'] ?? []
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * API lưu trạng thái Đã thuộc / Chưa thuộc cho từng tài khoản trong MySQL
     * POST /api/vocabulary/toggle-mastered
     */
    public function apiToggleMastered(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ.']);
            exit;
        }

        $authUser = AuthService::requireApiAuth();
        if (!$authUser) {
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input) || !AuthService::requireCsrfJson($input)) {
            if (!is_array($input)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
            }
            exit;
        }

        $wordId = (int)($input['word_id'] ?? 0);
        if ($wordId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Thiếu mã từ vựng hợp lệ.']);
            exit;
        }

        $mastered = !empty($input['mastered']);
        $masteredIds = VocabularyProgress::setWordMastered((int)$authUser['id'], $wordId, $mastered);

        echo json_encode([
            'success' => true,
            'word_id' => $wordId,
            'mastered' => $mastered,
            'mastered_count' => count($masteredIds),
            'mastered_ids' => $masteredIds,
        ]);
        exit;
    }
}
