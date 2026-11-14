<?php
$pageTitle = 'Tiến Độ & Lịch Sử Luyện Tập';
require __DIR__ . '/layouts/header.php';
?>

<div class="container">
    <div style="margin:40px 0 60px;">
        <div style="margin-bottom:24px;border-bottom:2px solid var(--border-dark);padding-bottom:16px;">
            <h1 style="font-size:1.8rem;font-weight:900;text-transform:uppercase;">
                Tiến Độ & Lịch Sử Luyện Tập
            </h1>
            <p style="color:var(--text-secondary);font-size:0.95rem;">
                Theo dõi độ chính xác khi chép chính tả, tốc độ gõ và mức độ chăm chỉ luyện nghe của bạn qua từng ngày.
            </p>
        </div>

        <!-- STATS OVERVIEW CARDS -->
        <div class="stats-bar" style="margin-top:0;margin-bottom:36px;">
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_sessions'] ?></div>
                <div class="stat-label">Tổng lượt luyện</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_words'] ?></div>
                <div class="stat-label">Tổng từ đã chép</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['average_accuracy'] ?>%</div>
                <div class="stat-label">Độ chính xác trung bình</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $stats['total_time_minutes'] ?>m</div>
                <div class="stat-label">Tổng thời gian luyện</div>
            </div>
        </div>

        <!-- RECENT PRACTICE SESSIONS TABLE -->
        <h2 style="font-size:1.25rem;font-weight:800;text-transform:uppercase;margin-bottom:16px;">
            Lịch Sử Các Buổi Luyện Tập Gần Đây
        </h2>

        <?php if (empty($recentRecords)): ?>
            <div class="card" style="text-align:center;padding:48px 20px;">
                <h3 style="margin-bottom:8px;">Chưa có buổi luyện tập nào</h3>
                <p style="color:var(--text-secondary);margin-bottom:20px;">Hãy hoàn thành bài nghe đầu tiên để bắt đầu lưu lại tiến trình học tập của bạn.</p>
                <a href="index.php" class="btn btn-primary">Bắt Đầu Luyện Bài Đầu Tiên ➔</a>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;border:1px solid var(--border-dark);background:#FFFFFF;font-size:0.9rem;">
                    <thead>
                        <tr style="background:var(--border-dark);color:#FFFFFF;text-align:left;text-transform:uppercase;font-size:0.75rem;letter-spacing:0.5px;">
                            <th style="padding:12px 16px;">Tên Bài Học</th>
                            <th style="padding:12px 16px;">Độ Chính Xác</th>
                            <th style="padding:12px 16px;">Từ Đúng</th>
                            <th style="padding:12px 16px;">Từ Sai</th>
                            <th style="padding:12px 16px;">Thời Gian</th>
                            <th style="padding:12px 16px;">Ngày Luyện</th>
                            <th style="padding:12px 16px;text-align:right;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRecords as $rec): ?>
                            <tr style="border-bottom:1px solid var(--border-color);">
                                <td style="padding:14px 16px;font-weight:700;">
                                    <?= htmlspecialchars($rec['lesson_title']) ?>
                                </td>
                                <td style="padding:14px 16px;font-family:var(--font-mono);font-weight:700;">
                                    <span style="color: <?= $rec['accuracy_rate'] >= 80 ? 'var(--correct-color)' : ($rec['accuracy_rate'] >= 60 ? 'var(--missing-color)' : 'var(--incorrect-color)') ?>">
                                        <?= round($rec['accuracy_rate'], 1) ?>%
                                    </span>
                                </td>
                                <td style="padding:14px 16px;font-family:var(--font-mono);">
                                    <?= $rec['correct_words'] ?>
                                </td>
                                <td style="padding:14px 16px;font-family:var(--font-mono);color:var(--incorrect-color);">
                                    <?= $rec['incorrect_words'] ?>
                                </td>
                                <td style="padding:14px 16px;font-family:var(--font-mono);color:var(--text-secondary);">
                                    <?= $rec['time_spent_seconds'] ?>s
                                </td>
                                <td style="padding:14px 16px;font-size:0.8rem;color:var(--text-muted);font-family:var(--font-mono);">
                                    <?= date('d/m/Y H:i', strtotime($rec['completed_at'])) ?>
                                </td>
                                <td style="padding:14px 16px;text-align:right;">
                                    <a href="index.php?route=practice&id=<?= $rec['lesson_id'] ?>" class="btn btn-sm btn-primary">
                                        Luyện Lại ➔
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/layouts/footer.php'; ?>
