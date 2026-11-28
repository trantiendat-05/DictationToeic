<?php
require_once __DIR__ . '/../../services/AuthService.php';
require_once __DIR__ . '/../../models/AvatarFrame.php';
$currentUser = AuthService::user();
$equippedAvatarFrame = $currentUser ? AvatarFrame::getEquippedFrame((int)($currentUser['id'] ?? 0)) : null;
$userAvatarInitial = $currentUser ? strtoupper(mb_substr($currentUser['username'] ?? $currentUser['name'] ?? 'U', 0, 1, 'UTF-8')) : 'U';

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
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>TOEIC Dictation - Luyện Nghe Chép Chính Tả Tiếng Anh</title>
    <meta name="description" content="<?= isset($pageDescription) ? htmlspecialchars($pageDescription) : 'Nền tảng luyện nghe và chép chính tả tiếng Anh tối giản, chuẩn giọng bản xứ Part 1 & Part 2. Chia ô từng từ thông minh, hỗ trợ sửa lỗi tức thì.' ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl ?? ('https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'))) ?>">
    
    <!-- Open Graph / SEO Meta -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>TOEIC Dictation - Luyện Nghe Chép Chính Tả">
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
    <header class="site-header" id="siteHeader">
        <div class="container">
            <div class="nav-wrapper">
                <div class="logo-area">
                    <a href="<?= $currentUser ? '/luyen-nghe' : '/' ?>" class="logo-brand" aria-label="TOEIC Dictation Trang chủ">
                        <span class="logo-mark" aria-hidden="true"><span></span><span></span><span></span></span>
                        <span class="logo-text">TOEIC <span class="logo-accent">Dictation</span></span>
                    </a>
                </div>

                <!-- Desktop Navigation Links -->
                <?php if ($isLanding): ?>
                    <ul class="nav-links desktop-nav" id="desktopNavLinks">
                        <li><a href="#what-is-dictation" class="nav-link">Giới thiệu</a></li>
                        <li><a href="#features" class="nav-link">Tính năng</a></li>
                        <li><a href="#how-it-works" class="nav-link">Cách học</a></li>
                        <li><a href="#learning-roadmap" class="nav-link">Lộ trình</a></li>
                    </ul>
                <?php else: ?>
                    <ul class="nav-links desktop-nav" id="desktopNavLinks">
                        <li><a href="/luyen-nghe" class="nav-link <?= $isNavListening ? 'active' : '' ?>" data-nav="listening">Luyện nghe</a></li>
                        <li><a href="/tu-vung" class="nav-link <?= $isNavVocab ? 'active' : '' ?>" data-nav="vocabulary">Từ vựng</a></li>
                        <li><a href="/thu-thach" class="nav-link <?= $isNavChallenge ? 'active' : '' ?>" data-nav="challenge">Thử thách</a></li>
                        <li><a href="/thong-ke" class="nav-link <?= $isNavStats ? 'active' : '' ?>" data-nav="stats">Tiến độ & Thống kê</a></li>
                    </ul>
                <?php endif; ?>

                <!-- Desktop Auth Section -->
                <div class="nav-auth desktop-nav">
                    <?php if ($currentUser): ?>
                        <div class="user-menu-wrapper" id="userMenuWrapper">
                            <button type="button" class="user-pill-btn rainbow-glow-badge" id="btnUserDropdown" aria-expanded="false" title="Menu tài khoản">
                                <span class="user-avatar-badge avatar-frame-host <?= $equippedAvatarFrame ? 'has-avatar-frame' : '' ?>"
                                      data-user-avatar-target="1"
                                      data-avatar-frame="<?= htmlspecialchars((string)$equippedAvatarFrame) ?>">
                                    <span class="avatar-initial-char"><?= htmlspecialchars($userAvatarInitial) ?></span>
                                    <?= AvatarFrame::renderFrameFxHtml($equippedAvatarFrame) ?>
                                </span>
                                <span class="user-name-text">@<?= htmlspecialchars($currentUser['username'] ?? $currentUser['name']) ?></span>
                                <span class="header-unread-dot" id="headerUnreadDot" style="display:none;" title="Có tin nhắn mới"></span>
                                <svg class="icon-dropdown-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </button>
                            <div class="user-dropdown-menu" id="userDropdownMenu">
                                <button type="button" class="dropdown-item" id="btnOpenSupportChat">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                                    <span><?= (($currentUser['role'] ?? '') === 'admin') ? 'Tin Nhắn Từ Người Dùng' : 'Tin Nhắn Hỗ Trợ' ?></span>
                                    <span class="dropdown-unread-badge" id="dropdownChatUnread" style="display:none;">0</span>
                                </button>
                                <button type="button" class="dropdown-item" id="btnOpenChangePassword">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                    <span>Đổi Mật Khẩu</span>
                                </button>
                                <div class="dropdown-divider"></div>
                                <button type="button" class="dropdown-item" id="btnOpenAvatarFrameShop">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="10" r="3"></circle><path d="M7.5 18.2a5.5 5.5 0 0 1 9 0"></path><path d="M19 3l.6 1.4L21 5l-1.4.6L19 7l-.6-1.4L17 5l1.4-.6z"></path></svg>
                                    <span>Cửa Hàng Khung Avatar</span>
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
                            <a href="/dang-nhap" class="btn-nav-auth btn-nav-login <?= ($currentRoute === 'login') ? 'active' : '' ?>">Đăng nhập</a>
                            <a href="/dang-ky" class="btn-nav-auth btn-nav-register <?= ($currentRoute === 'register') ? 'active' : '' ?>">Đăng ký</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Mobile Hamburger Toggle Button -->
                <button type="button" class="btn-mobile-menu-toggle" id="btnMobileMenuToggle" aria-label="Mở Menu Điều Hướng" aria-expanded="false">
                    <span class="mobile-toggle-unread-dot" id="mobileToggleUnreadDot" style="display:none;" aria-hidden="true"></span>
                    <svg class="icon-hamburger" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                    <svg class="icon-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="display:none;">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer Navigation -->
        <div class="mobile-nav-backdrop" id="mobileNavBackdrop"></div>
        <div class="mobile-nav-drawer" id="mobileNavDrawer" aria-label="Menu điều hướng di động">
            <div class="mobile-drawer-header">
                <span class="logo-text mobile-drawer-brand">TOEIC <span class="logo-accent">Dictation</span></span>
                <button type="button" class="btn-drawer-close" id="btnDrawerClose" aria-label="Đóng Menu">✕</button>
            </div>

            <?php if ($currentUser): ?>
                <div class="mobile-user-card">
                    <div class="mobile-user-avatar avatar-frame-host <?= $equippedAvatarFrame ? 'has-avatar-frame' : '' ?>"
                         data-user-avatar-target="1"
                         data-avatar-frame="<?= htmlspecialchars((string)$equippedAvatarFrame) ?>">
                        <span class="avatar-initial-char"><?= htmlspecialchars($userAvatarInitial) ?></span>
                        <?= AvatarFrame::renderFrameFxHtml($equippedAvatarFrame) ?>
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
                        <a href="#learning-roadmap" class="mobile-nav-item">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="6" cy="19" r="3"></circle><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"></path><circle cx="18" cy="5" r="3"></circle></svg>
                            <span>Lộ trình</span>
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
                <?php endif; ?>
                <li class="mobile-nav-divider"></li>
                <?php if ($currentUser): ?>
                    <li>
                        <button type="button" class="mobile-nav-item" id="btnMobileOpenSupportChat" style="width:100%;text-align:left;background:none;border:1px solid #E5E7EB;cursor:pointer;display:flex;align-items:center;gap:12px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            <span><?= (($currentUser['role'] ?? '') === 'admin') ? 'Tin Nhắn Từ Người Dùng' : 'Tin Nhắn Hỗ Trợ' ?></span>
                            <span class="dropdown-unread-badge" id="mobileChatUnread" style="display:none;margin-left:auto;">0</span>
                        </button>
                    </li>
                    <li>
                        <button type="button" class="mobile-nav-item" id="btnMobileChangePassword" style="width:100%;text-align:left;background:none;border:1px solid #E5E7EB;cursor:pointer;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                            <span>Đổi Mật Khẩu</span>
                        </button>
                    </li>
                    <li>
                        <button type="button" class="mobile-nav-item" id="btnMobileAvatarFrameShop" style="width:100%;text-align:left;background:none;border:1px solid #E5E7EB;cursor:pointer;display:flex;align-items:center;gap:12px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="10" r="3"></circle><path d="M7.5 18.2a5.5 5.5 0 0 1 9 0"></path><path d="M19 3l.6 1.4L21 5l-1.4.6L19 7l-.6-1.4L17 5l1.4-.6z"></path></svg>
                            <span>Cửa Hàng Khung Avatar</span>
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
                            <span>Đăng nhập</span>
                        </a>
                    </li>
                    <li>
                        <a href="/dang-ky" class="mobile-nav-item mobile-nav-item-highlight <?= ($currentRoute === 'register') ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                            <span>Đăng ký</span>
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

            <!-- Modal Tin Nhắn Hỗ Trợ / Tin Nhắn Từ Người Dùng -->
            <div class="modal-backdrop" id="modalSupportChatBackdrop" style="display:none;"></div>
            <div class="modal-dialog modal-chat-dialog <?= (($currentUser['role'] ?? '') === 'admin') ? 'modal-chat-admin' : '' ?>" id="modalSupportChatDialog" style="display:none;" role="dialog" aria-labelledby="modalChatTitle" aria-modal="true">
                <div class="modal-header">
                    <div class="title-with-badge">
                        <h3 class="modal-title" id="modalChatTitle">
                            <?= (($currentUser['role'] ?? '') === 'admin') ? 'Tin Nhắn Từ Người Dùng' : 'Tin Nhắn Hỗ Trợ' ?>
                        </h3>
                        <span class="chat-status-pill pill-all-read" id="modalChatStatusPill">
                            <?= (($currentUser['role'] ?? '') === 'admin') ? 'Tất cả đã đọc' : 'Hỗ trợ trực tiếp' ?>
                        </span>
                    </div>
                    <button type="button" class="btn-modal-close" id="btnCloseSupportChatModal" aria-label="Đóng">✕</button>
                </div>

                <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                    <!-- Admin Layout: 2 cột Master-Detail (2 màn hình riêng trên mobile) -->
                    <div class="admin-modal-chat-layout" id="adminModalChatLayout">
                        <div class="admin-modal-chat-sidebar">
                            <div class="chat-sidebar-header">
                                <span class="sidebar-title">DANH SÁCH HỘI THOẠI</span>
                            </div>
                            <div class="admin-modal-user-list" id="adminModalUserList">
                                <div class="loading-state-chat">Đang tải hội thoại...</div>
                            </div>
                        </div>
                        <div class="admin-modal-chat-main" id="adminModalChatMain">
                            <div class="admin-modal-chat-header" id="adminSelectedUserHeader" style="display:none;">
                                <button type="button" class="btn-mobile-chat-back" id="btnAdminMobileBack" aria-label="Quay lại danh sách hội thoại" title="Quay lại danh sách">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                </button>
                                <div class="selected-user-avatar" id="adminSelectedAvatar">U</div>
                                <div class="selected-user-meta">
                                    <div class="selected-user-title" id="adminSelectedUserName">@user</div>
                                    <div class="selected-user-sub" id="adminSelectedUserInfo">Học viên</div>
                                </div>
                            </div>
                            <div class="chat-messages-container" id="adminModalChatMessages">
                                <div class="no-conversation-selected" id="adminModalNoSelectedNotice">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#CBD5E1" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                                    <p style="margin-top:8px;">Chọn một học viên bên trái để xem hội thoại và trả lời.</p>
                                </div>
                            </div>
                            <button type="button" class="chat-jump-bottom-btn" id="btnAdminNewMsgJump" style="display:none;">
                                <span>↓ Có tin nhắn mới</span>
                            </button>
                            <form id="formAdminModalSend" class="chat-input-form" style="display:none;">
                                <div class="chat-input-wrapper">
                                    <textarea id="adminModalInputText" class="chat-textarea" placeholder="Nhập nội dung phản hồi cho học viên..." rows="1" required></textarea>
                                    <button type="submit" class="btn-chat-submit" id="btnAdminModalSubmit" disabled>
                                        <span>Gửi Phản Hồi</span>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- User Layout: Khung chat trực tiếp với Admin -->
                    <div class="user-modal-chat-layout">
                        <div class="chat-messages-container" id="userModalChatMessages">
                            <div class="loading-state-chat">Đang tải tin nhắn...</div>
                        </div>
                        <button type="button" class="chat-jump-bottom-btn" id="btnUserNewMsgJump" style="display:none;">
                            <span>↓ Có tin nhắn mới</span>
                        </button>
                        <form id="formUserModalSend" class="chat-input-form">
                            <div class="chat-input-wrapper">
                                <textarea id="userModalInputText" class="chat-textarea" placeholder="Nhập câu hỏi hoặc nội dung cần hỗ trợ..." rows="1" required></textarea>
                                <button type="submit" class="btn-chat-submit" id="btnUserModalSubmit" disabled>
                                    <span>Gửi Tin Nhắn</span>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Toast Thông Báo Tin Nhắn Mới -->
            <div class="chat-toast-banner" id="chatToastBanner" style="display:none;" role="status" aria-live="polite">
                <div class="chat-toast-indicator"></div>
                <div class="chat-toast-body" id="chatToastBody">
                    <div class="chat-toast-title" id="chatToastTitle">Tin nhắn mới</div>
                    <div class="chat-toast-text" id="chatToastText">Bạn có tin nhắn mới.</div>
                </div>
                <button type="button" class="chat-toast-action" id="btnChatToastOpen">Xem</button>
                <button type="button" class="chat-toast-close" id="btnChatToastClose" aria-label="Đóng thông báo">✕</button>
            </div>

            <!-- Modal Cửa Hàng Khung Avatar (Gaming Light Theme) -->
            <div class="modal-backdrop" id="modalAvatarFrameShopBackdrop" style="display:none;"></div>
            <div class="modal-dialog modal-frame-shop-dialog" id="modalAvatarFrameShopDialog" style="display:none;" role="dialog" aria-labelledby="modalFrameShopTitle" aria-modal="true">
                <div class="modal-header frame-shop-header">
                    <div class="title-with-badge">
                        <span class="frame-shop-header-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        </span>
                        <div>
                            <h3 class="modal-title" id="modalFrameShopTitle">Cửa Hàng Khung Avatar</h3>
                            <div class="frame-shop-header-sub">Trang trí avatar của bạn bằng điểm luyện nghe & thử thách</div>
                        </div>
                    </div>
                    <button type="button" class="btn-modal-close" id="btnCloseFrameShopModal" aria-label="Đóng">✕</button>
                </div>

                <div class="modal-body frame-shop-body">
                    <div class="frame-shop-layout">
                        <!-- CỘT TRÁI: XEM TRƯỚC AVATAR LỚN & THÔNG TIN ĐIỂM -->
                        <aside class="frame-shop-left">
                            <div class="frame-showcase-card" id="frameShopShowcaseCard">
                                <div class="frame-showcase-stage">
                                    <div class="frame-shop-preview-avatar avatar-frame-host <?= $equippedAvatarFrame ? 'has-avatar-frame' : '' ?>"
                                         id="frameShopPreviewAvatar"
                                         data-avatar-frame="<?= htmlspecialchars((string)$equippedAvatarFrame) ?>">
                                        <span class="avatar-initial-char"><?= htmlspecialchars($userAvatarInitial) ?></span>
                                        <?= AvatarFrame::renderFrameFxHtml($equippedAvatarFrame) ?>
                                    </div>
                                </div>

                                <div class="frame-showcase-user">@<?= htmlspecialchars($currentUser['username'] ?? $currentUser['name']) ?></div>

                                <div class="frame-showcase-points-box">
                                    <span class="frame-points-label">Điểm hiện tại</span>
                                    <span class="frame-points-pill" id="frameShopPointsBadge">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z"/></svg>
                                        <strong id="frameShopPointsValue">0</strong> điểm
                                    </span>
                                </div>
                                <div class="frame-points-breakdown" id="frameShopPointsBreakdown">Luyện nghe: 0đ • Thử thách: 0đ</div>

                                <div class="frame-equipped-summary" id="frameShopEquippedBadge">Đang sử dụng: Mặc định</div>

                                <div class="frame-showcase-divider"></div>

                                <div class="frame-preview-meta">
                                    <div class="frame-preview-top-row">
                                        <span class="frame-preview-kicker" id="frameShopPreviewStatus">Xem trước</span>
                                        <span class="frame-rarity-badge" id="frameShopPreviewRarity">Hiếm</span>
                                    </div>
                                    <h4 class="frame-preview-title" id="frameShopPreviewName">Silver Music</h4>
                                    <p class="frame-preview-desc" id="frameShopPreviewDesc">Di chuột hoặc bấm Xem trước vào khung bất kỳ ở bên phải để thử hiệu ứng.</p>
                                </div>

                                <div class="frame-preview-actions" id="frameShopPreviewActions"></div>
                            </div>
                        </aside>

                        <!-- CỘT PHẢI: TABS BỘ LỌC & DANH SÁCH KHUNG -->
                        <section class="frame-shop-right">
                            <div class="frame-shop-toolbar">
                                <div class="frame-shop-tabs" id="frameShopTabs" role="tablist">
                                    <button type="button" class="frame-tab-btn is-active" data-tab="all" role="tab" aria-selected="true">Tất cả <span class="tab-count" id="tabCountAll">8</span></button>
                                    <button type="button" class="frame-tab-btn" data-tab="owned" role="tab" aria-selected="false">Đã sở hữu <span class="tab-count" id="tabCountOwned">0</span></button>
                                    <button type="button" class="frame-tab-btn" data-tab="unowned" role="tab" aria-selected="false">Chưa sở hữu <span class="tab-count" id="tabCountUnowned">8</span></button>
                                </div>
                            </div>

                            <div id="frameShopAlert" class="frame-shop-alert" style="display:none;"></div>

                            <div class="frame-shop-grid" id="frameShopGrid">
                                <div class="frame-shop-loading">Đang tải danh sách khung avatar...</div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </header>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Sticky header shadow khi cuộn trang
        const siteHeader = document.getElementById('siteHeader');
        if (siteHeader) {
            const syncStickyHeader = () => {
                siteHeader.classList.toggle('is-scrolled', window.scrollY > 8);
            };
            syncStickyHeader();
            window.addEventListener('scroll', syncStickyHeader, { passive: true });
        }

        // Xử lý bật tắt Mobile Menu Drawer
        const toggleBtn = document.getElementById('btnMobileMenuToggle');
        const drawer = document.getElementById('mobileNavDrawer');
        const backdrop = document.getElementById('mobileNavBackdrop');
        const closeBtn = document.getElementById('btnDrawerClose');

        const openMenu = () => {
            if (drawer && backdrop) {
                drawer.classList.add('open');
                backdrop.classList.add('open');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
                document.body.style.overflow = 'hidden';
            }
        };

        const closeMenu = () => {
            if (drawer && backdrop) {
                drawer.classList.remove('open');
                backdrop.classList.remove('open');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            }
        };

        if (toggleBtn) toggleBtn.addEventListener('click', openMenu);
        if (closeBtn) closeBtn.addEventListener('click', closeMenu);
        if (backdrop) backdrop.addEventListener('click', closeMenu);
        if (drawer) {
            drawer.querySelectorAll('.mobile-nav-item').forEach(item => {
                item.addEventListener('click', () => {
                    closeMenu();
                });
            });
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawer && drawer.classList.contains('open')) {
                closeMenu();
            }
        });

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

        <?php if ($currentUser): ?>
        // ==============================================
        // XỬ LÝ CHAT MODAL (USER & ADMIN) TRÊN MENU XỔ XUỐNG
        // ==============================================
        const isCurrentAdmin = <?= json_encode(($currentUser['role'] ?? '') === 'admin') ?>;
        const chatModalBackdrop = document.getElementById('modalSupportChatBackdrop');
        const chatModalDialog = document.getElementById('modalSupportChatDialog');
        const btnOpenChat = document.getElementById('btnOpenSupportChat');
        const btnMobileOpenChat = document.getElementById('btnMobileOpenSupportChat');
        const btnCloseChat = document.getElementById('btnCloseSupportChatModal');
        const btnUserDropdownEl = document.getElementById('btnUserDropdown');
        const headerUnreadDot = document.getElementById('headerUnreadDot');
        const mobileToggleUnreadDot = document.getElementById('mobileToggleUnreadDot');
        const dropdownChatUnread = document.getElementById('dropdownChatUnread');
        const mobileChatUnread = document.getElementById('mobileChatUnread');
        const modalChatStatusPill = document.getElementById('modalChatStatusPill');
        const chatToastBanner = document.getElementById('chatToastBanner');
        const chatToastTitle = document.getElementById('chatToastTitle');
        const chatToastText = document.getElementById('chatToastText');
        const chatToastBody = document.getElementById('chatToastBody');
        const btnChatToastOpen = document.getElementById('btnChatToastOpen');
        const btnChatToastClose = document.getElementById('btnChatToastClose');
        const btnUserNewMsgJump = document.getElementById('btnUserNewMsgJump');
        const btnAdminNewMsgJump = document.getElementById('btnAdminNewMsgJump');

        const baseDocumentTitle = document.title;
        let activeAdminUserId = null;
        let activeAdminUserName = '';
        let isChatModalOpen = false;
        let lastUserRenderSig = '';
        let lastAdminRenderSig = '';
        let seenUserMsgIds = new Set();
        let seenAdminMsgIds = new Set();
        let lastKnownUnreadCount = 0;
        let lastNotifiedMsgKey = '';
        let hasCompletedInitialPoll = false;
        let toastDismissTimer = null;
        let toastTargetUserId = null;
        let toastTargetUsername = '';

        function playChatNotificationChime() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;
                [587.33, 880].forEach((freq, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.11);
                    gain.gain.setValueAtTime(0.0001, now + idx * 0.11);
                    gain.gain.exponentialRampToValueAtTime(0.08, now + idx * 0.11 + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.24);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + idx * 0.11);
                    osc.stop(now + idx * 0.11 + 0.26);
                });
            } catch (e) {}
        }

        function hideChatToast() {
            if (chatToastBanner) chatToastBanner.style.display = 'none';
            if (toastDismissTimer) {
                clearTimeout(toastDismissTimer);
                toastDismissTimer = null;
            }
        }

        function showChatToast(title, snippet, targetUserId = null, targetUsername = '') {
            if (!chatToastBanner) return;
            toastTargetUserId = targetUserId;
            toastTargetUsername = targetUsername;
            if (chatToastTitle) chatToastTitle.textContent = title || 'Tin nhắn mới';
            if (chatToastText) chatToastText.textContent = snippet || 'Nhấn để xem chi tiết hội thoại.';
            chatToastBanner.style.display = 'flex';
            if (toastDismissTimer) clearTimeout(toastDismissTimer);
            toastDismissTimer = setTimeout(hideChatToast, 6500);
        }

        function openChatFromToast() {
            const uid = toastTargetUserId;
            const uname = toastTargetUsername;
            hideChatToast();
            openSupportChatModal();
            if (isCurrentAdmin && uid) {
                setTimeout(() => selectAdminUser(uid, uname || ('user_' + uid), true), 120);
            }
        }

        if (btnChatToastOpen) btnChatToastOpen.addEventListener('click', openChatFromToast);
        if (chatToastBody) chatToastBody.addEventListener('click', openChatFromToast);
        if (btnChatToastClose) btnChatToastClose.addEventListener('click', hideChatToast);

        function getMessagesSignature(messages) {
            if (!Array.isArray(messages)) return '';
            return messages.map(m => `${m.id}:${m.is_read}:${(m.message || '').length}`).join('|');
        }

        function isNearChatBottom(container) {
            if (!container) return true;
            return (container.scrollHeight - container.scrollTop - container.clientHeight) < 80;
        }

        function scrollChatToBottom(container) {
            if (!container) return;
            requestAnimationFrame(() => {
                container.scrollTop = container.scrollHeight;
            });
        }

        function parseChatDate(dateStr) {
            if (!dateStr) return new Date();
            const raw = String(dateStr).trim();
            if (/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}$/.test(raw)) {
                return new Date(raw.replace(' ', 'T') + '+07:00');
            }
            const parsed = new Date(raw.replace(/-/g, '/'));
            return isNaN(parsed.getTime()) ? new Date() : parsed;
        }

        function formatChatBubbleTime(dateStr) {
            return parseChatDate(dateStr).toLocaleTimeString('vi-VN', {
                hour: '2-digit',
                minute: '2-digit',
                timeZone: 'Asia/Ho_Chi_Minh'
            });
        }

        function formatChatListTime(dateStr) {
            if (!dateStr) return '';
            const d = parseChatDate(dateStr);
            if (isNaN(d.getTime())) return '';
            const fmt = (opt) => new Intl.DateTimeFormat('vi-VN', { ...opt, timeZone: 'Asia/Ho_Chi_Minh' }).format(d);
            const nowKey = new Intl.DateTimeFormat('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric', timeZone: 'Asia/Ho_Chi_Minh' }).format(new Date());
            const dateKey = fmt({ day: '2-digit', month: '2-digit', year: 'numeric' });
            return (dateKey === nowKey) ? fmt({ hour: '2-digit', minute: '2-digit' }) : fmt({ day: '2-digit', month: '2-digit' });
        }

        function autoResizeChatTextarea(el) {
            if (!el) return;
            el.style.overflowY = 'hidden';
            el.style.height = 'auto';
            if (el.offsetParent === null) {
                el.style.height = '44px';
                return;
            }
            const borderOffset = (el.offsetHeight - el.clientHeight) || 2;
            const maxH = 132;
            const nextH = Math.min(Math.max(el.scrollHeight + borderOffset, 44), maxH);
            el.style.height = nextH + 'px';
            el.style.overflowY = (el.scrollHeight + borderOffset > maxH) ? 'auto' : 'hidden';
        }

        function syncChatSubmitButton(inputEl, btnEl, isSubmitting = false) {
            if (!inputEl || !btnEl) return;
            const hasContent = inputEl.value.trim().length > 0;
            btnEl.disabled = isSubmitting || !hasContent;
            btnEl.classList.toggle('is-ready', !isSubmitting && hasContent);
        }

        function bindChatInputControls(inputEl, btnEl) {
            if (!inputEl || !btnEl) return;
            const handleSync = () => {
                autoResizeChatTextarea(inputEl);
                syncChatSubmitButton(inputEl, btnEl);
            };
            handleSync();
            ['input', 'keyup', 'change', 'compositionend'].forEach(evt => {
                inputEl.addEventListener(evt, handleSync);
            });
            inputEl.addEventListener('paste', () => setTimeout(handleSync, 0));
        }

        function updateUnreadBadges(count) {
            const num = parseInt(count) || 0;
            lastKnownUnreadCount = num;
            if (num > 0) {
                if (btnUserDropdownEl) btnUserDropdownEl.classList.add('has-unread-alert');
                if (headerUnreadDot) headerUnreadDot.style.display = 'inline-block';
                if (mobileToggleUnreadDot) mobileToggleUnreadDot.style.display = 'block';
                if (btnOpenChat) btnOpenChat.classList.add('has-unread-row');
                if (btnMobileOpenChat) btnMobileOpenChat.classList.add('has-unread-row');
                if (dropdownChatUnread) {
                    dropdownChatUnread.textContent = num;
                    dropdownChatUnread.style.display = 'inline-block';
                }
                if (mobileChatUnread) {
                    mobileChatUnread.textContent = num;
                    mobileChatUnread.style.display = 'inline-block';
                }
                if (modalChatStatusPill) {
                    modalChatStatusPill.className = 'chat-status-pill pill-unread';
                    modalChatStatusPill.textContent = isCurrentAdmin ? (num + ' tin chưa đọc') : (num + ' phản hồi mới');
                }
                document.title = `(${num}) Tin nhắn mới • ${baseDocumentTitle}`;
            } else {
                if (btnUserDropdownEl) btnUserDropdownEl.classList.remove('has-unread-alert');
                if (headerUnreadDot) headerUnreadDot.style.display = 'none';
                if (mobileToggleUnreadDot) mobileToggleUnreadDot.style.display = 'none';
                if (btnOpenChat) btnOpenChat.classList.remove('has-unread-row');
                if (btnMobileOpenChat) btnMobileOpenChat.classList.remove('has-unread-row');
                if (dropdownChatUnread) dropdownChatUnread.style.display = 'none';
                if (mobileChatUnread) mobileChatUnread.style.display = 'none';
                if (modalChatStatusPill) {
                    modalChatStatusPill.className = 'chat-status-pill pill-all-read';
                    modalChatStatusPill.textContent = isCurrentAdmin ? 'Tất cả đã đọc' : 'Hỗ trợ trực tiếp';
                }
                document.title = baseDocumentTitle;
            }
        }

        function escapeChatHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML.replace(/\n/g, '<br>');
        }

        const openSupportChatModal = () => {
            if (userMenu) userMenu.classList.remove('show');
            closeMenu();
            if (chatModalBackdrop && chatModalDialog) {
                chatModalBackdrop.style.display = 'block';
                chatModalDialog.style.display = 'flex';
                document.body.style.overflow = 'hidden';
                isChatModalOpen = true;

                if (isCurrentAdmin) {
                    const layoutEl = document.getElementById('adminModalChatLayout');
                    if (layoutEl && window.innerWidth <= 768) {
                        layoutEl.classList.remove('is-mobile-chat-open');
                    }
                    loadAdminConversations(true);
                    requestAnimationFrame(() => {
                        autoResizeChatTextarea(adminMsgInput);
                        syncChatSubmitButton(adminMsgInput, btnAdminSubmit);
                    });
                } else {
                    loadUserChatMessages(true);
                    requestAnimationFrame(() => {
                        autoResizeChatTextarea(userMsgInput);
                        syncChatSubmitButton(userMsgInput, btnUserSubmit);
                    });
                }
            }
        };

        const closeSupportChatModal = () => {
            if (chatModalBackdrop && chatModalDialog) {
                chatModalBackdrop.style.display = 'none';
                chatModalDialog.style.display = 'none';
                document.body.style.overflow = '';
                isChatModalOpen = false;
            }
        };

        if (btnOpenChat) btnOpenChat.addEventListener('click', openSupportChatModal);
        if (btnMobileOpenChat) btnMobileOpenChat.addEventListener('click', openSupportChatModal);
        if (btnCloseChat) btnCloseChat.addEventListener('click', closeSupportChatModal);
        if (chatModalBackdrop) chatModalBackdrop.addEventListener('click', closeSupportChatModal);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isChatModalOpen) closeSupportChatModal();
        });

        // --- Phía User ---
        const userChatBox = document.getElementById('userModalChatMessages');
        const formUserSend = document.getElementById('formUserModalSend');
        const userMsgInput = document.getElementById('userModalInputText');
        const btnUserSubmit = document.getElementById('btnUserModalSubmit');

        bindChatInputControls(userMsgInput, btnUserSubmit);

        async function loadUserChatMessages(forceScroll = true) {
            if (!userChatBox) return;
            try {
                const res = await fetch('/api/messages');
                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch(pe) {
                    throw new Error('Phản hồi không đúng định dạng');
                }
                if (data.success && Array.isArray(data.messages)) {
                    renderUserMessages(data.messages, forceScroll);
                    updateUnreadBadges(0);
                } else {
                    userChatBox.innerHTML = `
                        <div class="empty-chat-state">
                            <p>${escapeChatHtml(data.message || 'Chưa thể tải tin nhắn.')}</p>
                            <button type="button" class="btn btn-outline btn-xs btn-chat-retry" style="margin-top:10px;border-radius:8px;">Thử Lại</button>
                        </div>
                    `;
                    const retryBtn = userChatBox.querySelector('.btn-chat-retry');
                    if (retryBtn) retryBtn.addEventListener('click', () => loadUserChatMessages(true));
                }
            } catch (e) {
                console.error(e);
                userChatBox.innerHTML = `
                    <div class="empty-chat-state">
                        <p>Không thể kết nối đến máy chủ.</p>
                        <button type="button" class="btn btn-outline btn-xs btn-chat-retry" style="margin-top:10px;border-radius:8px;">Thử Lại</button>
                    </div>
                `;
                const retryBtn = userChatBox.querySelector('.btn-chat-retry');
                if (retryBtn) retryBtn.addEventListener('click', () => loadUserChatMessages(true));
            }
        }

        if (userChatBox && btnUserNewMsgJump) {
            btnUserNewMsgJump.addEventListener('click', () => {
                btnUserNewMsgJump.style.display = 'none';
                scrollChatToBottom(userChatBox);
            });
            userChatBox.addEventListener('scroll', () => {
                if (isNearChatBottom(userChatBox)) btnUserNewMsgJump.style.display = 'none';
            });
        }

        function renderUserMessages(messages, forceScroll = false) {
            if (!userChatBox) return;
            const sig = getMessagesSignature(messages);
            if (!forceScroll && sig === lastUserRenderSig && userChatBox.children.length > 0) {
                return;
            }
            const shouldScroll = forceScroll || isNearChatBottom(userChatBox);
            const hasPreviousRender = seenUserMsgIds.size > 0;
            let hasNewIncoming = false;
            lastUserRenderSig = sig;

            userChatBox.innerHTML = '';
            if (messages.length === 0) {
                if (btnUserNewMsgJump) btnUserNewMsgJump.style.display = 'none';
                userChatBox.innerHTML = `
                    <div class="empty-chat-state">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        <p style="margin-top:8px;">Chưa có tin nhắn nào. Đặt câu hỏi về bài nghe hoặc tính năng để được hỗ trợ.</p>
                    </div>
                `;
                return;
            }

            messages.forEach(msg => {
                const isUser = (msg.sender_role === 'user');
                const msgIdStr = String(msg.id);
                const isNewArrival = hasPreviousRender && !seenUserMsgIds.has(msgIdStr) && !isUser;
                if (isNewArrival) hasNewIncoming = true;
                seenUserMsgIds.add(msgIdStr);

                const row = document.createElement('div');
                row.className = `chat-message-row ${isUser ? 'row-sent' : 'row-received'}`;
                row.setAttribute('data-msg-id', msg.id);
                const timeStr = formatChatBubbleTime(msg.created_at);
                const statusHtml = isUser ? `<div class="bubble-status">${parseInt(msg.is_read) === 1 ? '<span class="status-read">✓ Admin đã đọc</span>' : '<span class="status-sent">Đã gửi</span>'}</div>` : '';

                row.innerHTML = `
                    <div class="chat-bubble ${isUser ? 'bubble-user-sent' : 'bubble-admin-received'} ${isNewArrival ? 'is-new-arrival' : ''}">
                        <div class="bubble-header">
                            <span class="bubble-sender">${isUser ? 'Bạn' : 'Quản Trị Viên'}</span>
                            <span class="bubble-time">${timeStr}</span>
                        </div>
                        <div class="bubble-body">${escapeChatHtml(msg.message)}</div>
                        ${statusHtml}
                    </div>
                `;
                userChatBox.appendChild(row);
            });
            if (hasNewIncoming) {
                playChatNotificationChime();
            }
            if (shouldScroll) {
                if (btnUserNewMsgJump) btnUserNewMsgJump.style.display = 'none';
                scrollChatToBottom(userChatBox);
            } else if (hasNewIncoming && btnUserNewMsgJump) {
                btnUserNewMsgJump.style.display = 'inline-flex';
            }
        }

        if (formUserSend) {
            formUserSend.addEventListener('submit', async (e) => {
                e.preventDefault();
                const msg = userMsgInput.value.trim();
                if (!msg) return;

                userMsgInput.disabled = true;
                syncChatSubmitButton(userMsgInput, btnUserSubmit, true);
                btnUserSubmit.innerHTML = '<span>Đang gửi...</span>';

                try {
                    const res = await fetch('/api/messages/send', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ message: msg })
                    });
                    const text = await res.text();
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch(pe) {
                        throw new Error('Lỗi từ máy chủ (HTTP ' + res.status + ')');
                    }
                    if (data.success && data.message) {
                        const emptyNotice = userChatBox.querySelector('.empty-chat-state');
                        if (emptyNotice) emptyNotice.remove();

                        const row = document.createElement('div');
                        row.className = 'chat-message-row row-sent';
                        row.setAttribute('data-msg-id', data.message.id);
                        row.innerHTML = `
                            <div class="chat-bubble bubble-user-sent">
                                <div class="bubble-header">
                                    <span class="bubble-sender">Bạn</span>
                                    <span class="bubble-time">${formatChatBubbleTime(data.message.created_at)}</span>
                                </div>
                                <div class="bubble-body">${escapeChatHtml(data.message.message)}</div>
                                <div class="bubble-status"><span class="status-sent">Đã gửi</span></div>
                            </div>
                        `;
                        userChatBox.appendChild(row);
                        userMsgInput.value = '';
                        autoResizeChatTextarea(userMsgInput);
                        lastUserRenderSig = '';
                        scrollChatToBottom(userChatBox);
                    } else {
                        alert(data.message || 'Không thể gửi tin nhắn.');
                    }
                } catch (err) {
                    console.error(err);
                    alert(err.message || 'Lỗi kết nối khi gửi tin nhắn.');
                } finally {
                    userMsgInput.disabled = false;
                    btnUserSubmit.innerHTML = '<span>Gửi Tin Nhắn</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>';
                    syncChatSubmitButton(userMsgInput, btnUserSubmit, false);
                    userMsgInput.focus();
                }
            });

            if (userMsgInput) {
                userMsgInput.addEventListener('keydown', (e) => {
                    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                        e.preventDefault();
                        if (!btnUserSubmit.disabled) {
                            formUserSend.dispatchEvent(new Event('submit', { cancelable: true }));
                        }
                    }
                });
            }
        }

        // --- Phía Admin ---
        const adminChatLayout = document.getElementById('adminModalChatLayout');
        const btnAdminMobileBack = document.getElementById('btnAdminMobileBack');
        const adminUserListEl = document.getElementById('adminModalUserList');
        const adminChatBox = document.getElementById('adminModalChatMessages');
        const adminSelectedHeader = document.getElementById('adminSelectedUserHeader');
        const adminSelectedName = document.getElementById('adminSelectedUserName');
        const adminSelectedInfo = document.getElementById('adminSelectedUserInfo');
        const adminSelectedAvatar = document.getElementById('adminSelectedAvatar');
        const formAdminSend = document.getElementById('formAdminModalSend');
        const adminMsgInput = document.getElementById('adminModalInputText');
        const btnAdminSubmit = document.getElementById('btnAdminModalSubmit');

        if (btnAdminMobileBack && adminChatLayout) {
            btnAdminMobileBack.addEventListener('click', () => {
                adminChatLayout.classList.remove('is-mobile-chat-open');
            });
        }

        bindChatInputControls(adminMsgInput, btnAdminSubmit);

        async function loadAdminConversations(isInitialOpen = false) {
            if (!adminUserListEl) return;
            try {
                const res = await fetch('/api/messages/conversations');
                const data = await res.json();
                if (data.success && Array.isArray(data.conversations)) {
                    updateUnreadBadges(data.total_unread);
                    renderAdminConversations(data.conversations, isInitialOpen);
                }
            } catch (e) {
                console.error(e);
            }
        }

        function renderAdminConversations(conversations, isInitialOpen = false) {
            if (!adminUserListEl) return;
            adminUserListEl.innerHTML = '';
            if (conversations.length === 0) {
                adminUserListEl.innerHTML = '<div class="empty-conversations-notice"><p>Chưa có học viên nào gửi tin nhắn.</p></div>';
                return;
            }

            conversations.forEach(c => {
                const item = document.createElement('div');
                const isSelected = (activeAdminUserId === parseInt(c.user_id));
                const unread = parseInt(c.unread_count) || 0;
                item.className = `admin-user-item ${isSelected ? 'active' : ''} ${unread > 0 ? 'has-unread' : ''}`.trim();
                item.setAttribute('data-user-id', c.user_id);
                item.innerHTML = `
                    <div class="user-item-avatar">${(c.username || 'U').charAt(0).toUpperCase()}</div>
                    <div class="user-item-content">
                        <div class="user-item-top">
                            <span class="user-item-name">@${escapeChatHtml(c.username)}</span>
                            <span class="user-item-time">${formatChatListTime(c.last_message_at)}</span>
                        </div>
                        <div class="user-item-bottom">
                            <span class="user-item-snippet">${c.last_sender_role === 'admin' ? '<strong>Bạn:</strong> ' : ''}${escapeChatHtml((c.last_message || '').slice(0, 60))}</span>
                            ${unread > 0 ? `<span class="user-item-unread-badge">${unread}</span>` : ''}
                        </div>
                    </div>
                `;
                item.addEventListener('click', () => {
                    selectAdminUser(parseInt(c.user_id), c.username, true);
                });
                adminUserListEl.appendChild(item);
            });

            // Trên desktop tự chọn hội thoại đầu tiên; trên mobile giữ ở màn hình danh sách để người dùng chủ động chọn
            if (!activeAdminUserId && conversations.length > 0 && window.innerWidth > 768) {
                selectAdminUser(parseInt(conversations[0].user_id), conversations[0].username, false);
            }
        }

        async function selectAdminUser(userId, username, openMobilePanel = true) {
            const isSwitchingUser = activeAdminUserId !== userId;
            activeAdminUserId = userId;
            activeAdminUserName = username;
            if (isSwitchingUser) lastAdminRenderSig = '';

            if (openMobilePanel && adminChatLayout && window.innerWidth <= 768) {
                adminChatLayout.classList.add('is-mobile-chat-open');
            }

            // Highlight trong danh sách
            if (adminUserListEl) {
                adminUserListEl.querySelectorAll('.admin-user-item').forEach(el => {
                    if (parseInt(el.getAttribute('data-user-id')) === userId) {
                        el.classList.add('active');
                        el.classList.remove('has-unread');
                        const badge = el.querySelector('.user-item-unread-badge');
                        if (badge) badge.remove();
                    } else {
                        el.classList.remove('active');
                    }
                });
            }

            // Hiển thị header và form
            if (adminSelectedHeader) {
                adminSelectedHeader.style.display = 'flex';
                adminSelectedName.textContent = '@' + username;
                adminSelectedAvatar.textContent = username.charAt(0).toUpperCase();
                adminSelectedInfo.textContent = `Học viên #${userId}`;
            }
            if (formAdminSend) {
                formAdminSend.style.display = 'block';
                autoResizeChatTextarea(adminMsgInput);
                syncChatSubmitButton(adminMsgInput, btnAdminSubmit);
            }

            // Tải tin nhắn của user này và cuộn xuống cuối hội thoại
            try {
                const res = await fetch(`/api/messages?user_id=${userId}`);
                const data = await res.json();
                if (data.success && Array.isArray(data.messages)) {
                    renderAdminMessages(data.messages, username, true);
                    updateUnreadBadges(data.total_unread);
                }
            } catch (e) {
                console.error(e);
            }
        }

        if (adminChatBox && btnAdminNewMsgJump) {
            btnAdminNewMsgJump.addEventListener('click', () => {
                btnAdminNewMsgJump.style.display = 'none';
                scrollChatToBottom(adminChatBox);
            });
            adminChatBox.addEventListener('scroll', () => {
                if (isNearChatBottom(adminChatBox)) btnAdminNewMsgJump.style.display = 'none';
            });
        }

        function renderAdminMessages(messages, username, forceScroll = false) {
            if (!adminChatBox) return;
            const sig = getMessagesSignature(messages);
            if (!forceScroll && sig === lastAdminRenderSig && adminChatBox.children.length > 0) {
                return;
            }
            const shouldScroll = forceScroll || isNearChatBottom(adminChatBox);
            const hasPreviousRender = !forceScroll && seenAdminMsgIds.size > 0;
            let hasNewIncoming = false;
            lastAdminRenderSig = sig;

            adminChatBox.innerHTML = '';
            if (messages.length === 0) {
                if (btnAdminNewMsgJump) btnAdminNewMsgJump.style.display = 'none';
                adminChatBox.innerHTML = '<div class="empty-chat-state"><p>Chưa có tin nhắn nào trong hội thoại này.</p></div>';
                return;
            }

            messages.forEach(msg => {
                const isAdmin = (msg.sender_role === 'admin');
                const msgKey = `${activeAdminUserId}:${msg.id}`;
                const isNewArrival = hasPreviousRender && !seenAdminMsgIds.has(msgKey) && !isAdmin;
                if (isNewArrival) hasNewIncoming = true;
                seenAdminMsgIds.add(msgKey);

                const row = document.createElement('div');
                row.className = `chat-message-row ${isAdmin ? 'row-sent' : 'row-received'}`;
                row.setAttribute('data-msg-id', msg.id);
                const timeStr = formatChatBubbleTime(msg.created_at);
                const statusHtml = isAdmin ? `<div class="bubble-status">${parseInt(msg.is_read) === 1 ? '<span class="status-read">✓ Học viên đã đọc</span>' : '<span class="status-sent">Đã gửi</span>'}</div>` : '';

                row.innerHTML = `
                    <div class="chat-bubble ${isAdmin ? 'bubble-admin-sent' : 'bubble-user-received'} ${isNewArrival ? 'is-new-arrival' : ''}">
                        <div class="bubble-header">
                            <span class="bubble-sender">${isAdmin ? 'Bạn (Admin)' : ('@' + escapeChatHtml(username))}</span>
                            <span class="bubble-time">${timeStr}</span>
                        </div>
                        <div class="bubble-body">${escapeChatHtml(msg.message)}</div>
                        ${statusHtml}
                    </div>
                `;
                adminChatBox.appendChild(row);
            });
            if (hasNewIncoming) {
                playChatNotificationChime();
            }
            if (shouldScroll) {
                if (btnAdminNewMsgJump) btnAdminNewMsgJump.style.display = 'none';
                scrollChatToBottom(adminChatBox);
            } else if (hasNewIncoming && btnAdminNewMsgJump) {
                btnAdminNewMsgJump.style.display = 'inline-flex';
            }
        }

        if (formAdminSend) {
            formAdminSend.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!activeAdminUserId) return;
                const msg = adminMsgInput.value.trim();
                if (!msg) return;

                adminMsgInput.disabled = true;
                syncChatSubmitButton(adminMsgInput, btnAdminSubmit, true);
                btnAdminSubmit.innerHTML = '<span>Đang gửi...</span>';

                try {
                    const res = await fetch('/api/messages/send', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ user_id: activeAdminUserId, message: msg })
                    });
                    const text = await res.text();
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch(pe) {
                        throw new Error('Lỗi từ máy chủ (HTTP ' + res.status + ')');
                    }
                    if (data.success && data.message) {
                        const emptyNotice = adminChatBox.querySelector('.empty-chat-state');
                        if (emptyNotice) emptyNotice.remove();

                        const row = document.createElement('div');
                        row.className = 'chat-message-row row-sent';
                        row.setAttribute('data-msg-id', data.message.id);
                        row.innerHTML = `
                            <div class="chat-bubble bubble-admin-sent">
                                <div class="bubble-header">
                                    <span class="bubble-sender">Bạn (Admin)</span>
                                    <span class="bubble-time">${formatChatBubbleTime(data.message.created_at)}</span>
                                </div>
                                <div class="bubble-body">${escapeChatHtml(data.message.message)}</div>
                                <div class="bubble-status"><span class="status-sent">Đã gửi</span></div>
                            </div>
                        `;
                        adminChatBox.appendChild(row);
                        adminMsgInput.value = '';
                        autoResizeChatTextarea(adminMsgInput);
                        lastAdminRenderSig = '';
                        scrollChatToBottom(adminChatBox);
                    } else {
                        alert(data.message || 'Không thể gửi phản hồi.');
                    }
                } catch (err) {
                    console.error(err);
                    alert(err.message || 'Lỗi kết nối khi gửi phản hồi.');
                } finally {
                    adminMsgInput.disabled = false;
                    btnAdminSubmit.innerHTML = '<span>Gửi Phản Hồi</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>';
                    syncChatSubmitButton(adminMsgInput, btnAdminSubmit, false);
                    adminMsgInput.focus();
                }
            });

            if (adminMsgInput) {
                adminMsgInput.addEventListener('keydown', (e) => {
                    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                        e.preventDefault();
                        if (!btnAdminSubmit.disabled) {
                            formAdminSend.dispatchEvent(new Event('submit', { cancelable: true }));
                        }
                    }
                });
            }
        }

        // --- Polling chu kỳ 4 giây kiểm tra tin nhắn mới & tạo hiệu ứng nhận biết ---
        async function checkUnreadAndSync() {
            try {
                if (isCurrentAdmin) {
                    const res = await fetch('/api/messages/conversations');
                    const data = await res.json();
                    if (data.success) {
                        const convs = Array.isArray(data.conversations) ? data.conversations : [];
                        const totalUnread = parseInt(data.total_unread) || 0;
                        const unreadConv = convs.find(c => parseInt(c.unread_count) > 0);
                        const latestKey = unreadConv ? `${unreadConv.user_id}:${unreadConv.last_message_at}:${unreadConv.unread_count}` : '';

                        if (hasCompletedInitialPoll && totalUnread > 0 && latestKey && latestKey !== lastNotifiedMsgKey) {
                            const isOtherConv = !isChatModalOpen || (unreadConv && parseInt(unreadConv.user_id) !== activeAdminUserId);
                            if (isOtherConv) {
                                lastNotifiedMsgKey = latestKey;
                                playChatNotificationChime();
                                showChatToast(
                                    `Tin nhắn mới từ @${unreadConv.username}`,
                                    unreadConv.last_message || 'Vừa gửi một tin nhắn mới.',
                                    parseInt(unreadConv.user_id),
                                    unreadConv.username
                                );
                            }
                        } else if (unreadConv && !hasCompletedInitialPoll) {
                            lastNotifiedMsgKey = latestKey;
                        }

                        updateUnreadBadges(totalUnread);
                        if (isChatModalOpen) {
                            renderAdminConversations(convs, false);
                            if (activeAdminUserId) {
                                const res2 = await fetch(`/api/messages?user_id=${activeAdminUserId}`);
                                const data2 = await res2.json();
                                if (data2.success && Array.isArray(data2.messages)) {
                                    renderAdminMessages(data2.messages, activeAdminUserName, false);
                                    updateUnreadBadges(data2.total_unread);
                                }
                            }
                        }
                        hasCompletedInitialPoll = true;
                    }
                } else {
                    const url = isChatModalOpen ? '/api/messages' : '/api/messages?poll=1';
                    const res = await fetch(url);
                    const data = await res.json();
                    if (data.success) {
                        const msgs = data.messages || [];
                        if (!isChatModalOpen) {
                            const unreadMsgs = msgs.filter(m => m.sender_role === 'admin' && parseInt(m.is_read) === 0);
                            const unread = unreadMsgs.length;
                            const latestUnread = unread > 0 ? unreadMsgs[unreadMsgs.length - 1] : null;
                            const latestKey = latestUnread ? `u:${latestUnread.id}:${unread}` : '';

                            if (hasCompletedInitialPoll && unread > 0 && latestKey && latestKey !== lastNotifiedMsgKey) {
                                lastNotifiedMsgKey = latestKey;
                                playChatNotificationChime();
                                showChatToast(
                                    'Phản hồi mới từ Quản Trị Viên',
                                    latestUnread.message || 'Admin vừa trả lời tin nhắn của bạn.'
                                );
                            } else if (latestUnread && !hasCompletedInitialPoll) {
                                lastNotifiedMsgKey = latestKey;
                            }
                            updateUnreadBadges(unread);
                        } else {
                            renderUserMessages(msgs, false);
                            updateUnreadBadges(0);
                            hideChatToast();
                        }
                        hasCompletedInitialPoll = true;
                    }
                }
            } catch (e) {
                // bỏ qua lỗi gián đoạn mạng ngầm
            }
        }

        // Khởi động kiểm tra badge ngay khi tải trang và lặp lại mỗi 4 giây
        checkUnreadAndSync();
        setInterval(checkUnreadAndSync, 4000);

        // ==============================================
        // CỬA HÀNG KHUNG AVATAR GAMING (DROPDOWN POPUP)
        // ==============================================
        const frameShopBackdrop = document.getElementById('modalAvatarFrameShopBackdrop');
        const frameShopDialog = document.getElementById('modalAvatarFrameShopDialog');
        const frameShopShowcaseCard = document.getElementById('frameShopShowcaseCard');
        const btnOpenFrameShop = document.getElementById('btnOpenAvatarFrameShop');
        const btnMobileFrameShop = document.getElementById('btnMobileAvatarFrameShop');
        const btnCloseFrameShop = document.getElementById('btnCloseFrameShopModal');
        const frameShopPointsValue = document.getElementById('frameShopPointsValue');
        const frameShopPointsBreakdown = document.getElementById('frameShopPointsBreakdown');
        const frameShopEquippedBadge = document.getElementById('frameShopEquippedBadge');
        const frameShopPreviewAvatar = document.getElementById('frameShopPreviewAvatar');
        const frameShopPreviewStatus = document.getElementById('frameShopPreviewStatus');
        const frameShopPreviewRarity = document.getElementById('frameShopPreviewRarity');
        const frameShopPreviewName = document.getElementById('frameShopPreviewName');
        const frameShopPreviewDesc = document.getElementById('frameShopPreviewDesc');
        const frameShopPreviewActions = document.getElementById('frameShopPreviewActions');
        const frameShopTabs = document.getElementById('frameShopTabs');
        const tabCountAll = document.getElementById('tabCountAll');
        const tabCountOwned = document.getElementById('tabCountOwned');
        const tabCountUnowned = document.getElementById('tabCountUnowned');
        const frameShopAlert = document.getElementById('frameShopAlert');
        const frameShopGrid = document.getElementById('frameShopGrid');

        let frameShopState = null;
        let selectedPreviewFrameKey = <?= json_encode($equippedAvatarFrame ?: 'silver_music') ?>;
        let hoveredFrameKey = null;
        let activeShopTab = 'all';
        let isFrameActionBusy = false;

        function buildSvgArtwork(key, idPrefix) {
            switch (key) {
                case 'silver_music':
                    return `<svg class="af-svg-art af-art-silver-music" viewBox="0 0 120 120" fill="none">`
                        + `<defs><linearGradient id="${idPrefix}_grad" x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">`
                        + `<stop offset="0%" stop-color="#F8FAFC"/><stop offset="35%" stop-color="#94A3B8"/><stop offset="65%" stop-color="#E2E8F0"/><stop offset="100%" stop-color="#38BDF8"/></linearGradient></defs>`
                        + `<circle cx="60" cy="60" r="44.5" stroke="url(#${idPrefix}_grad)" stroke-width="5"/>`
                        + `<circle class="af-spin-cw" cx="60" cy="60" r="44.5" stroke="#38BDF8" stroke-width="3" stroke-linecap="round" stroke-dasharray="48 232"/>`
                        + `<circle cx="60" cy="60" r="48.5" stroke="#CBD5E1" stroke-width="1" stroke-opacity="0.7" stroke-dasharray="3 5"/>`
                        + `<g class="af-note af-note-1"><path d="M16 74V61l9-3v10" stroke="#0284C7" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="13.5" cy="74.5" r="3" fill="#38BDF8"/><circle cx="22.5" cy="71" r="3" fill="#0EA5E9"/></g>`
                        + `<g class="af-note af-note-2"><path d="M101 52V39l7-2.5v10" stroke="#0EA5E9" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="98.5" cy="52.5" r="2.8" fill="#7DD3FC"/></g>`
                        + `<circle class="af-twinkle af-tw-1" cx="24" cy="24" r="2" fill="#E0F2FE"/>`
                        + `</svg>`;

                case 'golden_crown':
                    return `<svg class="af-svg-art af-art-golden-crown" viewBox="0 0 120 120" fill="none">`
                        + `<defs><linearGradient id="${idPrefix}_gold" x1="15" y1="10" x2="105" y2="110" gradientUnits="userSpaceOnUse">`
                        + `<stop offset="0%" stop-color="#FEF08A"/><stop offset="45%" stop-color="#F59E0B"/><stop offset="100%" stop-color="#B45309"/></linearGradient></defs>`
                        + `<circle cx="60" cy="60" r="44.5" stroke="url(#${idPrefix}_gold)" stroke-width="5.5"/>`
                        + `<circle class="af-spin-cw" cx="60" cy="60" r="48.5" stroke="#FDE047" stroke-width="2" stroke-dasharray="36 42 12 42" stroke-linecap="round"/>`
                        + `<g class="af-crown-bob">`
                        + `<path d="M41 20L45 7l10 7 5-10 5 10 10-7 4 13z" fill="url(#${idPrefix}_gold)" stroke="#92400E" stroke-width="1.4" stroke-linejoin="round"/>`
                        + `<rect x="42" y="18.5" width="36" height="3.5" rx="1.5" fill="#FDE047" stroke="#92400E" stroke-width="1"/>`
                        + `<circle cx="60" cy="13.5" r="2.2" fill="#EF4444"/><circle cx="48.5" cy="15.5" r="1.7" fill="#38BDF8"/><circle cx="71.5" cy="15.5" r="1.7" fill="#10B981"/>`
                        + `</g>`
                        + `<path class="af-twinkle af-tw-1" d="M18 42l2 4.5 4.5 2-4.5 2-2 4.5-2-4.5-4.5-2 4.5-2z" fill="#FEF08A"/>`
                        + `<path class="af-twinkle af-tw-2" d="M103 78l2 4.5 4.5 2-4.5 2-2 4.5-2-4.5-4.5-2 4.5-2z" fill="#FDE047"/>`
                        + `<path class="af-twinkle af-tw-3" d="M26 92l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z" fill="#FFFFFF"/>`
                        + `</svg>`;

                case 'mystic_butterfly':
                    return `<svg class="af-svg-art af-art-mystic-butterfly" viewBox="0 0 120 120" fill="none">`
                        + `<defs><linearGradient id="${idPrefix}_mystic" x1="0" y1="120" x2="120" y2="0" gradientUnits="userSpaceOnUse">`
                        + `<stop offset="0%" stop-color="#7E22CE"/><stop offset="50%" stop-color="#C084FC"/><stop offset="100%" stop-color="#EC4899"/></linearGradient></defs>`
                        + `<circle cx="60" cy="60" r="44.5" stroke="url(#${idPrefix}_mystic)" stroke-width="5"/>`
                        + `<circle class="af-spin-ccw" cx="60" cy="60" r="48.5" stroke="#E879F9" stroke-width="1.6" stroke-dasharray="18 14 4 14" stroke-linecap="round"/>`
                        + `<g class="af-bf af-bf-main" transform="translate(96, 22) rotate(18)"><g class="af-wing-flap">`
                        + `<path d="M0 0C-5-7-13-6-11 0c1 3 6 4 10 2-4 2-6 6-3 8 3 2 5-3 4-10z" fill="#E879F9" stroke="#7E22CE" stroke-width="0.9"/>`
                        + `<path d="M0 0C5-7 13-6 11 0c-1 3-6 4-10 2 4 2 6 6 3 8-3 2-5-3-4-10z" fill="#C084FC" stroke="#7E22CE" stroke-width="0.9"/>`
                        + `</g><line x1="0" y1="-4" x2="0" y2="7" stroke="#4C1D95" stroke-width="1.5" stroke-linecap="round"/></g>`
                        + `<g class="af-bf af-bf-sub" transform="translate(20, 94) rotate(-24) scale(0.8)"><g class="af-wing-flap">`
                        + `<path d="M0 0C-5-7-13-6-11 0c1 3 6 4 10 2-4 2-6 6-3 8 3 2 5-3 4-10z" fill="#5EEAD4"/>`
                        + `<path d="M0 0C5-7 13-6 11 0c-1 3-6 4-10 2 4 2 6 6 3 8-3 2-5-3-4-10z" fill="#A855F7"/>`
                        + `</g><line x1="0" y1="-4" x2="0" y2="7" stroke="#3B0764" stroke-width="1.5" stroke-linecap="round"/></g>`
                        + `<circle class="af-mote af-m1" cx="15" cy="40" r="2.2" fill="#F0ABFC"/>`
                        + `<circle class="af-mote af-m2" cx="105" cy="72" r="2.4" fill="#A78BFA"/>`
                        + `<circle class="af-mote af-m3" cx="56" cy="11" r="2" fill="#FDE68A"/>`
                        + `</svg>`;

                case 'kitty_frame':
                    return `<svg class="af-svg-art af-art-kitty" viewBox="0 0 120 120" fill="none">`
                        + `<defs><linearGradient id="${idPrefix}_pink" x1="10" y1="10" x2="110" y2="110" gradientUnits="userSpaceOnUse">`
                        + `<stop offset="0%" stop-color="#FBCFE8"/><stop offset="50%" stop-color="#F472B6"/><stop offset="100%" stop-color="#FB7185"/></linearGradient></defs>`
                        + `<g class="af-kitty-ears">`
                        + `<path d="M23 32L20 9l19 10z" fill="#FDF2F8" stroke="#EC4899" stroke-width="2.4" stroke-linejoin="round"/><path d="M25 26L23.5 14.5l10 5.5z" fill="#F472B6"/>`
                        + `<path d="M97 32L100 9 81 19z" fill="#FDF2F8" stroke="#EC4899" stroke-width="2.4" stroke-linejoin="round"/><path d="M95 26L96.5 14.5l-10 5.5z" fill="#F472B6"/>`
                        + `</g>`
                        + `<circle cx="60" cy="60" r="44.5" stroke="url(#${idPrefix}_pink)" stroke-width="5.5"/>`
                        + `<circle cx="60" cy="60" r="48.5" stroke="#FDF2F8" stroke-width="2" stroke-dasharray="6 5"/>`
                        + `<g class="af-kitty-paw" transform="translate(95, 93) rotate(-18)">`
                        + `<ellipse cx="0" cy="3" rx="6.5" ry="5" fill="#F472B6" stroke="#FFFFFF" stroke-width="1.4"/>`
                        + `<circle cx="-5.5" cy="-4" r="2.2" fill="#F472B6" stroke="#FFFFFF" stroke-width="1"/>`
                        + `<circle cx="0" cy="-6" r="2.3" fill="#F472B6" stroke="#FFFFFF" stroke-width="1"/>`
                        + `<circle cx="5.5" cy="-4" r="2.2" fill="#F472B6" stroke="#FFFFFF" stroke-width="1"/>`
                        + `</g>`
                        + `<path class="af-heart af-h1" d="M20 82c-2-2.2-5.5-.8-5.5 2 0 2.4 3.2 4.5 5.5 6.3 2.3-1.8 5.5-3.9 5.5-6.3 0-2.8-3.5-4.2-5.5-2z" fill="#FB7185"/>`
                        + `<circle class="af-twinkle af-tw-1" cx="60" cy="11" r="2" fill="#F9A8D4"/>`
                        + `</svg>`;

                case 'angel_frame':
                    return `<svg class="af-svg-art af-art-angel" viewBox="0 0 120 120" fill="none">`
                        + `<defs><linearGradient id="${idPrefix}_sky" x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">`
                        + `<stop offset="0%" stop-color="#FFFFFF"/><stop offset="50%" stop-color="#BAE6FD"/><stop offset="100%" stop-color="#38BDF8"/></linearGradient></defs>`
                        + `<g class="af-wing-l"><path d="M17 55C6 44 2 30 9 27c4 4 8 8 10 14-5-2-9 2-6 8 3 3 6 4 6 6z" fill="#F8FAFC" stroke="#7DD3FC" stroke-width="1.6" stroke-linejoin="round"/>`
                        + `<path d="M16 64C7 59 5 49 11 48c4 2 6 6 7 11z" fill="#E0F2FE" stroke="#7DD3FC" stroke-width="1.4"/></g>`
                        + `<g class="af-wing-r"><path d="M103 55c11-11 15-25 8-28-4 4-8 8-10 14 5-2 9 2 6 8-3 3-6 4-6 6z" fill="#F8FAFC" stroke="#7DD3FC" stroke-width="1.6" stroke-linejoin="round"/>`
                        + `<path d="M104 64c9-5 11-15 5-16-4 2-6 6-7 11z" fill="#E0F2FE" stroke="#7DD3FC" stroke-width="1.4"/></g>`
                        + `<circle cx="60" cy="60" r="44.5" stroke="url(#${idPrefix}_sky)" stroke-width="5"/>`
                        + `<ellipse class="af-halo-float" cx="60" cy="9.5" rx="19" ry="4.8" stroke="#FACC15" stroke-width="3" fill="rgba(254, 240, 138, 0.2)"/>`
                        + `<path class="af-twinkle af-tw-1" d="M96 90l1.8 4 4 1.8-4 1.8-1.8 4-1.8-4-4-1.8 4-1.8z" fill="#BAE6FD"/>`
                        + `<path class="af-twinkle af-tw-2" d="M24 92l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z" fill="#FEF08A"/>`
                        + `</svg>`;

                case 'fire_dragon':
                    return `<svg class="af-svg-art af-art-fire-dragon" viewBox="0 0 120 120" fill="none">`
                        + `<defs><linearGradient id="${idPrefix}_fire" x1="0" y1="120" x2="120" y2="0" gradientUnits="userSpaceOnUse">`
                        + `<stop offset="0%" stop-color="#B91C1C"/><stop offset="48%" stop-color="#F97316"/><stop offset="100%" stop-color="#FDE047"/></linearGradient></defs>`
                        + `<path d="M35 20C28 11 26 5 33 4c2 6 7 11 12 14z" fill="#EA580C" stroke="#7C2D12" stroke-width="1.4"/>`
                        + `<path d="M85 20C92 11 94 5 87 4c-2 6-7 11-12 14z" fill="#EA580C" stroke="#7C2D12" stroke-width="1.4"/>`
                        + `<circle cx="60" cy="60" r="44.5" stroke="url(#${idPrefix}_fire)" stroke-width="5.5"/>`
                        + `<circle class="af-spin-cw" cx="60" cy="60" r="49" stroke="#FACC15" stroke-width="2.5" stroke-dasharray="28 32 14 28" stroke-linecap="round"/>`
                        + `<g class="af-flame-lick"><path d="M12 62c-5-8-1-17 4-18-1 6 3 9 2 16z" fill="#F97316"/><path d="M108 62c5-8 1-17-4-18 1 6-3 9-2 16z" fill="#FB923C"/><path d="M55 111c4-4 6-8 5-13 5 3 8 8 4 13z" fill="#FACC15"/></g>`
                        + `<circle class="af-ember af-e1" cx="22" cy="86" r="2.4" fill="#FDE047"/><circle class="af-ember af-e2" cx="98" cy="84" r="2.6" fill="#FB923C"/>`
                        + `<circle class="af-ember af-e3" cx="60" cy="10" r="2.2" fill="#FEF08A"/><circle class="af-ember af-e4" cx="15" cy="34" r="2" fill="#F97316"/>`
                        + `</svg>`;

                case 'galaxy_frame':
                    return `<svg class="af-svg-art af-art-galaxy" viewBox="0 0 120 120" fill="none">`
                        + `<defs><linearGradient id="${idPrefix}_cosmos" x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">`
                        + `<stop offset="0%" stop-color="#312E81"/><stop offset="45%" stop-color="#7C3AED"/><stop offset="80%" stop-color="#38BDF8"/><stop offset="100%" stop-color="#A855F7"/></linearGradient></defs>`
                        + `<circle cx="60" cy="60" r="44.5" stroke="url(#${idPrefix}_cosmos)" stroke-width="5.5"/>`
                        + `<ellipse class="af-spin-ccw" cx="60" cy="60" rx="52" ry="22" transform="rotate(-24 60 60)" stroke="#38BDF8" stroke-width="1.2" stroke-opacity="0.65" stroke-dasharray="5 4"/>`
                        + `<g class="af-planet-orbit"><circle cx="101" cy="33" r="6.5" fill="#6366F1" stroke="#C4B5FD" stroke-width="1.2"/><ellipse cx="101" cy="33" rx="11.5" ry="3.2" transform="rotate(-22 101 33)" stroke="#38BDF8" stroke-width="1.6" fill="none"/></g>`
                        + `<circle class="af-planet-moon" cx="19" cy="87" r="4.2" fill="#F472B6" stroke="#FCE7F3" stroke-width="1"/>`
                        + `<path class="af-twinkle af-tw-1" d="M24 22l1.8 4 4 1.8-4 1.8-1.8 4-1.8-4-4-1.8 4-1.8z" fill="#FFFFFF"/>`
                        + `<path class="af-twinkle af-tw-2" d="M96 92l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z" fill="#7DD3FC"/>`
                        + `<circle class="af-twinkle af-tw-3" cx="60" cy="9" r="2" fill="#E0E7FF"/>`
                        + `</svg>`;

                case 'neon_cyber':
                    return `<svg class="af-svg-art af-art-neon-cyber" viewBox="0 0 120 120" fill="none">`
                        + `<defs><linearGradient id="${idPrefix}_cyber" x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">`
                        + `<stop offset="0%" stop-color="#00F5D4"/><stop offset="50%" stop-color="#0EA5E9"/><stop offset="100%" stop-color="#F43F5E"/></linearGradient></defs>`
                        + `<circle cx="60" cy="60" r="44.5" stroke="url(#${idPrefix}_cyber)" stroke-width="5"/>`
                        + `<circle class="af-spin-cw" cx="60" cy="60" r="49.5" stroke="#00F5D4" stroke-width="2.2" stroke-dasharray="20 10 4 10"/>`
                        + `<circle class="af-spin-ccw" cx="60" cy="60" r="53" stroke="#F43F5E" stroke-width="1.4" stroke-dasharray="14 26" stroke-linecap="square"/>`
                        + `<path class="af-cyber-pulse" d="M22 22L14 14M98 22l8-8M22 98l-8 8M98 98l8 8" stroke="#22D3EE" stroke-width="2.2" stroke-linecap="round"/>`
                        + `<rect class="af-cyber-node" x="57" y="4" width="6" height="6" rx="1.5" fill="#00F5D4"/>`
                        + `<rect class="af-cyber-node" x="57" y="110" width="6" height="6" rx="1.5" fill="#F43F5E"/>`
                        + `</svg>`;
            }
            return '';
        }

        function buildAvatarFrameFxHtml(frameKey, scopeSuffix = 'dom') {
            if (!frameKey) return '';
            const svgMarkup = buildSvgArtwork(frameKey, `af_${frameKey}_${scopeSuffix}`);
            if (!svgMarkup) return '';
            return `<span class="avatar-frame-outer" aria-hidden="true"><span class="af-glow-layer"></span>${svgMarkup}</span>`;
        }

        function applyFrameToElement(el, frameKey, scopeSuffix = 'dom') {
            if (!el) return;
            const cleanKey = frameKey ? String(frameKey) : '';
            el.setAttribute('data-avatar-frame', cleanKey);
            el.classList.toggle('has-avatar-frame', Boolean(cleanKey));
            const oldOuter = el.querySelector('.avatar-frame-outer');
            if (oldOuter) oldOuter.remove();
            if (cleanKey) {
                el.insertAdjacentHTML('beforeend', buildAvatarFrameFxHtml(cleanKey, scopeSuffix));
            }
        }

        function syncUserAvatarFramesInDom(equippedKey) {
            document.querySelectorAll('[data-user-avatar-target="1"]').forEach((el, idx) => {
                applyFrameToElement(el, equippedKey, `hdr_${idx}`);
            });
        }

        function triggerShowcaseCelebration() {
            if (!frameShopShowcaseCard) return;
            frameShopShowcaseCard.classList.remove('is-celebrating');
            void frameShopShowcaseCard.offsetWidth;
            frameShopShowcaseCard.classList.add('is-celebrating');
            setTimeout(() => {
                frameShopShowcaseCard.classList.remove('is-celebrating');
            }, 950);
        }

        function showFrameShopAlert(message, type = 'success') {
            if (!frameShopAlert) return;
            if (!message) {
                frameShopAlert.style.display = 'none';
                frameShopAlert.textContent = '';
                return;
            }
            frameShopAlert.className = `frame-shop-alert is-${type}`;
            frameShopAlert.textContent = message;
            frameShopAlert.style.display = 'block';
        }

        function renderPreviewStage() {
            if (!frameShopState) return;
            const frames = Array.isArray(frameShopState.frames) ? frameShopState.frames : [];
            const activeKey = hoveredFrameKey || selectedPreviewFrameKey;
            const target = frames.find(f => f.key === activeKey) || frames[0];
            if (!target) return;

            applyFrameToElement(frameShopPreviewAvatar, target.key, 'preview');
            if (frameShopPreviewName) frameShopPreviewName.textContent = target.name;
            if (frameShopPreviewDesc) frameShopPreviewDesc.textContent = target.description;
            if (frameShopPreviewRarity) {
                frameShopPreviewRarity.textContent = target.rarity || 'Hiếm';
                frameShopPreviewRarity.className = `frame-rarity-badge is-${target.rarity_key || 'rare'}`;
            }

            if (frameShopPreviewStatus) {
                if (target.equipped) {
                    frameShopPreviewStatus.textContent = 'Đang trang bị';
                    frameShopPreviewStatus.className = 'frame-preview-kicker is-equipped';
                } else if (target.owned) {
                    frameShopPreviewStatus.textContent = hoveredFrameKey ? 'Xem trước nhanh • Đã sở hữu' : 'Đã sở hữu';
                    frameShopPreviewStatus.className = 'frame-preview-kicker is-owned';
                } else {
                    frameShopPreviewStatus.textContent = hoveredFrameKey
                        ? `Xem trước nhanh • ${Number(target.cost).toLocaleString('vi-VN')} điểm`
                        : `Xem trước • ${Number(target.cost).toLocaleString('vi-VN')} điểm`;
                    frameShopPreviewStatus.className = 'frame-preview-kicker';
                }
            }

            const selectedFrame = frames.find(f => f.key === selectedPreviewFrameKey) || target;
            if (frameShopPreviewActions && selectedFrame) {
                const points = Number(frameShopState.points || 0);
                if (selectedFrame.equipped) {
                    frameShopPreviewActions.innerHTML = `<button type="button" class="btn-frame-action is-unequip" data-action="unequip" data-key="${selectedFrame.key}" ${isFrameActionBusy ? 'disabled' : ''}>Tháo khung</button>`;
                } else if (selectedFrame.owned) {
                    frameShopPreviewActions.innerHTML = `<button type="button" class="btn-frame-action is-equip" data-action="equip" data-key="${selectedFrame.key}" ${isFrameActionBusy ? 'disabled' : ''}>Trang bị ngay</button>`;
                } else {
                    const canAfford = points >= Number(selectedFrame.cost || 0);
                    frameShopPreviewActions.innerHTML = `<button type="button" class="btn-frame-action is-buy" data-action="buy" data-key="${selectedFrame.key}" ${(!canAfford || isFrameActionBusy) ? 'disabled' : ''}>${canAfford ? `Đổi ngay (${Number(selectedFrame.cost).toLocaleString('vi-VN')} điểm)` : `Thiếu ${(Number(selectedFrame.cost || 0) - points).toLocaleString('vi-VN')} điểm`}</button>`;
                }
            }
        }

        function renderFrameShopUi() {
            if (!frameShopState) return;
            const points = Number(frameShopState.points || 0);
            const allFrames = Array.isArray(frameShopState.frames) ? frameShopState.frames : [];
            const ownedFrames = allFrames.filter(f => f.owned);
            const unownedFrames = allFrames.filter(f => !f.owned);

            if (tabCountAll) tabCountAll.textContent = allFrames.length;
            if (tabCountOwned) tabCountOwned.textContent = ownedFrames.length;
            if (tabCountUnowned) tabCountUnowned.textContent = unownedFrames.length;

            if (frameShopPointsValue) frameShopPointsValue.textContent = points.toLocaleString('vi-VN');
            if (frameShopPointsBreakdown) {
                const gPts = Number(frameShopState.game_points || 0).toLocaleString('vi-VN');
                const lPts = Number(frameShopState.listening_points || frameShopState.practice_points || 0).toLocaleString('vi-VN');
                frameShopPointsBreakdown.textContent = `Luyện nghe: ${lPts}đ • Thử thách: ${gPts}đ`;
            }

            if (frameShopEquippedBadge) {
                const equippedObj = allFrames.find(f => f.key === frameShopState.equipped_frame);
                frameShopEquippedBadge.textContent = equippedObj
                    ? `Đang dùng: ${equippedObj.name}`
                    : 'Đang dùng: Chưa trang bị khung';
                frameShopEquippedBadge.classList.toggle('has-frame', Boolean(equippedObj));
            }

            if (!allFrames.some(f => f.key === selectedPreviewFrameKey)) {
                selectedPreviewFrameKey = frameShopState.equipped_frame || (allFrames[0] ? allFrames[0].key : '');
            }

            renderPreviewStage();

            if (frameShopGrid) {
                let filtered = allFrames;
                if (activeShopTab === 'owned') filtered = ownedFrames;
                else if (activeShopTab === 'unowned') filtered = unownedFrames;

                if (filtered.length === 0) {
                    frameShopGrid.innerHTML = `<div class="frame-shop-empty">${activeShopTab === 'owned' ? 'Bạn chưa sở hữu khung avatar nào. Hãy tích điểm từ bài Luyện nghe và Thử thách để đổi ngay!' : 'Chúc mừng! Bạn đã sở hữu toàn bộ khung avatar trong cửa hàng.'}</div>`;
                } else {
                    const initialChar = <?= json_encode($userAvatarInitial) ?>;
                    frameShopGrid.innerHTML = filtered.map(frame => {
                        const isSelected = frame.key === selectedPreviewFrameKey;
                        const canAfford = points >= Number(frame.cost || 0);
                        let actionBtnHtml = '';
                        let statusText = '';
                        let statusClass = '';

                        if (frame.equipped) {
                            statusText = 'Đang trang bị';
                            statusClass = 'is-equipped';
                            actionBtnHtml = `<button type="button" class="btn-frame-action is-unequip" data-action="unequip" data-key="${frame.key}" ${isFrameActionBusy ? 'disabled' : ''}>Tháo khung</button>`;
                        } else if (frame.owned) {
                            statusText = 'Đã sở hữu';
                            statusClass = 'is-owned';
                            actionBtnHtml = `<button type="button" class="btn-frame-action is-equip" data-action="equip" data-key="${frame.key}" ${isFrameActionBusy ? 'disabled' : ''}>Trang bị</button>`;
                        } else {
                            statusText = 'Chưa sở hữu';
                            statusClass = 'is-unowned';
                            actionBtnHtml = `<button type="button" class="btn-frame-action is-buy" data-action="buy" data-key="${frame.key}" ${(!canAfford || isFrameActionBusy) ? 'disabled' : ''}>Đổi ngay</button>`;
                        }

                        return `
                            <div class="frame-shop-card rarity-${frame.rarity_key || 'rare'} ${isSelected ? 'is-previewing' : ''} ${frame.equipped ? 'is-equipped' : ''}" data-frame-card="${frame.key}">
                                <div class="frame-card-top">
                                    <span class="frame-rarity-badge is-${frame.rarity_key || 'rare'}">${escapeChatHtml(frame.rarity || 'Hiếm')}</span>
                                    <span class="frame-status-chip ${statusClass}">${statusText}</span>
                                </div>
                                <div class="frame-card-stage" data-action="preview" data-key="${frame.key}" title="Nhấn hoặc di chuột để xem trước">
                                    <div class="frame-card-avatar avatar-frame-host has-avatar-frame" data-avatar-frame="${frame.key}">
                                        <span class="avatar-initial-char">${escapeChatHtml(initialChar)}</span>
                                        ${buildAvatarFrameFxHtml(frame.key, `card_${frame.key}`)}
                                    </div>
                                </div>
                                <div class="frame-card-info">
                                    <div class="frame-card-title">${escapeChatHtml(frame.name)}</div>
                                    <div class="frame-card-price">${frame.owned ? 'Đã mở khóa' : `${Number(frame.cost).toLocaleString('vi-VN')} điểm`}</div>
                                </div>
                                <div class="frame-card-actions">
                                    <button type="button" class="btn-frame-preview" data-action="preview" data-key="${frame.key}">Xem trước</button>
                                    ${actionBtnHtml}
                                </div>
                            </div>
                        `;
                    }).join('');
                }
            }

            syncUserAvatarFramesInDom(frameShopState.equipped_frame || null);
        }

        async function loadFrameShopState() {
            if (frameShopGrid && !frameShopState) {
                frameShopGrid.innerHTML = '<div class="frame-shop-loading">Đang tải cửa hàng khung avatar...</div>';
            }
            try {
                const res = await fetch('/api/avatar-frames', { cache: 'no-store' });
                const data = await res.json();
                if (!data.success) {
                    showFrameShopAlert(data.message || 'Không thể tải Cửa Hàng Khung Avatar.', 'error');
                    return;
                }
                frameShopState = data;
                if (data.equipped_frame) {
                    selectedPreviewFrameKey = data.equipped_frame;
                }
                renderFrameShopUi();
            } catch (e) {
                showFrameShopAlert('Mất kết nối máy chủ khi tải khung avatar.', 'error');
            }
        }

        async function postFrameAction(endpoint, payload) {
            if (isFrameActionBusy) return;
            isFrameActionBusy = true;
            renderFrameShopUi();
            showFrameShopAlert('');
            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.state) {
                    frameShopState = data.state;
                }
                showFrameShopAlert(data.message || (data.success ? 'Thành công!' : 'Không thể thực hiện.'), data.success ? 'success' : 'error');
                if (data.success) {
                    if (payload.frame_key) {
                        selectedPreviewFrameKey = payload.frame_key;
                    }
                    triggerShowcaseCelebration();
                }
            } catch (e) {
                showFrameShopAlert('Có lỗi kết nối, vui lòng thử lại.', 'error');
            } finally {
                isFrameActionBusy = false;
                renderFrameShopUi();
            }
        }

        const openFrameShopModal = () => {
            if (userMenu) userMenu.classList.remove('show');
            closeMenu();
            if (frameShopBackdrop && frameShopDialog) {
                showFrameShopAlert('');
                hoveredFrameKey = null;
                frameShopBackdrop.style.display = 'block';
                frameShopDialog.style.display = 'flex';
                loadFrameShopState();
            }
        };

        const closeFrameShopModal = () => {
            if (frameShopBackdrop && frameShopDialog) {
                hoveredFrameKey = null;
                frameShopBackdrop.style.display = 'none';
                frameShopDialog.style.display = 'none';
            }
        };

        if (btnOpenFrameShop) btnOpenFrameShop.addEventListener('click', openFrameShopModal);
        if (btnMobileFrameShop) btnMobileFrameShop.addEventListener('click', openFrameShopModal);
        if (btnCloseFrameShop) btnCloseFrameShop.addEventListener('click', closeFrameShopModal);
        if (frameShopBackdrop) frameShopBackdrop.addEventListener('click', closeFrameShopModal);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && frameShopDialog && frameShopDialog.style.display === 'flex') {
                closeFrameShopModal();
            }
        });

        if (frameShopTabs) {
            frameShopTabs.addEventListener('click', (e) => {
                const tabBtn = e.target.closest('[data-tab]');
                if (!tabBtn) return;
                activeShopTab = tabBtn.getAttribute('data-tab') || 'all';
                frameShopTabs.querySelectorAll('.frame-tab-btn').forEach(btn => {
                    const isActive = btn === tabBtn;
                    btn.classList.toggle('is-active', isActive);
                    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
                renderFrameShopUi();
            });
        }

        if (frameShopGrid) {
            frameShopGrid.addEventListener('mouseover', (e) => {
                const card = e.target.closest('[data-frame-card]');
                if (!card) return;
                const key = card.getAttribute('data-frame-card');
                if (key && key !== hoveredFrameKey) {
                    hoveredFrameKey = key;
                    renderPreviewStage();
                }
            });
            frameShopGrid.addEventListener('mouseleave', () => {
                if (hoveredFrameKey !== null) {
                    hoveredFrameKey = null;
                    renderPreviewStage();
                }
            });
        }

        function handleFrameShopClick(e) {
            const btn = e.target.closest('[data-action]');
            if (!btn) return;
            const action = btn.getAttribute('data-action');
            const key = btn.getAttribute('data-key');
            if (!action) return;

            if (action === 'preview' && key) {
                selectedPreviewFrameKey = key;
                hoveredFrameKey = null;
                renderFrameShopUi();
            } else if (action === 'buy' && key) {
                selectedPreviewFrameKey = key;
                postFrameAction('/api/avatar-frames/buy', { frame_key: key });
            } else if (action === 'equip' && key) {
                selectedPreviewFrameKey = key;
                postFrameAction('/api/avatar-frames/equip', { frame_key: key });
            } else if (action === 'unequip') {
                postFrameAction('/api/avatar-frames/equip', { frame_key: null });
            }
        }

        if (frameShopGrid) frameShopGrid.addEventListener('click', handleFrameShopClick);
        if (frameShopPreviewActions) frameShopPreviewActions.addEventListener('click', handleFrameShopClick);

        window.addEventListener('dictaflow:pointsUpdated', () => {
            if (frameShopDialog && frameShopDialog.style.display === 'flex') {
                loadFrameShopState();
            } else {
                frameShopState = null;
            }
        });
        <?php endif; ?>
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
