<?php
$pageTitle = 'Sound Quiz - Trò Chơi Đoán Âm Thanh';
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
                <span class="badge">GAME 01</span>
                <h1 class="game-play-title">Sound Quiz</h1>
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
                <span class="status-val font-mono" id="timerDisplay">20s</span>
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
            <p>Đang chuẩn bị 10 câu hỏi audio từ kho đề thi...</p>
        </div>

        <!-- ACTIVE QUESTION CONTAINER -->
        <div class="question-container" id="questionContainer" style="display:none;">
            <!-- AUDIO PLAYER SECTION -->
            <div class="audio-player-card">
                <div class="audio-prompt-row">
                    <div class="audio-status-pill" id="audioStatusPill">
                        <span class="pulse-dot"></span> SẴN SÀNG PHÁT
                    </div>
                    <span class="audio-hint-text">Nghe kỹ đoạn audio và chọn câu chính xác:</span>
                </div>

                <div class="audio-controls-row">
                    <button type="button" class="btn btn-primary btn-audio-play" id="btnPlayAudio" title="Phát âm thanh (Space)">
                        <svg class="icon-play" width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                        <svg class="icon-pause" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" style="display:none;"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg>
                        <span id="btnPlayAudioText">Phát Audio</span>
                    </button>

                    <button type="button" class="btn btn-outline btn-audio-replay" id="btnReplayAudio" title="Phát lại từ đầu (Phím R)">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                        <span>Phát Lại</span>
                    </button>

                    <div class="audio-waveform-visual" id="audioWaveform">
                        <span class="wave-bar"></span>
                        <span class="wave-bar"></span>
                        <span class="wave-bar"></span>
                        <span class="wave-bar"></span>
                        <span class="wave-bar"></span>
                    </div>
                </div>

                <!-- Hidden Native Audio Element -->
                <audio id="nativeAudioElement" preload="auto"></audio>
            </div>

            <!-- 4 MULTIPLE CHOICE OPTIONS -->
            <div class="quiz-options-grid" id="optionsGrid">
                <!-- Sẽ được render động bằng JavaScript -->
            </div>

            <!-- EXPLANATION / TRANSLATION BOX (Hiển thị sau khi chọn đáp án) -->
            <div class="answer-feedback-box" id="feedbackBox" style="display:none;">
                <div class="feedback-status" id="feedbackStatus"></div>
                <div class="feedback-correct-text" id="feedbackCorrectText"></div>
                <div class="feedback-vi-text" id="feedbackViText"></div>
                <div class="feedback-action-row">
                    <button type="button" class="btn btn-primary btn-next-question" id="btnNextQuestion">
                        Câu Tiếp Theo ➔
                    </button>
                </div>
            </div>
        </div>

        <!-- COMPLETION SUMMARY SCREEN -->
        <div class="game-summary-card" id="gameSummaryCard" style="display:none;">
            <div class="summary-badge">HOÀN THÀNH LƯỢT CHƠI</div>
            <h2 class="summary-title" id="summaryTitle">Xuất Sắc!</h2>
            <div class="summary-final-score font-mono" id="summaryFinalScore">0</div>
            <div class="summary-score-label">TỔNG ĐIỂM ĐẠT ĐƯỢC</div>

            <div class="summary-stats-grid">
                <div class="summary-stat-box">
                    <span class="stat-label">SỐ CÂU ĐÚNG:</span>
                    <span class="stat-value correct-highlight font-mono" id="summaryCorrect">0</span>
                </div>
                <div class="summary-stat-box">
                    <span class="stat-label">SỐ CÂU SAI:</span>
                    <span class="stat-value wrong-highlight font-mono" id="summaryWrong">0</span>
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
                    🔍 Xem Lại Toàn Bộ 10 Câu Hỏi
                </button>
            </div>
            <div class="review-questions-list" id="reviewQuestionsList" style="display:none;"></div>

            <div class="summary-actions-row">
                <button type="button" class="btn btn-primary btn-lg" id="btnPlayAgain">
                    🔄 Chơi Lại Ván Mới
                </button>
                <a href="/thu-thach/sentence-puzzle" class="btn btn-outline btn-lg">
                    Thử Sentence Puzzle ➔
                </a>
            </div>
        </div>
    </div>

    <!-- USER HISTORY DRAWER / MODAL -->
    <div class="history-drawer-backdrop" id="historyDrawerBackdrop" style="display:none;"></div>
    <div class="history-drawer" id="historyDrawer" style="display:none;">
        <div class="history-drawer-header">
            <h3>LỊCH SỬ CHƠI SOUND QUIZ</h3>
            <button type="button" class="btn-close-drawer" id="btnCloseHistoryDrawer">✕</button>
        </div>
        <div class="history-drawer-body" id="historyDrawerBody">
            <div class="loading-spinner"></div>
        </div>
    </div>
</div>

<script>
window.SOUND_QUIZ_CONFIG = {
    level: 'easy',
    timeLimitPerQuestion: 20
};
</script>
<script src="/js/sound-quiz.js?v=<?= time() ?>"></script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
