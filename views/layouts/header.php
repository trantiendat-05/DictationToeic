<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>DictaFlow - Luyện Nghe Chép Chính Tả Tiếng Anh</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="nav-wrapper">
                <div class="logo-area">
                    <a href="index.php" class="logo-brand">DICTATION<span style="font-weight:400;">FLOW</span></a>
                    <span class="logo-tag">TIẾNG VIỆT</span>
                </div>
                <ul class="nav-links">
                    <li><a href="index.php" class="nav-link <?= (!isset($_GET['route']) || $_GET['route'] === 'home') ? 'active' : '' ?>">Đề Thi 2026</a></li>
                    <li><a href="index.php?route=stats" class="nav-link <?= (isset($_GET['route']) && $_GET['route'] === 'stats') ? 'active' : '' ?>">Tiến Độ & Thống Kê</a></li>
                </ul>
            </div>
        </div>
    </header>
    <main class="main-content">
