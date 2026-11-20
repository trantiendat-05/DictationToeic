<?php
$pageTitle = 'Luyện Nghe Chép Đề Thi 2026';
require __DIR__ . '/layouts/header.php';
?>

<div class="container">
    <!-- HERO SECTION -->
    <section class="hero-section">
        <h1 class="hero-title">Luyện Nghe Chép Chính Tả</h1>
        <p class="hero-subtitle">
            Lắng nghe trực tiếp audio giọng bản xứ chuẩn. Từng từ được chia thành các ô nhập liệu riêng biệt, hỗ trợ phím Space nhảy từ mượt mà, gợi ý từng ô thông minh và tự động lưu tiến độ.
        </p>

        <!-- STATS BAR -->
        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_lessons'] ?></div>
                <div class="stat-label">Tổng bài học</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_sessions'] ?></div>
                <div class="stat-label">Lượt bạn đã làm</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_words'] ?></div>
                <div class="stat-label">Số từ bạn đã chép</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['average_accuracy'] ?>%</div>
                <div class="stat-label">Độ chính xác của bạn</div>
            </div>
        </div>
    </section>

    <?php if (!$currentUser): ?>
        <div class="alert alert-warning" style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:24px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:10px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><strong>Lưu ý:</strong> Bạn cần đăng nhập tài khoản để vào làm bài và lưu tiến độ học tập.</span>
            </div>
            <div style="display:flex;gap:8px;">
                <a href="index.php?route=login" class="btn btn-primary btn-sm">Đăng Nhập</a>
                <a href="index.php?route=register" class="btn btn-outline btn-sm">Đăng Ký (2 bước)</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- FILTER & SEARCH -->
    <div class="filter-bar">
        <div class="level-filters">
            <a href="index.php" class="level-filter-btn <?= empty($_GET['q']) ? 'active' : '' ?>">
                TẤT CẢ
            </a>
            <a href="index.php?q=Test" class="level-filter-btn <?= (isset($_GET['q']) && $_GET['q'] === 'Test') ? 'active' : '' ?>">
                2026
            </a>

            <select onchange="window.location.href=this.value;" class="level-filter-select" title="Chọn đề thi">
                <option value="index.php" <?= empty($_GET['q']) ? 'selected' : '' ?>>-- Lọc theo Test (1 - 8) --</option>
                <?php for($i = 1; $i <= 8; $i++): 
                    $tVal = "Test $i";
                    $isSelected = (isset($_GET['q']) && $_GET['q'] === $tVal);
                ?>
                    <option value="index.php?q=<?= urlencode($tVal) ?>" <?= $isSelected ? 'selected' : '' ?>>
                        Test <?= $i ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <form action="index.php" method="GET" class="search-box">
            <input type="search" name="q" placeholder="Tìm theo Part 1, Part 2..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" class="search-input">
            <button type="submit" class="btn btn-primary btn-sm btn-search">Tìm kiếm</button>
        </form>
    </div>

    <!-- LESSONS GRID -->
    <?php if (empty($lessons)): ?>
        <div class="card empty-state-card">
            <div class="empty-state-icon">🔍</div>
            <h3 class="empty-state-title">Không tìm thấy bài học nào phù hợp</h3>
            <p class="empty-state-desc">Thử thay đổi từ khóa tìm kiếm để khám phá các bài luyện Test 1 - 8.</p>
            <a href="index.php" class="btn btn-primary">Xem Tất Cả Bài Học</a>
        </div>
    <?php else: ?>
        <div class="lesson-grid">
            <?php foreach ($lessons as $l): ?>
                <div class="lesson-card">
                    <div>
                        <div class="lesson-card-header">
                            <span class="badge">2026</span>
                            <span class="badge badge-subtle"><?= $l['total_words'] ?> TỪ</span>
                        </div>
                        <h2 class="lesson-title"><?= htmlspecialchars($l['title']) ?></h2>
                        <p class="lesson-desc"><?= htmlspecialchars($l['description']) ?></p>
                    </div>

                    <div>
                        <div class="lesson-meta">
                            <span>AUDIO ĐỀ THI THẬT</span>
                            <span>GIỌNG BẢN XỨ</span>
                        </div>
                        <div style="margin-top:16px;">
                            <a href="index.php?route=practice&id=<?= $l['id'] ?>" class="btn btn-primary btn-start-lesson">
                                Bắt Đầu Luyện Chép ➔
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layouts/footer.php'; ?>
