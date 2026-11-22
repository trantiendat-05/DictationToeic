<?php
$pageTitle = 'Tiến Độ & Lịch Sử Luyện Tập';
require __DIR__ . '/layouts/header.php';
?>

<div class="container">
    <div class="stats-page-container">
        <div class="stats-page-header">
            <h1 class="stats-page-title">
                Tiến Độ & Lịch Sử Của Bạn
            </h1>
            <p class="stats-page-subtitle">
                Dữ liệu luyện tập được tự động đồng bộ và lưu trữ an toàn trong tài khoản của bạn. Theo dõi độ chính xác, số từ chép đúng và thời gian rèn luyện mỗi ngày.
            </p>
        </div>

        <!-- STATS OVERVIEW CARDS -->
        <div class="stats-bar stats-bar-overview">
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_sessions'] ?></div>
                <div class="stat-label">Lượt bài đã làm</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_words'] ?></div>
                <div class="stat-label">Tổng từ đã chép</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['average_accuracy'] ?>%</div>
                <div class="stat-label">Độ chính xác TB</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_time_minutes'] ?>m</div>
                <div class="stat-label">Thời gian luyện tập</div>
            </div>
        </div>

        <!-- RECENT PRACTICE SESSIONS TABLE -->
        <div class="stats-section-title-bar">
            <h2 class="stats-section-title">
                Lịch Sử Các Bài Luyện Tập Gần Đây
            </h2>
            <?php if (!empty($recentRecords)): ?>
                <span class="badge"><?= count($recentRecords) ?> BUỔI HỌC</span>
            <?php endif; ?>
        </div>

        <?php if (empty($recentRecords)): ?>
            <div class="card empty-state-card">
                <div class="empty-state-icon">📝</div>
                <h3 class="empty-state-title">Chưa có dữ liệu luyện tập nào được ghi nhận</h3>
                <p class="empty-state-desc">
                    Hãy hoàn thành bài nghe chép đầu tiên để bắt đầu ghi nhận tỷ lệ chính xác và lịch sử tiến bộ cá nhân của bạn.
                </p>
                <a href="/" class="btn btn-primary">Bắt Đầu Luyện Bài Đầu Tiên ➔</a>
            </div>
        <?php else: ?>
            <div class="stats-table-wrapper">
                <table class="stats-table">
                    <thead>
                        <tr>
                            <th>Tên Bài Học</th>
                            <th>Độ Chính Xác</th>
                            <th>Từ Đúng</th>
                            <th>Từ Sai</th>
                            <th>Thời Gian</th>
                            <th>Ngày Luyện</th>
                            <th style="text-align:right;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRecords as $rec): ?>
                            <tr>
                                <td class="table-col-title">
                                    <span class="lesson-badge-inline">2026</span>
                                    <?= htmlspecialchars($rec['lesson_title']) ?>
                                </td>
                                <td class="table-col-accuracy">
                                    <span style="font-weight:700;color: <?= $rec['accuracy_rate'] >= 80 ? 'var(--correct-color)' : ($rec['accuracy_rate'] >= 60 ? 'var(--missing-color)' : 'var(--incorrect-color)') ?>">
                                        <?= round($rec['accuracy_rate'], 1) ?>%
                                    </span>
                                </td>
                                <td class="table-col-mono"><?= $rec['correct_words'] ?></td>
                                <td class="table-col-mono text-danger"><?= $rec['incorrect_words'] ?></td>
                                <td class="table-col-mono text-muted"><?= $rec['time_spent_seconds'] ?>s</td>
                                <td class="table-col-date">
                                    <?= date('d/m/Y H:i', strtotime($rec['completed_at'])) ?>
                                </td>
                                <td class="table-col-action">
                                    <a href="/luyen-chep/<?= htmlspecialchars($rec['lesson_slug'] ?? $rec['lesson_id']) ?>" class="btn btn-sm btn-primary">
                                        Luyện Lại ➔
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="table-scroll-hint">
                ← Cuộn ngang để xem đầy đủ bảng lịch sử trên điện thoại →
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/layouts/footer.php'; ?>
