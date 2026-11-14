<?php
/**
 * Stats Controller
 */

require_once __DIR__ . '/../models/PracticeRecord.php';
require_once __DIR__ . '/../models/Lesson.php';

class StatsController {
    public function index(): void {
        $stats = PracticeRecord::getStats();
        $recentRecords = PracticeRecord::getRecent(30);

        require __DIR__ . '/../views/stats.php';
    }
}

