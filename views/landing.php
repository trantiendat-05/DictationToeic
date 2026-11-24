<?php
$pageTitle = 'Luyện Nghe Tiếng Anh Online – DICTATIONFLOW';
$pageDescription = 'Luyện nghe chép chính tả tiếng Anh với bài nghe TOEIC, Flashcards và thử thách tương tác tại DICTATIONFLOW.';
require __DIR__ . '/layouts/header.php';
?>

<div class="landing-page-wrapper" id="top">
    <!-- =========================================================================
         1. HERO BANNER
         ========================================================================= -->
    <section class="landing-hero-section">
        <div class="container">
            <div class="landing-hero-content">
                <div class="hero-badge-wrap">
                    <span class="hero-pill-badge">⚡ NỀN TẢNG LUYỆN NGHE CHÉP CHÍNH TẢ TIẾNG ANH</span>
                </div>
                
                <h1 class="landing-hero-title">
                    Nâng Cao Kỹ Năng Nghe Tiếng Anh Với Dictation
                </h1>
                
                <p class="landing-hero-desc">
                    Lắng nghe, luyện tập và bứt phá kỹ năng nghe hiểu tiếng Anh qua phương pháp nghe chép chính tả.
                </p>
                
                <div class="landing-hero-actions">
                    <a href="/dang-nhap?redirect=/luyen-nghe" class="btn btn-primary btn-hero-cta">
                        Bắt đầu học ➔
                    </a>
                    <a href="#features" class="btn btn-outline btn-hero-secondary">
                        Khám phá tính năng
                    </a>
                </div>

                <!-- HÌNH ẢNH MINH HỌA NGƯỜI HỌC VÀ GIAO DIỆN DICTATION -->
                <div class="hero-illustration-wrapper">
                    <!-- Banner nhân vật người học với tai nghe và laptop -->
                    <div class="hero-learner-banner">
                        <div class="hero-avatar-art" title="Người học tiếng Anh với tai nghe và laptop">
                            <svg width="56" height="56" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Minh họa người học tiếng Anh với tai nghe và laptop">
                                <circle cx="32" cy="22" r="10" stroke="#111111" stroke-width="2.5" fill="#FFFFFF"/>
                                <!-- Tai nghe -->
                                <path d="M18 24C18 16.268 24.268 10 32 10C39.732 10 46 16.268 46 24" stroke="#111111" stroke-width="2.5" stroke-linecap="round"/>
                                <rect x="16" y="20" width="5" height="9" rx="1" fill="#111111"/>
                                <rect x="43" y="20" width="5" height="9" rx="1" fill="#111111"/>
                                <!-- Thân người -->
                                <path d="M20 46C20 37.1634 25.3726 34 32 34C38.6274 34 44 37.1634 44 46" stroke="#111111" stroke-width="2.5" stroke-linecap="round"/>
                                <!-- Laptop -->
                                <path d="M12 50H52L48 54H16L12 50Z" fill="#111111"/>
                                <rect x="18" y="42" width="28" height="8" rx="1" stroke="#111111" stroke-width="2" fill="#FFFFFF"/>
                            </svg>
                        </div>
                        <div class="hero-learner-text">
                            <div class="hero-learner-title">Làm Chủ Phản Xạ Nghe Tiếng Anh Tự Nhiên</div>
                            <div class="hero-learner-sub">Chủ động lắng nghe từng âm vị, bóc tách hiện tượng nối âm và nói nuốt âm qua bài tập thực chiến.</div>
                        </div>
                    </div>

                    <!-- MOCKUP BÀI LUYỆN DICTATION TƯƠNG TÁC -->
                    <div class="landing-mockup-card card">
                        <div class="mockup-header-row">
                            <div class="mockup-indicator">
                                <span class="mockup-dot red"></span>
                                <span class="mockup-dot yellow"></span>
                                <span class="mockup-dot green"></span>
                            </div>
                            <div class="mockup-tag-title font-mono">DICTATION ENGINE • GIAO DIỆN BÀI LUYỆN</div>
                            <div class="mockup-accuracy-badge font-mono">100% CHÍNH XÁC</div>
                        </div>
                        
                        <div class="mockup-player-row">
                            <button type="button" class="mockup-play-btn" onclick="if(typeof SoundFX!=='undefined'){SoundFX.playCorrect();}" title="Nghe thử âm thanh mẫu">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                                <span>Âm thanh mẫu 0:03 / 0:03</span>
                            </button>
                            <div class="mockup-soundwave">
                                <span class="wave-bar" style="height: 14px;"></span>
                                <span class="wave-bar" style="height: 24px;"></span>
                                <span class="wave-bar" style="height: 32px;"></span>
                                <span class="wave-bar" style="height: 18px;"></span>
                                <span class="wave-bar" style="height: 28px;"></span>
                                <span class="wave-bar" style="height: 22px;"></span>
                                <span class="wave-bar" style="height: 12px;"></span>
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
                            <span class="trans-label">BẢN DỊCH SONG NGỮ:</span>
                            <span class="trans-text">Cô ấy đang cầm một chiếc xe đẩy hàng.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         2. GIỚI THIỆU DICTATION
         ========================================================================= -->
    <section class="landing-section section-method reveal-on-scroll" id="what-is-dictation">
        <div class="container">
            <div class="section-header-center">
                <span class="section-badge">PHƯƠNG PHÁP HỌC</span>
                <h2 class="section-title">Phương Pháp Dictation Là Gì?</h2>
                <p class="section-desc">
                    Lắng nghe cẩn thận, gõ lại những gì bạn nghe được và kiểm tra kết quả ngay lập tức.
                </p>
            </div>

            <!-- 3 BƯỚC MINH HỌA -->
            <div class="method-steps-grid" style="grid-template-columns: repeat(3, 1fr);">
                <!-- Bước 1: LISTEN -->
                <div class="card method-step-card">
                    <div class="step-num-badge font-mono">01</div>
                    <div class="feature-icon-box" style="margin-bottom: 16px;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                    </div>
                    <h3 class="step-card-title">LISTEN – Nghe audio</h3>
                    <p class="step-card-desc">
                        Lắng nghe câu audio thực tế phát ra với tốc độ tự nhiên của người bản xứ.
                    </p>
                    <div class="step-visual-hint font-mono">🎧 Âm Thanh Bản Xứ Chuẩn</div>
                </div>

                <!-- Bước 2: TYPE -->
                <div class="card method-step-card">
                    <div class="step-num-badge font-mono">02</div>
                    <div class="feature-icon-box" style="margin-bottom: 16px;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect><line x1="6" y1="8" x2="6.01" y2="8"></line><line x1="10" y1="8" x2="10.01" y2="8"></line><line x1="14" y1="8" x2="14.01" y2="8"></line><line x1="18" y1="8" x2="18.01" y2="8"></line><line x1="6" y1="12" x2="6.01" y2="12"></line><line x1="18" y1="12" x2="18.01" y2="12"></line><line x1="10" y1="16" x2="14" y2="16"></line></svg>
                    </div>
                    <h3 class="step-card-title">TYPE – Nhập nội dung</h3>
                    <p class="step-card-desc">
                        Gõ chính xác từng từ bạn nghe được vào các ô nhập liệu tương ứng trên màn hình.
                    </p>
                    <div class="step-visual-hint font-mono">⌨️ Gõ Từng Từ Vào Ô</div>
                </div>

                <!-- Bước 3: CHECK -->
                <div class="card method-step-card">
                    <div class="step-num-badge font-mono">03</div>
                    <div class="feature-icon-box" style="margin-bottom: 16px;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    </div>
                    <h3 class="step-card-title">CHECK – Kiểm tra kết quả</h3>
                    <p class="step-card-desc">
                        Hệ thống đối chiếu tức thì, phát hiện từ sai sót và hiển thị bản dịch tiếng Việt.
                    </p>
                    <div class="step-visual-hint font-mono">🎯 Sửa Lỗi & Đối Chiếu Tức Thì</div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         3. CÁC TÍNH NĂNG CHÍNH
         ========================================================================= -->
    <section class="landing-section landing-section-alt reveal-on-scroll" id="features">
        <div class="container">
            <div class="section-header-center">
                <span class="section-badge">TÍNH NĂNG NỔI BẬT</span>
                <h2 class="section-title">Khám Phá Các Tính Năng Chính</h2>
                <p class="section-desc">
                    Tất cả những công cụ bạn cần để luyện tập và bứt phá tiếng Anh.
                </p>
            </div>

            <div class="features-showcase-grid">
                <!-- FEATURE 1: DICTATION -->
                <div class="card feature-showcase-card">
                    <div class="feature-card-header">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                        </div>
                        <span class="feature-badge-tag font-mono">LUYỆN NGHE CHÉP</span>
                    </div>
                    <h3 class="feature-card-title">Dictation</h3>
                    <p class="feature-card-desc">
                        Luyện nghe từng câu với audio giọng bản xứ chuẩn.
                    </p>
                    <ul class="feature-bullets">
                        <li>Kho bài nghe chuẩn giọng bản xứ chất lượng phòng thu</li>
                        <li>Chia ô nhập liệu thông minh thích ứng máy tính và điện thoại</li>
                        <li>Âm thanh nhận biết tức thì ngay khi gõ đúng từng từ</li>
                    </ul>
                    <div class="feature-card-footer">
                        <a href="/luyen-nghe" class="btn btn-outline btn-sm">Khám phá ngay ➔</a>
                    </div>
                </div>

                <!-- FEATURE 2: FLASHCARDS -->
                <div class="card feature-showcase-card">
                    <div class="feature-card-header">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                        </div>
                        <span class="feature-badge-tag font-mono">TỪ VỰNG</span>
                    </div>
                    <h3 class="feature-card-title">Flashcards</h3>
                    <p class="feature-card-desc">
                        Học và ghi nhớ từ vựng mới theo chủ đề thông dụng.
                    </p>
                    <ul class="feature-bullets">
                        <li>Thẻ từ vựng 3D xoay lật trực quan, phiên âm IPA và audio phát âm</li>
                        <li>6 chủ đề thông dụng: Công sở, Giao tiếp, Mua sắm, Du lịch...</li>
                        <li>Chế độ ôn tập trắc nghiệm và đánh dấu từ đã thuộc tiện lợi</li>
                    </ul>
                    <div class="feature-card-footer">
                        <a href="/tu-vung" class="btn btn-outline btn-sm">Học từ vựng ➔</a>
                    </div>
                </div>

                <!-- FEATURE 3: SOUND QUIZ -->
                <div class="card feature-showcase-card">
                    <div class="feature-card-header">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path></svg>
                        </div>
                        <span class="feature-badge-tag font-mono">THỬ THÁCH 1</span>
                    </div>
                    <h3 class="feature-card-title">Sound Quiz</h3>
                    <p class="feature-card-desc">
                        Lắng nghe và kiểm tra phản xạ đôi tai với các đáp án trắc nghiệm.
                    </p>
                    <ul class="feature-bullets">
                        <li>Đoán câu chính xác qua đoạn audio bản xứ dưới áp lực thời gian</li>
                        <li>3 cấp độ thử thách: Dễ (Easy), Trung bình (Medium), Khó (Hard)</li>
                        <li>Lưu lịch sử kết quả, tính điểm và tỉ lệ chính xác cá nhân</li>
                    </ul>
                    <div class="feature-card-footer">
                        <a href="/thu-thach/sound-quiz" class="btn btn-outline btn-sm">Chơi Sound Quiz ➔</a>
                    </div>
                </div>

                <!-- FEATURE 4: SENTENCE PUZZLE -->
                <div class="card feature-showcase-card">
                    <div class="feature-card-header">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="8" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect><rect x="13" y="13" width="8" height="8" rx="1"></rect></svg>
                        </div>
                        <span class="feature-badge-tag font-mono">THỬ THÁCH 2</span>
                    </div>
                    <h3 class="feature-card-title">Sentence Puzzle</h3>
                    <p class="feature-card-desc">
                        Xây dựng câu hoàn chỉnh bằng cách sắp xếp các mảnh ghép từ vựng.
                    </p>
                    <ul class="feature-bullets">
                        <li>Kéo thả hoặc chạm chọn các từ xáo trộn để tạo thành câu hoàn chỉnh</li>
                        <li>Củng cố ngữ pháp và trật tự cấu trúc câu một cách tự nhiên</li>
                        <li>Tích hợp gợi ý thông minh và bản dịch nghĩa tiếng Việt sau khi làm</li>
                    </ul>
                    <div class="feature-card-footer">
                        <a href="/thu-thach/sentence-puzzle" class="btn btn-outline btn-sm">Ghép câu ngay ➔</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         4. HƯỚNG DẪN HỌC (HOW IT WORKS)
         ========================================================================= -->
    <section class="landing-section reveal-on-scroll" id="how-it-works">
        <div class="container">
            <div class="section-header-center">
                <span class="section-badge">QUY TRÌNH HỌC TẬP</span>
                <h2 class="section-title">Cách Thức Hoạt Động</h2>
                <p class="section-desc">
                    3 bước đơn giản để bứt phá kỹ năng nghe hiểu tiếng Anh.
                </p>
            </div>

            <div class="how-steps-grid">
                <!-- Bước 1 -->
                <div class="card how-step-card">
                    <div class="how-step-num font-mono">01.</div>
                    <h3 class="how-step-title">1. Chọn bài học</h3>
                    <p class="how-step-desc">
                        Lựa chọn bài luyện nghe từ thư viện đa dạng phù hợp với cấp độ và mục tiêu của bạn.
                    </p>
                </div>

                <!-- Bước 2 -->
                <div class="card how-step-card">
                    <div class="how-step-num font-mono">02.</div>
                    <h3 class="how-step-title">2. Nghe và gõ từ</h3>
                    <p class="how-step-desc">
                        Lắng nghe giọng đọc bản xứ và gõ chính xác từng từ vào các ô nhập liệu trên màn hình.
                    </p>
                </div>

                <!-- Bước 3 -->
                <div class="card how-step-card">
                    <div class="how-step-num font-mono">03.</div>
                    <h3 class="how-step-title">3. Kiểm tra và sửa lỗi</h3>
                    <p class="how-step-desc">
                        Xem bảng đối chiếu chi tiết từng từ gõ sai, nhận phản hồi tức thì và đọc bản dịch tiếng Việt.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         5. BÀI LUYỆN NGHE NỔI BẬT (POPULAR LISTENING EXERCISES)
         ========================================================================= -->
    <?php if (!empty($popularLessons)): ?>
    <section class="landing-section landing-section-alt reveal-on-scroll" id="popular-lessons">
        <div class="container">
            <div class="section-header-center">
                <span class="section-badge">BÀI LUYỆN TIÊU BIỂU</span>
                <h2 class="section-title">Bài Luyện Nghe Nổi Bật</h2>
                <p class="section-desc">
                    Chọn bài tập tiếp theo để thử thách và rèn luyện phản xạ đôi tai.
                </p>
            </div>

            <div class="popular-lessons-grid">
                <?php foreach ($popularLessons as $lesson): ?>
                    <div class="card popular-lesson-card">
                        <div>
                            <div class="popular-card-badge-row">
                                <span class="popular-tag-badge">
                                    <?php 
                                        $t = $lesson['title'];
                                        if (stripos($t, 'Part 1') !== false) {
                                            echo 'PART 1: TRANH';
                                        } elseif (stripos($t, 'Part 2') !== false) {
                                            echo 'PART 2: HỎI ĐÁP';
                                        } else {
                                            echo htmlspecialchars($lesson['category_name'] ?? 'BÀI LUYỆN');
                                        }
                                    ?>
                                </span>
                                <span class="popular-level-badge">
                                    Cấp độ <?= htmlspecialchars($lesson['level'] ?? 'B1') ?>
                                </span>
                            </div>

                            <h3 class="popular-card-title">
                                <?= htmlspecialchars($lesson['title']) ?>
                            </h3>

                            <div class="popular-card-meta font-mono">
                                <span>📝 <?= (int)($lesson['total_words'] ?? 0) ?> tổng từ</span>
                                <span>•</span>
                                <span>🎧 Giọng bản xứ</span>
                            </div>
                        </div>

                        <div class="popular-card-action">
                            <a href="/luyen-chep/<?= htmlspecialchars($lesson['slug'] ?? $lesson['id']) ?>" class="btn btn-outline btn-sm">
                                Bắt đầu luyện tập ➔
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="popular-actions-center">
                <a href="/luyen-nghe" class="btn btn-primary">
                    Xem Toàn Bộ Bài Luyện Nghe ➔
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- =========================================================================
         6. LỢI ÍCH HỌC TẬP (LEARN BETTER WITH DICTATION)
         ========================================================================= -->
    <section class="landing-section reveal-on-scroll" id="benefits">
        <div class="container">
            <div class="section-header-center">
                <span class="section-badge">GIÁ TRỊ CỐT LÕI</span>
                <h2 class="section-title">Học Tiếng Anh Hiệu Quả Hơn Với Dictation</h2>
                <p class="section-desc">
                    Cải thiện khả năng tiếp nhận và phản xạ tiếng Anh qua 4 lợi ích vượt trội.
                </p>
            </div>

            <div class="benefits-grid">
                <!-- Lợi ích 1 -->
                <div class="card benefit-card">
                    <div class="benefit-icon-wrap">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                    </div>
                    <h3 class="benefit-title">Nâng Cao Kỹ Năng Nghe</h3>
                    <p class="benefit-desc">
                        Rèn luyện đôi tai bắt chuẩn âm nối, nuốt âm và ngữ điệu tự nhiên của người bản ngữ.
                    </p>
                </div>

                <!-- Lợi ích 2 -->
                <div class="card benefit-card">
                    <div class="benefit-icon-wrap">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                    </div>
                    <h3 class="benefit-title">Mở Rộng Vốn Từ Vựng</h3>
                    <p class="benefit-desc">
                        In sâu từ vựng vào trí nhớ dài hạn qua hành động gõ phím và ngữ cảnh câu thực tế.
                    </p>
                </div>

                <!-- Lợi ích 3 -->
                <div class="card benefit-card">
                    <div class="benefit-icon-wrap">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                    </div>
                    <h3 class="benefit-title">Rèn Luyện Chính Tả</h3>
                    <p class="benefit-desc">
                        Chuẩn hóa độ chính xác từng từ vựng, mạo từ và các cấu trúc ngữ pháp quan trọng.
                    </p>
                </div>

                <!-- Lợi ích 4 -->
                <div class="card benefit-card">
                    <div class="benefit-icon-wrap">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 20V10"></path><path d="M12 20V4"></path><path d="M6 20v-6"></path></svg>
                    </div>
                    <h3 class="benefit-title">Theo Dõi Tiến Độ</h3>
                    <p class="benefit-desc">
                        Đo lường tỉ lệ chính xác, số từ hoàn thành và lịch sử học tập cá nhân rõ ràng.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         7. FAQ (CÁC CÂU HỎI THƯỜNG GẶP)
         ========================================================================= -->
    <section class="landing-section landing-section-alt reveal-on-scroll" id="faq">
        <div class="container">
            <div class="section-header-center">
                <span class="section-badge">HỎI ĐÁP PHỔ BIẾN</span>
                <h2 class="section-title">Các Câu Hỏi Thường Gặp</h2>
                <p class="section-desc">
                    Giải đáp nhanh những thắc mắc phổ biến về nền tảng DICTATIONFLOW.
                </p>
            </div>

            <div class="faq-accordion-wrapper">
                <!-- Câu 1 -->
                <div class="faq-accordion-item">
                    <button type="button" class="faq-question-btn" aria-expanded="false">
                        <span>Phương pháp Dictation là gì?</span>
                        <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="faq-answer-panel">
                        Dictation (Nghe chép chính tả) là phương pháp học tiếng Anh chuyên sâu bằng cách lắng nghe từng câu audio thực tế và gõ lại chính xác từng từ bạn nghe được. Phương pháp này buộc não bộ phải tập trung 100%, bóc tách hiện tượng nối âm và nuốt âm để hiểu trọn vẹn câu nói thay vì chỉ nghe lướt đoán mò.
                    </div>
                </div>

                <!-- Câu 2 -->
                <div class="faq-accordion-item">
                    <button type="button" class="faq-question-btn" aria-expanded="false">
                        <span>DICTATIONFLOW có miễn phí không?</span>
                        <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="faq-answer-panel">
                        Có, DICTATIONFLOW hoàn toàn miễn phí 100% cho mọi người học. Bạn có thể tự do luyện tập không giới hạn toàn bộ kho bài nghe, thẻ từ vựng Flashcards và cả 2 trò chơi tương tác Sound Quiz & Sentence Puzzle.
                    </div>
                </div>

                <!-- Câu 3 -->
                <div class="faq-accordion-item">
                    <button type="button" class="faq-question-btn" aria-expanded="false">
                        <span>Tôi có cần tạo tài khoản để học không?</span>
                        <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="faq-answer-panel">
                        Bạn có thể trải nghiệm xem bài học, nhưng chúng tôi khuyến nghị bạn đăng ký một tài khoản miễn phí (chỉ mất chưa đầy 30 giây) để hệ thống tự động lưu lại tiến độ bài đang làm dở, điểm số các thử thách và xem thống kê tỉ lệ chính xác theo thời gian.
                    </div>
                </div>

                <!-- Câu 4 -->
                <div class="faq-accordion-item">
                    <button type="button" class="faq-question-btn" aria-expanded="false">
                        <span>Tôi có thể luyện nghe bài thi TOEIC không?</span>
                        <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="faq-answer-panel">
                        Có, kho bài luyện của DICTATIONFLOW được biên soạn sát theo cấu trúc bài nghe TOEIC chuẩn quốc tế (Part 1 - Mô tả tranh và Part 2 - Hỏi đáp), sử dụng giọng đọc người bản xứ chuẩn phòng thu để bạn chuẩn bị tốt nhất cho các kỳ thi tiếng Anh thực tế.
                    </div>
                </div>

                <!-- Câu 5 -->
                <div class="faq-accordion-item">
                    <button type="button" class="faq-question-btn" aria-expanded="false">
                        <span>Tiến độ học tập của tôi có được lưu lại không?</span>
                        <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="faq-answer-panel">
                        Có, hệ thống tự động đồng bộ tiến độ từng câu bạn gõ lên máy chủ đám mây. Nếu bạn đang làm dở bài nghe và tắt trình duyệt, lần sau truy cập lại bạn có thể tiếp tục ngay từ câu đang làm mà không bị mất dữ liệu.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         8. CALL TO ACTION (CTA)
         ========================================================================= -->
    <section class="landing-cta-section reveal-on-scroll" id="cta">
        <div class="container">
            <div class="landing-cta-card">
                <div class="cta-content">
                    <span class="hero-pill-badge" style="background:#222;color:#FFF;border-color:#444;margin-bottom:16px;">BẮT ĐẦU NGAY HÔM NAY</span>
                    <h2 class="cta-title">Sẵn Sàng Nâng Tầm Kỹ Năng Nghe Của Bạn?</h2>
                    <p class="cta-desc">
                        Bắt đầu hành trình chinh phục kỹ năng nghe hiểu tiếng Anh ngay hôm nay.
                    </p>
                    <div class="cta-actions-group">
                        <a href="/dang-ky" class="btn btn-primary btn-lg btn-cta-main">
                            Bắt Đầu Học Ngay ➔
                        </a>
                        <a href="/dang-nhap" class="btn btn-outline btn-lg btn-cta-secondary">
                            Đăng nhập tài khoản
                        </a>
                    </div>
                    <div class="cta-guarantee-note font-mono">
                        ✓ 100% MIỄN PHÍ • KHÔNG CẦN THẺ TÍN DỤNG • LƯU TIẾN ĐỘ TỨC THÌ
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         9. FOOTER
         ========================================================================= -->
    <footer class="landing-footer">
        <div class="container">
            <div class="landing-footer-grid">
                <!-- Cột thương hiệu -->
                <div>
                    <div class="footer-brand-title font-mono">
                        DICTATION<span style="font-weight:400;">FLOW</span>
                    </div>
                    <p class="footer-brand-desc">
                        Nền tảng luyện nghe chép chính tả tiếng Anh trực tuyến.
                    </p>
                    <div style="margin-top:16px;font-size:0.8rem;color:#9CA3AF;" class="font-mono">
                        TỐI GIẢN • SẮC NÉT • GIAO DIỆN TRẮNG PURE WHITE
                    </div>
                </div>

                <!-- Liên kết nhanh -->
                <div>
                    <div class="footer-col-title">Liên Kết Nhanh</div>
                    <ul class="footer-links-list">
                        <li><a href="#what-is-dictation">Giới thiệu</a></li>
                        <li><a href="#features">Tính năng</a></li>
                        <li><a href="#how-it-works">Cách học</a></li>
                        <li><a href="/luyen-nghe">Luyện nghe</a></li>
                    </ul>
                </div>

                <!-- Tính năng học tập -->
                <div>
                    <div class="footer-col-title">Tính Năng Học Tập</div>
                    <ul class="footer-links-list">
                        <li><a href="/luyen-nghe">Luyện nghe Dictation</a></li>
                        <li><a href="/tu-vung">Từ vựng Flashcards</a></li>
                        <li><a href="/thu-thach/sound-quiz">Thử thách Sound Quiz</a></li>
                        <li><a href="/thu-thach/sentence-puzzle">Ghép câu Sentence Puzzle</a></li>
                    </ul>
                </div>

                <!-- Hỗ trợ & Pháp lý -->
                <div>
                    <div class="footer-col-title">Hỗ Trợ & Pháp Lý</div>
                    <ul class="footer-links-list">
                        <li><a href="mailto:support@dictationflow.local" onclick="alert('Liên hệ phản hồi và hỗ trợ học tập: support@dictationflow.local');return false;">Liên hệ hỗ trợ</a></li>
                        <li><a href="#faq">Chính sách bảo mật</a></li>
                        <li><a href="#faq">Điều khoản sử dụng</a></li>
                        <li><a href="#top">Về đầu trang ↑</a></li>
                    </ul>
                </div>
            </div>

            <div class="landing-footer-bottom">
                <div>
                    &copy; <?= date('Y') ?> <strong>DICTATIONFLOW</strong>. Bảo lưu mọi quyền.
                </div>
                <div class="font-mono" style="font-size:0.75rem;">
                    Luyện nghe chép chính tả tiếng Anh chuẩn bản xứ.
                </div>
            </div>
        </div>
    </footer>
</div>

<!-- =========================================================================
     JAVASCRIPT TƯƠNG TÁC: ACCORDION, CUỘN MƯỢT, HIỆU ỨNG KHI CUỘN TRANG
     ========================================================================= -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. FAQ Accordion toggle
    const faqItems = document.querySelectorAll('.faq-accordion-item');
    faqItems.forEach(item => {
        const btn = item.querySelector('.faq-question-btn');
        const panel = item.querySelector('.faq-answer-panel');
        if (!btn || !panel) return;

        btn.addEventListener('click', function () {
            const isExpanded = btn.getAttribute('aria-expanded') === 'true';
            
            // Đóng các câu hỏi khác
            faqItems.forEach(otherItem => {
                if (otherItem !== item) {
                    const otherBtn = otherItem.querySelector('.faq-question-btn');
                    const otherPanel = otherItem.querySelector('.faq-answer-panel');
                    if (otherBtn && otherPanel) {
                        otherBtn.setAttribute('aria-expanded', 'false');
                        otherPanel.classList.remove('show');
                    }
                }
            });

            // Toggle câu hiện tại
            btn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
            if (isExpanded) {
                panel.classList.remove('show');
            } else {
                panel.classList.add('show');
            }
        });
    });

    // 2. Smooth Scroll cho các liên kết anchor (#features, #what-is-dictation, #how-it-works, #benefits, #faq, #top)
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#' || targetId === '') return;
            const targetEl = document.querySelector(targetId);
            if (targetEl) {
                e.preventDefault();
                targetEl.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                history.pushState(null, null, targetId);
            }
        });
    });

    // 3. Scroll Reveal Animation bằng IntersectionObserver
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -40px 0px'
        });

        document.querySelectorAll('.reveal-on-scroll').forEach(el => {
            revealObserver.observe(el);
        });
    } else {
        document.querySelectorAll('.reveal-on-scroll').forEach(el => {
            el.classList.add('is-revealed');
        });
    }
});
</script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
