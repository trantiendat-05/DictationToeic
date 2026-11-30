<?php
$pageTitle = 'Luyện Nghe Tiếng Anh Online – TOEIC Dictation';
$pageDescription = 'Luyện nghe chép chính tả tiếng Anh với bài nghe TOEIC Part 1 & Part 2, bộ 600 từ vựng theo chủ đề và thử thách phản xạ trên TOEIC Dictation.';
require __DIR__ . '/layouts/header.php';
?>

<div class="landing-page-wrapper" id="top">
    <!-- =========================================================================
         1. HERO SECTION
         ========================================================================= -->
    <section class="landing-hero-section">
        <div class="container">
            <div class="hero-split-grid">
                <div class="hero-split-text">
                    <h1 class="landing-hero-title">
                        Nghe Chuẩn Từng Từ, Bứt Phá Kỹ Năng Nghe Tiếng Anh
                    </h1>

                    <p class="landing-hero-desc">
                        Luyện nghe chép chính tả theo từng câu với audio bản xứ kết hợp từ vựng theo chủ đề và thử thách phản xạ trên TOEIC Dictation.
                    </p>

                    <div class="landing-hero-actions">
                        <a href="/luyen-nghe" class="btn-landing-primary">
                            <span>Bắt đầu học</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        </a>
                        <a href="#features" class="btn-landing-secondary">
                            Khám phá tính năng
                        </a>
                    </div>
                </div>

                <div class="hero-split-media">
                    <div class="hero-banner-showcase">
                        <img src="/images/hero-banner.jpg?v=<?= file_exists(__DIR__ . '/../public/images/hero-banner.jpg') ? filemtime(__DIR__ . '/../public/images/hero-banner.jpg') : time() ?>"
                             alt="Minh họa học viên đeo tai nghe luyện nghe chép chính tả TOEIC Dictation"
                             class="hero-banner-img"
                             loading="eager">
                    </div>
                </div>
            </div>

            <!-- KHU VỰC MINH HỌA GIAO DIỆN DICTATION -->
            <div class="hero-illustration-wrapper">
                <div class="landing-mockup-card">
                        <div class="mockup-header-row">
                            <div class="mockup-indicator">
                                <span class="mockup-dot red"></span>
                                <span class="mockup-dot yellow"></span>
                                <span class="mockup-dot green"></span>
                            </div>
                            <div class="mockup-tag-title font-mono">MINH HỌA BÀI LUYỆN • TOEIC DICTATION</div>
                            <div class="mockup-accuracy-badge font-mono">ĐỐI CHIẾU TỨC THÌ</div>
                        </div>

                        <div class="mockup-player-row">
                            <button type="button" class="mockup-play-btn" onclick="if(typeof SoundFX!=='undefined'){SoundFX.playCorrect();}" title="Nghe thử âm thanh phản hồi">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                                <span>Câu mẫu • 0:03</span>
                            </button>
                            <div class="mockup-soundwave" aria-hidden="true">
                                <span class="wave-bar" style="height: 12px;"></span>
                                <span class="wave-bar" style="height: 22px;"></span>
                                <span class="wave-bar" style="height: 28px;"></span>
                                <span class="wave-bar" style="height: 16px;"></span>
                                <span class="wave-bar" style="height: 24px;"></span>
                                <span class="wave-bar" style="height: 19px;"></span>
                                <span class="wave-bar" style="height: 11px;"></span>
                            </div>
                        </div>

                        <div class="mockup-boxes-container">
                            <div class="mockup-word-unit">
                                <span class="mockup-box box-correct font-mono">She's</span>
                                <span class="mockup-hint-text">She's</span>
                            </div>
                            <div class="mockup-word-unit">
                                <span class="mockup-box box-correct font-mono">holding</span>
                                <span class="mockup-hint-text">holding</span>
                            </div>
                            <div class="mockup-word-unit">
                                <span class="mockup-box box-correct font-mono">onto</span>
                                <span class="mockup-hint-text">onto</span>
                            </div>
                            <div class="mockup-word-unit">
                                <span class="mockup-box box-correct font-mono">a</span>
                                <span class="mockup-hint-text">a</span>
                            </div>
                            <div class="mockup-word-unit">
                                <span class="mockup-box box-correct font-mono">shopping</span>
                                <span class="mockup-hint-text">shopping</span>
                            </div>
                            <div class="mockup-word-unit">
                                <span class="mockup-box box-correct font-mono">cart</span>
                                <span class="mockup-hint-text">cart</span>
                            </div>
                        </div>

                        <div class="mockup-translation-box">
                            <span class="trans-label font-mono">BẢN DỊCH:</span>
                            <span class="trans-text">Cô ấy đang đẩy một chiếc xe mua hàng.</span>
                        </div>
                    </div>
                </div>
        </div>
    </section>

    <!-- =========================================================================
         2. PHƯƠNG PHÁP DICTATION & QUY TRÌNH 3 BƯỚC (LISTEN • TYPE • CHECK)
         ========================================================================= -->
    <section class="landing-section section-method reveal-on-scroll" id="what-is-dictation">
        <div class="container">
            <div class="section-header-center">
                <h2 class="section-title">Phương Pháp Dictation Hoạt Động Như Thế Nào?</h2>
                <p class="section-desc">
                    Thay vì nghe lướt và đoán ý, Dictation yêu cầu bạn nghe từng câu ngắn rồi chép lại đầy đủ từng từ để tai nhận diện rõ âm nối, nuốt âm qua 3 bước đơn giản.
                </p>
            </div>

            <span id="how-it-works" class="landing-anchor-offset" aria-hidden="true"></span>
            <div class="method-steps-grid">
                <!-- Bước 1: LISTEN -->
                <div class="method-step-card">
                    <div>
                        <div class="step-card-top">
                            <div class="step-icon-box">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                            </div>
                            <span class="step-num-badge font-mono">BƯỚC 01</span>
                        </div>
                        <h3 class="step-card-title">Listen — Nghe từng câu</h3>
                        <p class="step-card-desc">
                            Chọn bài luyện TOEIC phù hợp và nghe từng câu audio với tốc độ tự nhiên của người bản xứ, có thể lặp lại câu chưa rõ.
                        </p>
                    </div>
                    <div class="step-visual-hint font-mono">Audio bản xứ tách riêng từng câu</div>
                </div>

                <!-- Bước 2: TYPE -->
                <div class="method-step-card">
                    <div>
                        <div class="step-card-top">
                            <div class="step-icon-box">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect><line x1="6" y1="8" x2="6.01" y2="8"></line><line x1="10" y1="8" x2="10.01" y2="8"></line><line x1="14" y1="8" x2="14.01" y2="8"></line><line x1="18" y1="8" x2="18.01" y2="8"></line><line x1="6" y1="12" x2="6.01" y2="12"></line><line x1="18" y1="12" x2="18.01" y2="12"></line><line x1="10" y1="16" x2="14" y2="16"></line></svg>
                            </div>
                            <span class="step-num-badge font-mono">BƯỚC 02</span>
                        </div>
                        <h3 class="step-card-title">Type — Gõ lại nội dung</h3>
                        <p class="step-card-desc">
                            Nhập từng từ bạn nghe được vào hệ thống ô chữ thông minh; giữ nhịp tập trung cao và nhận diện chính xác từng mạo từ, giới từ.
                        </p>
                    </div>
                    <div class="step-visual-hint font-mono">Chia ô từng từ trực quan</div>
                </div>

                <!-- Bước 3: CHECK -->
                <div class="method-step-card">
                    <div>
                        <div class="step-card-top">
                            <div class="step-icon-box">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            </div>
                            <span class="step-num-badge font-mono">BƯỚC 03</span>
                        </div>
                        <h3 class="step-card-title">Check — Đối chiếu tức thì</h3>
                        <p class="step-card-desc">
                            Kiểm tra ngay từ đúng, từ còn thiếu hoặc gõ sai chính tả, xem đáp án đầy đủ kèm bản dịch tiếng Việt để rút kinh nghiệm ngay.
                        </p>
                    </div>
                    <div class="step-visual-hint font-mono">Chấm từng từ kèm dịch nghĩa</div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         3. TÍNH NĂNG NỔI BẬT (4 CÔNG CỤ HỌC TẬP)
         ========================================================================= -->
    <section class="landing-section landing-section-alt reveal-on-scroll" id="features">
        <div class="container">
            <div class="section-header-center">
                <h2 class="section-title">Công Cụ Luyện Tập Toàn Diện</h2>
                <p class="section-desc">
                    Các mô-đun học tập được thiết kế gọn gàng giúp bạn thực hành nghe, từ vựng và cấu trúc câu trên cùng một hệ thống.
                </p>
            </div>

            <div class="features-showcase-grid">
                <!-- FEATURE 1: DICTATION -->
                <div class="feature-showcase-card">
                    <div>
                        <div class="feature-card-header">
                            <div class="feature-icon-box">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                            </div>
                            <span class="feature-badge-tag font-mono">LUYỆN NGHE CHÉP</span>
                        </div>
                        <h3 class="feature-card-title">Luyện Nghe Dictation</h3>
                        <p class="feature-card-desc">
                            Thực hành nghe chép từng câu theo định dạng TOEIC Part 1 và Part 2.
                        </p>
                        <ul class="feature-bullets">
                            <li>Audio tách câu gọn gàng, điều chỉnh tốc độ linh hoạt</li>
                            <li>Ô nhập từ tự động thích ứng màn hình máy tính và điện thoại</li>
                            <li>Đánh dấu đúng/sai tức thì và hiển thị bản dịch đối chiếu</li>
                        </ul>
                    </div>
                    <div class="feature-card-footer">
                        <a href="/luyen-nghe" class="feature-card-link">Vào khu vực luyện nghe ➔</a>
                    </div>
                </div>

                <!-- FEATURE 2: FLASHCARDS -->
                <div class="feature-showcase-card">
                    <div>
                        <div class="feature-card-header">
                            <div class="feature-icon-box">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                            </div>
                            <span class="feature-badge-tag font-mono">TỪ VỰNG</span>
                        </div>
                        <h3 class="feature-card-title">Từ Vựng &amp; Flashcards</h3>
                        <p class="feature-card-desc">
                            Hệ thống 600 từ vựng tiếng Anh giao tiếp công việc theo 50 chủ đề.
                        </p>
                        <ul class="feature-bullets">
                            <li>Thẻ Flashcard 3D kèm phiên âm IPA, phát âm chuẩn và câu ví dụ</li>
                            <li>Phân loại theo 10 nhóm lớn, hỗ trợ lọc từ đã thuộc / chưa thuộc</li>
                            <li>Tích hợp bảng tra cứu nhanh và trắc nghiệm ôn tập từ vựng</li>
                        </ul>
                    </div>
                    <div class="feature-card-footer">
                        <a href="/tu-vung" class="feature-card-link">Học bộ 600 từ vựng ➔</a>
                    </div>
                </div>

                <!-- FEATURE 3: SOUND QUIZ -->
                <div class="feature-showcase-card">
                    <div>
                        <div class="feature-card-header">
                            <div class="feature-icon-box">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path></svg>
                            </div>
                            <span class="feature-badge-tag font-mono">THỬ THÁCH 01</span>
                        </div>
                        <h3 class="feature-card-title">Sound Quiz</h3>
                        <p class="feature-card-desc">
                            Rèn phản xạ nghe nhanh bằng câu hỏi trắc nghiệm từ audio thực tế.
                        </p>
                        <ul class="feature-bullets">
                            <li>Nghe câu audio bản xứ và chọn đáp án đúng trong thời gian ngắn</li>
                            <li>Lựa chọn 3 mức thử thách: Dễ, Trung bình và Khó</li>
                            <li>Lưu điểm số và tỷ lệ trả lời đúng theo từng lượt chơi</li>
                        </ul>
                    </div>
                    <div class="feature-card-footer">
                        <a href="/thu-thach/sound-quiz" class="feature-card-link">Thử sức Sound Quiz ➔</a>
                    </div>
                </div>

                <!-- FEATURE 4: SENTENCE PUZZLE -->
                <div class="feature-showcase-card">
                    <div>
                        <div class="feature-card-header">
                            <div class="feature-icon-box">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="8" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect><rect x="13" y="13" width="8" height="8" rx="1"></rect></svg>
                            </div>
                            <span class="feature-badge-tag font-mono">THỬ THÁCH 02</span>
                        </div>
                        <h3 class="feature-card-title">Sentence Puzzle</h3>
                        <p class="feature-card-desc">
                            Sắp xếp các mảnh ghép từ vựng để hoàn thiện cấu trúc câu tiếng Anh.
                        </p>
                        <ul class="feature-bullets">
                            <li>Chạm hoặc kéo thả các cụm từ bị xáo trộn theo đúng trật tự</li>
                            <li>Giúp ghi nhớ mẫu câu hỏi đáp và cấu trúc ngữ pháp TOEIC</li>
                            <li>Hỗ trợ gợi ý khi cần và xem nghĩa tiếng Việt sau khi hoàn thành</li>
                        </ul>
                    </div>
                    <div class="feature-card-footer">
                        <a href="/thu-thach/sentence-puzzle" class="feature-card-link">Chơi Sentence Puzzle ➔</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         4. LỘ TRÌNH TOEIC (VERTICAL SCROLL JOURNEY)
         ========================================================================= -->
    <section class="landing-section section-roadmap" id="learning-roadmap">
        <div class="container">
            <div class="section-header-center">
                <h2 class="section-title">Lộ Trình</h2>
                <p class="section-desc">
                    Hành trình nâng cao kỹ năng nghe từng bước theo trình tự khoa học, từ nền tảng phát âm đến nghe hiểu tốc độ tự nhiên.
                </p>
            </div>

            <div class="roadmap-journey-wrap" id="roadmapJourney">
                <!-- Đường hành trình uốn lượn chạy dọc section -->
                <div class="roadmap-svg-track" aria-hidden="true">
                    <svg class="roadmap-svg" viewBox="0 0 240 700" preserveAspectRatio="none">
                        <defs>
                            <linearGradient id="roadmapTealGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#14B8A6" />
                                <stop offset="50%" stop-color="#0D9488" />
                                <stop offset="100%" stop-color="#0F766E" />
                            </linearGradient>
                            <filter id="roadmapGlowFilter" x="-30%" y="-10%" width="160%" height="120%">
                                <feGaussianBlur stdDeviation="4" result="blur" />
                                <feMerge>
                                    <feMergeNode in="blur" />
                                    <feMergeNode in="SourceGraphic" />
                                </feMerge>
                            </filter>
                        </defs>
                        <path class="roadmap-path-bg" d="M 120 18 C 198 105, 198 175, 120 250 C 42 325, 42 395, 120 470 C 198 545, 198 615, 120 682" fill="none" />
                        <path id="roadmapProgressPath" class="roadmap-path-progress" d="M 120 18 C 198 105, 198 175, 120 250 C 42 325, 42 395, 120 470 C 198 545, 198 615, 120 682" fill="none" stroke="url(#roadmapTealGrad)" filter="url(#roadmapGlowFilter)" />
                    </svg>
                </div>
                <div class="roadmap-mobile-line" aria-hidden="true">
                    <div class="roadmap-mobile-line-fill" id="roadmapMobileLineFill"></div>
                </div>

                <!-- Giai đoạn 1 (Trái) -->
                <div class="roadmap-stage stage-left" data-stage="1">
                    <div class="roadmap-card-col">
                        <article class="roadmap-stage-card">
                            <div class="roadmap-card-head roadmap-reveal-1">
                                <span class="roadmap-stage-tag font-mono">GIAI ĐOẠN 01 • NỀN TẢNG</span>
                                <span class="roadmap-stage-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
                                </span>
                            </div>
                            <h3 class="roadmap-stage-title roadmap-reveal-2">Listening Foundation</h3>
                            <p class="roadmap-stage-desc roadmap-reveal-3">
                                Làm quen phát âm, từ vựng và câu tiếng Anh cơ bản.
                            </p>
                            <ul class="roadmap-stage-list roadmap-reveal-4">
                                <li>Củng cố từ vựng giao tiếp nền tảng theo chủ đề</li>
                                <li>Nhận diện cách phát âm và trọng âm từng từ đơn lẻ</li>
                                <li>Luyện nghe câu ngắn rõ nghĩa để xây dựng phản xạ ban đầu</li>
                            </ul>
                        </article>
                    </div>
                    <div class="roadmap-node-col">
                        <div class="roadmap-node font-mono">01</div>
                    </div>
                    <div class="roadmap-spacer-col" aria-hidden="true"></div>
                </div>

                <!-- Giai đoạn 2 (Phải) -->
                <div class="roadmap-stage stage-right" data-stage="2">
                    <div class="roadmap-spacer-col" aria-hidden="true"></div>
                    <div class="roadmap-node-col">
                        <div class="roadmap-node font-mono">02</div>
                    </div>
                    <div class="roadmap-card-col">
                        <article class="roadmap-stage-card">
                            <div class="roadmap-card-head roadmap-reveal-1">
                                <span class="roadmap-stage-tag font-mono">GIAI ĐOẠN 02 • THỰC HÀNH</span>
                                <span class="roadmap-stage-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                                </span>
                            </div>
                            <h3 class="roadmap-stage-title roadmap-reveal-2">TOEIC Listening Practice</h3>
                            <p class="roadmap-stage-desc roadmap-reveal-3">
                                Luyện nghe theo chủ đề và phương pháp Dictation.
                            </p>
                            <ul class="roadmap-stage-list roadmap-reveal-4">
                                <li>Thực hành nghe chép từng câu theo cấu trúc Part 1 &amp; Part 2</li>
                                <li>Phát hiện tức thì lỗi thiếu âm đuôi, nối âm và chính tả</li>
                                <li>Ghi nhớ ngữ cảnh sử dụng câu hỏi đáp thực tế</li>
                            </ul>
                        </article>
                    </div>
                </div>

                <!-- Giai đoạn 3 (Trái) -->
                <div class="roadmap-stage stage-left" data-stage="3">
                    <div class="roadmap-card-col">
                        <article class="roadmap-stage-card">
                            <div class="roadmap-card-head roadmap-reveal-1">
                                <span class="roadmap-stage-tag font-mono">GIAI ĐOẠN 03 • NÂNG CAO</span>
                                <span class="roadmap-stage-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                                </span>
                            </div>
                            <h3 class="roadmap-stage-title roadmap-reveal-2">Advanced Listening</h3>
                            <p class="roadmap-stage-desc roadmap-reveal-3">
                                Luyện đoạn hội thoại dài và tốc độ nghe tự nhiên.
                            </p>
                            <ul class="roadmap-stage-list roadmap-reveal-4">
                                <li>Xử lý tốc độ nói tự nhiên và câu trả lời gián tiếp</li>
                                <li>Tăng tốc phản xạ qua Sound Quiz &amp; Sentence Puzzle</li>
                                <li>Theo dõi tỷ lệ chính xác qua từng bài luyện hoàn chỉnh</li>
                            </ul>
                        </article>
                    </div>
                    <div class="roadmap-node-col">
                        <div class="roadmap-node font-mono">03</div>
                    </div>
                    <div class="roadmap-spacer-col" aria-hidden="true"></div>
                </div>
            </div>

            <!-- CTA Cuối hành trình -->
            <div class="roadmap-end-wrap">
                <div class="roadmap-end-marker" aria-hidden="true">
                    <span></span>
                </div>
                <a href="/luyen-nghe" class="btn-landing-primary roadmap-end-cta">
                    <span>Bắt đầu luyện nghe</span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </a>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         5. BÀI LUYỆN NGHE NỔI BẬT (DỮ LIỆU THẬT TỪ DATABASE)
         ========================================================================= -->
    <?php if (!empty($popularLessons)): ?>
    <section class="landing-section reveal-on-scroll" id="popular-lessons">
        <div class="container">
            <div class="section-header-center">
                <h2 class="section-title">Bài Luyện Nghe Nổi Bật</h2>
                <p class="section-desc">
                    Chọn một đề luyện nghe TOEIC có sẵn trong hệ thống để bắt đầu thực hành ngay.
                </p>
            </div>

            <div class="popular-lessons-grid">
                <?php foreach ($popularLessons as $lesson): ?>
                    <?php
                        $lessonTitle = (string)($lesson['title'] ?? 'Bài luyện nghe');
                        $isPart1 = stripos($lessonTitle, 'Part 1') !== false;
                        $isPart2 = stripos($lessonTitle, 'Part 2') !== false;
                        if ($isPart1) {
                            $partLabel = 'PART 1 • TRANH';
                        } elseif ($isPart2) {
                            $partLabel = 'PART 2 • HỎI ĐÁP';
                        } else {
                            $partLabel = htmlspecialchars($lesson['category_name'] ?? 'TOEIC LISTENING');
                        }
                        $decodedSents = !empty($lesson['sentences']) ? json_decode($lesson['sentences'], true) : null;
                        $sentenceCount = is_array($decodedSents) ? count($decodedSents) : 0;
                        $totalWords = (int)($lesson['total_words'] ?? 0);
                    ?>
                    <div class="popular-lesson-card">
                        <div>
                            <div class="popular-card-top">
                                <div class="popular-part-wrap">
                                    <span class="popular-part-icon" aria-hidden="true">
                                        <?php if ($isPart1): ?>
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                        <?php elseif ($isPart2): ?>
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                                        <?php else: ?>
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                                        <?php endif; ?>
                                    </span>
                                    <span class="popular-tag-badge"><?= $partLabel ?></span>
                                </div>
                                <span class="popular-level-badge font-mono">
                                    <?= htmlspecialchars($lesson['level'] ?? 'B1') ?>
                                </span>
                            </div>

                            <h3 class="popular-card-title">
                                <?= htmlspecialchars($lessonTitle) ?>
                            </h3>

                            <div class="popular-card-meta font-mono">
                                <?php if ($sentenceCount > 0): ?>
                                    <span><?= $sentenceCount ?> câu</span>
                                    <span class="meta-sep">•</span>
                                <?php endif; ?>
                                <span><?= $totalWords ?> từ</span>
                                <span class="meta-sep">•</span>
                                <span>Audio bản xứ</span>
                            </div>
                        </div>

                        <div class="popular-card-action">
                            <a href="/luyen-chep/<?= htmlspecialchars($lesson['slug'] ?? $lesson['id']) ?>" class="btn-popular-start">
                                <span>Bắt đầu luyện tập</span>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="popular-actions-center">
                <a href="/luyen-nghe" class="btn-landing-secondary">
                    Xem toàn bộ danh sách bài luyện ➔
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- =========================================================================
         5. GIÁ TRỊ CỐT LÕI (KẾT QUẢ ĐẠT ĐƯỢC KHI HỌC)
         ========================================================================= -->
    <section class="landing-section landing-section-alt reveal-on-scroll" id="benefits">
        <div class="container">
            <div class="section-header-center">
                <h2 class="section-title">Bạn Nhận Được Gì Khi Luyện Tập Đều Đặn?</h2>
                <p class="section-desc">
                    Lợi ích thực tế đối với kỹ năng tiếp nhận âm thanh và độ chính xác khi làm bài tiếng Anh.
                </p>
            </div>

            <div class="benefits-grid">
                <div class="benefit-card">
                    <div class="benefit-icon-wrap">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line></svg>
                    </div>
                    <h3 class="benefit-title">Bắt Chuẩn Nối Âm</h3>
                    <p class="benefit-desc">
                        Nhận ra các âm lướt, nuốt âm và từ chức năng thường bị bỏ sót khi nghe tốc độ tự nhiên.
                    </p>
                </div>

                <div class="benefit-card">
                    <div class="benefit-icon-wrap">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
                    </div>
                    <h3 class="benefit-title">Nhớ Từ Theo Ngữ Cảnh</h3>
                    <p class="benefit-desc">
                        Gắn kết mặt chữ, cách phát âm và nghĩa câu để ghi nhớ từ vựng sâu hơn học vẹt từng từ rời.
                    </p>
                </div>

                <div class="benefit-card">
                    <div class="benefit-icon-wrap">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                    </div>
                    <h3 class="benefit-title">Giảm Lỗi Chính Tả</h3>
                    <p class="benefit-desc">
                        Khắc phục nhanh thói quen thiếu đuôi số nhiều, thì động từ và lỗi sai chính tả khi viết.
                    </p>
                </div>

                <div class="benefit-card">
                    <div class="benefit-icon-wrap">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 20V10"></path><path d="M12 20V4"></path><path d="M6 20v-6"></path></svg>
                    </div>
                    <h3 class="benefit-title">Đo Lường Tiến Bộ Rõ</h3>
                    <p class="benefit-desc">
                        Theo dõi tỷ lệ chính xác, số từ hoàn thành và lịch sử luyện tập qua từng buổi học.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         6. FAQ (CÁC CÂU HỎI THƯỜNG GẶP)
         ========================================================================= -->
    <section class="landing-section reveal-on-scroll" id="faq">
        <div class="container">
            <div class="section-header-center">
                <h2 class="section-title">Câu Hỏi Thường Gặp</h2>
                <p class="section-desc">
                    Thông tin ngắn gọn dành cho người mới bắt đầu với TOEIC Dictation.
                </p>
            </div>

            <div class="faq-accordion-wrapper">
                <!-- Câu 1 -->
                <div class="faq-accordion-item">
                    <button type="button" class="faq-question-btn" aria-expanded="false">
                        <span>Phương pháp Dictation là gì?</span>
                        <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="faq-answer-collapse">
                        <div class="faq-answer-panel">
                            Dictation (nghe chép chính tả) là cách nghe từng câu audio ngắn rồi gõ lại chính xác từng từ nghe được, giúp rèn khả năng nghe chi tiết thay vì đoán nghĩa chung.
                        </div>
                    </div>
                </div>

                <!-- Câu 2 -->
                <div class="faq-accordion-item">
                    <button type="button" class="faq-question-btn" aria-expanded="false">
                        <span>Tôi có cần tạo tài khoản để học không?</span>
                        <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="faq-answer-collapse">
                        <div class="faq-answer-panel">
                            Có. Đăng nhập giúp bạn truy cập đầy đủ các bài luyện nghe, bộ từ vựng, thử thách và lưu lại lịch sử kết quả học tập trong tài khoản cá nhân.
                        </div>
                    </div>
                </div>

                <!-- Câu 3 -->
                <div class="faq-accordion-item">
                    <button type="button" class="faq-question-btn" aria-expanded="false">
                        <span>Nội dung bài luyện tập trung vào phần nào của TOEIC?</span>
                        <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="faq-answer-collapse">
                        <div class="faq-answer-panel">
                            Các bài luyện hiện tập trung vào TOEIC Listening Part 1 (Mô tả tranh) và Part 2 (Hỏi đáp), đi kèm bộ 600 từ vựng giao tiếp công việc chia theo 50 chủ đề.
                        </div>
                    </div>
                </div>

                <!-- Câu 4 -->
                <div class="faq-accordion-item">
                    <button type="button" class="faq-question-btn" aria-expanded="false">
                        <span>Kết quả làm bài của tôi có được lưu lại không?</span>
                        <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="faq-answer-collapse">
                        <div class="faq-answer-panel">
                            Có. Kết quả bài luyện nghe, điểm thử thách và tỷ lệ chính xác được lưu vào tài khoản để bạn xem lại bất kỳ lúc nào tại trang Tiến độ &amp; Thống kê.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         7. CALL TO ACTION (CTA)
         ========================================================================= -->
    <section class="landing-cta-section reveal-on-scroll" id="cta">
        <div class="container">
            <?php $ctaBannerVer = file_exists(__DIR__ . '/../public/images/cta-banner.jpg') ? filemtime(__DIR__ . '/../public/images/cta-banner.jpg') : time(); ?>
            <div class="landing-cta-card landing-cta-banner" style="background-image: linear-gradient(90deg, rgba(15, 118, 110, 0.36) 0%, rgba(13, 148, 136, 0.26) 50%, rgba(15, 118, 110, 0.44) 100%), url('/images/cta-banner.jpg?v=<?= $ctaBannerVer ?>');">
                <div class="cta-content">
                    <h2 class="cta-title">Sẵn Sàng Cải Thiện Kỹ Năng Nghe Của Bạn?</h2>
                    <p class="cta-desc">
                        Tạo tài khoản và bắt đầu bài nghe chép chính tả đầu tiên ngay hôm nay.
                    </p>
                    <div class="cta-actions-group">
                        <a href="/luyen-nghe" class="btn-cta-main">
                            <span>Bắt đầu luyện tập</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        </a>
                        <a href="/dang-nhap" class="btn-cta-secondary">
                            Đăng nhập
                        </a>
                    </div>
                    <div class="cta-guarantee-note font-mono">
                        Nghe chép từng câu • 600 từ vựng 50 chủ đề • Lưu lịch sử học tập
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         8. FOOTER
         ========================================================================= -->
    <footer class="landing-footer">
        <div class="container">
            <div class="landing-footer-grid">
                <!-- Cột thương hiệu -->
                <div class="footer-brand-col">
                    <div class="footer-brand-title">
                        TOEIC <span class="logo-accent">Dictation</span>
                    </div>
                    <p class="footer-brand-desc">
                        Nền tảng luyện nghe chép chính tả tiếng Anh theo câu dành cho người ôn luyện TOEIC và giao tiếp thực tế.
                    </p>
                </div>

                <!-- Khám phá -->
                <div>
                    <div class="footer-col-title">Khám Phá</div>
                    <ul class="footer-links-list">
                        <li><a href="#what-is-dictation">Giới thiệu</a></li>
                        <li><a href="#features">Tính năng</a></li>
                        <li><a href="#learning-roadmap">Lộ trình</a></li>
                        <li><a href="#popular-lessons">Bài luyện nổi bật</a></li>
                        <li><a href="#faq">Câu hỏi thường gặp</a></li>
                    </ul>
                </div>

                <!-- Luyện tập -->
                <div>
                    <div class="footer-col-title">Luyện Tập</div>
                    <ul class="footer-links-list">
                        <li><a href="/luyen-nghe">Luyện nghe Dictation</a></li>
                        <li><a href="/tu-vung">Từ vựng &amp; Flashcards</a></li>
                        <li><a href="/thu-thach/sound-quiz">Sound Quiz</a></li>
                        <li><a href="/thu-thach/sentence-puzzle">Sentence Puzzle</a></li>
                    </ul>
                </div>

                <!-- Tài khoản & Chính sách -->
                <div>
                    <div class="footer-col-title">Tài Khoản &amp; Chính Sách</div>
                    <ul class="footer-links-list">
                        <li><a href="/dang-nhap">Đăng nhập</a></li>
                        <li><a href="/dang-ky">Đăng ký</a></li>
                        <li><a href="/dieu-khoan-su-dung">Điều khoản sử dụng</a></li>
                        <li><a href="/chinh-sach-quyen-rieng-tu">Chính sách quyền riêng tư</a></li>
                        <li><a href="/chinh-sach-diem-thuong">Chính sách điểm thưởng</a></li>
                        <li><a href="/lien-he">Liên hệ</a></li>
                        <li><a href="#top">Về đầu trang ↑</a></li>
                    </ul>
                </div>
            </div>

            <div class="landing-footer-bottom">
                <div>
                    &copy; <?= date('Y') ?> <strong>TOEIC Dictation</strong>. Bảo lưu mọi quyền.
                </div>
                <div class="font-mono footer-bottom-note">
                    Luyện nghe chép chính tả tiếng Anh trực tuyến.
                </div>
            </div>
        </div>
    </footer>
</div>

<!-- =========================================================================
     JAVASCRIPT TƯƠNG TÁC: ACCORDION MƯỢT, CUỘN MƯỢT, REVEAL
     ========================================================================= -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. FAQ Accordion toggle (chỉ mở 1 câu tại 1 thời điểm, đóng mở mượt)
    const faqItems = document.querySelectorAll('.faq-accordion-item');
    faqItems.forEach(item => {
        const btn = item.querySelector('.faq-question-btn');
        if (!btn) return;

        btn.addEventListener('click', function () {
            const isExpanded = btn.getAttribute('aria-expanded') === 'true';

            faqItems.forEach(otherItem => {
                if (otherItem !== item) {
                    const otherBtn = otherItem.querySelector('.faq-question-btn');
                    if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
                    otherItem.classList.remove('is-open');
                }
            });

            btn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
            item.classList.toggle('is-open', !isExpanded);
        });
    });

    // 2. Smooth Scroll cho các liên kết anchor trên landing page
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (!targetId || targetId === '#') return;
            const targetEl = document.querySelector(targetId);
            if (targetEl) {
                e.preventDefault();
                targetEl.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                if (history.pushState) {
                    history.pushState(null, '', targetId);
                }
            }
        });
    });

    // 3. Scroll Reveal Animation nhẹ nhàng
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });

        document.querySelectorAll('.reveal-on-scroll').forEach(sec => {
            revealObserver.observe(sec);
        });
    } else {
        document.querySelectorAll('.reveal-on-scroll').forEach(sec => {
            sec.classList.add('is-revealed');
        });
    }
    // 4. Vertical Scroll Journey: Vẽ đường hành trình & làm nổi bật giai đoạn đang xem
    const roadmapWrap = document.getElementById('roadmapJourney');
    const progressPath = document.getElementById('roadmapProgressPath');
    const mobileLineFill = document.getElementById('roadmapMobileLineFill');
    const roadmapStages = Array.from(document.querySelectorAll('#roadmapJourney .roadmap-stage'));

    if (roadmapWrap && roadmapStages.length > 0) {
        let totalPathLen = 0;
        if (progressPath && typeof progressPath.getTotalLength === 'function') {
            totalPathLen = progressPath.getTotalLength();
            progressPath.style.strokeDasharray = totalPathLen;
            progressPath.style.strokeDashoffset = totalPathLen;
        }

        // Hiện dần các mốc khi vào khung nhìn
        if ('IntersectionObserver' in window) {
            const stageObserver = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.16 });
            roadmapStages.forEach(stage => stageObserver.observe(stage));
        } else {
            roadmapStages.forEach(stage => stage.classList.add('is-visible'));
        }

        let ticking = false;
        const updateRoadmapJourney = () => {
            ticking = false;
            const rect = roadmapWrap.getBoundingClientRect();
            const vh = window.innerHeight || document.documentElement.clientHeight;

            // Tính tiến độ vẽ đường hành trình từ lúc bắt đầu đến cuối section
            const startTrigger = vh * 0.78;
            const endTrigger = vh * 0.35;
            const totalScrollSpan = rect.height + (startTrigger - endTrigger);
            const rawProgress = (startTrigger - rect.top) / Math.max(totalScrollSpan, 1);
            const progress = Math.max(0, Math.min(1, rawProgress));

            if (progressPath && totalPathLen > 0) {
                progressPath.style.strokeDashoffset = totalPathLen * (1 - progress);
            }
            if (mobileLineFill) {
                mobileLineFill.style.height = (progress * 100).toFixed(1) + '%';
            }

            // Làm nổi bật giai đoạn đang nằm gần tâm khung nhìn nhất
            const focusLine = vh * 0.48;
            let activeIdx = -1;
            let minDist = Infinity;

            roadmapStages.forEach((stage, idx) => {
                const sRect = stage.getBoundingClientRect();
                const stageCenter = sRect.top + sRect.height / 2;
                const dist = Math.abs(stageCenter - focusLine);
                if (sRect.top < vh * 0.82 && sRect.bottom > vh * 0.15) {
                    stage.classList.add('is-visible');
                    if (dist < minDist) {
                        minDist = dist;
                        activeIdx = idx;
                    }
                }
            });

            roadmapStages.forEach((stage, idx) => {
                stage.classList.toggle('is-active', idx === activeIdx);
                stage.classList.toggle('is-passed', activeIdx !== -1 && idx < activeIdx);
            });
        };

        const onRoadmapScroll = () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(updateRoadmapJourney);
            }
        };

        updateRoadmapJourney();
        window.addEventListener('scroll', onRoadmapScroll, { passive: true });
        window.addEventListener('resize', onRoadmapScroll, { passive: true });
    }
});
</script>

<?php require __DIR__ . '/../views/layouts/footer.php'; ?>
