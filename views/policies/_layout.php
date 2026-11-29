<?php
/**
 * Shared Wrapper Layout for Policy & Legal Pages
 * Expects: $policy, $policyKey, $policyHeading, $policySubtitle, $policyToc (array of ['id','label']), $policyBodyHtml
 */
require __DIR__ . '/../layouts/header.php';
$urls = $policy['urls'];
?>

<div class="policy-page-wrap">
    <div class="container">
        <div class="policy-hero-card">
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
        </div>

        <div class="policy-layout-grid">
            <?php if (!empty($policyToc)): ?>
                <aside class="policy-toc-col" aria-label="Mục lục nội dung">
                    <div class="policy-toc-card">
                        <div class="policy-toc-title">Mục Lục</div>
                        <ul class="policy-toc-list">
                            <?php foreach ($policyToc as $item): ?>
                                <li>
                                    <a href="#<?= htmlspecialchars($item['id']) ?>" class="policy-toc-link">
                                        <?= htmlspecialchars($item['label']) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </aside>
            <?php endif; ?>

            <article class="policy-content-card <?= empty($policyToc) ? 'is-full-width' : '' ?>">
                <?= $policyBodyHtml ?>
            </article>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
