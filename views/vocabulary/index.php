<?php
$pageTitle = 'Từ Vựng Tiếng Anh - Học & Ôn Tập Từ Vựng';
require __DIR__ . '/../layouts/header.php';
?>

<div class="container vocab-container">
    <!-- HERO SECTION -->
    <section class="vocab-hero">
        <div class="hero-tag-badge">VOCABULARY HUB</div>
        <h1 class="hero-title">Học & Ôn Tập Từ Vựng</h1>
        <p class="hero-subtitle">
            Hệ thống từ vựng tiếng Anh trọng tâm phân loại theo chủ đề. Tích hợp thẻ Flashcard tương tác, phát âm chuẩn bản xứ, câu ví dụ thực tế và bài trắc nghiệm ghi nhớ nhanh.
        </p>
    </section>

    <!-- CONTROL TOOLBAR: TOPICS & MODES -->
    <div class="vocab-toolbar card">
        <div class="toolbar-row-top">
            <!-- Mode Switcher Buttons -->
            <div class="vocab-mode-tabs" id="vocabModeTabs">
                <button type="button" class="mode-tab-btn active" data-mode="flashcard">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                    <span>Thẻ Flashcard</span>
                </button>
                <button type="button" class="mode-tab-btn" data-mode="list">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                    <span>Danh Sách Tra Cứu</span>
                </button>
                <button type="button" class="mode-tab-btn" data-mode="quiz">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    <span>Trắc Nghiệm Ghi Nhớ</span>
                </button>
            </div>

            <!-- Stats Mini Badge -->
            <div class="vocab-learned-summary">
                <span class="learned-label">ĐÃ THUỘC:</span>
                <span class="learned-counter font-mono" id="learnedCounterBadge">0 / <?= count($words) ?></span>
            </div>
        </div>

        <!-- Topic Filter Pills -->
        <div class="vocab-filter-section">
            <div class="filter-label">CHỦ ĐỀ:</div>
            <div class="topic-pills-wrap" id="topicPillsWrap">
                <button type="button" class="topic-pill active" data-topic="all">
                    Tất cả (<?= count($words) ?>)
                </button>
                <?php foreach ($topics as $top): ?>
                    <button type="button" class="topic-pill" data-topic="<?= htmlspecialchars($top['id']) ?>">
                        <?= htmlspecialchars($top['name']) ?> (<?= $topicCounts[$top['id']] ?? 0 ?>)
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- VIEW 1: FLASHCARD MODE -->
    <div class="vocab-view-panel" id="viewFlashcard">
        <div class="flashcard-stage">
            <!-- Progress indicator -->
            <div class="flashcard-progress-bar-wrap">
                <div class="flashcard-progress-info">
                    <span id="fcCurrentIndex">1</span> / <span id="fcTotalCount"><?= count($words) ?></span>
                </div>
                <div class="fc-progress-track">
                    <div class="fc-progress-fill" id="fcProgressFill" style="width: 2%;"></div>
                </div>
            </div>

            <!-- 3D Flippable Card -->
            <div class="flashcard-scene">
                <div class="flashcard-inner" id="flashcardElement">
                    <!-- FRONT OF CARD -->
                    <div class="flashcard-face flashcard-front">
                        <div class="fc-top-row">
                            <span class="fc-topic-tag" id="fcFrontTopic">CHỦ ĐỀ</span>
                            <span class="fc-level-badge font-mono" id="fcFrontLevel">B1</span>
                        </div>
                        <div class="fc-main-content">
                            <h2 class="fc-word" id="fcFrontWord">vocabulary</h2>
                            <div class="fc-meta-row">
                                <span class="fc-phonetic font-mono" id="fcFrontPhonetic">/vəˈkæb.jə.ler.i/</span>
                                <span class="fc-pos" id="fcFrontPos">noun</span>
                                <button type="button" class="btn-sound-pronounce" id="btnPronounceWord" title="Phát âm từ vựng">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path><path d="M19.07 4.93a10 10 0 0 1 0 14.14"></path></svg>
                                </button>
                            </div>
                        </div>
                        <div class="fc-hint-footer">
                            <span>⤾ Nhấn vào thẻ hoặc nhấn Space để lật xem nghĩa</span>
                        </div>
                    </div>

                    <!-- BACK OF CARD -->
                    <div class="flashcard-face flashcard-back">
                        <div class="fc-top-row">
                            <span class="fc-topic-tag" id="fcBackTopic">NGHĨA & NGỮ CẢNH</span>
                            <span class="badge" id="fcBackMasteredStatus">CHƯA THUỘC</span>
                        </div>
                        <div class="fc-back-content">
                            <div class="fc-meaning-vi" id="fcBackMeaning">từ vựng</div>
                            <div class="fc-divider"></div>
                            <div class="fc-example-box">
                                <div class="fc-example-label">VÍ DỤ THỰC TẾ:</div>
                                <div class="fc-example-en" id="fcBackExampleEn">"Reading English books regularly helps improve your active vocabulary."</div>
                                <div class="fc-example-vi" id="fcBackExampleVi">Đọc sách tiếng Anh thường xuyên giúp cải thiện vốn từ vựng chủ động của bạn.</div>
                            </div>
                        </div>
                        <div class="fc-hint-footer">
                            <span>⤾ Nhấn để lật lại mặt trước</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Controls -->
            <div class="flashcard-actions">
                <button type="button" class="btn btn-outline fc-btn-wrong" id="btnFcNeedReview" title="Đánh dấu cần ôn lại (Phím Mũi Tên Trái)">
                    ✕ Chưa Nhớ
                </button>
                <button type="button" class="btn btn-outline fc-btn-flip" id="btnFcFlip" title="Lật thẻ (Phím Space)">
                    🔄 Lật Thẻ
                </button>
                <button type="button" class="btn btn-primary fc-btn-mastered" id="btnFcMastered" title="Đánh dấu đã thuộc (Phím Mũi Tên Phải)">
                    ✓ Đã Thuộc
                </button>
            </div>

            <!-- Navigation Bar -->
            <div class="flashcard-nav-buttons">
                <button type="button" class="btn btn-outline btn-sm" id="btnFcPrev">← Từ Trước</button>
                <button type="button" class="btn btn-outline btn-sm" id="btnFcShuffle">🔀 Xáo Trộn</button>
                <button type="button" class="btn btn-outline btn-sm" id="btnFcNext">Từ Tiếp Theo →</button>
            </div>
            <div class="flashcard-keyboard-tips">
                Phím tắt: <code>[Space: Lật thẻ]</code> • <code>[←: Chưa nhớ]</code> • <code>[→: Đã thuộc]</code>
            </div>
        </div>
    </div>

    <!-- VIEW 2: LIST & SEARCH MODE -->
    <div class="vocab-view-panel" id="viewList" style="display: none;">
        <!-- Search & Filter Bar -->
        <div class="vocab-search-row">
            <div class="vocab-search-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" id="vocabSearchInput" placeholder="Tìm kiếm từ vựng, phiên âm hoặc nghĩa tiếng Việt..." autocomplete="off">
                <button type="button" id="btnClearSearch" style="display:none;">✕</button>
            </div>
            <div class="vocab-result-count font-mono" id="vocabResultCount">
                <?= count($words) ?> từ
            </div>
        </div>

        <!-- Words Grid -->
        <div class="vocab-words-grid" id="vocabWordsGrid">
            <!-- Rendered dynamically by vocabulary.js -->
        </div>
    </div>

    <!-- VIEW 3: QUICK QUIZ MODE -->
    <div class="vocab-view-panel" id="viewQuiz" style="display: none;">
        <div class="vocab-quiz-container card">
            <div class="quiz-top-bar">
                <div class="quiz-step-info">
                    CÂU HỎI <span class="font-mono" id="quizCurrentStep">1</span> / <span class="font-mono" id="quizTotalStep">10</span>
                </div>
                <div class="quiz-score-badge">
                    ĐIỂM: <span class="font-mono" id="quizScoreVal">0</span>
                </div>
            </div>

            <!-- Quiz Question Box -->
            <div class="quiz-prompt-box">
                <div class="quiz-question-label">TỪ NÀY CÓ NGHĨA LÀ GÌ?</div>
                <div class="quiz-target-word-row">
                    <span class="quiz-target-word" id="quizTargetWord">hold onto</span>
                    <button type="button" class="btn-sound-pronounce" id="btnQuizPronounce">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path></svg>
                    </button>
                </div>
                <div class="quiz-target-phonetic font-mono" id="quizTargetPhonetic">/hoʊld ˈɑːn.tuː/</div>
            </div>

            <!-- 4 Options Grid -->
            <div class="quiz-options-list" id="quizOptionsList">
                <!-- Rendered dynamically by vocabulary.js -->
            </div>

            <!-- Quiz Feedback Bar -->
            <div class="quiz-feedback-bar" id="quizFeedbackBar" style="display: none;">
                <div id="quizFeedbackMessage">✓ CHÍNH XÁC!</div>
                <button type="button" class="btn btn-primary btn-sm" id="btnQuizNext">Câu Tiếp Theo ➔</button>
            </div>

            <!-- Quiz Summary (Hidden initially) -->
            <div class="quiz-summary-card" id="quizSummaryCard" style="display: none;">
                <div class="summary-icon">🏆</div>
                <h3 class="summary-heading">Hoàn Thành Bài Ôn Tập!</h3>
                <div class="summary-score-detail font-mono" id="quizFinalScoreDetail">8 / 10 câu đúng</div>
                <button type="button" class="btn btn-primary" id="btnRestartQuiz">Làm Lại Lượt Mới ➔</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Embed vocabulary dataset safely
    window.VOCAB_DATA = <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="/js/vocabulary.js?v=<?= file_exists(__DIR__ . '/../../public/js/vocabulary.js') ? filemtime(__DIR__ . '/../../public/js/vocabulary.js') : time() ?>"></script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
