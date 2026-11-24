<?php
/**
 * Entertainment Controller
 * Handles Sound Quiz & Sentence Puzzle games, APIs, and player statistics
 */

require_once __DIR__ . '/../models/GameRecord.php';
require_once __DIR__ . '/../models/Lesson.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/AuthService.php';

class EntertainmentController {
    /**
     * Hub page - Overview of Entertainment module
     */
    public function hub(): void {
        if (!AuthService::check()) {
            AuthService::init();
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để tham gia các thử thách và lưu bảng xếp hạng điểm số.';
            header('Location: /dang-nhap?redirect=' . urlencode('/thu-thach'));
            exit;
        }

        $userId = UserService::getUserId();
        $soundStats = GameRecord::getStats($userId, 'sound_quiz');
        $puzzleStats = GameRecord::getStats($userId, 'sentence_puzzle');
        $recentGames = GameRecord::getRecent($userId, null, 10);

        $pageTitle = 'Thử Thách Tiếng Anh - Sound Quiz & Sentence Puzzle';
        $pageDescription = 'Rèn luyện phản xạ đôi tai và tư duy ngữ pháp qua 2 thử thách Sound Quiz (Đoán Âm Thanh) và Sentence Puzzle (Sắp Xếp Câu).';
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/thu-thach';

        require __DIR__ . '/../views/entertainment/hub.php';
    }

    /**
     * Sound Quiz view
     */
    public function soundQuiz(): void {
        if (!AuthService::check()) {
            AuthService::init();
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để chơi Sound Quiz và ghi danh bảng xếp hạng.';
            header('Location: /dang-nhap?redirect=' . urlencode('/thu-thach/sound-quiz'));
            exit;
        }

        $userId = UserService::getUserId();
        $stats = GameRecord::getStats($userId, 'sound_quiz');
        $history = GameRecord::getRecent($userId, 'sound_quiz', 15);

        $pageTitle = 'Sound Quiz - Trò Chơi Đoán Âm Thanh';
        $pageDescription = 'Luyện phản xạ nghe tiếng Anh chuẩn bản xứ qua trò chơi đoán âm thanh Sound Quiz. Chọn cấp độ Easy, Medium, Hard và kiểm tra độ nhạy bén của đôi tai.';
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/thu-thach/sound-quiz';

        require __DIR__ . '/../views/entertainment/sound_quiz.php';
    }

    /**
     * Sentence Puzzle view
     */
    public function sentencePuzzle(): void {
        if (!AuthService::check()) {
            AuthService::init();
            $_SESSION['auth_notice'] = 'Vui lòng đăng nhập để chơi Sentence Puzzle và rèn luyện ngữ pháp.';
            header('Location: /dang-nhap?redirect=' . urlencode('/thu-thach/sentence-puzzle'));
            exit;
        }

        $userId = UserService::getUserId();
        $stats = GameRecord::getStats($userId, 'sentence_puzzle');
        $history = GameRecord::getRecent($userId, 'sentence_puzzle', 15);

        $pageTitle = 'Sentence Puzzle - Trò Chơi Sắp Xếp Câu';
        $pageDescription = 'Củng cố ngữ pháp và cấu trúc câu tiếng Anh thông qua trò chơi xếp từ Sentence Puzzle vui nhộn, kéo thả mượt mà.';
        $canonicalUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/thu-thach/sentence-puzzle';

        require __DIR__ . '/../views/entertainment/sentence_puzzle.php';
    }

    /**
     * API: Get Sound Quiz Questions
     * GET /api/game/sound-quiz-data?level=easy|medium|hard
     */
    public function getSoundQuizData(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (!AuthService::check()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Vui lòng đăng nhập để tham gia thử thách.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $level = strtolower($_GET['level'] ?? 'easy');
        if (!in_array($level, ['easy', 'medium', 'hard'])) {
            $level = 'easy';
        }

        $allPool = GameRecord::getAllPoolSentences();
        if (empty($allPool)) {
            echo json_encode(['success' => false, 'message' => 'Không có dữ liệu bài học']);
            exit;
        }

        // Lọc theo cấp độ
        $filteredPool = array_values(array_filter($allPool, function($s) use ($level) {
            $wc = $s['word_count'];
            if ($level === 'easy') return ($wc >= 3 && $wc <= 6);
            if ($level === 'medium') return ($wc >= 7 && $wc <= 10);
            return ($wc >= 11);
        }));

        // Nếu pool của cấp độ quá ít (ví dụ hard), mở rộng nhẹ
        if (count($filteredPool) < 15) {
            if ($level === 'hard') {
                $filteredPool = array_values(array_filter($allPool, fn($s) => $s['word_count'] >= 9));
            } else {
                $filteredPool = $allPool;
            }
        }

        // Chuẩn hóa toàn bộ câu trong allPool và filteredPool
        foreach ($allPool as &$ap) {
            $ap['text'] = Lesson::cleanSentenceText($ap['text']);
        }
        unset($ap);
        foreach ($filteredPool as &$fp) {
            $fp['text'] = Lesson::cleanSentenceText($fp['text']);
        }
        unset($fp);

        // Chọn ngẫu nhiên 10 câu hỏi
        shuffle($filteredPool);
        $selected = array_slice($filteredPool, 0, 10);

        $questions = [];
        foreach ($selected as $idx => $q) {
            $correctText = Lesson::cleanSentenceText($q['text']);

            // Lấy 3 đáp án nhiễu (distractors) từ pool cùng cấp độ
            $distractorCandidates = array_values(array_filter($filteredPool, fn($s) => $s['text'] !== $correctText));
            shuffle($distractorCandidates);
            $distractors = [];
            foreach ($distractorCandidates as $cand) {
                if (!in_array($cand['text'], $distractors)) {
                    $distractors[] = $cand['text'];
                }
                if (count($distractors) >= 3) break;
            }

            // Nếu không đủ từ pool, lấy từ allPool
            if (count($distractors) < 3) {
                $otherCandidates = array_values(array_filter($allPool, fn($s) => $s['text'] !== $correctText && !in_array($s['text'], $distractors)));
                shuffle($otherCandidates);
                foreach ($otherCandidates as $cand) {
                    $distractors[] = $cand['text'];
                    if (count($distractors) >= 3) break;
                }
            }

            $options = array_merge([$correctText], $distractors);
            shuffle($options);

            $correctIndex = array_search($correctText, $options);

            $questions[] = [
                'id' => $idx + 1,
                'audio_url' => $q['audio_url'],
                'correct_answer' => $correctText,
                'correct_index' => $correctIndex,
                'options' => $options,
                'vi_translation' => $q['vi_translation'] ?: 'Câu trắc nghiệm nghe hiểu',
                'word_count' => $q['word_count']
            ];
        }

        echo json_encode([
            'success' => true,
            'level' => $level,
            'total' => count($questions),
            'questions' => $questions
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    /**
     * API: Get Sentence Puzzle Data
     * GET /api/game/sentence-puzzle-data?level=easy|medium|hard
     */
    public function getSentencePuzzleData(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (!AuthService::check()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Vui lòng đăng nhập để tham gia thử thách.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $level = strtolower($_GET['level'] ?? 'easy');
        if (!in_array($level, ['easy', 'medium', 'hard'])) {
            $level = 'easy';
        }

        $allPool = GameRecord::getAllPoolSentences();
        if (empty($allPool)) {
            echo json_encode(['success' => false, 'message' => 'Không có dữ liệu bài học']);
            exit;
        }

        // Lọc theo cấp độ puzzle
        $filteredPool = array_values(array_filter($allPool, function($s) use ($level) {
            $wc = $s['word_count'];
            if ($level === 'easy') return ($wc >= 4 && $wc <= 7);
            if ($level === 'medium') return ($wc >= 8 && $wc <= 11);
            return ($wc >= 12);
        }));

        if (count($filteredPool) < 15) {
            if ($level === 'hard') {
                $filteredPool = array_values(array_filter($allPool, fn($s) => $s['word_count'] >= 10));
            } else {
                $filteredPool = $allPool;
            }
        }

        shuffle($filteredPool);
        $selected = array_slice($filteredPool, 0, 10);

        $puzzles = [];
        foreach ($selected as $idx => $item) {
            $rawText = Lesson::cleanSentenceText($item['text']);
            
            // Xử lý dấu câu kết thúc
            $lastChar = mb_substr($rawText, -1);
            $punctuation = in_array($lastChar, ['.', '?', '!']) ? $lastChar : '';
            $cleanText = $punctuation ? trim(mb_substr($rawText, 0, -1)) : $rawText;

            // Tokenize thành các từ
            $words = array_values(array_filter(explode(' ', $cleanText), fn($w) => trim($w) !== ''));
            if (count($words) < 3) continue;

            // Xáo trộn đảm bảo không giống thứ tự gốc
            $scrambled = $words;
            $attempts = 0;
            while ($scrambled === $words && $attempts < 10) {
                shuffle($scrambled);
                $attempts++;
            }

            $puzzles[] = [
                'id' => $idx + 1,
                'target_text' => $rawText,
                'target_words' => $words,
                'scrambled_words' => $scrambled,
                'punctuation' => $punctuation,
                'audio_url' => $item['audio_url'],
                'vi_translation' => $item['vi_translation'],
                'word_count' => count($words)
            ];
        }

        echo json_encode([
            'success' => true,
            'level' => $level,
            'total' => count($puzzles),
            'puzzles' => $puzzles
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    /**
     * API: Save Game Record
     * POST /api/game/save-record
     */
    public function saveRecord(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (!AuthService::check()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Vui lòng đăng nhập để lưu kết quả.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
            return;
        }

        $userId = UserService::getUserId();
        $gameType = $input['game_type'] ?? '';
        if (!in_array($gameType, ['sound_quiz', 'sentence_puzzle'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid game type']);
            return;
        }

        $recordId = GameRecord::create([
            'user_id' => $userId,
            'game_type' => $gameType,
            'level' => $input['level'] ?? 'easy',
            'score' => (int)($input['score'] ?? 0),
            'total_questions' => (int)($input['total_questions'] ?? 10),
            'correct_answers' => (int)($input['correct_answers'] ?? 0),
            'wrong_answers' => (int)($input['wrong_answers'] ?? 0),
            'accuracy_rate' => (float)($input['accuracy_rate'] ?? 0.0),
            'time_spent_seconds' => (int)($input['time_spent_seconds'] ?? 0),
            'details' => $input['details'] ?? []
        ]);

        $updatedStats = GameRecord::getStats($userId, $gameType);

        echo json_encode([
            'success' => true,
            'record_id' => $recordId,
            'stats' => $updatedStats
        ]);
        return;
    }

    /**
     * API: Get User Game History
     * GET /api/game/history?game_type=...
     */
    public function getHistory(): void {
        header('Content-Type: application/json; charset=utf-8');

        if (!AuthService::check()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Vui lòng đăng nhập.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $userId = UserService::getUserId();
        $gameType = $_GET['game_type'] ?? null;
        if ($gameType && !in_array($gameType, ['sound_quiz', 'sentence_puzzle'])) {
            $gameType = null;
        }

        $history = GameRecord::getRecent($userId, $gameType, 20);
        $stats = GameRecord::getStats($userId, $gameType);

        echo json_encode([
            'success' => true,
            'history' => $history,
            'stats' => $stats
        ], JSON_UNESCAPED_UNICODE);
        return;
    }
}
