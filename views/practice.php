<?php
if (!AuthService::check()) {
    header('Location: index.php?route=login');
    exit;
}
$pageTitle = 'Luyện tập: ' . $lesson['title'];
require __DIR__ . '/layouts/header.php';
?>

<!-- BACKDROP CHO MENU TRÊN ĐIỆN THOẠI -->
<div id="sidebarBackdrop" class="sidebar-backdrop"></div>

<div class="container practice-container-full">
    <div class="practice-container">
        <!-- PRACTICE HEADER -->
        <div class="practice-header">
            <div>
                <a href="/luyen-nghe" class="back-link">
                    ← Quay lại danh sách bài học
                </a>
                <h1 class="practice-lesson-title"><?= htmlspecialchars($lesson['title']) ?></h1>
                <div class="practice-meta-tags">
                    <span class="badge"><?= htmlspecialchars($lesson['category_name'] ?? '2026') ?></span>
                    <span class="badge"><?= $lesson['total_words'] ?> TỔNG SỐ TỪ</span>
                    
                    <!-- Nút mở menu câu trên điện thoại & tablet -->
                    <button id="btnToggleSidebar" class="btn btn-sm btn-sidebar-toggle-btn" type="button" title="Mở danh sách câu hỏi">
                        📑 Danh sách câu (<span id="mobileSentenceIndicator">1/<?= count($lesson['sentences_data']) ?></span>)
                    </button>
                </div>
            </div>
            <div class="practice-header-right">
                <div class="progress-info">
                    CÂU <span id="currentSentenceIndex">1</span> / <span id="totalSentencesCount"><?= count($lesson['sentences_data']) ?></span>
                </div>
                <div id="sentenceLabel" class="badge" style="display:none;margin-top:4px;font-size:0.75rem;"></div>
            </div>
        </div>

        <!-- SQUARE PROGRESS BAR -->
        <div class="progress-track">
            <div id="progressBar" class="progress-bar-fill"></div>
        </div>

        <!-- RESUME PROGRESS BANNER -->
        <div id="resumeBanner" class="resume-banner" style="display:none;">
            <div class="resume-banner-text">
                <span class="resume-badge">TIẾN ĐỘ ĐANG LÀM DỞ</span>
                <span>Tự động tiếp tục từ câu <strong id="resumeSentenceNum">1</strong></span>
            </div>
            <button id="btnRestartLesson" class="btn btn-sm btn-restart-subtle" title="Bắt đầu lại bài học này từ câu 1">
                ↺ Làm lại từ đầu
            </button>
        </div>

        <!-- BỐ CỤC 2 CỘT: THANH MENU BÊN TRÁI & KHÔNG GIAN BÀI LÀM BÊN PHẢI -->
        <div class="practice-grid-layout">
            <!-- THANH MENU BÊN TRÁI: DANH SÁCH TẤT CẢ CÁC CÂU CỦA PART -->
            <aside id="sentenceSidebar" class="sentence-sidebar">
                <div class="sentence-sidebar-header">
                    <div class="sidebar-title">
                        <span>📑 CÁC CÂU TRONG BÀI</span>
                    </div>
                    <div class="sidebar-header-right">
                        <span id="sidebarProgressCount" class="sidebar-progress-badge">0/<?= count($lesson['sentences_data']) ?></span>
                        <button id="btnCloseSidebarMobile" class="btn-close-sidebar-mobile" type="button" title="Đóng danh sách">✕</button>
                    </div>
                </div>

                <div class="sidebar-filter-hint">
                    Bấm vào câu bất kỳ để di chuyển tới câu đó:
                </div>

                <div id="sentenceNavList" class="sentence-nav-list">
                    <!-- Danh sách câu render động bằng Javascript -->
                </div>
            </aside>

            <!-- CỘT BÊN PHẢI: KHÔNG GIAN BÀI LÀM CHÍNH -->
            <div class="practice-main-column">
                <!-- MAIN WORKSPACE -->
                <div id="practiceWorkspace">
                    <!-- AUDIO CONTROLLER TOOLBAR -->
                    <div class="audio-toolbar">
                        <div class="audio-controls-group">
                            <button id="btnPlay" class="btn btn-primary btn-sm btn-play-audio" title="Phát hoặc nghe lại (Ctrl+Space)">
                                ▶ Nghe câu
                            </button>
                            <button id="btnRepeat" class="btn btn-sm" title="Nghe lại câu từ đầu">
                                ⟲ Nghe lại
                            </button>
                            <select id="speedSelect" class="speed-select" title="Tốc độ phát">
                                <option value="0.75">0.75x</option>
                                <option value="1.0" selected>1.0x</option>
                                <option value="1.25">1.25x</option>
                            </select>
                        </div>

                        <div class="audio-controls-group">
                            <button id="btnHint" class="btn btn-sm btn-hint-box" title="Bật gợi ý (Alt+H)">
                                💡 Gợi ý
                            </button>
                        </div>
                    </div>

                    <!-- WORD-BY-WORD INPUT ZONE -->
                    <div class="input-zone">
                        <div class="input-label">
                            <span>Nghe và gõ từng từ vào các ô tương ứng:</span>
                            <span class="input-label-hint">
                                SPACE ĐỂ SANG TỪ TIẾP • ENTER ĐỂ KIỂM TRA
                            </span>
                        </div>
                        <div id="wordBoxesContainer" class="word-boxes-container"></div>
                        <!-- BẢN DỊCH TIẾNG VIỆT HIỂN THỊ SAU KHI LÀM XONG -->
                        <div id="translationBox" class="translation-box">
                            <div class="translation-label">Bản dịch nghĩa tiếng Việt:</div>
                            <div id="translationText" class="translation-text"></div>
                        </div>
                    </div>

                    <!-- ACTION BUTTONS (RESPONSIVE) -->
                    <div class="practice-action-bar">
                        <button id="btnPrev" class="btn btn-lg btn-action-prev" title="Quay lại câu trước (Alt+B)">
                            ← <span class="btn-text-label">Câu trước</span>
                        </button>
                        <button id="btnCheck" class="btn btn-primary btn-lg btn-action-main">
                            Kiểm Tra Câu <span class="hotkey-hint">(Enter)</span> ➔
                        </button>
                        <button id="btnNext" class="btn btn-primary btn-lg btn-action-main" style="display:none;">
                            Sang Câu Tiếp Theo <span class="hotkey-hint">(Enter)</span> ➔
                        </button>
                    </div>

                    <!-- COMPARISON AREA -->
                    <div id="comparisonArea" class="comparison-area">
                        <div class="comparison-header">
                            <span>ĐỐI CHIẾU CHÍNH TẢ TỪNG TỪ</span>
                            <span id="sentenceAccuracy" class="badge"></span>
                        </div>
                        <div class="comparison-content">
                            <div class="diff-row">
                                <div class="diff-title">Câu bạn vừa gõ:</div>
                                <div id="userDiff" class="diff-text"></div>
                            </div>
                            <div class="diff-row" style="margin-bottom:0;">
                                <div class="diff-title">Câu chuẩn gốc:</div>
                                <div id="targetDiff" class="diff-text"></div>
                            </div>
                        </div>
                    </div>

                    <!-- HOTKEYS HELPER (ẨN TRÊN ĐIỆN THOẠI) -->
                    <div class="hotkeys-helper">
                        <div class="hotkey-item"><kbd>Ctrl</kbd> + <kbd>Space</kbd> Phát / Nghe lại</div>
                        <div class="hotkey-item"><kbd>Space</kbd> Sang ô từ tiếp</div>
                        <div class="hotkey-item"><kbd>Backspace</kbd> Lùi ô trước</div>
                        <div class="hotkey-item"><kbd>Enter</kbd> Kiểm tra / Câu tiếp</div>
                        <div class="hotkey-item"><kbd>Alt</kbd> + <kbd>B</kbd> ← Câu trước</div>
                        <div class="hotkey-item"><kbd>Alt</kbd> + <kbd>H</kbd> Gợi ý từng ô</div>
                    </div>
                </div>

                <!-- RESULT SCREEN -->
                <div id="resultScreen" class="result-screen">
                    <span class="badge" style="font-size:0.9rem;padding:6px 12px;margin-bottom:16px;">HOÀN THÀNH BÀI TẬP</span>
                    <h2 class="result-title">Luyện Tập Xuất Sắc!</h2>
                    <p style="color:var(--text-secondary);">Bạn đã chép xong toàn bộ các câu trong bài học này.</p>

                    <div id="finalAccuracy" class="result-accuracy-big">--%</div>

                    <div class="result-breakdown">
                        <div class="stat-item">
                            <div class="stat-label">Thời gian làm</div>
                            <div id="totalTime" class="stat-num" style="font-size:1.4rem;">0s</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-label">Tổng số từ</div>
                            <div id="totalWordsCount" class="stat-num" style="font-size:1.4rem;">0</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-label">Từ gõ sai / thiếu</div>
                            <div id="errorWordsCount" class="stat-num" style="font-size:1.4rem;color:var(--incorrect-color);">0</div>
                        </div>
                    </div>

                    <div class="result-actions-group">
                        <button onclick="window.location.reload();" class="btn btn-primary">
                            ↺ Luyện Lại Bài Này
                        </button>
                        <a href="/luyen-nghe" class="btn">
                            Chọn Bài Học Khác ➔
                        </a>
                        <a href="/thong-ke" class="btn">
                            Xem Lịch Sử Tiến Độ
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/js/dictation-engine.js?v=<?= file_exists(__DIR__ . '/../public/js/dictation-engine.js') ? filemtime(__DIR__ . '/../public/js/dictation-engine.js') : time() ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const sentences = <?= json_encode($lesson['sentences_data'], JSON_UNESCAPED_UNICODE) ?>;
        const savedProgress = <?= json_encode($savedProgress ?? null, JSON_UNESCAPED_UNICODE) ?>;
        new DictationEngine({
            lessonId: <?= (int)$lesson['id'] ?>,
            userId: <?= json_encode((string)$userId) ?>,
            sentences: sentences,
            savedProgress: savedProgress
        });
    });
</script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
