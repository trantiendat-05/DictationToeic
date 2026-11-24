<?php
require_once __DIR__ . '/../../services/AuthService.php';
$currentUser = AuthService::user();

// Xác định chính xác Route và URL Path hiện tại để gạch dưới đi theo đúng chức năng
$currentRoute = $_GET['route'] ?? '';
$reqUriPath = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

if (empty($currentRoute)) {
    if ($reqUriPath === '' || $reqUriPath === 'home' || $reqUriPath === 'landing') {
        $currentRoute = $currentUser ? 'listening' : 'landing';
    } elseif (str_starts_with($reqUriPath, 'luyen-nghe') || str_starts_with($reqUriPath, 'practice') || str_starts_with($reqUriPath, 'luyen-chep')) {
        $currentRoute = 'listening';
    } elseif (str_starts_with($reqUriPath, 'tu-vung') || str_starts_with($reqUriPath, 'vocabulary')) {
        $currentRoute = 'vocabulary';
    } elseif (str_starts_with($reqUriPath, 'thu-thach') || str_starts_with($reqUriPath, 'challenges') || str_starts_with($reqUriPath, 'giai-tri') || str_starts_with($reqUriPath, 'sound-quiz') || str_starts_with($reqUriPath, 'sentence-puzzle')) {
        $currentRoute = 'challenges';
    } elseif (str_starts_with($reqUriPath, 'thong-ke') || str_starts_with($reqUriPath, 'stats')) {
        $currentRoute = 'stats';
    } elseif (str_starts_with($reqUriPath, 'tai-khoan') || str_starts_with($reqUriPath, 'profile')) {
        $currentRoute = 'profile';
    } else {
        $currentRoute = 'listening';
    }
}

// Helper flags đảm bảo gạch dưới chuẩn xác 100%
$isLanding      = (!$currentUser && ($currentRoute === 'landing' || $reqUriPath === '' || $reqUriPath === 'home' || $reqUriPath === 'landing'));
$isNavListening = in_array($currentRoute, ['listening', 'home', 'practice']) || str_starts_with($reqUriPath, 'luyen-nghe') || str_starts_with($reqUriPath, 'practice') || str_starts_with($reqUriPath, 'luyen-chep');
$isNavVocab     = in_array($currentRoute, ['vocabulary', 'tu-vung']) || str_starts_with($reqUriPath, 'tu-vung') || str_starts_with($reqUriPath, 'vocabulary');
$isNavChallenge = in_array($currentRoute, ['challenges', 'thu-thach', 'entertainment', 'giai-tri', 'sound-quiz', 'sentence-puzzle']) || str_starts_with($reqUriPath, 'thu-thach') || str_starts_with($reqUriPath, 'giai-tri') || str_starts_with($reqUriPath, 'sound-quiz') || str_starts_with($reqUriPath, 'sentence-puzzle');
$isNavStats     = in_array($currentRoute, ['stats', 'thong-ke']) || str_starts_with($reqUriPath, 'thong-ke') || str_starts_with($reqUriPath, 'stats');
$isNavProfile   = in_array($currentRoute, ['profile', 'tai-khoan']) || str_starts_with($reqUriPath, 'tai-khoan') || str_starts_with($reqUriPath, 'profile');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <base href="/">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>DictaFlow - Luyện Nghe Chép Chính Tả Tiếng Anh</title>
    <meta name="description" content="<?= isset($pageDescription) ? htmlspecialchars($pageDescription) : 'Nền tảng luyện nghe và chép chính tả tiếng Anh tối giản, chuẩn giọng bản xứ Part 1 & Part 2. Chia ô từng từ thông minh, hỗ trợ sửa lỗi tức thì.' ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl ?? ('https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'))) ?>">
    
    <!-- Open Graph / SEO Meta -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>DictaFlow - Luyện Nghe Chép Chính Tả">
    <meta property="og:description" content="<?= isset($pageDescription) ? htmlspecialchars($pageDescription) : 'Luyện nghe chép chính tả tiếng Anh giọng bản xứ chuẩn phòng thu.' ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl ?? ('https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'))) ?>">
    <meta name="twitter:card" content="summary">

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="alternate icon" type="image/x-icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css?v=<?= file_exists(__DIR__ . '/../../public/css/style.css') ? filemtime(__DIR__ . '/../../public/css/style.css') : time() ?>">
    <script src="/js/sound-fx.js?v=<?= file_exists(__DIR__ . '/../../public/js/sound-fx.js') ? filemtime(__DIR__ . '/../../public/js/sound-fx.js') : time() ?>"></script>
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
                    <a href="<?= $currentUser ? '/luyen-nghe' : '/' ?>" class="logo-brand">DICTATION<span style="font-weight:400;">FLOW</span></a>
                </div>

                <!-- Desktop Navigation Links -->
                <?php if ($isLanding): ?>
                    <ul class="nav-links desktop-nav" id="desktopNavLinks">
                        <li><a href="#what-is-dictation" class="nav-link">Giới thiệu</a></li>
                        <li><a href="#features" class="nav-link">Tính năng</a></li>
                        <li><a href="#how-it-works" class="nav-link">Cách học</a></li>
                        <li><a href="/luyen-nghe" class="nav-link">Luyện nghe</a></li>
                    </ul>
                <?php else: ?>
                    <ul class="nav-links desktop-nav" id="desktopNavLinks">
                        <li><a href="/luyen-nghe" class="nav-link <?= $isNavListening ? 'active' : '' ?>" data-nav="listening">Luyện nghe</a></li>
                        <li><a href="/tu-vung" class="nav-link <?= $isNavVocab ? 'active' : '' ?>" data-nav="vocabulary">Từ vựng</a></li>
                        <li><a href="/thu-thach" class="nav-link <?= $isNavChallenge ? 'active' : '' ?>" data-nav="challenge">Thử thách</a></li>
                        <li><a href="/thong-ke" class="nav-link <?= $isNavStats ? 'active' : '' ?>" data-nav="stats">Tiến độ & Thống kê</a></li>
                        <?php if ($currentUser): ?>
                            <li><a href="/tai-khoan" class="nav-link <?= $isNavProfile ? 'active' : '' ?>" data-nav="profile">Tài khoản</a></li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>

                <!-- Desktop Auth Section -->
                <div class="nav-auth desktop-nav">
                    <?php if ($currentUser): ?>
                        <div class="user-menu-wrapper" id="userMenuWrapper">
                            <button type="button" class="user-pill-btn rainbow-glow-badge" id="btnUserDropdown" aria-expanded="false" title="Menu tài khoản">
                                <span class="user-avatar-badge"><?= strtoupper(mb_substr($currentUser['username'] ?? $currentUser['name'] ?? 'U', 0, 1, 'UTF-8')) ?></span>
                                <span class="user-name-text">@<?= htmlspecialchars($currentUser['username'] ?? $currentUser['name']) ?></span>
                                <svg class="icon-dropdown-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </button>
                            <div class="user-dropdown-menu" id="userDropdownMenu">
                                <button type="button" class="dropdown-item" id="btnOpenChangePassword">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                    <span>Đổi Mật Khẩu</span>
                                </button>
                                <div class="dropdown-divider"></div>
                                <a href="/dang-xuat" class="dropdown-item dropdown-item-danger">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                    <span>Đăng Xuất</span>
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="auth-buttons-group">
                            <a href="/dang-nhap" class="btn btn-outline btn-sm <?= ($currentRoute === 'login') ? 'active' : '' ?>">Đăng Nhập</a>
                            <a href="/dang-ky" class="btn btn-primary btn-sm <?= ($currentRoute === 'register') ? 'active' : '' ?>">Đăng Ký</a>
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

            <ul class="mobile-nav-list" id="mobileNavList">
                <?php if ($isLanding): ?>
                    <li>
                        <a href="#what-is-dictation" class="mobile-nav-item">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                            <span>Giới thiệu</span>
                        </a>
                    </li>
                    <li>
                        <a href="#features" class="mobile-nav-item">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                            <span>Tính năng</span>
                        </a>
                    </li>
                    <li>
                        <a href="#how-it-works" class="mobile-nav-item">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                            <span>Cách học</span>
                        </a>
                    </li>
                    <li>
                        <a href="/luyen-nghe" class="mobile-nav-item">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                            <span>Luyện nghe</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="/luyen-nghe" class="mobile-nav-item <?= $isNavListening ? 'active' : '' ?>" data-nav="listening">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                            <span>Luyện nghe</span>
                        </a>
                    </li>
                    <li>
                        <a href="/tu-vung" class="mobile-nav-item <?= $isNavVocab ? 'active' : '' ?>" data-nav="vocabulary">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                            <span>Từ vựng</span>
                        </a>
                    </li>
                    <li>
                        <a href="/thu-thach" class="mobile-nav-item <?= $isNavChallenge ? 'active' : '' ?>" data-nav="challenge">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                            <span>Thử thách</span>
                        </a>
                    </li>
                    <li>
                        <a href="/thong-ke" class="mobile-nav-item <?= $isNavStats ? 'active' : '' ?>" data-nav="stats">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10"></path><path d="M12 20V4"></path><path d="M6 20v-6"></path></svg>
                            <span>Tiến độ & Thống kê</span>
                        </a>
                    </li>
                    <?php if ($currentUser): ?>
                    <li>
                        <a href="/tai-khoan" class="mobile-nav-item <?= $isNavProfile ? 'active' : '' ?>" data-nav="profile">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span>Tài khoản</span>
                        </a>
                    </li>
                    <?php endif; ?>
                <?php endif; ?>
                <li class="mobile-nav-divider"></li>
                <?php if ($currentUser): ?>
                    <li>
                        <button type="button" class="mobile-nav-item" id="btnMobileChangePassword" style="width:100%;text-align:left;background:none;border:1px solid #E5E7EB;cursor:pointer;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                            <span>Đổi Mật Khẩu</span>
                        </button>
                    </li>
                    <li class="mobile-nav-divider"></li>
                    <li>
                        <a href="/dang-xuat" class="mobile-nav-item mobile-logout-item">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            <span>Đăng Xuất</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="mobile-nav-divider"></li>
                    <li>
                        <a href="/dang-nhap" class="mobile-nav-item <?= ($currentRoute === 'login') ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                            <span>Đăng Nhập</span>
                        </a>
                    </li>
                    <li>
                        <a href="/dang-ky" class="mobile-nav-item mobile-nav-item-highlight <?= ($currentRoute === 'register') ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                            <span>Đăng Ký Tài Khoản</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
        <?php if ($currentUser): ?>
            <!-- Modal Đổi Mật Khẩu -->
            <div class="modal-backdrop" id="modalChangePwBackdrop" style="display:none;"></div>
            <div class="modal-dialog" id="modalChangePwDialog" style="display:none;" role="dialog" aria-labelledby="modalPwTitle" aria-modal="true">
                <div class="modal-header">
                    <h3 class="modal-title" id="modalPwTitle">Đổi Mật Khẩu</h3>
                    <button type="button" class="btn-modal-close" id="btnCloseChangePwModal" aria-label="Đóng">✕</button>
                </div>
                <form id="formChangePassword" class="modal-body">
                    <div id="changePwAlert" style="display:none;margin-bottom:14px;"></div>
                    
                    <div class="form-group">
                        <label for="modal_current_password" class="form-label">Mật Khẩu Hiện Tại</label>
                        <div class="password-input-wrapper">
                            <input type="password" id="modal_current_password" name="current_password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                            <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('modal_current_password', this)" aria-label="Hiện/Ẩn mật khẩu">
                                <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="modal_new_password" class="form-label">Mật Khẩu Mới</label>
                        <div class="password-input-wrapper">
                            <input type="password" id="modal_new_password" name="new_password" class="form-control" placeholder="Ít nhất 6 ký tự" required autocomplete="new-password">
                            <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('modal_new_password', this)" aria-label="Hiện/Ẩn mật khẩu">
                                <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="modal_confirm_password" class="form-label">Xác Nhận Mật Khẩu Mới</label>
                        <div class="password-input-wrapper">
                            <input type="password" id="modal_confirm_password" name="confirm_password" class="form-control" placeholder="••••••••" required autocomplete="new-password">
                            <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('modal_confirm_password', this)" aria-label="Hiện/Ẩn mật khẩu">
                                <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline btn-sm" id="btnCancelChangePwModal">Hủy</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="btnSubmitChangePw">LƯU MẬT KHẨU MỚI</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </header>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Xử lý bật tắt Mobile Menu Drawer
        const toggleBtn = document.getElementById('btnMobileMenuToggle');
        const drawer = document.getElementById('mobileNavDrawer');
        const backdrop = document.getElementById('mobileNavBackdrop');
        const closeBtn = document.getElementById('btnDrawerClose');

        const openMenu = () => {
            if (drawer && backdrop) {
                drawer.classList.add('open');
                backdrop.classList.add('open');
                document.body.style.overflow = 'hidden';
            }
        };

        const closeMenu = () => {
            if (drawer && backdrop) {
                drawer.classList.remove('open');
                backdrop.classList.remove('open');
                document.body.style.overflow = '';
            }
        };

        if (toggleBtn) toggleBtn.addEventListener('click', openMenu);
        if (closeBtn) closeBtn.addEventListener('click', closeMenu);
        if (backdrop) backdrop.addEventListener('click', closeMenu);

        // Xử lý bật tắt Dropdown Menu của User
        const userBtn = document.getElementById('btnUserDropdown');
        const userMenu = document.getElementById('userDropdownMenu');
        if (userBtn && userMenu) {
            userBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                userMenu.classList.toggle('show');
                const entMenu = document.querySelector('.entertainment-dropdown-menu');
                if (entMenu) entMenu.classList.remove('show');
            });
            document.addEventListener('click', (e) => {
                if (!userMenu.contains(e.target) && !userBtn.contains(e.target)) {
                    userMenu.classList.remove('show');
                }
            });
        }

        // Xử lý bật tắt Dropdown Menu Giải Trí (Entertainment)
        const entDropdown = document.getElementById('entertainmentDropdown');
        if (entDropdown) {
            const entTrigger = entDropdown.querySelector('.nav-dropdown-trigger');
            const entMenu = entDropdown.querySelector('.nav-dropdown-menu');
            if (entTrigger && entMenu) {
                entTrigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    entMenu.classList.toggle('show');
                    if (userMenu) userMenu.classList.remove('show');
                });
                document.addEventListener('click', (e) => {
                    if (!entMenu.contains(e.target) && !entTrigger.contains(e.target)) {
                        entMenu.classList.remove('show');
                    }
                });
            }
        }

        // Xử lý Modal Đổi Mật Khẩu
        const modalBackdrop = document.getElementById('modalChangePwBackdrop');
        const modalDialog = document.getElementById('modalChangePwDialog');
        const btnOpenModal = document.getElementById('btnOpenChangePassword');
        const btnOpenModalMobile = document.getElementById('btnMobileChangePassword');
        const btnCloseModal = document.getElementById('btnCloseChangePwModal');
        const btnCancelModal = document.getElementById('btnCancelChangePwModal');
        const formChangePw = document.getElementById('formChangePassword');
        const changePwAlert = document.getElementById('changePwAlert');

        const openChangePwModal = () => {
            if (userMenu) userMenu.classList.remove('show');
            closeMenu();
            if (modalBackdrop && modalDialog) {
                modalBackdrop.style.display = 'block';
                modalDialog.style.display = 'flex';
                if (changePwAlert) changePwAlert.style.display = 'none';
                if (formChangePw) formChangePw.reset();
            }
        };

        const closeChangePwModal = () => {
            if (modalBackdrop && modalDialog) {
                modalBackdrop.style.display = 'none';
                modalDialog.style.display = 'none';
            }
        };

        if (btnOpenModal) btnOpenModal.addEventListener('click', openChangePwModal);
        if (btnOpenModalMobile) btnOpenModalMobile.addEventListener('click', openChangePwModal);
        if (btnCloseModal) btnCloseModal.addEventListener('click', closeChangePwModal);
        if (btnCancelModal) btnCancelModal.addEventListener('click', closeChangePwModal);
        if (modalBackdrop) modalBackdrop.addEventListener('click', closeChangePwModal);

        if (formChangePw) {
            formChangePw.addEventListener('submit', async (e) => {
                e.preventDefault();
                const cur = document.getElementById('modal_current_password').value;
                const nxt = document.getElementById('modal_new_password').value;
                const cfm = document.getElementById('modal_confirm_password').value;

                if (!cur || !nxt || !cfm) {
                    showChangePwAlert('Vui lòng điền đầy đủ các thông tin.', 'danger');
                    return;
                }
                if (nxt.length < 6) {
                    showChangePwAlert('Mật khẩu mới phải từ 6 ký tự trở lên.', 'danger');
                    return;
                }
                if (nxt !== cfm) {
                    showChangePwAlert('Xác nhận mật khẩu mới không khớp.', 'danger');
                    return;
                }

                const submitBtn = document.getElementById('btnSubmitChangePw');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const res = await fetch('/api/change-password', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ current_password: cur, new_password: nxt, confirm_password: cfm })
                    });
                    const data = await res.json();
                    if (data.success) {
                        showChangePwAlert(data.message || 'Đổi mật khẩu thành công!', 'success');
                        setTimeout(() => {
                            closeChangePwModal();
                        }, 1200);
                    } else {
                        showChangePwAlert(data.message || 'Không thể đổi mật khẩu.', 'danger');
                    }
                } catch (err) {
                    showChangePwAlert('Có lỗi xảy ra, vui lòng thử lại.', 'danger');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }

        function showChangePwAlert(msg, type) {
            if (!changePwAlert) return;
            changePwAlert.className = `alert alert-${type}`;
            changePwAlert.innerHTML = `<span>${msg}</span>`;
            changePwAlert.style.display = 'flex';
        }
    });

    window.togglePasswordVisibility = function(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;
        } else {
            input.type = 'password';
            btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
        }
    };

    // Đồng bộ gạch dưới theo sát chức năng khi chuyển trang hoặc điều hướng
    (function() {
        function syncNavUnderline() {
            const rawPath = window.location.pathname.replace(/^\/+|\/+$/g, '');
            let activeKey = '';

            if (rawPath === '' || rawPath === 'landing' || rawPath === 'home') {
                activeKey = <?= $currentUser ? "'listening'" : "'landing'" ?>;
            } else if (rawPath.startsWith('luyen-nghe') || rawPath.startsWith('practice') || rawPath.startsWith('luyen-chep')) {
                activeKey = 'listening';
            } else if (rawPath.startsWith('tu-vung') || rawPath.startsWith('vocabulary')) {
                activeKey = 'vocabulary';
            } else if (rawPath.startsWith('thu-thach') || rawPath.startsWith('challenges') || rawPath.startsWith('giai-tri') || rawPath.startsWith('sound-quiz') || rawPath.startsWith('sentence-puzzle')) {
                activeKey = 'challenge';
            } else if (rawPath.startsWith('thong-ke') || rawPath.startsWith('stats')) {
                activeKey = 'stats';
            } else if (rawPath.startsWith('tai-khoan') || rawPath.startsWith('profile')) {
                activeKey = 'profile';
            }

            document.querySelectorAll('.desktop-nav .nav-link').forEach(link => {
                if (link.dataset.nav === activeKey) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });

            document.querySelectorAll('.mobile-nav-list .mobile-nav-item').forEach(link => {
                if (link.dataset.nav === activeKey) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', syncNavUnderline);
        } else {
            syncNavUnderline();
        }
        window.addEventListener('popstate', syncNavUnderline);
    })();
    </script>
    <main class="main-content">
