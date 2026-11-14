<?php
$pageTitle = 'Luyện Nghe Chép Đề Thi 2026';
require __DIR__ . '/layouts/header.php';
?>

<div class="container">
    <!-- HERO SECTION -->
    <section class="hero-section">
        <h1 class="hero-title">Luyện Nghe Chép Chính Tả</h1>
        <p class="hero-subtitle">
            Lắng nghe trực tiếp audio giọng bản xứ chuẩn. Từng từ được chia thành các ô nhập liệu riêng biệt, hỗ trợ phím Space nhảy từ mượt mà, gợi ý từng ô thông minh và canh mốc thời gian phát âm thanh chuẩn xác.
        </p>

        <!-- STATS BAR -->
        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_lessons'] ?></div>
                <div class="stat-label">Bài học 2026</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_sessions'] ?></div>
                <div class="stat-label">Lượt đã luyện tập</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_words'] ?></div>
                <div class="stat-label">Số từ đã chép</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['average_accuracy'] ?>%</div>
                <div class="stat-label">Độ chính xác TB</div>
            </div>
        </div>
    </section>

    <!-- FILTER & SEARCH -->
    <div class="filter-bar">
        <div class="level-filters">
            <a href="index.php" class="level-filter-btn <?= empty($_GET['q']) ? 'active' : '' ?>">
                TẤT CẢ
            </a>
            <a href="index.php" class="level-filter-btn <?= (empty($_GET['q']) || strpos($_GET['q'], 'Test') !== false) ? 'active' : '' ?>">
                2026
            </a>

            <select onchange="window.location.href=this.value;" class="level-filter-btn" style="cursor:pointer;outline:none;font-family:inherit;font-weight:700;padding:6px 12px;">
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
            <input type="search" name="q" placeholder="Tìm theo Part 1, Part 2..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
            <button type="submit" class="btn btn-primary btn-sm">Tìm kiếm</button>
        </form>
    </div>

    <!-- LESSONS GRID -->
    <?php if (empty($lessons)): ?>
        <div class="card" style="text-align:center;padding:60px 20px;margin-bottom:60px;">
            <h3 style="margin-bottom:12px;">Không tìm thấy bài học nào phù hợp</h3>
            <p style="color:var(--text-secondary);margin-bottom:20px;">Thử thay đổi từ khóa tìm kiếm để khám phá các bài luyện Test 1 - 8.</p>
            <a href="index.php" class="btn btn-primary">Xem Tất Cả Bài Học</a>
        </div>
    <?php else: ?>
        <div class="lesson-grid">
            <?php foreach ($lessons as $l): ?>
                <div class="lesson-card">
                    <div>
                        <div class="lesson-card-header">
                            <span class="badge">2026</span>
                        </div>
                        <h2 class="lesson-title"><?= htmlspecialchars($l['title']) ?></h2>
                        <p class="lesson-desc"><?= htmlspecialchars($l['description']) ?></p>
                    </div>

                    <div>
                        <div class="lesson-meta">
                            <span><?= $l['total_words'] ?> TỪ VỰNG</span>
                            <span>AUDIO ĐỀ THI THẬT</span>
                        </div>
                        <div style="margin-top:16px;">
                            <a href="index.php?route=practice&id=<?= $l['id'] ?>" class="btn btn-primary" style="width:100%;">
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
