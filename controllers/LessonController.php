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
        $categoryId = !empty($_GET['category']) ? (int)$_GET['category'] : null;
        $search = $_GET['q'] ?? null;

        $lessons = Lesson::getAll($level, $categoryId, $search);
        $categories = Category::getAll();
        
        $userId = UserService::getUserId();
        $stats = PracticeRecord::getStats($userId);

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
