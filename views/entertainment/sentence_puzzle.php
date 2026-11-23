<?php
$pageTitle = 'Sentence Puzzle - Trò Chơi Sắp Xếp Câu';
require __DIR__ . '/../layouts/header.php';
?>

<div class="container game-play-container">
    <!-- GAME TOP NAV / HEADER -->
    <div class="game-header-bar">
        <div class="game-header-left">
            <a href="/thu-thach" class="btn btn-sm btn-outline btn-back">
                ← Về Thử Thách
            </a>
            <div class="game-branding">
                <span class="badge">GAME 02</span>
                <h1 class="game-play-title">Sentence Puzzle</h1>
            </div>
        </div>

        <!-- LEVEL SELECTION BUTTONS -->
        <div class="game-level-tabs" id="levelSelector">
            <button type="button" class="level-tab-btn active" data-level="easy">
                DỄ (EASY)
            </button>
            <button type="button" class="level-tab-btn" data-level="medium">
                VỪA (MEDIUM)
            </button>
            <button type="button" class="level-tab-btn" data-level="hard">
                KHÓ (HARD)
            </button>
        </div>

        <!-- USER STATS BADGE -->
        <div class="game-header-right">
            <button type="button" class="btn btn-sm btn-outline" id="btnToggleHistory">
                📜 Lịch Sử Chơi
            </button>
        </div>
    </div>

    <!-- MAIN GAME ARENA -->
    <div class="game-arena-card card" id="gameArena">
        <!-- SCORE & QUESTION COUNTER BAR -->
        <div class="game-status-bar">
            <div class="status-item">
                <span class="status-label">CÂU HỎI:</span>
                <span class="status-val font-mono" id="questionCounter">1 / 10</span>
            </div>
            
            <div class="status-item timer-item" id="timerBox">
                <span class="status-label">THỜI GIAN:</span>
                <span class="status-val font-mono" id="timerDisplay">45s</span>
                <div class="timer-bar-track">
                    <div class="timer-bar-fill" id="timerBarFill"></div>
                </div>
            </div>

            <div class="status-item">
                <span class="status-label">ĐIỂM SỐ:</span>
                <span class="status-val font-mono score-val" id="scoreDisplay">0</span>
            </div>
        </div>

        <!-- LOADING STATE -->
        <div class="game-loading-state" id="gameLoadingState">
            <div class="loading-spinner"></div>
            <p>Đang chuẩn bị 10 câu đố ngữ pháp từ kho đề thi...</p>
        </div>

        <!-- ACTIVE PUZZLE CONTAINER -->
        <div class="puzzle-container" id="puzzleContainer" style="display:none;">
            <!-- INSTRUCTION & HINT ROW -->
            <div class="puzzle-instruction-row">
                <div class="instruction-text">
                    👉 <strong>Hướng dẫn:</strong> Nhấn hoặc kéo thả các từ bên dưới vào ô để ghép thành câu hoàn chỉnh đúng ngữ pháp.
                </div>
                <button type="button" class="btn btn-outline btn-sm btn-hint-meaning" id="btnToggleMeaningHint" title="Xem gợi ý nghĩa tiếng Việt">
                    💡 Xem Gợi Ý Nghĩa
                </button>
            </div>

            <!-- MEANING HINT BOX (Ẩn/Hiện khi bấm) -->
            <div class="puzzle-meaning-box" id="meaningHintBox" style="display:none;">
                <span class="hint-label">Gợi ý nghĩa tiếng Việt:</span>
                <span class="hint-text" id="meaningHintText"></span>
            </div>

            <!-- PUZZLE DROP/ARRANGE AREA (KHU VỰC SẮP XẾP TỪ) -->
            <div class="puzzle-drop-zone card" id="dropZone" aria-label="Khu vực ghép câu">
                <div class="drop-placeholder" id="dropPlaceholder">
                    Nhấn vào các từ bên dưới hoặc kéo thả vào đây theo thứ tự đúng...
                </div>
                <div class="arranged-words-list" id="arrangedWordsList">
                    <!-- Các từ được ghép vào đây -->
                </div>
                <div class="puzzle-punctuation" id="puzzlePunctuation"></div>
            </div>

            <!-- SCRAMBLED WORDS BANK (KHU VỰC TỪ XÁO TRỘN) -->
            <div class="scrambled-bank-wrapper">
                <div class="bank-label">CÁC TỪ CẦN SẮP XẾP:</div>
                <div class="scrambled-words-bank" id="scrambledBank">
                    <!-- Các từ bị xáo trộn render ở đây -->
                </div>
            </div>

            <!-- CONTROLS & ACTION BUTTONS -->
            <div class="puzzle-controls-row">
                <div class="controls-left">
                    <button type="button" class="btn btn-primary btn-check-puzzle" id="btnCheckPuzzle">
                        ✓ Kiểm Tra
                    </button>
                    <button type="button" class="btn btn-outline" id="btnResetPuzzle" title="Đặt lại các từ">
                        ↺ Làm Lại
                    </button>
                    <button type="button" class="btn btn-outline btn-hint-word" id="btnHintWord" title="Gợi ý từ tiếp theo (-20 điểm)">
                        💡 Gợi Ý 1 Từ
                    </button>
                </div>

                <div class="controls-right">
                    <button type="button" class="btn btn-primary btn-next-puzzle" id="btnNextPuzzle" style="display:none;">
                        Câu Tiếp Theo ➔
                    </button>
                </div>
            </div>

            <!-- SUCCESS / ERROR FEEDBACK BANNER -->
            <div class="puzzle-feedback-banner" id="puzzleFeedback" style="display:none;">
                <div class="feedback-content-area">
                    <div class="feedback-badge" id="feedbackBadge">CHÍNH XÁC</div>
                    <div class="feedback-sentence font-mono" id="feedbackSentence"></div>
                    <div class="feedback-translation" id="feedbackTranslation"></div>
                </div>
                <button type="button" class="btn btn-sm btn-outline btn-play-sentence-audio" id="btnPlaySentenceAudio" title="Nghe lại phát âm câu">
                    🔊 Nghe Phát Âm
                </button>
            </div>

            <!-- Hidden Audio for Instant Pronunciation on Solved -->
            <audio id="puzzleAudioElement" preload="auto"></audio>
        </div>

        <!-- COMPLETION SUMMARY SCREEN -->
        <div class="game-summary-card" id="gameSummaryCard" style="display:none;">
            <div class="summary-badge">HOÀN THÀNH LƯỢT CHƠI</div>
            <h2 class="summary-title" id="summaryTitle">Bậc Thầy Ghép Câu!</h2>
            <div class="summary-final-score font-mono" id="summaryFinalScore">0</div>
            <div class="summary-score-label">TỔNG ĐIỂM ĐẠT ĐƯỢC</div>

            <div class="summary-stats-grid">
                <div class="summary-stat-box">
                    <span class="stat-label">SỐ CÂU ĐÚNG:</span>
                    <span class="stat-value correct-highlight font-mono" id="summaryCorrect">0</span>
                </div>
                <div class="summary-stat-box">
                    <span class="stat-label">SỐ LẦN THỬ LẠI:</span>
                    <span class="stat-value font-mono" id="summaryRetries">0</span>
                </div>
                <div class="summary-stat-box">
                    <span class="stat-label">TỶ LỆ CHÍNH XÁC:</span>
                    <span class="stat-value font-mono" id="summaryAccuracy">0%</span>
                </div>
                <div class="summary-stat-box">
                    <span class="stat-label">TỔNG THỜI GIAN:</span>
                    <span class="stat-value font-mono" id="summaryTime">0s</span>
                </div>
            </div>

            <!-- COLLAPSIBLE QUESTION REVIEW -->
            <div class="review-toggle-wrapper">
                <button type="button" class="btn btn-outline btn-sm" id="btnToggleReview">
                    🔍 Xem Lại Toàn Bộ 10 Câu Đố
                </button>
            </div>
            <div class="review-questions-list" id="reviewQuestionsList" style="display:none;"></div>

            <div class="summary-actions-row">
                <button type="button" class="btn btn-primary btn-lg" id="btnPlayAgain">
                    🔄 Chơi Lại Ván Mới
                </button>
                <a href="/thu-thach/sound-quiz" class="btn btn-outline btn-lg">
                    Thử Sound Quiz ➔
                </a>
            </div>
        </div>
    </div>

    <!-- USER HISTORY DRAWER -->
    <div class="history-drawer-backdrop" id="historyDrawerBackdrop" style="display:none;"></div>
    <div class="history-drawer" id="historyDrawer" style="display:none;">
        <div class="history-drawer-header">
            <h3>LỊCH SỬ CHƠI SENTENCE PUZZLE</h3>
            <button type="button" class="btn-close-drawer" id="btnCloseHistoryDrawer">✕</button>
        </div>
        <div class="history-drawer-body" id="historyDrawerBody">
            <div class="loading-spinner"></div>
        </div>
    </div>
</div>

<script src="/js/sentence-puzzle.js?v=<?= time() ?>"></script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
