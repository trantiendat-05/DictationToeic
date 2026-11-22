<?php
/**
 * Lesson Controller
 */

require_once __DIR__ . '/../models/Lesson.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/PracticeRecord.php';
require_once __DIR__ . '/../services/UserService.php';

class LessonController {
    public function index(): void {
        $level = $_GET['level'] ?? null;
        $categoryParam = $_GET['category'] ?? ($_GET['category_slug'] ?? null);
        $categories = Category::getAll();

        // Bỏ danh mục "Tất cả": Luôn gắn với một danh mục năm cụ thể
        $activeCategory = null;
        if (!empty($categoryParam)) {
            if (is_numeric($categoryParam)) {
                $activeCategory = Category::findById((int)$categoryParam);
            } else {
                $activeCategory = Category::findBySlug((string)$categoryParam);
            }
        }

        // Nếu không có hoặc không tìm thấy, mặc định chọn danh mục năm mới nhất (2026)
        if (!$activeCategory && !empty($categories)) {
            $activeCategory = $categories[0];
        }

        $categoryId = $activeCategory ? (int)$activeCategory['id'] : 1;

        // Bộ lọc Part của năm đó (Part 1 hoặc Part 2)
        $partFilter = $_GET['part'] ?? null;
        if ($partFilter !== '1' && $partFilter !== '2') {
            $partFilter = null;
        }

        // Bộ lọc Test cụ thể (VD: Test 1, Test 2...) hoặc từ khóa tìm kiếm
        $testFilter = $_GET['test'] ?? null;
        $search = $_GET['q'] ?? null;
        if (!empty($testFilter) && empty($search)) {
            $search = $testFilter;
        }

        $lessons = Lesson::getAll($level, $categoryId, $search, $partFilter);
        
        $userId = UserService::getUserId();
        $stats = PracticeRecord::getStats($userId);

        $catName = $activeCategory['name'] ?? '2026';
        $pageTitle = "Bộ Đề $catName - Luyện Nghe Chép Chính Tả";
        $pageDescription = "Trọn bộ đề luyện nghe chép chính tả tiếng Anh $catName Listening Part 1 & Part 2 giọng chuẩn bản xứ.";
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/danh-muc/' . ($activeCategory['slug'] ?? 'series-2026');

        require __DIR__ . '/../views/home.php';
    }

    public function create(): void {
        $categories = Category::getAll();
        require __DIR__ . '/../views/create.php';
    }

    public function store(): void {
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
