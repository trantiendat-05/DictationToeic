<?php
require_once __DIR__ . '/../../services/AuthService.php';
$currentUser = AuthService::user();
$currentRoute = $_GET['route'] ?? 'home';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>DictaFlow - Luyện Nghe Chép Chính Tả Tiếng Anh</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="alternate icon" type="image/x-icon" href="favicon.ico">
    <link rel="apple-touch-icon" href="apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?= file_exists(__DIR__ . '/../../public/css/style.css') ? filemtime(__DIR__ . '/../../public/css/style.css') : time() ?>">
    <!-- Critical Defensive Navigation Styles -->
    <style>
        .btn-mobile-menu-toggle { display: none !important; }
        .mobile-nav-backdrop, .mobile-nav-drawer { display: none !important; }
        @media (max-width: 768px) {
            .desktop-nav { display: none !important; }
            .btn-mobile-menu-toggle { display: flex !important; }
            .mobile-nav-backdrop { display: block !important; }
            .mobile-nav-drawer { display: flex !important; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="nav-wrapper">
                <div class="logo-area">
                    <a href="index.php" class="logo-brand">DICTATION<span style="font-weight:400;">FLOW</span></a>
                </div>

                <!-- Desktop Navigation Links -->
                <ul class="nav-links desktop-nav">
                    <li><a href="index.php" class="nav-link <?= ($currentRoute === 'home') ? 'active' : '' ?>">Luyện Chép</a></li>
                    <li><a href="index.php?route=stats" class="nav-link <?= ($currentRoute === 'stats') ? 'active' : '' ?>">Tiến Độ & Thống Kê</a></li>
                </ul>

                <!-- Desktop Auth Section -->
                <div class="nav-auth desktop-nav">
                    <?php if ($currentUser): ?>
                        <div class="user-menu-wrapper">
                            <a href="index.php?route=profile" class="user-pill-btn <?= ($currentRoute === 'profile') ? 'active' : '' ?>" title="Hồ sơ cá nhân">
                                <span class="user-avatar-badge"><?= strtoupper(mb_substr($currentUser['username'] ?? $currentUser['name'] ?? 'U', 0, 1, 'UTF-8')) ?></span>
                                <span class="user-name-text">@<?= htmlspecialchars($currentUser['username'] ?? $currentUser['name']) ?></span>
                            </a>
                            <a href="index.php?route=logout" class="btn btn-outline btn-sm btn-nav-logout" title="Đăng xuất">
                                Đăng Xuất
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="auth-buttons-group">
                            <a href="index.php?route=login" class="btn btn-outline btn-sm <?= ($currentRoute === 'login') ? 'active' : '' ?>">Đăng Nhập</a>
                            <a href="index.php?route=register" class="btn btn-primary btn-sm <?= ($currentRoute === 'register') ? 'active' : '' ?>">Đăng Ký</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Mobile Hamburger Toggle Button -->
                <button type="button" class="btn-mobile-menu-toggle" id="btnMobileMenuToggle" aria-label="Mở Menu Điều Hướng">
                    <svg class="icon-hamburger" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                    <svg class="icon-close" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer Navigation -->
        <div class="mobile-nav-backdrop" id="mobileNavBackdrop"></div>
        <div class="mobile-nav-drawer" id="mobileNavDrawer">
            <div class="mobile-drawer-header">
                <span class="mobile-drawer-title">MENU ĐIỀU HƯỚNG</span>
                <button type="button" class="btn-drawer-close" id="btnDrawerClose" aria-label="Đóng Menu">✕</button>
            </div>

            <?php if ($currentUser): ?>
                <div class="mobile-user-card">
                    <div class="mobile-user-avatar">
                        <?= strtoupper(mb_substr($currentUser['username'] ?? $currentUser['name'] ?? 'U', 0, 1, 'UTF-8')) ?>
                    </div>
                    <div class="mobile-user-info">
                        <div class="mobile-user-name">@<?= htmlspecialchars($currentUser['username'] ?? $currentUser['name']) ?></div>
                        <div class="mobile-user-email">Tài khoản thành viên</div>
                    </div>
                </div>
            <?php endif; ?>

            <ul class="mobile-nav-list">
                <li>
                    <a href="index.php" class="mobile-nav-item <?= ($currentRoute === 'home') ? 'active' : '' ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                        <span>Luyện Chép</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?route=stats" class="mobile-nav-item <?= ($currentRoute === 'stats') ? 'active' : '' ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10"></path><path d="M12 20V4"></path><path d="M6 20v-6"></path></svg>
                        <span>Tiến Độ & Thống Kê</span>
                    </a>
                </li>
                <?php if ($currentUser): ?>
                    <li>
                        <a href="index.php?route=profile" class="mobile-nav-item <?= ($currentRoute === 'profile') ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span>Hồ Sơ Của Tôi</span>
                        </a>
                    </li>
                    <li class="mobile-nav-divider"></li>
                    <li>
                        <a href="index.php?route=logout" class="mobile-nav-item mobile-logout-item">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            <span>Đăng Xuất</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="mobile-nav-divider"></li>
                    <li>
                        <a href="index.php?route=login" class="mobile-nav-item <?= ($currentRoute === 'login') ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                            <span>Đăng Nhập</span>
                        </a>
                    </li>
                    <li>
                        <a href="index.php?route=register" class="mobile-nav-item mobile-nav-item-highlight <?= ($currentRoute === 'register') ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                            <span>Đăng Ký Tài Khoản</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </header>

    <script>
    // Xử lý bật tắt Mobile Menu Drawer
    document.addEventListener('DOMContentLoaded', () => {
        const toggleBtn = document.getElementById('btnMobileMenuToggle');
        const drawer = document.getElementById('mobileNavDrawer');
        const backdrop = document.getElementById('mobileNavBackdrop');
        const closeBtn = document.getElementById('btnDrawerClose');

        if (!toggleBtn || !drawer || !backdrop) return;

        const openMenu = () => {
            drawer.classList.add('open');
            backdrop.classList.add('open');
            document.body.style.overflow = 'hidden';
        };

        const closeMenu = () => {
            drawer.classList.remove('open');
            backdrop.classList.remove('open');
            document.body.style.overflow = '';
        };

        toggleBtn.addEventListener('click', openMenu);
        if (closeBtn) closeBtn.addEventListener('click', closeMenu);
        backdrop.addEventListener('click', closeMenu);
    });
    </script>
    <main class="main-content">
