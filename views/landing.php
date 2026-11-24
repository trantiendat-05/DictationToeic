<?php
$pageTitle = 'DictaFlow - Nền Tảng Luyện Nghe & Chép Chính Tả Tiếng Anh';
require __DIR__ . '/layouts/header.php';
?>

<div class="landing-page-wrapper">
    <!-- 1. HERO BANNER SECTION -->
    <section class="landing-hero-section">
        <div class="container">
            <div class="landing-hero-content">
                <div class="hero-badge-wrap">
                    <span class="hero-pill-badge">⚡ PHƯƠNG PHÁP DICTATION CHUYÊN SÂU</span>
                </div>
                <h1 class="landing-hero-title">
                    Bứt Phá Kỹ Năng Nghe Tiếng Anh Bằng Phương Pháp Nghe Chép Chính Tả
                </h1>
                <p class="landing-hero-desc">
                    Học tiếng Anh chủ động qua phương pháp Dictation từng câu, từng từ. Kết hợp kho bài luyện Series 2026 & 2023 chuẩn phòng thu, thẻ từ vựng Flashcards 3D và 2 thử thách phản xạ âm thanh độc quyền giúp bạn chữa dứt điểm tình trạng "nghe mà không hiểu".
                </p>
                <div class="landing-hero-actions">
                    <a href="/dang-ky" class="btn btn-primary btn-hero-cta">
                        Bắt Đầu Học Ngay (Miễn Phí) ➔
                    </a>
                    <a href="/dang-nhap" class="btn btn-outline btn-hero-secondary">
                        Đăng Nhập Tài Khoản
                    </a>
                </div>

                <!-- LIVE INTERACTIVE MOCKUP TEASER -->
                <div class="landing-mockup-card card">
                    <div class="mockup-header-row">
                        <div class="mockup-indicator">
                            <span class="mockup-dot red"></span>
                            <span class="mockup-dot yellow"></span>
                            <span class="mockup-dot green"></span>
                        </div>
                        <div class="mockup-tag-title font-mono">DICTATION ENGINE • SERIES 2026 PART 1</div>
                        <div class="mockup-accuracy-badge font-mono">100% CHÍNH XÁC</div>
                    </div>
                    
                    <div class="mockup-player-row">
                        <button type="button" class="mockup-play-btn" onclick="if(typeof SoundFX!=='undefined')SoundFX.playCorrect();" title="Phát âm thanh demo">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                            <span>Audio 0:03 / 0:03</span>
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

                <!-- KEY METRICS STRIP -->
                <div class="landing-metrics-grid">
                    <div class="metric-item">
                        <div class="metric-num font-mono">1,000+</div>
                        <div class="metric-label">Câu Luyện Nghe Series 2026 & 2023</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-num font-mono">100%</div>
                        <div class="metric-label">Giọng Bản Xứ Chuẩn Phòng Thu</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-num font-mono">04</div>
                        <div class="metric-label">Module Học Tập & Thử Thách</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-num font-mono">0 VNĐ</div>
                        <div class="metric-label">Hoàn Toàn Miễn Phí Vì Cộng Đồng</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. GIỚI THIỆU PHƯƠNG PHÁP DICTATION -->
    <section class="landing-section section-method" id="phuong-phap">
        <div class="container">
            <div class="section-header-center">
                <span class="section-tag-badge">KHOA HỌC & THỰC CHIẾN</span>
                <h2 class="section-title">Tại Sao Dictation Là Phương Pháp Chữa "Điếc Tiếng Anh" Số 1?</h2>
                <p class="section-subtitle">
                    Khác với việc nghe thụ động (Passive Listening) thường trôi tuột khỏi đầu mà không đọng lại gì, 
                    <strong>Dictation (Nghe chép chính tả)</strong> ép não bộ phải tham gia 100% vào việc giải mã từng âm vị, bóc tách hiện tượng nối âm (linking sounds) và nuốt âm (elision).
                </p>
            </div>

            <!-- 4 BƯỚC HỌC CHUẨN KHOA HỌC -->
            <div class="method-steps-grid">
                <div class="card method-step-card">
                    <div class="step-num-badge font-mono">BƯỚC 01</div>
                    <div class="step-icon">🎧</div>
                    <h3 class="step-title">Lắng Nghe Chủ Động</h3>
                    <p class="step-desc">
                        Lắng nghe câu audio thực tế chuẩn giọng bản xứ mà không có phụ đề để đôi tai tự vận động phân tích ngữ âm nguyên bản.
                    </p>
                </div>

                <div class="card method-step-card">
                    <div class="step-num-badge font-mono">BƯỚC 02</div>
                    <div class="step-icon">⌨️</div>
                    <h3 class="step-title">Gõ Từng Từ Vào Ô</h3>
                    <p class="step-desc">
                        Hệ thống tự động chia các ô vuông nhập liệu tương ứng từng từ trong câu, kích hoạt trí nhớ cơ bắp và khả năng chính tả.
                    </p>
                </div>

                <div class="card method-step-card">
                    <div class="step-num-badge font-mono">BƯỚC 03</div>
                    <div class="step-icon">🔔</div>
                    <h3 class="step-title">Phản Hồi Âm Thanh Tức Thì</h3>
                    <p class="step-desc">
                        Vừa gõ đúng từ nào, ô lập tức đổi màu xanh và phát âm thanh nhận diện 0ms độ trễ (Web Audio), tạo phản xạ hứng thú học tập.
                    </p>
                </div>

                <div class="card method-step-card">
                    <div class="step-num-badge font-mono">BƯỚC 04</div>
                    <div class="step-icon">🎯</div>
                    <h3 class="step-title">Đối Chiếu & Sửa Lỗ Hổng</h3>
                    <p class="step-desc">
                        Kiểm tra câu để xem từ nào nghe sót, đọc bản dịch nghĩa tiếng Việt và rút kinh nghiệm sâu sắc cho bài thi thực chiến.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. GIỚI THIỆU 4 TÍNH NĂNG CHÍNH -->
    <section class="landing-section section-features" id="tinh-nang">
        <div class="container">
            <div class="section-header-center">
                <span class="section-tag-badge">HỆ THỐNG 4 MODULE CHUYÊN SÂU</span>
                <h2 class="section-title">Học Tập & Rèn Luyện Toàn Diện</h2>
                <p class="section-subtitle">
                    Không chỉ dừng lại ở nghe chép chính tả, DictaFlow tích hợp hệ sinh thái bổ trợ từ vựng và thử thách phản xạ giúp bạn phát triển toàn diện.
                </p>
            </div>

            <div class="features-showcase-grid">
                <!-- FEATURE 1: DICTATION -->
                <div class="card feature-showcase-card">
                    <div class="feature-top-row">
                        <span class="feature-badge">01 • CORE ENGINE</span>
                        <span class="feature-icon-badge">🎧</span>
                    </div>
                    <h3 class="feature-title">Luyện Nghe Chép Chính Tả</h3>
                    <div class="feature-subtitle">Kho bài luyện nghe bản xứ cắt câu chuẩn xác 100%</div>
                    <p class="feature-desc">
                        Bộ bài luyện nghe Series 2026 và 2023 đầy đủ Part 1 (Mô tả tranh) và Part 2 (Hỏi - Đáp). Toàn bộ audio được cắt tỉ mỉ từng câu không dính chữ cái A/B/C/D hay chỉ dẫn thừa.
                    </p>
                    <ul class="feature-bullet-list">
                        <li>✓ Chia ô nhập liệu thích ứng mọi kích cỡ màn hình</li>
                        <li>✓ Điều chỉnh tốc độ nghe linh hoạt 0.75x - 1.25x</li>
                        <li>✓ Tính năng gợi ý lũy tiến (Progressive Hint) khi gặp từ khó</li>
                        <li>✓ Tự động lưu tiến độ học tập trên máy chủ Cloud</li>
                    </ul>
                    <div class="feature-action-link">
                        <a href="/dang-nhap?redirect=/luyen-nghe" class="btn btn-outline btn-sm">Khám Phá Bài Nghe ➔</a>
                    </div>
                </div>

                <!-- FEATURE 2: FLASHCARDS -->
                <div class="card feature-showcase-card">
                    <div class="feature-top-row">
                        <span class="feature-badge">02 • VOCABULARY</span>
                        <span class="feature-icon-badge">🎴</span>
                    </div>
                    <h3 class="feature-title">Từ Vựng Flashcards 3D</h3>
                    <div class="feature-subtitle">Ghi nhớ từ vựng trọng tâm theo 6 chủ đề thông dụng</div>
                    <p class="feature-desc">
                        Học từ vựng công sở, kinh doanh, mua sắm, du lịch và nhà hàng. Tương tác lật thẻ 3 chiều sinh động, nghe phát âm chuẩn bản xứ, xem phiên âm IPA và câu ví dụ thực tế.
                    </p>
                    <ul class="feature-bullet-list">
                        <li>✓ 3 Chế độ học: Thẻ Flashcard, Danh sách tra cứu, Trắc nghiệm</li>
                        <li>✓ Phát âm âm thanh bản xứ chuẩn xác kèm phím tắt lật thẻ</li>
                        <li>✓ Nút "Đã thuộc" & "Cần ôn lại" lưu vết học tập cá nhân</li>
                        <li>✓ Phân loại theo cấp độ CEFR: A2, B1, B2 chuẩn quốc tế</li>
                    </ul>
                    <div class="feature-action-link">
                        <a href="/tu-vung" class="btn btn-outline btn-sm">Học Từ Vựng Ngay ➔</a>
                    </div>
                </div>

                <!-- FEATURE 3: SOUND QUIZ -->
                <div class="card feature-showcase-card">
                    <div class="feature-top-row">
                        <span class="feature-badge">03 • CHALLENGE 1</span>
                        <span class="feature-icon-badge">⚡</span>
                    </div>
                    <h3 class="feature-title">Sound Quiz (Đoán Âm Thanh)</h3>
                    <div class="feature-subtitle">Rèn luyện phản xạ tai nghe nhanh dưới áp lực thời gian</div>
                    <p class="feature-desc">
                        Nghe đoạn audio bản xứ và bấm chọn 1 trong 4 đáp án đúng trước khi đồng hồ đếm ngược về 0. Không hiển thị chữ trước khi nghe, giúp đôi tai bắt trọn keyword nhạy bén.
                    </p>
                    <ul class="feature-bullet-list">
                        <li>✓ 3 cấp độ thử thách: Dễ (Easy), Trung bình (Medium), Khó (Hard)</li>
                        <li>✓ Hệ thống tính điểm dựa trên độ chính xác và tốc độ phản xạ</li>
                        <li>✓ Xem lại chi tiết từng câu làm đúng / làm sai sau khi kết thúc</li>
                        <li>✓ Lưu lịch sử điểm số và tỉ lệ chính xác vào cơ sở dữ liệu</li>
                    </ul>
                    <div class="feature-action-link">
                        <a href="/thu-thach/sound-quiz" class="btn btn-outline btn-sm">Chơi Sound Quiz ➔</a>
                    </div>
                </div>

                <!-- FEATURE 4: SENTENCE PUZZLE -->
                <div class="card feature-showcase-card">
                    <div class="feature-top-row">
                        <span class="feature-badge">04 • CHALLENGE 2</span>
                        <span class="feature-icon-badge">🧩</span>
                    </div>
                    <h3 class="feature-title">Sentence Puzzle (Sắp Xếp Câu)</h3>
                    <div class="feature-subtitle">Làm chủ trật tự từ và ngữ pháp câu tiếng Anh tự nhiên</div>
                    <p class="feature-desc">
                        Kéo thả hoặc nhấn chọn các mảnh ghép từ vựng bị xáo trộn để sắp xếp thành câu chuẩn ngữ pháp. Tự động phát lại audio câu mẫu khi ghép đúng để củng cố ngữ điệu.
                    </p>
                    <ul class="feature-bullet-list">
                        <li>✓ Tương tác kéo thả chuột hoặc chạm ngón tay mượt mà trên mobile</li>
                        <li>✓ Trợ giúp gợi ý từ đặt đúng vị trí khi gặp câu dài phức tạp</li>
                        <li>✓ Hiển thị bản dịch ngữ nghĩa tiếng Việt sau khi hoàn thành</li>
                        <li>✓ Rèn luyện khả năng tư duy cấu trúc câu không cần học vẹt</li>
                    </ul>
                    <div class="feature-action-link">
                        <a href="/thu-thach/sentence-puzzle" class="btn btn-outline btn-sm">Ghép Câu Ngay ➔</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. LỢI ÍCH HỌC TẬP -->
    <section class="landing-section section-benefits" id="loi-ich">
        <div class="container">
            <div class="section-header-center">
                <span class="section-tag-badge">GIÁ TRỊ VƯỢT TRỘI</span>
                <h2 class="section-title">Tại Sao Nên Chọn DictaFlow Để Luyện Nghe?</h2>
                <p class="section-subtitle">
                    Được thiết kế tối ưu cho người học tiếng Anh cần cải thiện kỹ năng nghe thực chiến trong thời gian ngắn nhất.
                </p>
            </div>

            <div class="benefits-grid">
                <div class="card benefit-item-card">
                    <div class="benefit-icon-box">🎯</div>
                    <h3 class="benefit-item-title">Chữa Dứt Điểm "Nghe Bập Bõm"</h3>
                    <p class="benefit-item-desc">
                        Phương pháp nghe chép từng từ buộc bạn phải nghe rõ từng tiểu tiết: mạo từ, đuôi -s/-ed, âm nối và ngữ điệu, loại bỏ thói quen đoán mò khi làm đề thi.
                    </p>
                </div>

                <div class="card benefit-item-card">
                    <div class="benefit-icon-box">🧠</div>
                    <h3 class="benefit-item-title">In Sâu Từ Vựng Vào Trí Nhớ</h3>
                    <p class="benefit-item-desc">
                        Việc vừa nghe âm thanh vừa gõ chính tả giúp bạn nhớ chuẩn mặt chữ và cách phát âm của từ vựng, tránh tình trạng "biết từ khi đọc nhưng không nhận ra khi nghe".
                    </p>
                </div>

                <div class="card benefit-item-card">
                    <div class="benefit-icon-box">⚡</div>
                    <h3 class="benefit-item-title">Pure White UI — 0% Xao Nhãng</h3>
                    <p class="benefit-item-desc">
                        Thiết kế đen trắng tối giản, góc cạnh vuông vắn sắc nét, tốc độ tải trang dưới 0.3s, tuyệt đối không có quảng cáo rác làm gián đoạn sự tập trung của bạn.
                    </p>
                </div>

                <div class="card benefit-item-card">
                    <div class="benefit-icon-box">📊</div>
                    <h3 class="benefit-item-title">Thống Kê Tiến Bộ Minh Bạch</h3>
                    <p class="benefit-item-desc">
                        Bảng thống kê đo lường chi tiết số từ đã gõ, thời gian học tập và tỉ lệ chính xác trung bình, giúp bạn thấy rõ sự tiến bộ rõ rệt qua từng ngày luyện tập.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. CALL TO ACTION BANNER -->
    <section class="landing-cta-banner">
        <div class="container">
            <div class="cta-inner-box">
                <div class="cta-tag font-mono">BẮT ĐẦU NGAY HÔM NAY</div>
                <h2 class="cta-title">Sẵn Sàng Nâng Tầm Kỹ Năng Nghe Của Bạn?</h2>
                <p class="cta-desc">
                    Tạo tài khoản chỉ mất chưa đầy 30 giây để lưu lại toàn bộ tiến độ học tập, mở khóa trọn bộ đề thi và hệ thống Flashcards thông minh.
                </p>
                <div class="cta-buttons-row">
                    <a href="/dang-ky" class="btn btn-primary btn-lg cta-btn-main">
                        Tạo Tài Khoản Miễn Phí ➔
                    </a>
                    <a href="/dang-nhap" class="btn btn-outline btn-lg cta-btn-sub">
                        Đăng Nhập Tài Khoản
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>

<?php require __DIR__ . '/layouts/footer.php'; ?>
