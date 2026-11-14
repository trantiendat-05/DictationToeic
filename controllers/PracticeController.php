<?php
/**
 * Practice Controller
 */

require_once __DIR__ . '/../models/Lesson.php';
require_once __DIR__ . '/../models/PracticeRecord.php';

class PracticeController {
    public function practice(): void {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: index.php');
            exit;
        }

        $lesson = Lesson::findById($id);
        if (!$lesson) {
            header('Location: index.php');
            exit;
        }

        Lesson::incrementViews($id);

        require __DIR__ . '/../views/practice.php';
    }

    public function saveRecord(): void {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input || empty($input['lesson_id'])) {
            echo json_encode(['success' => false, 'message' => 'Missing data']);
            exit;
        }

        $recordId = PracticeRecord::create([
            'lesson_id' => (int)$input['lesson_id'],
            'mode' => $input['mode'] ?? 'sentence_by_sentence',
            'accuracy_rate' => (float)($input['accuracy_rate'] ?? 0),
            'correct_words' => (int)($input['correct_words'] ?? 0),
            'incorrect_words' => (int)($input['incorrect_words'] ?? 0),
            'missing_words' => (int)($input['missing_words'] ?? 0),
            'time_spent_seconds' => (int)($input['time_spent_seconds'] ?? 0),
            'user_transcript' => $input['user_transcript'] ?? ''
        ]);

        echo json_encode(['success' => true, 'record_id' => $recordId]);
        exit;
    }
}

