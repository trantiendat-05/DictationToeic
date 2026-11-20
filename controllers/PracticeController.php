<?php
/**
 * Practice Controller
 */

require_once __DIR__ . '/../models/Lesson.php';
require_once __DIR__ . '/../models/PracticeRecord.php';
require_once __DIR__ . '/../models/UserProgress.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/AuthService.php';

class PracticeController {
    public function practice(): void {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: index.php');
            exit;
        }

        // YÊU CẦU ĐĂNG NHẬP ĐỂ LÀM BÀI VÀ LƯU TIẾN ĐỘ
        if (!AuthService::check()) {
            AuthService::init();
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để bắt đầu bài luyện nghe TOEIC và lưu lại tiến độ học tập của bạn.';
            header('Location: index.php?route=login&redirect=' . urlencode("index.php?route=practice&id={$id}"));
            exit;
        }

        $lesson = Lesson::findById($id);
        if (!$lesson) {
            header('Location: index.php');
            exit;
        }

        Lesson::incrementViews($id);

        $userId = UserService::getUserId();
        $savedProgress = UserProgress::getProgress($userId, $id);

        require __DIR__ . '/../views/practice.php';
    }

    public function saveRecord(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (!AuthService::check()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Vui lòng đăng nhập để lưu kết quả bài làm.']);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input || empty($input['lesson_id'])) {
            echo json_encode(['success' => false, 'message' => 'Missing data']);
            exit;
        }

        $userId = UserService::getUserId();
        $lessonId = (int)$input['lesson_id'];

        $recordId = PracticeRecord::create([
            'user_id' => $userId,
            'lesson_id' => $lessonId,
            'mode' => $input['mode'] ?? 'word_boxes',
            'accuracy_rate' => (float)($input['accuracy_rate'] ?? 0),
            'correct_words' => (int)($input['correct_words'] ?? 0),
            'incorrect_words' => (int)($input['incorrect_words'] ?? 0),
            'missing_words' => (int)($input['missing_words'] ?? 0),
            'time_spent_seconds' => (int)($input['time_spent_seconds'] ?? 0),
            'user_transcript' => $input['user_transcript'] ?? ''
        ]);

        // Đánh dấu bài học đã hoàn thành
        $totalSentences = (int)($input['total_sentences'] ?? 0);
        UserProgress::saveProgress(
            $userId,
            $lessonId,
            $totalSentences > 0 ? $totalSentences - 1 : 0,
            $totalSentences,
            $totalSentences,
            '',
            '',
            1 // is_finished = 1
        );

        echo json_encode(['success' => true, 'record_id' => $recordId, 'user_id' => $userId]);
        exit;
    }

    /**
     * API Lưu tiến độ từng câu đang làm dở
     */
    public function saveProgress(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (!AuthService::check()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Vui lòng đăng nhập để lưu tiến độ bài làm.']);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input || empty($input['lesson_id'])) {
            echo json_encode(['success' => false, 'message' => 'Missing lesson_id']);
            exit;
        }

        $userId = UserService::getUserId();
        $lessonId = (int)$input['lesson_id'];
        $currentIndex = (int)($input['current_index'] ?? 0);
        $totalSentences = (int)($input['total_sentences'] ?? 0);
        $completedCount = (int)($input['completed_count'] ?? 0);
        $savedState = is_string($input['saved_state']) ? $input['saved_state'] : json_encode($input['saved_state'] ?? []);
        $resultsJson = is_string($input['results_json']) ? $input['results_json'] : json_encode($input['results_json'] ?? []);

        UserProgress::saveProgress(
            $userId,
            $lessonId,
            $currentIndex,
            $totalSentences,
            $completedCount,
            $savedState,
            $resultsJson,
            0
        );

        echo json_encode(['success' => true, 'user_id' => $userId]);
        exit;
    }

    /**
     * API Xóa tiến độ để làm lại từ đầu
     */
    public function clearProgress(): void {
        header('Content-Type: application/json; charset=utf-8');

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $lessonId = (int)($input['lesson_id'] ?? $_GET['lesson_id'] ?? 0);

        if ($lessonId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Missing lesson_id']);
            exit;
        }

        $userId = UserService::getUserId();
        UserProgress::clearProgress($userId, $lessonId);

        echo json_encode(['success' => true]);
        exit;
    }
}
