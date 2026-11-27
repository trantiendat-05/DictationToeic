<?php
/**
 * Landing Page Controller
 * Serves the public Home Page (Landing Page) for unauthenticated visitors
 */

require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../models/Lesson.php';

class LandingController {
    public function index(): void {
        // Nếu người dùng đã đăng nhập, chuyển thẳng đến trang Luyện nghe (Dictation)
        if (AuthService::check()) {
            header('Location: /luyen-nghe');
            exit;
        }

        // SEO Title & Description theo đúng yêu cầu
        $pageTitle = 'Luyện Nghe Tiếng Anh Online – TOEIC Dictation';
        $pageDescription = 'Luyện nghe chép chính tả tiếng Anh với bài nghe TOEIC Part 1 & Part 2, bộ 600 từ vựng theo chủ đề và thử thách tương tác tại TOEIC Dictation.';
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/';

        // Lấy 4–6 bài nghe tiêu biểu trực tiếp từ dữ liệu hiện có của website
        $allLessons = Lesson::getAll();
        $popularLessons = array_slice($allLessons, 0, 6);

        require __DIR__ . '/../views/landing.php';
    }
}
