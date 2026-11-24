<?php
/**
 * Stats Controller
 */

require_once __DIR__ . '/../models/PracticeRecord.php';
require_once __DIR__ . '/../models/Lesson.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/AuthService.php';

class StatsController {
    public function index(): void {
        if (!AuthService::check()) {
            AuthService::init();
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để xem chi tiết tiến độ học tập và lịch sử rèn luyện của bạn.';
            header('Location: /dang-nhap?redirect=' . urlencode('/thong-ke'));
            exit;
        }

        $userId = UserService::getUserId();
        $stats = PracticeRecord::getStats($userId);
        $recentRecords = PracticeRecord::getRecent($userId, 30);

        require __DIR__ . '/../views/stats.php';
    }
}
