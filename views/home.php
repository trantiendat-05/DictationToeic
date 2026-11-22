<?php
$pageTitle = 'Luyện Nghe Chép Chính Tả Tiếng Anh';
require __DIR__ . '/layouts/header.php';
?>

<div class="container">
    <!-- HERO SECTION -->
    <section class="hero-section">
        <h1 class="hero-title">Luyện Nghe Chép Chính Tả</h1>
        <p class="hero-subtitle">
            Lắng nghe trực tiếp audio giọng bản xứ chuẩn. Từng từ được chia thành các ô nhập liệu riêng biệt, hỗ trợ phím Space nhảy từ mượt mà, gợi ý từng ô thông minh và tự động lưu tiến độ.
        </p>
    </section>

    <!-- FILTER & SEARCH -->
    <div class="filter-bar">
        <div class="level-filters">
            <a href="index.php" class="level-filter-btn <?= empty($_GET['q']) ? 'active' : '' ?>">
                TẤT CẢ
            </a>
            <a href="index.php?q=2026" class="level-filter-btn <?= (isset($_GET['q']) && $_GET['q'] === '2026') ? 'active' : '' ?>">
                2026
            </a>
            <a href="index.php?q=2023" class="level-filter-btn <?= (isset($_GET['q']) && $_GET['q'] === '2023') ? 'active' : '' ?>">
                2023
            </a>

            <select onchange="window.location.href=this.value;" class="level-filter-select" title="Chọn bài Test">
                <option value="index.php" <?= empty($_GET['q']) ? 'selected' : '' ?>>-- Lọc theo Test (1 - 10) --</option>
                <?php for($i = 1; $i <= 10; $i++): 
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
            <input type="search" name="q" placeholder="Tìm theo Part 1, Part 2, Test..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" class="search-input">
            <button type="submit" class="btn btn-primary btn-sm btn-search">Tìm kiếm</button>
        </form>
    </div>

    <!-- LESSONS GRID -->
    <?php if (empty($lessons)): ?>
        <div class="card empty-state-card">
            <div class="empty-state-icon">🔍</div>
            <h3 class="empty-state-title">Không tìm thấy bài học nào phù hợp</h3>
            <p class="empty-state-desc">Thử thay đổi từ khóa tìm kiếm để khám phá các bài luyện Test 1 - 10.</p>
            <a href="index.php" class="btn btn-primary">Xem Tất Cả Bài Học</a>
        </div>
    <?php else: ?>
        <div class="lesson-grid">
            <?php foreach ($lessons as $l): ?>
                <div class="lesson-card">
                    <div>
                        <div class="lesson-card-header">
                            <span class="badge"><?= htmlspecialchars($l['category_name'] ?? 'PRACTICE') ?></span>
                            <span class="badge badge-subtle"><?= $l['total_words'] ?> TỪ</span>
                        </div>
                        <h2 class="lesson-title"><?= htmlspecialchars($l['title']) ?></h2>
                        <p class="lesson-desc"><?= htmlspecialchars($l['description']) ?></p>
                    </div>

                    <div>
                        <div class="lesson-meta">
                            <span>GIỌNG BẢN XỨ CHUẨN</span>
                            <span>AUDIO PHÒNG THU</span>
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
