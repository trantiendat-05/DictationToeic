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

    <!-- CATEGORY TABS (BỎ DANH MỤC "TẤT CẢ") -->
    <div class="category-tabs-wrapper">
        <?php foreach ($categories as $cat): 
            $isCatActive = ($activeCategory && (int)$activeCategory['id'] === (int)$cat['id']);
        ?>
            <a href="/danh-muc/<?= htmlspecialchars($cat['slug']) ?>" 
               class="category-tab-link <?= $isCatActive ? 'active' : '' ?>">
                <span>BỘ ĐỀ <?= htmlspecialchars($cat['name']) ?></span>
                <span class="cat-tab-badge"><?= $cat['name'] === '2026' ? 'MỚI NHẤT' : 'PHỔ BIẾN' ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- FILTER & SEARCH THEO NĂM -->
    <div class="filter-bar">
        <div class="level-filters">
            <a href="/danh-muc/<?= htmlspecialchars($activeCategory['slug']) ?>" 
               class="level-filter-btn <?= empty($partFilter) && empty($testFilter) ? 'active' : '' ?>">
                TẤT CẢ PART
            </a>
            <a href="/danh-muc/<?= htmlspecialchars($activeCategory['slug']) ?>?part=1" 
               class="level-filter-btn <?= ($partFilter === '1') ? 'active' : '' ?>">
                PART 1: MÔ TẢ TRANH
            </a>
            <a href="/danh-muc/<?= htmlspecialchars($activeCategory['slug']) ?>?part=2" 
               class="level-filter-btn <?= ($partFilter === '2') ? 'active' : '' ?>">
                PART 2: HỎI & ĐÁP
            </a>

            <?php 
                $maxTest = ($categoryId == 2 ? 10 : 8);
            ?>
            <select onchange="window.location.href=this.value;" class="level-filter-select" title="Chọn bài Test">
                <option value="/danh-muc/<?= htmlspecialchars($activeCategory['slug']) ?><?= !empty($partFilter) ? '?part='.$partFilter : '' ?>">
                    -- Chọn Test (1 - <?= $maxTest ?>) --
                </option>
                <?php for($i = 1; $i <= $maxTest; $i++): 
                    $tStr = "Test " . ($categoryId == 2 ? sprintf('%02d', $i) : $i);
                    $optUrl = "/danh-muc/" . htmlspecialchars($activeCategory['slug']) . "?test=" . urlencode($tStr) . (!empty($partFilter) ? '&part='.$partFilter : '');
                    $isSelected = (isset($_GET['test']) && $_GET['test'] === $tStr);
                ?>
                    <option value="<?= $optUrl ?>" <?= $isSelected ? 'selected' : '' ?>>
                        Test <?= $i ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <form action="/danh-muc/<?= htmlspecialchars($activeCategory['slug']) ?>" method="GET" class="search-box">
            <?php if (!empty($partFilter)): ?>
                <input type="hidden" name="part" value="<?= htmlspecialchars($partFilter) ?>">
            <?php endif; ?>
            <input type="search" name="q" placeholder="Tìm trong đề <?= htmlspecialchars($activeCategory['name']) ?>..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" class="search-input">
            <button type="submit" class="btn btn-primary btn-sm btn-search">Tìm kiếm</button>
        </form>
    </div>

    <!-- LESSONS GRID -->
    <?php if (empty($lessons)): ?>
        <div class="card empty-state-card">
            <div class="empty-state-icon">🔍</div>
            <h3 class="empty-state-title">Không tìm thấy bài học nào phù hợp</h3>
            <p class="empty-state-desc">Thử thay đổi bộ lọc Part hoặc từ khóa tìm kiếm trong danh mục <?= htmlspecialchars($activeCategory['name']) ?>.</p>
            <a href="/danh-muc/<?= htmlspecialchars($activeCategory['slug']) ?>" class="btn btn-primary">Xem Toàn Bộ Đề <?= htmlspecialchars($activeCategory['name']) ?></a>
        </div>
    <?php else: ?>
        <div class="lesson-grid">
            <?php foreach ($lessons as $l): 
                $isPart1 = (stripos($l['title'], 'Part 1') !== false || stripos($l['slug'], 'part-1') !== false);
            ?>
                <div class="lesson-card">
                    <div>
                        <div class="lesson-card-header">
                            <span class="badge"><?= htmlspecialchars($l['category_name'] ?? '2026') ?></span>
                            <span class="badge badge-subtle"><?= $isPart1 ? 'PART 1' : 'PART 2' ?></span>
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
