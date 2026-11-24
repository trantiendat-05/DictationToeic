<?php
/**
 * Lesson Controller
 */

require_once __DIR__ . '/../models/Lesson.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/PracticeRecord.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/AuthService.php';

class LessonController {
    public function index(): void {
        // YÊU CẦU ĐĂNG NHẬP ĐỂ VÀO TRANG LUYỆN NGHE
        if (!AuthService::check()) {
            AuthService::init();
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để truy cập kho bài luyện nghe và bắt đầu học tập.';
            $targetUrl = '/luyen-nghe' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
            header('Location: /dang-nhap?redirect=' . urlencode($targetUrl));
            exit;
        }

        $level = $_GET['level'] ?? null;
        $categories = Category::getAll();

        // 1. Xác định năm / danh mục (2026 hoặc 2023)
        // Mặc định là 2026 (bỏ danh mục "Tất cả")
        $selectedYear = '2026';

        $qParam = trim($_GET['q'] ?? '');
        $yearParam = trim($_GET['year'] ?? '');
        $catParam = trim($_GET['category'] ?? ($_GET['category_slug'] ?? ''));

        if ($yearParam === '2023' || $yearParam === 'series-2023') {
            $selectedYear = '2023';
        } elseif ($catParam === '2' || $catParam === '2023' || str_contains($catParam, '2023')) {
            $selectedYear = '2023';
        } elseif ($qParam === '2023' || $qParam === 'series-2023') {
            $selectedYear = '2023';
            $qParam = ''; // đã dùng chọn năm
        } elseif ($qParam === '2026' || $qParam === 'series-2026') {
            $selectedYear = '2026';
            $qParam = ''; // đã dùng chọn năm
        } elseif ($yearParam === '2026' || $catParam === '1' || str_contains($catParam, '2026')) {
            $selectedYear = '2026';
        }

        // Category ID: 1 là 2026, 2 là 2023
        $categoryId = ($selectedYear === '2023') ? 2 : 1;

        // 2. Lọc theo Test hoặc từ khóa tìm kiếm
        $activeTest = trim($_GET['test'] ?? '');
        $searchTerm = trim($_GET['search'] ?? '');
        if (empty($searchTerm) && !empty($qParam)) {
            $searchTerm = $qParam;
        }

        $searchQuery = null;
        if (!empty($activeTest)) {
            $searchQuery = $activeTest;
        } elseif (!empty($searchTerm)) {
            $searchQuery = $searchTerm;
        }

        // Mỗi Part đều thuộc về danh mục của năm đó
        $lessons = Lesson::getAll($level, $categoryId, $searchQuery);
        
        $userId = UserService::getUserId();
        $stats = PracticeRecord::getStats($userId);

        $maxTest = ($selectedYear === '2023' ? 10 : 8);

        // SEO meta
        $pageTitle = "Luyện Nghe Chép Chính Tả Tiếng Anh - $selectedYear";
        $pageDescription = "Luyện nghe chép chính tả bộ đề $selectedYear giọng bản xứ Part 1 & Part 2.";
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($selectedYear === '2023' ? '/?q=2023' : '/');

        require __DIR__ . '/../views/home.php';
    }

    public function create(): void {
        if (!AuthService::check()) {
            AuthService::init();
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để tạo bài học mới.';
            header('Location: /dang-nhap?redirect=' . urlencode('/tao-bai-hoc'));
            exit;
        }
        $categories = Category::getAll();
        require __DIR__ . '/../views/create.php';
    }

    public function store(): void {
        if (!AuthService::check()) {
            header('Location: /dang-nhap');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?route=create');
            exit;
        }

        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $level = $_POST['level'] ?? 'B1';
        $categoryId = (int)($_POST['category_id'] ?? 1);
        $description = trim($_POST['description'] ?? '');

        if (empty($title) || empty($content)) {
            $error = "Please provide both title and content.";
            $categories = Category::getAll();
            require __DIR__ . '/../views/create.php';
            return;
        }

        $lessonId = Lesson::create([
            'title' => $title,
            'content' => $content,
            'level' => $level,
            'category_id' => $categoryId,
            'description' => $description,
            'audio_source' => 'tts'
        ]);

        header("Location: index.php?route=practice&id=" . $lessonId);
        exit;
    }
}
