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

    <!-- FILTER & SEARCH (GIỮ NGUYÊN ĐỊNH DẠNG LÚC TRƯỚC - CHỈ BỎ TẤT CẢ) -->
    <div class="filter-bar">
        <div class="level-filters">
            <a href="/luyen-nghe?q=2026" class="level-filter-btn <?= ($selectedYear === '2026' && empty($activeTest)) ? 'active' : '' ?>">
                2026
            </a>
            <a href="/luyen-nghe?q=2023" class="level-filter-btn <?= ($selectedYear === '2023' && empty($activeTest)) ? 'active' : '' ?>">
                2023
            </a>

            <select onchange="window.location.href=this.value;" class="level-filter-select" title="Chọn bài Test">
                <option value="/luyen-nghe?q=<?= $selectedYear ?>">-- Lọc theo Test (1 - <?= $maxTest ?>) --</option>
                <?php for($i = 1; $i <= $maxTest; $i++): 
                    $tVal = "Test $i";
                    $isSelected = ($activeTest === $tVal);
                ?>
                    <option value="/luyen-nghe?q=<?= $selectedYear ?>&test=<?= urlencode($tVal) ?>" <?= $isSelected ? 'selected' : '' ?>>
                        Test <?= $i ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <form action="/luyen-nghe" method="GET" class="search-box">
            <input type="hidden" name="year" value="<?= htmlspecialchars($selectedYear) ?>">
            <input type="search" name="search" placeholder="Tìm theo Part 1, Part 2, Test..." value="<?= htmlspecialchars($searchTerm ?? '') ?>" class="search-input">
            <button type="submit" class="btn btn-primary btn-sm btn-search">Tìm kiếm</button>
        </form>
    </div>

    <!-- LESSONS GRID -->
    <?php if (empty($lessons)): ?>
        <div class="card empty-state-card">
            <div class="empty-state-icon">🔍</div>
            <h3 class="empty-state-title">Không tìm thấy bài học nào phù hợp</h3>
            <p class="empty-state-desc">Thử thay đổi từ khóa tìm kiếm để khám phá các bài luyện Test 1 - <?= $maxTest ?>.</p>
            <a href="/luyen-nghe?q=<?= $selectedYear ?>" class="btn btn-primary">Xem Toàn Bộ Đề <?= $selectedYear ?></a>
        </div>
    <?php else: ?>
        <div class="lesson-grid">
            <?php foreach ($lessons as $l): ?>
                <div class="lesson-card">
                    <div>
                        <div class="lesson-card-header">
                            <span class="badge"><?= htmlspecialchars($l['category_name'] ?? $selectedYear) ?></span>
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
                            <a href="/luyen-chep/<?= htmlspecialchars($l['slug'] ?: $l['id']) ?>" class="btn btn-primary btn-start-lesson">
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
