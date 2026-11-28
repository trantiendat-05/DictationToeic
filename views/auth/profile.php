<?php
$pageTitle = 'Hồ Sơ & Thống Kê Cá Nhân';
require __DIR__ . '/../layouts/header.php';
$isAdmin = ($user['role'] ?? '') === 'admin';
?>

<div class="container profile-page">
    <div class="profile-header-card">
        <div class="profile-user-info">
            <div class="profile-avatar avatar-frame-host <?= $equippedAvatarFrame ? 'has-avatar-frame is-frame-equipped' : '' ?>"
                 data-user-avatar-target="1"
                 data-avatar-frame="<?= htmlspecialchars((string)$equippedAvatarFrame) ?>">
                <span class="avatar-initial-char"><?= strtoupper(mb_substr($user['username'] ?? $user['name'] ?? 'U', 0, 1, 'UTF-8')) ?></span>
                <?= AvatarFrame::renderFrameFxHtml($equippedAvatarFrame) ?>
            </div>
            <div class="profile-meta">
                <span class="profile-badge <?= $isAdmin ? 'profile-badge-admin' : '' ?>">
                    <?= $isAdmin ? 'QUẢN TRỊ VIÊN HỆ THỐNG' : 'THÀNH VIÊN TOEIC DICTATION' ?>
                </span>
                <h1 class="profile-name">@<?= htmlspecialchars($user['username'] ?? $user['name']) ?></h1>
                <p class="profile-email">Tiến độ được lưu an toàn trong MySQL</p>
            </div>
        </div>
        <div class="profile-header-actions">
            <a href="/dang-xuat" class="btn btn-outline btn-logout">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Đăng Xuất
            </a>
        </div>
    </div>

    <!-- THỐNG KÊ TỔNG QUAN -->
    <div class="stats-overview-grid">
        <div class="stat-card">
            <span class="stat-card-label">SỐ LƯỢT LUYỆN TẬP</span>
            <div class="stat-card-value"><?= number_format($stats['total_sessions']) ?></div>
            <span class="stat-card-sub">Lần hoàn thành bài</span>
        </div>
        <div class="stat-card">
            <span class="stat-card-label">TỔNG TỪ ĐÃ GÕ</span>
            <div class="stat-card-value"><?= number_format($stats['total_words']) ?></div>
            <span class="stat-card-sub">Từ vựng tiếng Anh</span>
        </div>
        <div class="stat-card">
            <span class="stat-card-label">ĐỘ CHÍNH XÁC TRUNG BÌNH</span>
            <div class="stat-card-value stat-highlight"><?= $stats['average_accuracy'] ?>%</div>
            <span class="stat-card-sub">Tỉ lệ gõ đúng</span>
        </div>
        <div class="stat-card">
            <span class="stat-card-label">THỜI GIAN LUYỆN TẬP</span>
            <div class="stat-card-value"><?= number_format($stats['total_time_minutes']) ?></div>
            <span class="stat-card-sub">Phút nghe chép</span>
        </div>
    </div>

    <!-- LỊCH SỬ LUYỆN TẬP GẦN ĐÂY -->
    <div class="profile-section">
        <div class="section-title-row">
            <h2 class="section-title">Lịch Sử Làm Bài Gần Đây (Lưu Trong MySQL)</h2>
            <a href="/luyen-nghe" class="btn btn-outline btn-sm">Luyện Đề Mới</a>
        </div>

        <?php if (empty($recentRecords)): ?>
            <div class="empty-state-card">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#666" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                <h3>Chưa có bài làm nào được hoàn thành</h3>
                <p>Hãy bắt đầu chọn một đề thi và luyện tập ngay. Toàn bộ điểm số sẽ được tự động lưu vào tài khoản của bạn.</p>
                <a href="/luyen-nghe" class="btn btn-primary" style="margin-top:16px;">Bắt Đầu Luyện Nghe Ngay</a>
            </div>
        <?php else: ?>
            <div class="table-responsive-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>BÀI THI</th>
                            <th>ĐỘ CHÍNH XÁC</th>
                            <th>TỪ ĐÚNG / SAI</th>
                            <th>THỜI GIAN</th>
                            <th>NGÀY HOÀN THÀNH</th>
                            <th>THAO TÁC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRecords as $rec): ?>
                            <tr>
                                <td>
                                    <div class="table-lesson-name"><?= htmlspecialchars($rec['lesson_title']) ?></div>
                                    <span class="badge badge-level"><?= htmlspecialchars($rec['lesson_level'] ?? 'B1') ?></span>
                                </td>
                                <td>
                                    <span class="accuracy-pill <?= $rec['accuracy_rate'] >= 80 ? 'pill-high' : ($rec['accuracy_rate'] >= 50 ? 'pill-med' : 'pill-low') ?>">
                                        <?= round($rec['accuracy_rate'], 1) ?>%
                                    </span>
                                </td>
                                <td>
                                    <span style="color:#059669;font-weight:600;"><?= $rec['correct_words'] ?> đúng</span> / 
                                    <span style="color:#DC2626;font-weight:600;"><?= $rec['incorrect_words'] ?> sai</span>
                                </td>
                                <td><?= round($rec['time_spent_seconds'] / 60, 1) ?> phút</td>
                                <td><?= date('d/m/Y H:i', strtotime($rec['completed_at'])) ?></td>
                                <td>
                                    <a href="/luyen-chep/<?= htmlspecialchars($rec['lesson_slug'] ?? $rec['lesson_id']) ?>" class="btn btn-outline btn-xs">Luyện Lại</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
