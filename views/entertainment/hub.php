<?php
$pageTitle = 'Thử Thách Tiếng Anh - Sound Quiz & Sentence Puzzle';
require __DIR__ . '/../layouts/header.php';
?>

<div class="container entertainment-container">
    <!-- HERO SECTION -->
    <section class="entertainment-hero">
        <div class="hero-tag-badge">CHALLENGES MODULE</div>
        <h1 class="hero-title">Thử Thách Tiếng Anh</h1>
        <p class="hero-subtitle">
            Khám phá 2 thử thách tương tác giáo dục được xây dựng trực tiếp từ kho âm thanh đề thi TOEIC chuẩn bản xứ. Rèn luyện phản xạ nghe và tư duy ngữ pháp qua 2 trò chơi tính điểm độc lập.
        </p>
    </section>

    <!-- GAMES CARDS GRID (COMPACT) -->
    <div class="games-grid">
        <!-- GAME 1: SOUND QUIZ -->
        <div class="card game-card">
            <div>
                <div class="game-card-badge-row">
                    <span class="badge">GAME 01</span>
                    <span class="badge badge-subtle">LISTENING QUIZ</span>
                </div>
                
                <div class="game-icon-box">🎧</div>
                
                <h2 class="game-title">Sound Quiz</h2>
                <div class="game-subtitle">Trò Chơi Đoán Âm Thanh</div>
                
                <p class="game-desc">
                    Nghe audio bản xứ không chứa tiền tố A/B/C/D và chọn đáp án chính xác trong 4 phương án trắc nghiệm.
                </p>
            </div>

            <div>
                <div class="game-stats-mini">
                    <div class="mini-stat">
                        <span class="mini-label">ĐÃ CHƠI</span>
                        <span class="mini-val"><?= $soundStats['total_games'] ?> lượt</span>
                    </div>
                    <div class="mini-stat">
                        <span class="mini-label">ĐIỂM CAO</span>
                        <span class="mini-val font-mono"><?= number_format($soundStats['best_score']) ?></span>
                    </div>
                    <div class="mini-stat">
                        <span class="mini-label">ĐỘ CHÍNH XÁC</span>
                        <span class="mini-val"><?= $soundStats['avg_accuracy'] ?>%</span>
                    </div>
                </div>

                <div class="game-card-action">
                    <a href="/thu-thach/sound-quiz" class="btn btn-primary btn-game-start">
                        Bắt Đầu Sound Quiz ➔
                    </a>
                </div>
            </div>
        </div>

        <!-- GAME 2: SENTENCE PUZZLE -->
        <div class="card game-card">
            <div>
                <div class="game-card-badge-row">
                    <span class="badge">GAME 02</span>
                    <span class="badge badge-subtle">GRAMMAR & SYNTAX</span>
                </div>
                
                <div class="game-icon-box">🧩</div>
                
                <h2 class="game-title">Sentence Puzzle</h2>
                <div class="game-subtitle">Trò Chơi Sắp Xếp Câu</div>
                
                <p class="game-desc">
                    Kéo thả hoặc nhấn chọn các từ bị xáo trộn để ghép thành câu đúng ngữ pháp và luyện nghe câu mẫu.
                </p>
            </div>

            <div>
                <div class="game-stats-mini">
                    <div class="mini-stat">
                        <span class="mini-label">ĐÃ CHƠI</span>
                        <span class="mini-val"><?= $puzzleStats['total_games'] ?> lượt</span>
                    </div>
                    <div class="mini-stat">
                        <span class="mini-label">ĐIỂM CAO</span>
                        <span class="mini-val font-mono"><?= number_format($puzzleStats['best_score']) ?></span>
                    </div>
                    <div class="mini-stat">
                        <span class="mini-label">ĐỘ CHÍNH XÁC</span>
                        <span class="mini-val"><?= $puzzleStats['avg_accuracy'] ?>%</span>
                    </div>
                </div>

                <div class="game-card-action">
                    <a href="/thu-thach/sentence-puzzle" class="btn btn-primary btn-game-start">
                        Bắt Đầu Sentence Puzzle ➔
                    </a>
                </div>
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
