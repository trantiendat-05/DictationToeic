<?php
/**
 * Shared Single-Card Layout for Policy & Legal Pages
 * Gộp toàn bộ tiêu đề, mục lục rút gọn và nội dung chính sách vào chung một khung thống nhất.
 */
require __DIR__ . '/../layouts/header.php';
$urls = $policy['urls'];
?>

<div class="policy-page-wrap">
    <div class="container">
        <article class="policy-single-card">
            <header class="policy-single-header">
                <div class="policy-meta-row">
                    <span class="policy-badge">VĂN BẢN CHÍNH SÁCH</span>
                    <span class="policy-updated-pill">Cập nhật: <?= htmlspecialchars($policy['updated_date_display']) ?> • Phiên bản <?= htmlspecialchars($policy['policy_version']) ?></span>
                </div>
                <h1 class="policy-page-title"><?= htmlspecialchars($policyHeading) ?></h1>
                <p class="policy-page-subtitle"><?= htmlspecialchars($policySubtitle) ?></p>

                <nav class="policy-switcher" aria-label="Điều hướng các trang chính sách">
                    <a href="<?= htmlspecialchars($urls['terms']) ?>" class="policy-switch-link <?= $policyKey === 'terms' ? 'is-active' : '' ?>">Điều khoản sử dụng</a>
                    <a href="<?= htmlspecialchars($urls['privacy']) ?>" class="policy-switch-link <?= $policyKey === 'privacy' ? 'is-active' : '' ?>">Chính sách quyền riêng tư</a>
                    <a href="<?= htmlspecialchars($urls['rewards']) ?>" class="policy-switch-link <?= $policyKey === 'rewards' ? 'is-active' : '' ?>">Chính sách điểm thưởng</a>
                    <a href="<?= htmlspecialchars($urls['contact']) ?>" class="policy-switch-link <?= $policyKey === 'contact' ? 'is-active' : '' ?>">Liên hệ</a>
                </nav>
            </header>

            <?php if (!empty($policyToc)): ?>
                <nav class="policy-inline-toc" aria-label="Mục lục nội dung">
                    <span class="policy-inline-toc-label">Mục lục:</span>
                    <div class="policy-inline-toc-links">
                        <?php foreach ($policyToc as $item): ?>
                            <a href="#<?= htmlspecialchars($item['id']) ?>" class="policy-inline-toc-link">
                                <?= htmlspecialchars($item['label']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </nav>
            <?php endif; ?>

            <div class="policy-single-body">
                <?= $policyBodyHtml ?>
            </div>
        </article>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
