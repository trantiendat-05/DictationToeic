<?php
/**
 * Stats Controller
 */

require_once __DIR__ . '/../models/PracticeRecord.php';
require_once __DIR__ . '/../models/Lesson.php';
require_once __DIR__ . '/../services/UserService.php';

class StatsController {
    public function index(): void {
        $userId = UserService::getUserId();
        $stats = PracticeRecord::getStats($userId);
        $recentRecords = PracticeRecord::getRecent($userId, 30);

        require __DIR__ . '/../views/stats.php';
    }
}
