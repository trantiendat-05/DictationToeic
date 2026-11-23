<?php
$pageTitle = 'Giải Trí Tiếng Anh - Mini Games Học Tập';
require __DIR__ . '/../layouts/header.php';
?>

<div class="container entertainment-container">
    <!-- HERO SECTION -->
    <section class="entertainment-hero">
        <div class="hero-tag-badge">ENTERTAINMENT MODULE</div>
        <h1 class="hero-title">Vừa Chơi Vừa Học Tiếng Anh</h1>
        <p class="hero-subtitle">
            Khám phá 2 trò chơi tương tác giáo dục được xây dựng trực tiếp từ kho âm thanh đề thi TOEIC chuẩn bản xứ. Rèn luyện phản xạ nghe và ngữ pháp một cách tự nhiên, hứng thú.
        </p>
    </section>

    <!-- GAMES CARDS GRID -->
    <div class="games-grid">
        <!-- GAME 1: SOUND QUIZ -->
        <div class="card game-card">
            <div class="game-card-badge-row">
                <span class="badge">GAME 01</span>
                <span class="badge badge-subtle">LISTENING QUIZ</span>
            </div>
            
            <div class="game-icon-box">🎧</div>
            
            <h2 class="game-title">Sound Quiz</h2>
            <div class="game-subtitle">Trò Chơi Đoán Âm Thanh</div>
            
            <p class="game-desc">
                Lắng nghe các đoạn audio giọng đọc bản xứ chuẩn phòng thu và chọn câu trả lời chính xác nhất trong 4 phương án trắc nghiệm. Thử thách độ nhạy bén của đôi tai và phản xạ nghe hiểu tức thì.
            </p>

            <div class="game-features-list">
                <div class="game-feature-item">
                    <span class="feat-dot">✔</span> 3 cấp độ: Dễ (Easy), Vừa (Medium), Khó (Hard)
                </div>
                <div class="game-feature-item">
                    <span class="feat-dot">✔</span> Audio chuẩn không chứa tạp âm hay tiền tố A/B/C/D
                </div>
                <div class="game-feature-item">
                    <span class="feat-dot">✔</span> Có bộ đếm thời gian, chấm điểm và xem lại đáp án
                </div>
            </div>

            <div class="game-stats-mini">
                <div class="mini-stat">
                    <span class="mini-label">ĐÃ CHƠI:</span>
                    <span class="mini-val"><?= $soundStats['total_games'] ?> lượt</span>
                </div>
                <div class="mini-stat">
                    <span class="mini-label">ĐIỂM CAO NHẤT:</span>
                    <span class="mini-val font-mono"><?= number_format($soundStats['best_score']) ?></span>
                </div>
                <div class="mini-stat">
                    <span class="mini-label">ĐỘ CHÍNH XÁC:</span>
                    <span class="mini-val"><?= $soundStats['avg_accuracy'] ?>%</span>
                </div>
            </div>

            <div class="game-card-action">
                <a href="/giai-tri/sound-quiz" class="btn btn-primary btn-game-start">
                    Chơi Sound Quiz Ngay ➔
                </a>
            </div>
        </div>

        <!-- GAME 2: SENTENCE PUZZLE -->
        <div class="card game-card">
            <div class="game-card-badge-row">
                <span class="badge">GAME 02</span>
                <span class="badge badge-subtle">GRAMMAR & SYNTAX</span>
            </div>
            
            <div class="game-icon-box">🧩</div>
            
            <h2 class="game-title">Sentence Puzzle</h2>
            <div class="game-subtitle">Trò Chơi Sắp Xếp Câu</div>
            
            <p class="game-desc">
                Thử thách tư duy ngữ pháp với các từ tiếng Anh bị xáo trộn vị trí. Kéo thả hoặc nhấn chọn từ để ghép lại thành câu hoàn chỉnh đúng trật tự cú pháp và nghe lại phát âm câu hoàn chỉnh.
            </p>

            <div class="game-features-list">
                <div class="game-feature-item">
                    <span class="feat-dot">✔</span> 3 cấp độ thử thách từ câu ngắn đến câu phức
                </div>
                <div class="game-feature-item">
                    <span class="feat-dot">✔</span> Hỗ trợ cả thao tác kéo thả và nhấn chạm trên điện thoại
                </div>
                <div class="game-feature-item">
                    <span class="feat-dot">✔</span> Tự động phát âm thanh và bản dịch sau khi giải đúng
                </div>
            </div>

            <div class="game-stats-mini">
                <div class="mini-stat">
                    <span class="mini-label">ĐÃ CHƠI:</span>
                    <span class="mini-val"><?= $puzzleStats['total_games'] ?> lượt</span>
                </div>
                <div class="mini-stat">
                    <span class="mini-label">ĐIỂM CAO NHẤT:</span>
                    <span class="mini-val font-mono"><?= number_format($puzzleStats['best_score']) ?></span>
                </div>
                <div class="mini-stat">
                    <span class="mini-label">ĐỘ CHÍNH XÁC:</span>
                    <span class="mini-val"><?= $puzzleStats['avg_accuracy'] ?>%</span>
                </div>
            </div>

            <div class="game-card-action">
                <a href="/giai-tri/sentence-puzzle" class="btn btn-primary btn-game-start">
                    Chơi Sentence Puzzle Ngay ➔
                </a>
            </div>
        </div>
    </div>

    <!-- RECENT PLAY HISTORY -->
    <div class="card game-history-section">
        <div class="section-header-row">
            <div>
                <h3 class="section-title">LỊCH SỬ CHƠI GẦN ĐÂY</h3>
                <p class="section-desc">Kết quả các lượt chơi giải trí của bạn được lưu trữ tự động</p>
            </div>
            <?php if (!empty($recentGames)): ?>
                <span class="badge"><?= count($recentGames) ?> LƯỢT GẦN NHẤT</span>
            <?php endif; ?>
        </div>

        <?php if (empty($recentGames)): ?>
            <div class="empty-history-box">
                <div class="empty-icon">🎮</div>
                <h4>Bạn chưa có lượt chơi nào</h4>
                <p>Hãy chọn một trong hai trò chơi phía trên để bắt đầu thử thách và ghi danh điểm số của bạn!</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="game-history-table">
                    <thead>
                        <tr>
                            <th>TRÒ CHƠI</th>
                            <th>CẤP ĐỘ</th>
                            <th>ĐIỂM SỐ</th>
                            <th>KẾT QUẢ</th>
                            <th>ĐỘ CHÍNH XÁC</th>
                            <th>THỜI GIAN</th>
                            <th>NGÀY CHƠI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentGames as $rec): ?>
                            <tr>
                                <td>
                                    <strong><?= $rec['game_type'] === 'sound_quiz' ? 'Sound Quiz' : 'Sentence Puzzle' ?></strong>
                                </td>
                                <td>
                                    <span class="level-pill level-<?= htmlspecialchars($rec['level']) ?>">
                                        <?= strtoupper($rec['level']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="score-highlight font-mono"><?= number_format($rec['score']) ?></span>
                                </td>
                                <td>
                                    <span class="correct-tag"><?= $rec['correct_answers'] ?> đúng</span> / 
                                    <span class="wrong-tag"><?= $rec['wrong_answers'] ?> sai</span>
                                </td>
                                <td>
                                    <div class="accuracy-bar-wrapper">
                                        <div class="accuracy-bar-fill" style="width: <?= min(100, $rec['accuracy_rate']) ?>%;"></div>
                                        <span class="accuracy-text font-mono"><?= $rec['accuracy_rate'] ?>%</span>
                                    </div>
                                </td>
                                <td>
                                    <?= floor($rec['time_spent_seconds'] / 60) ?>m <?= $rec['time_spent_seconds'] % 60 ?>s
                                </td>
                                <td class="text-muted">
                                    <?= date('d/m/Y H:i', strtotime($rec['created_at'])) ?>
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
