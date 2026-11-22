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
        $categoryId = null;

        if (!empty($categoryParam)) {
            if (is_numeric($categoryParam)) {
                $categoryId = (int)$categoryParam;
            } else {
                $cat = Category::findBySlug($categoryParam);
                if ($cat) {
                    $categoryId = (int)$cat['id'];
                }
            }
        }

        $search = $_GET['q'] ?? null;

        $lessons = Lesson::getAll($level, $categoryId, $search);
        $categories = Category::getAll();
        
        $userId = UserService::getUserId();
        $stats = PracticeRecord::getStats($userId);

        // SEO meta tags cho trang chủ
        $pageTitle = 'Luyện Nghe Chép Chính Tả Tiếng Anh - DictaFlow';
        $pageDescription = 'Website luyện nghe chép chính tả tiếng Anh tối giản, chuẩn giọng bản xứ Part 1 & Part 2. Chia ô từng từ thông minh, hỗ trợ sửa lỗi tự động.';
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/';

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
