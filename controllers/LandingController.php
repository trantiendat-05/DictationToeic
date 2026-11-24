<?php
/**
 * Landing Page Controller
 * Serves the public Home Page (Landing Page) for unauthenticated visitors
 */

require_once __DIR__ . '/../services/AuthService.php';

class LandingController {
    public function index(): void {
        // Nếu người dùng đã đăng nhập, chuyển thẳng đến trang Luyện nghe (Dictation)
        if (AuthService::check()) {
            header('Location: /luyen-nghe');
            exit;
        }

        $pageTitle = 'DictaFlow - Nền Tảng Luyện Nghe & Chép Chính Tả Tiếng Anh';
        $pageDescription = 'Bứt phá điểm số TOEIC Listening bằng phương pháp Dictation chuyên sâu. Kết hợp Flashcards từ vựng 3D và 2 thử thách phản xạ âm thanh độc quyền.';
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/';

        require __DIR__ . '/../views/landing.php';
    }
}
