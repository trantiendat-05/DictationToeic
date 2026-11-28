<?php
/**
 * AvatarFrame Model
 * Manages the 8 distinct gaming animated avatar frames, real MySQL points ledger
 * synced with Listening Dictation & Entertainment Games, ownership & equipped state.
 */

require_once __DIR__ . '/../config/database.php';

class AvatarFrame {
    private static bool $tablesEnsured = false;

    private const LEGACY_KEY_MAP = [
        'border_light' => 'silver_music',
        'twinkle_stars' => 'golden_crown',
        'flutter_butterflies' => 'mystic_butterfly',
        'moving_sparks' => 'fire_dragon',
        'neon_pulse' => 'neon_cyber',
    ];

    /**
     * 8 khung avatar gaming độc lập với thiết kế & animation riêng biệt
     */
    public const CATALOG = [
        'silver_music' => [
            'key' => 'silver_music',
            'name' => 'Silver Music',
            'description' => 'Khung bạc ánh kim khắc họa nhịp điệu âm nhạc với nốt nhạc bay lên và ánh sáng xanh chạy quanh viền.',
            'effect_label' => 'Nốt nhạc & ánh sáng chạy viền',
            'rarity' => 'Hiếm',
            'rarity_key' => 'rare',
            'cost' => 100,
            'accent' => '#38BDF8',
        ],
        'golden_crown' => [
            'key' => 'golden_crown',
            'name' => 'Golden Crown',
            'description' => 'Khung vàng hoàng gia nổi bật với vương miện đính ngọc ở đỉnh, ngôi sao lấp lánh và hào quang vàng chuyển động.',
            'effect_label' => 'Vương miện & sao lấp lánh',
            'rarity' => 'Sử thi',
            'rarity_key' => 'epic',
            'cost' => 300,
            'accent' => '#F59E0B',
        ],
        'mystic_butterfly' => [
            'key' => 'mystic_butterfly',
            'name' => 'Mystic Butterfly',
            'description' => 'Khung tím huyền bí mang đôi bướm vỗ cánh bay lượn quanh avatar cùng các hạt ma thuật phát sáng.',
            'effect_label' => 'Bướm bay & hạt sáng',
            'rarity' => 'Sử thi',
            'rarity_key' => 'epic',
            'cost' => 600,
            'accent' => '#A855F7',
        ],
        'kitty_frame' => [
            'key' => 'kitty_frame',
            'name' => 'Kitty Frame',
            'description' => 'Khung mèo pastel dễ thương với tai mèo nhọn ở đỉnh, dấu chân mèo tinh nghịch và tim lấp lánh.',
            'effect_label' => 'Tai mèo & dấu chân đáng yêu',
            'rarity' => 'Cực hiếm',
            'rarity_key' => 'special',
            'cost' => 800,
            'accent' => '#F472B6',
        ],
        'angel_frame' => [
            'key' => 'angel_frame',
            'name' => 'Angel Frame',
            'description' => 'Khung thiên thần thanh khiết với đôi cánh trắng vỗ nhẹ hai bên và vòng hào quang vàng tỏa sáng.',
            'effect_label' => 'Cánh thiên thần & hào quang',
            'rarity' => 'Cực hiếm',
            'rarity_key' => 'special',
            'cost' => 800,
            'accent' => '#38BDF8',
        ],
        'fire_dragon' => [
            'key' => 'fire_dragon',
            'name' => 'Fire Dragon',
            'description' => 'Khung rồng lửa uy lực với cặp sừng rồng, vòng lửa chuyển động rực cháy và tia lửa bay không ngừng.',
            'effect_label' => 'Sừng rồng, lửa & tia lửa bay',
            'rarity' => 'Huyền thoại',
            'rarity_key' => 'legendary',
            'cost' => 1000,
            'accent' => '#EA580C',
        ],
        'galaxy_frame' => [
            'key' => 'galaxy_frame',
            'name' => 'Galaxy Frame',
            'description' => 'Khung vũ trụ sâu thẳm với hành tinh có vành đai xoay quanh quỹ đạo và chòm sao lấp lánh.',
            'effect_label' => 'Hành tinh xoay & chòm sao',
            'rarity' => 'Huyền thoại',
            'rarity_key' => 'legendary',
            'cost' => 1200,
            'accent' => '#6366F1',
        ],
        'neon_cyber' => [
            'key' => 'neon_cyber',
            'name' => 'Neon Cyber',
            'description' => 'Khung công nghệ tương lai với vòng radar HUD kép xoay ngược chiều và ánh sáng neon xanh nhấp nháy.',
            'effect_label' => 'HUD công nghệ & neon nhấp nháy',
            'rarity' => 'Thần thoại',
            'rarity_key' => 'mythic',
            'cost' => 1500,
            'accent' => '#06B6D4',
        ],
    ];

    public static function normalizeFrameKey(?string $frameKey): ?string {
        if ($frameKey === null) {
            return null;
        }
        $clean = trim($frameKey);
        if ($clean === '') {
            return null;
        }
        if (isset(self::LEGACY_KEY_MAP[$clean])) {
            $clean = self::LEGACY_KEY_MAP[$clean];
        }
        return isset(self::CATALOG[$clean]) ? $clean : null;
    }

    /**
     * Tự động khởi tạo / nâng cấp các bảng MySQL cho Frame Shop & Point Ledger
     */
    public static function ensureTablesExists(bool $force = false): void {
        if (self::$tablesEnsured && !$force) {
            return;
        }
        try {
            $db = Database::getConnection();

            $db->exec("CREATE TABLE IF NOT EXISTS user_avatar_frames (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                frame_key VARCHAR(64) NOT NULL,
                cost_paid INT NOT NULL DEFAULT 0,
                purchased_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_frame (user_id, frame_key),
                INDEX idx_user_id (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $db->exec("CREATE TABLE IF NOT EXISTS user_avatar_settings (
                user_id INT PRIMARY KEY,
                total_points INT NOT NULL DEFAULT 0,
                equipped_frame VARCHAR(64) NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Bổ sung cột total_points nếu bảng đã tồn tại từ bản trước
            try {
                $colCheck = $db->query("SHOW COLUMNS FROM user_avatar_settings LIKE 'total_points'");
                if ($colCheck && $colCheck->rowCount() === 0) {
                    $db->exec("ALTER TABLE user_avatar_settings ADD COLUMN total_points INT NOT NULL DEFAULT 0 AFTER user_id");
                }
            } catch (Throwable $ignore) {
            }

            $db->exec("CREATE TABLE IF NOT EXISTS user_point_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                source_type VARCHAR(40) NOT NULL,
                source_ref VARCHAR(120) NOT NULL,
                points INT NOT NULL DEFAULT 0,
                description VARCHAR(255) NOT NULL DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_source (user_id, source_ref),
                INDEX idx_user_created (user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            self::$tablesEnsured = true;
        } catch (Throwable $e) {
            error_log('AvatarFrame::ensureTablesExists failed: ' . $e->getMessage());
        }
    }

    /**
     * Đồng bộ hóa idempotent tất cả nguồn điểm thực tế của user vào user_point_logs
     * (Game thử thách, Lịch sử hoàn thành bài, Giao dịch mua khung) và cập nhật total_points.
     *
     * @return array{total_points:int, earned_points:int, spent_points:int, game_points:int, listening_points:int}
     */
    private static function syncLedgerAndGetBreakdown(PDO $db, int $userId): array {
        $uidStr = (string)$userId;

        // 1. Đồng bộ điểm từ game_records (Sound Quiz, Sentence Puzzle)
        try {
            $stmtGames = $db->prepare('SELECT id, game_type, score FROM game_records WHERE user_id = ? AND score > 0');
            $stmtGames->execute([$uidStr]);
            $gameRows = $stmtGames->fetchAll(PDO::FETCH_ASSOC);
            if ($gameRows) {
                $insGame = $db->prepare('
                    INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at)
                    VALUES (?, "game", ?, ?, ?, NOW())
                ');
                foreach ($gameRows as $g) {
                    $ref = 'game:' . (int)$g['id'];
                    $label = 'Thử thách ' . ($g['game_type'] ?? 'game');
                    $insGame->execute([$userId, $ref, max(0, (int)$g['score']), $label]);
                }
            }
        } catch (Throwable $e) {
            // Bỏ qua nếu bảng game_records chưa có
        }

        // 2. Đồng bộ điểm từ practice_records hiện có (+correct_words cho mỗi lần hoàn thành)
        try {
            $stmtPrac = $db->prepare('SELECT id, lesson_id, correct_words FROM practice_records WHERE user_id = ? AND correct_words > 0');
            $stmtPrac->execute([$uidStr]);
            $pracRows = $stmtPrac->fetchAll(PDO::FETCH_ASSOC);
            if ($pracRows) {
                $insPrac = $db->prepare('
                    INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at)
                    VALUES (?, "listening_record", ?, ?, ?, NOW())
                ');
                foreach ($pracRows as $p) {
                    $ref = 'prac:' . (int)$p['id'];
                    $pts = max(1, (int)$p['correct_words']);
                    $insPrac->execute([$userId, $ref, $pts, 'Hoàn thành bài nghe #' . (int)$p['lesson_id']]);
                }
            }
        } catch (Throwable $e) {
            // Bỏ qua nếu bảng practice_records chưa có
        }

        // 3. Đồng bộ lịch sử tiêu điểm mua khung (nếu có bản ghi trước khi dùng ledger)
        try {
            $stmtFrames = $db->prepare('SELECT frame_key, cost_paid FROM user_avatar_frames WHERE user_id = ? AND cost_paid > 0');
            $stmtFrames->execute([$userId]);
            $frameRows = $stmtFrames->fetchAll(PDO::FETCH_ASSOC);
            if ($frameRows) {
                $insSpend = $db->prepare('
                    INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at)
                    VALUES (?, "frame_purchase", ?, ?, ?, NOW())
                ');
                foreach ($frameRows as $fr) {
                    $rawKey = (string)$fr['frame_key'];
                    $ref = 'buy:' . $rawKey;
                    $insSpend->execute([$userId, $ref, -abs((int)$fr['cost_paid']), 'Đổi khung ' . $rawKey]);
                }
            }
        } catch (Throwable $e) {
        }

        // 4. Tính tổng từ ledger thực tế
        $stmtAgg = $db->prepare('
            SELECT
                COALESCE(SUM(CASE WHEN points > 0 THEN points ELSE 0 END), 0) AS earned_points,
                COALESCE(SUM(CASE WHEN points < 0 THEN -points ELSE 0 END), 0) AS spent_points,
                COALESCE(SUM(CASE WHEN source_type = "game" AND points > 0 THEN points ELSE 0 END), 0) AS game_points,
                COALESCE(SUM(CASE WHEN source_type IN ("listening_sentence", "listening_record") AND points > 0 THEN points ELSE 0 END), 0) AS listening_points
            FROM user_point_logs
            WHERE user_id = ?
        ');
        $stmtAgg->execute([$userId]);
        $agg = $stmtAgg->fetch(PDO::FETCH_ASSOC) ?: [];

        $earned = max(0, (int)($agg['earned_points'] ?? 0));
        $spent = max(0, (int)($agg['spent_points'] ?? 0));
        $totalPoints = max(0, $earned - $spent);

        // Cập nhật total_points về bảng user_avatar_settings
        try {
            $stmtSyncTotal = $db->prepare('
                INSERT INTO user_avatar_settings (user_id, total_points, updated_at)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE total_points = VALUES(total_points), updated_at = NOW()
            ');
            $stmtSyncTotal->execute([$userId, $totalPoints]);
        } catch (Throwable $ignore) {
        }

        return [
            'total_points' => $totalPoints,
            'earned_points' => $earned,
            'spent_points' => $spent,
            'game_points' => max(0, (int)($agg['game_points'] ?? 0)),
            'listening_points' => max(0, (int)($agg['listening_points'] ?? 0)),
        ];
    }

    /**
     * Cộng điểm thực tế vào MySQL khi trả lời đúng câu hỏi luyện nghe (idempotent theo từng câu)
     *
     * @return array{points_awarded:int, total_points:int}
     */
    public static function awardListeningResults(int $userId, int $lessonId, array $results): array {
        if ($userId <= 0 || $lessonId <= 0 || empty($results)) {
            return ['points_awarded' => 0, 'total_points' => 0];
        }

        self::ensureTablesExists();
        $db = Database::getConnection();
        $awardedNow = 0;

        try {
            $stmtIns = $db->prepare('
                INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at)
                VALUES (?, "listening_sentence", ?, ?, ?, NOW())
            ');

            foreach ($results as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $sentIndex = isset($item['index']) ? (int)$item['index'] : -1;
                $accuracy = (int)($item['accuracy'] ?? 0);
                $correctWords = (int)($item['correctWords'] ?? 0);

                if ($sentIndex < 0 || $correctWords <= 0 || $accuracy < 60) {
                    continue;
                }

                // +10 điểm nếu đạt >= 80%, +5 điểm nếu đạt >= 60%
                $pts = ($accuracy >= 80) ? 10 : 5;
                $ref = 'listen:' . $lessonId . ':s:' . $sentIndex;
                $desc = 'Trả lời đúng câu ' . ($sentIndex + 1) . ' (Bài #' . $lessonId . ')';

                $stmtIns->execute([$userId, $ref, $pts, $desc]);
                if ($stmtIns->rowCount() > 0) {
                    $awardedNow += $pts;
                }
            }

            $breakdown = self::syncLedgerAndGetBreakdown($db, $userId);
            return [
                'points_awarded' => $awardedNow,
                'total_points' => $breakdown['total_points'],
            ];
        } catch (Throwable $e) {
            error_log('AvatarFrame::awardListeningResults failed: ' . $e->getMessage());
            return ['points_awarded' => 0, 'total_points' => 0];
        }
    }

    /**
     * Cộng điểm thưởng hoàn thành bài luyện nghe
     */
    public static function awardPracticeCompletion(int $userId, int $recordId, int $correctWords): array {
        if ($userId <= 0 || $recordId <= 0) {
            return ['points_awarded' => 0, 'total_points' => 0];
        }

        self::ensureTablesExists();
        $db = Database::getConnection();

        try {
            $bonus = max(1, $correctWords);
            $stmt = $db->prepare('
                INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at)
                VALUES (?, "listening_record", ?, ?, ?, NOW())
            ');
            $stmt->execute([$userId, 'prac:' . $recordId, $bonus, 'Hoàn thành bài nghe (#' . $recordId . ')']);
            $awardedNow = ($stmt->rowCount() > 0) ? $bonus : 0;
            $breakdown = self::syncLedgerAndGetBreakdown($db, $userId);

            return [
                'points_awarded' => $awardedNow,
                'total_points' => $breakdown['total_points'],
            ];
        } catch (Throwable $e) {
            error_log('AvatarFrame::awardPracticeCompletion failed: ' . $e->getMessage());
            return ['points_awarded' => 0, 'total_points' => 0];
        }
    }

    /**
     * Lấy key khung đang trang bị hợp lệ của người dùng (dùng cho header/profile)
     */
    public static function getEquippedFrame(int $userId): ?string {
        if ($userId <= 0) {
            return null;
        }
        try {
            self::ensureTablesExists();
            $db = Database::getConnection();

            $stmtSet = $db->prepare('SELECT equipped_frame FROM user_avatar_settings WHERE user_id = ? LIMIT 1');
            $stmtSet->execute([$userId]);
            $rawEquipped = $stmtSet->fetchColumn();
            if (!is_string($rawEquipped) || trim($rawEquipped) === '') {
                return null;
            }

            $normalized = self::normalizeFrameKey($rawEquipped);
            if ($normalized === null) {
                return null;
            }

            // Kiểm tra quyền sở hữu (chấp nhận key hiện tại hoặc key legacy tương ứng)
            $candidates = [$normalized];
            foreach (self::LEGACY_KEY_MAP as $oldK => $newK) {
                if ($newK === $normalized) {
                    $candidates[] = $oldK;
                }
            }
            $placeholders = implode(',', array_fill(0, count($candidates), '?'));
            $stmtOwn = $db->prepare("SELECT 1 FROM user_avatar_frames WHERE user_id = ? AND frame_key IN ({$placeholders}) LIMIT 1");
            $stmtOwn->execute(array_merge([$userId], $candidates));
            if ($stmtOwn->fetchColumn()) {
                return $normalized;
            }
        } catch (Throwable $e) {
            error_log('AvatarFrame::getEquippedFrame failed: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Lấy toàn bộ trạng thái điểm, khung sở hữu, lịch sử đổi và catalog
     */
    public static function getUserState(int $userId): array {
        self::ensureTablesExists();
        $db = Database::getConnection();

        $points = self::syncLedgerAndGetBreakdown($db, $userId);

        $stmtOwned = $db->prepare('SELECT frame_key, cost_paid, purchased_at FROM user_avatar_frames WHERE user_id = ? ORDER BY purchased_at DESC');
        $stmtOwned->execute([$userId]);
        $ownedRows = $stmtOwned->fetchAll(PDO::FETCH_ASSOC);

        $ownedMap = [];
        $purchaseHistory = [];
        foreach ($ownedRows as $row) {
            $normKey = self::normalizeFrameKey((string)$row['frame_key']);
            if ($normKey !== null) {
                $ownedMap[$normKey] = $row['purchased_at'] ?? null;
                $purchaseHistory[] = [
                    'frame_key' => $normKey,
                    'frame_name' => self::CATALOG[$normKey]['name'],
                    'cost_paid' => (int)$row['cost_paid'],
                    'purchased_at' => $row['purchased_at'],
                ];
            }
        }

        $equippedFrame = self::getEquippedFrame($userId);

        $frames = [];
        foreach (self::CATALOG as $key => $meta) {
            $isOwned = isset($ownedMap[$key]);
            $frames[] = array_merge($meta, [
                'owned' => $isOwned,
                'equipped' => ($equippedFrame === $key && $isOwned),
                'purchased_at' => $ownedMap[$key] ?? null,
            ]);
        }

        return [
            'points' => $points['total_points'],
            'earned_points' => $points['earned_points'],
            'spent_points' => $points['spent_points'],
            'game_points' => $points['game_points'],
            'practice_points' => $points['listening_points'],
            'listening_points' => $points['listening_points'],
            'owned_frames' => array_keys($ownedMap),
            'equipped_frame' => $equippedFrame,
            'frames' => $frames,
            'purchase_history' => $purchaseHistory,
        ];
    }

    /**
     * Đổi khung avatar bằng điểm (atomic MySQL transaction, không cho điểm âm, không mua trùng)
     */
    public static function purchaseFrame(int $userId, string $frameKey): array {
        $normalized = self::normalizeFrameKey($frameKey);
        if ($normalized === null) {
            return ['success' => false, 'message' => 'Khung avatar không tồn tại.'];
        }

        self::ensureTablesExists();
        $db = Database::getConnection();
        $cost = (int)self::CATALOG[$normalized]['cost'];

        try {
            // Đồng bộ nguồn điểm trước khi mở transaction kiểm tra số dư
            self::syncLedgerAndGetBreakdown($db, $userId);

            $db->beginTransaction();

            // Khóa toàn bộ các dòng sở hữu khung và log điểm của tài khoản
            $stmtOwnedLock = $db->prepare('SELECT frame_key FROM user_avatar_frames WHERE user_id = ? FOR UPDATE');
            $stmtOwnedLock->execute([$userId]);
            $ownedRows = $stmtOwnedLock->fetchAll(PDO::FETCH_COLUMN);

            foreach ($ownedRows as $existingRaw) {
                if (self::normalizeFrameKey((string)$existingRaw) === $normalized) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'Bạn đã sở hữu khung avatar này rồi.'];
                }
            }

            $stmtSumLock = $db->prepare('SELECT COALESCE(SUM(points), 0) FROM user_point_logs WHERE user_id = ? FOR UPDATE');
            $stmtSumLock->execute([$userId]);
            $availablePoints = max(0, (int)$stmtSumLock->fetchColumn());

            if ($availablePoints < $cost) {
                $db->rollBack();
                $missing = $cost - $availablePoints;
                return [
                    'success' => false,
                    'message' => "Bạn còn thiếu {$missing} điểm để đổi khung " . self::CATALOG[$normalized]['name'] . ' (trả lời đúng câu luyện nghe hoặc chơi Thử thách để nhận thêm điểm).'
                ];
            }

            // Ghi nhận sở hữu khung & trừ điểm thực tế vào ledger
            $stmtInsFrame = $db->prepare('
                INSERT INTO user_avatar_frames (user_id, frame_key, cost_paid, purchased_at)
                VALUES (?, ?, ?, NOW())
            ');
            $stmtInsFrame->execute([$userId, $normalized, $cost]);

            $stmtInsLog = $db->prepare('
                INSERT INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at)
                VALUES (?, "frame_purchase", ?, ?, ?, NOW())
            ');
            $stmtInsLog->execute([
                $userId,
                'buy:' . $normalized,
                -$cost,
                'Đổi khung ' . self::CATALOG[$normalized]['name'],
            ]);

            $newPoints = max(0, $availablePoints - $cost);
            $stmtUpdateSettings = $db->prepare('
                INSERT INTO user_avatar_settings (user_id, total_points, updated_at)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE total_points = VALUES(total_points), updated_at = NOW()
            ');
            $stmtUpdateSettings->execute([$userId, $newPoints]);

            $db->commit();

            return [
                'success' => true,
                'message' => 'Đổi khung "' . self::CATALOG[$normalized]['name'] . '" thành công! (-' . number_format($cost, 0, ',', '.') . ' điểm)',
                'state' => self::getUserState($userId),
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('AvatarFrame::purchaseFrame failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Không thể xử lý giao dịch lúc này. Vui lòng thử lại.'];
        }
    }

    /**
     * Trang bị hoặc tháo khung avatar đã sở hữu
     */
    public static function equipFrame(int $userId, ?string $frameKey): array {
        self::ensureTablesExists();
        $db = Database::getConnection();

        if ($frameKey === null || trim($frameKey) === '') {
            $stmtClear = $db->prepare('
                INSERT INTO user_avatar_settings (user_id, equipped_frame, updated_at)
                VALUES (?, NULL, NOW())
                ON DUPLICATE KEY UPDATE equipped_frame = NULL, updated_at = NOW()
            ');
            $stmtClear->execute([$userId]);

            return [
                'success' => true,
                'message' => 'Đã tháo khung avatar.',
                'state' => self::getUserState($userId),
            ];
        }

        $normalized = self::normalizeFrameKey($frameKey);
        if ($normalized === null) {
            return ['success' => false, 'message' => 'Khung avatar không hợp lệ.'];
        }

        $candidates = [$normalized];
        foreach (self::LEGACY_KEY_MAP as $oldK => $newK) {
            if ($newK === $normalized) {
                $candidates[] = $oldK;
            }
        }
        $placeholders = implode(',', array_fill(0, count($candidates), '?'));
        $stmtCheck = $db->prepare("SELECT 1 FROM user_avatar_frames WHERE user_id = ? AND frame_key IN ({$placeholders}) LIMIT 1");
        $stmtCheck->execute(array_merge([$userId], $candidates));
        if (!$stmtCheck->fetchColumn()) {
            return ['success' => false, 'message' => 'Bạn chưa sở hữu khung avatar này.'];
        }

        $stmtUpsert = $db->prepare('
            INSERT INTO user_avatar_settings (user_id, equipped_frame, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE equipped_frame = VALUES(equipped_frame), updated_at = NOW()
        ');
        $stmtUpsert->execute([$userId, $normalized]);

        return [
            'success' => true,
            'message' => 'Đã trang bị khung "' . self::CATALOG[$normalized]['name'] . '"!',
            'state' => self::getUserState($userId),
        ];
    }

    /**
     * Render lớp khung SVG + Plasma/Lightning/Hologram/Particles ngoài cùng bao quanh 100% avatar
     * ViewBox 120x120 với vùng tròn avatar nằm chính giữa (tâm 60,60, bán kính lõi ~40.5)
     */
    public static function renderFrameFxHtml(?string $frameKey): string {
        $normalized = self::normalizeFrameKey($frameKey);
        if ($normalized === null) {
            return '';
        }

        $svg = self::buildSvgArtwork($normalized, 'af_' . $normalized);

        return '<span class="avatar-frame-outer" aria-hidden="true">'
             . '<span class="af-glow-layer"></span>'
             . '<span class="af-plasma-ring"></span>'
             . '<span class="af-holo-scan"></span>'
             . '<span class="af-energy-orbit"><i></i><i></i><i></i><i></i><i></i><i></i></span>'
             . '<span class="af-surge-ring"></span>'
             . $svg
             . '</span>';
    }

    /**
     * Trả về map SVG artwork cho toàn bộ 8 khung để JS client dùng chung 1 nguồn chuẩn
     *
     * @return array<string, string>
     */
    public static function getAllSvgArtworks(): array {
        $map = [];
        foreach (array_keys(self::CATALOG) as $key) {
            $map[$key] = self::buildSvgArtwork($key, 'af_' . $key);
        }
        return $map;
    }

    private static function buildSvgArtwork(string $key, string $idPrefix): string {
        switch ($key) {
            case 'silver_music':
                return '<svg class="af-svg-art af-art-silver-music" viewBox="0 0 120 120" fill="none">'
                    . '<defs><linearGradient id="' . $idPrefix . '_grad" x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">'
                    . '<stop offset="0%" stop-color="#F8FAFC"/><stop offset="35%" stop-color="#94A3B8"/><stop offset="70%" stop-color="#38BDF8"/><stop offset="100%" stop-color="#00F5D4"/>'
                    . '</linearGradient></defs>'
                    . '<circle cx="60" cy="60" r="44.5" stroke="url(#' . $idPrefix . '_grad)" stroke-width="5"/>'
                    . '<circle class="af-spin-cw" cx="60" cy="60" r="44.5" stroke="#00F5D4" stroke-width="3" stroke-linecap="round" stroke-dasharray="46 234"/>'
                    . '<path class="af-bolt af-bolt-1" d="M22 36l6-6 3 4 7-7M98 84l-6 6-3-4-7 7" stroke="#38BDF8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
                    . '<path class="af-bolt af-bolt-hover" d="M88 20l5-5 2 4 6-5M32 100l-5 5-2-4-6 5" stroke="#00F5D4" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'
                    . '<g class="af-note af-note-1"><path d="M15 74V60l9-3v10" stroke="#00F5D4" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12.5" cy="74.5" r="3" fill="#38BDF8"/><circle cx="21.5" cy="71" r="3" fill="#00F5D4"/></g>'
                    . '<g class="af-note af-note-2"><path d="M101 50V37l7-2.5v10" stroke="#38BDF8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="98.5" cy="50.5" r="2.8" fill="#7DD3FC"/></g>'
                    . '<g class="af-note af-note-3"><path d="M62 111v-9l6-2v7" stroke="#00F5D4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="60" cy="111.5" r="2.4" fill="#38BDF8"/></g>'
                    . '</svg>';

            case 'golden_crown':
                return '<svg class="af-svg-art af-art-golden-crown" viewBox="0 0 120 120" fill="none">'
                    . '<defs><linearGradient id="' . $idPrefix . '_gold" x1="15" y1="10" x2="105" y2="110" gradientUnits="userSpaceOnUse">'
                    . '<stop offset="0%" stop-color="#FEF08A"/><stop offset="45%" stop-color="#F59E0B"/><stop offset="100%" stop-color="#B45309"/>'
                    . '</linearGradient></defs>'
                    . '<circle cx="60" cy="60" r="44.5" stroke="url(#' . $idPrefix . '_gold)" stroke-width="5.5"/>'
                    . '<circle class="af-spin-cw" cx="60" cy="60" r="48.5" stroke="#FDE047" stroke-width="2.2" stroke-dasharray="38 36 14 40" stroke-linecap="round"/>'
                    . '<path class="af-bolt af-bolt-1" d="M14 58l4-6 4 3 5-7M106 62l-4 6-4-3-5 7" stroke="#FEF08A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
                    . '<g class="af-crown-bob">'
                    . '<path d="M40 20L44 6l11 7 5-10 5 10 11-7 4 14z" fill="url(#' . $idPrefix . '_gold)" stroke="#92400E" stroke-width="1.4" stroke-linejoin="round"/>'
                    . '<rect x="41" y="18.5" width="38" height="3.8" rx="1.6" fill="#FDE047" stroke="#92400E" stroke-width="1"/>'
                    . '<circle cx="60" cy="13" r="2.3" fill="#EF4444"/><circle cx="48" cy="15.5" r="1.8" fill="#38BDF8"/><circle cx="72" cy="15.5" r="1.8" fill="#10B981"/>'
                    . '</g>'
                    . '<g class="af-orbit-stars">'
                    . '<path class="af-twinkle af-tw-1" d="M15 44l2 4.5 4.5 2-4.5 2-2 4.5-2-4.5-4.5-2 4.5-2z" fill="#FEF08A"/>'
                    . '<path class="af-twinkle af-tw-2" d="M105 76l2 4.5 4.5 2-4.5 2-2 4.5-2-4.5-4.5-2 4.5-2z" fill="#FDE047"/>'
                    . '<path class="af-twinkle af-tw-3" d="M30 100l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z" fill="#FFFFFF"/>'
                    . '<path class="af-twinkle af-tw-2" d="M95 25l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z" fill="#FEF08A"/>'
                    . '</g>'
                    . '</svg>';

            case 'mystic_butterfly':
                return '<svg class="af-svg-art af-art-mystic-butterfly" viewBox="0 0 120 120" fill="none">'
                    . '<defs><linearGradient id="' . $idPrefix . '_mystic" x1="0" y1="120" x2="120" y2="0" gradientUnits="userSpaceOnUse">'
                    . '<stop offset="0%" stop-color="#6B21A8"/><stop offset="50%" stop-color="#C084FC"/><stop offset="100%" stop-color="#F472B6"/>'
                    . '</linearGradient></defs>'
                    . '<circle cx="60" cy="60" r="44.5" stroke="url(#' . $idPrefix . '_mystic)" stroke-width="5"/>'
                    . '<circle class="af-spin-ccw" cx="60" cy="60" r="48.5" stroke="#E879F9" stroke-width="2" stroke-dasharray="22 14 6 14" stroke-linecap="round"/>'
                    . '<path class="af-bolt af-bolt-1" d="M24 22l5-4 2 4 6-4M96 96l-5 4-2-4-6 4" stroke="#E879F9" stroke-width="2" stroke-linecap="round"/>'
                    . '<g class="af-bf af-bf-main" transform="translate(96, 22) rotate(18)"><g class="af-wing-flap">'
                    . '<path d="M0 0C-5-7-13-6-11 0c1 3 6 4 10 2-4 2-6 6-3 8 3 2 5-3 4-10z" fill="#E879F9" stroke="#7E22CE" stroke-width="0.9"/>'
                    . '<path d="M0 0C5-7 13-6 11 0c-1 3-6 4-10 2 4 2 6 6 3 8-3 2-5-3-4-10z" fill="#C084FC" stroke="#7E22CE" stroke-width="0.9"/>'
                    . '</g><line x1="0" y1="-4" x2="0" y2="7" stroke="#4C1D95" stroke-width="1.5" stroke-linecap="round"/></g>'
                    . '<g class="af-bf af-bf-sub" transform="translate(20, 94) rotate(-24) scale(0.84)"><g class="af-wing-flap">'
                    . '<path d="M0 0C-5-7-13-6-11 0c1 3 6 4 10 2-4 2-6 6-3 8 3 2 5-3 4-10z" fill="#38BDF8"/>'
                    . '<path d="M0 0C5-7 13-6 11 0c-1 3-6 4-10 2 4 2 6 6 3 8-3 2-5-3-4-10z" fill="#A855F7"/>'
                    . '</g><line x1="0" y1="-4" x2="0" y2="7" stroke="#3B0764" stroke-width="1.5" stroke-linecap="round"/></g>'
                    . '<circle class="af-mote af-m1" cx="13" cy="44" r="2.4" fill="#F0ABFC"/>'
                    . '<circle class="af-mote af-m2" cx="107" cy="70" r="2.6" fill="#C084FC"/>'
                    . '<circle class="af-mote af-m3" cx="56" cy="9" r="2.2" fill="#E879F9"/>'
                    . '</svg>';

            case 'kitty_frame':
                return '<svg class="af-svg-art af-art-kitty" viewBox="0 0 120 120" fill="none">'
                    . '<defs><linearGradient id="' . $idPrefix . '_pink" x1="10" y1="10" x2="110" y2="110" gradientUnits="userSpaceOnUse">'
                    . '<stop offset="0%" stop-color="#FBCFE8"/><stop offset="50%" stop-color="#F472B6"/><stop offset="100%" stop-color="#00F5D4"/>'
                    . '</linearGradient></defs>'
                    . '<g class="af-kitty-ears">'
                    . '<path d="M23 32L20 9l19 10z" fill="#FDF2F8" stroke="#EC4899" stroke-width="2.4" stroke-linejoin="round"/><path d="M25 26L23.5 14.5l10 5.5z" fill="#F472B6"/>'
                    . '<path d="M97 32L100 9 81 19z" fill="#FDF2F8" stroke="#EC4899" stroke-width="2.4" stroke-linejoin="round"/><path d="M95 26L96.5 14.5l-10 5.5z" fill="#F472B6"/>'
                    . '</g>'
                    . '<circle cx="60" cy="60" r="44.5" stroke="url(#' . $idPrefix . '_pink)" stroke-width="5.5"/>'
                    . '<circle class="af-spin-cw" cx="60" cy="60" r="48.5" stroke="#F472B6" stroke-width="2" stroke-dasharray="14 10 4 10"/>'
                    . '<g class="af-kitty-paw" transform="translate(95, 93) rotate(-18)">'
                    . '<ellipse cx="0" cy="3" rx="6.5" ry="5" fill="#F472B6" stroke="#FFFFFF" stroke-width="1.4"/>'
                    . '<circle cx="-5.5" cy="-4" r="2.2" fill="#F472B6" stroke="#FFFFFF" stroke-width="1"/>'
                    . '<circle cx="0" cy="-6" r="2.3" fill="#F472B6" stroke="#FFFFFF" stroke-width="1"/>'
                    . '<circle cx="5.5" cy="-4" r="2.2" fill="#F472B6" stroke="#FFFFFF" stroke-width="1"/>'
                    . '</g>'
                    . '<path class="af-heart af-h1" d="M20 82c-2-2.2-5.5-.8-5.5 2 0 2.4 3.2 4.5 5.5 6.3 2.3-1.8 5.5-3.9 5.5-6.3 0-2.8-3.5-4.2-5.5-2z" fill="#FB7185"/>'
                    . '<circle class="af-twinkle af-tw-1" cx="60" cy="11" r="2.2" fill="#F9A8D4"/>'
                    . '</svg>';

            case 'angel_frame':
                return '<svg class="af-svg-art af-art-angel" viewBox="0 0 120 120" fill="none">'
                    . '<defs><linearGradient id="' . $idPrefix . '_sky" x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">'
                    . '<stop offset="0%" stop-color="#FFFFFF"/><stop offset="50%" stop-color="#38BDF8"/><stop offset="100%" stop-color="#00F5D4"/>'
                    . '</linearGradient></defs>'
                    . '<g class="af-wing-l"><path d="M17 55C6 44 2 30 9 27c4 4 8 8 10 14-5-2-9 2-6 8 3 3 6 4 6 6z" fill="#F8FAFC" stroke="#38BDF8" stroke-width="1.6" stroke-linejoin="round"/>'
                    . '<path d="M16 64C7 59 5 49 11 48c4 2 6 6 7 11z" fill="#E0F2FE" stroke="#7DD3FC" stroke-width="1.4"/></g>'
                    . '<g class="af-wing-r"><path d="M103 55c11-11 15-25 8-28-4 4-8 8-10 14 5-2 9 2 6 8-3 3-6 4-6 6z" fill="#F8FAFC" stroke="#38BDF8" stroke-width="1.6" stroke-linejoin="round"/>'
                    . '<path d="M104 64c9-5 11-15 5-16-4 2-6 6-7 11z" fill="#E0F2FE" stroke="#7DD3FC" stroke-width="1.4"/></g>'
                    . '<circle cx="60" cy="60" r="44.5" stroke="url(#' . $idPrefix . '_sky)" stroke-width="5"/>'
                    . '<circle class="af-spin-ccw" cx="60" cy="60" r="48.5" stroke="#BAE6FD" stroke-width="1.8" stroke-dasharray="24 18"/>'
                    . '<ellipse class="af-halo-float" cx="60" cy="9.5" rx="19" ry="4.8" stroke="#FACC15" stroke-width="3" fill="rgba(254, 240, 138, 0.25)"/>'
                    . '<path class="af-twinkle af-tw-1" d="M96 90l1.8 4 4 1.8-4 1.8-1.8 4-1.8-4-4-1.8 4-1.8z" fill="#BAE6FD"/>'
                    . '<path class="af-twinkle af-tw-2" d="M24 92l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z" fill="#FEF08A"/>'
                    . '</svg>';

            case 'fire_dragon':
                return '<svg class="af-svg-art af-art-fire-dragon" viewBox="0 0 120 120" fill="none">'
                    . '<defs><linearGradient id="' . $idPrefix . '_fire" x1="0" y1="120" x2="120" y2="0" gradientUnits="userSpaceOnUse">'
                    . '<stop offset="0%" stop-color="#DC2626"/><stop offset="48%" stop-color="#F97316"/><stop offset="100%" stop-color="#FACC15"/>'
                    . '</linearGradient></defs>'
                    . '<path d="M35 20C28 11 26 5 33 4c2 6 7 11 12 14z" fill="#EA580C" stroke="#7C2D12" stroke-width="1.4"/>'
                    . '<path d="M85 20C92 11 94 5 87 4c-2 6-7 11-12 14z" fill="#EA580C" stroke="#7C2D12" stroke-width="1.4"/>'
                    . '<circle cx="60" cy="60" r="44.5" stroke="url(#' . $idPrefix . '_fire)" stroke-width="5.5"/>'
                    . '<circle class="af-spin-cw" cx="60" cy="60" r="49" stroke="#FACC15" stroke-width="2.5" stroke-dasharray="28 24 12 24" stroke-linecap="round"/>'
                    . '<g class="af-corner-flare">'
                    . '<path d="M14 14l9 6-5 5z" fill="#EF4444"/><path d="M106 14l-9 6 5 5z" fill="#F97316"/>'
                    . '<path d="M14 106l9-6-5-5z" fill="#F97316"/><path d="M106 106l-9-6 5-5z" fill="#EF4444"/>'
                    . '</g>'
                    . '<g class="af-flame-lick">'
                    . '<path d="M11 62c-6-9-1-18 5-19-1 6 3 9 2 17z" fill="#F97316"/>'
                    . '<path d="M109 62c6-9 1-18-5-19 1 6-3 9-2 17z" fill="#EF4444"/>'
                    . '<path d="M55 112c4-4 6-8 5-14 5 3 8 8 4 14z" fill="#FACC15"/>'
                    . '<path d="M60 8c3 4 2 8-1 11 5-1 7-6 3-11z" fill="#FDE047"/>'
                    . '</g>'
                    . '<path class="af-bolt af-bolt-1" d="M22 30l4-6 4 3 4-7M98 90l-4 6-4-3-4 7" stroke="#FDE047" stroke-width="2" stroke-linecap="round"/>'
                    . '<circle class="af-ember af-e1" cx="22" cy="86" r="2.6" fill="#FDE047"/><circle class="af-ember af-e2" cx="98" cy="84" r="2.8" fill="#FB923C"/>'
                    . '<circle class="af-ember af-e3" cx="60" cy="10" r="2.4" fill="#FEF08A"/><circle class="af-ember af-e4" cx="15" cy="34" r="2.2" fill="#EF4444"/>'
                    . '</svg>';

            case 'galaxy_frame':
                return '<svg class="af-svg-art af-art-galaxy" viewBox="0 0 120 120" fill="none">'
                    . '<defs><linearGradient id="' . $idPrefix . '_cosmos" x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">'
                    . '<stop offset="0%" stop-color="#312E81"/><stop offset="45%" stop-color="#7C3AED"/><stop offset="80%" stop-color="#38BDF8"/><stop offset="100%" stop-color="#00F5D4"/>'
                    . '</linearGradient></defs>'
                    . '<circle cx="60" cy="60" r="44.5" stroke="url(#' . $idPrefix . '_cosmos)" stroke-width="5.5"/>'
                    . '<ellipse class="af-spin-ccw" cx="60" cy="60" rx="53" ry="22" transform="rotate(-24 60 60)" stroke="#38BDF8" stroke-width="1.4" stroke-opacity="0.78" stroke-dasharray="7 4"/>'
                    . '<ellipse class="af-spin-cw" cx="60" cy="60" rx="51" ry="18" transform="rotate(28 60 60)" stroke="#C084FC" stroke-width="1.1" stroke-opacity="0.65" stroke-dasharray="4 6"/>'
                    . '<g class="af-planet-orbit"><circle cx="101" cy="33" r="6.5" fill="#6366F1" stroke="#C4B5FD" stroke-width="1.2"/><ellipse cx="101" cy="33" rx="11.5" ry="3.2" transform="rotate(-22 101 33)" stroke="#00F5D4" stroke-width="1.6" fill="none"/></g>'
                    . '<circle class="af-planet-moon" cx="19" cy="87" r="4.2" fill="#F472B6" stroke="#FCE7F3" stroke-width="1"/>'
                    . '<path class="af-twinkle af-tw-1" d="M24 22l1.8 4 4 1.8-4 1.8-1.8 4-1.8-4-4-1.8 4-1.8z" fill="#FFFFFF"/>'
                    . '<path class="af-twinkle af-tw-2" d="M96 92l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z" fill="#00F5D4"/>'
                    . '<circle class="af-twinkle af-tw-3" cx="60" cy="9" r="2.2" fill="#E0E7FF"/>'
                    . '</svg>';

            case 'neon_cyber':
                return '<svg class="af-svg-art af-art-neon-cyber" viewBox="0 0 120 120" fill="none">'
                    . '<defs><linearGradient id="' . $idPrefix . '_cyber" x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">'
                    . '<stop offset="0%" stop-color="#00F5D4"/><stop offset="50%" stop-color="#0EA5E9"/><stop offset="100%" stop-color="#A855F7"/>'
                    . '</linearGradient></defs>'
                    . '<circle cx="60" cy="60" r="44.5" stroke="url(#' . $idPrefix . '_cyber)" stroke-width="5"/>'
                    . '<circle class="af-spin-cw" cx="60" cy="60" r="49.5" stroke="#00F5D4" stroke-width="2.3" stroke-dasharray="18 8 4 8"/>'
                    . '<circle class="af-spin-ccw" cx="60" cy="60" r="53.5" stroke="#38BDF8" stroke-width="1.5" stroke-dasharray="12 22" stroke-linecap="square"/>'
                    . '<path class="af-circuit-trace" d="M16 42H9l-4-6M104 42h7l4-6M16 78H9l-4 6M104 78h7l4 6M46 14V7l-6-3M74 106v7l6 3" stroke="#00F5D4" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
                    . '<path class="af-bolt af-bolt-1" d="M24 22l5-5 2 4 6-5M96 98l-5 5-2-4-6 5" stroke="#38BDF8" stroke-width="2" stroke-linecap="round"/>'
                    . '<circle class="af-cyber-node" cx="5" cy="36" r="2.2" fill="#00F5D4"/><circle class="af-cyber-node" cx="115" cy="36" r="2.2" fill="#38BDF8"/>'
                    . '<circle class="af-cyber-node" cx="5" cy="84" r="2.2" fill="#38BDF8"/><circle class="af-cyber-node" cx="115" cy="84" r="2.2" fill="#F43F5E"/>'
                    . '<rect class="af-cyber-node" x="57" y="4" width="6" height="6" rx="1.5" fill="#00F5D4"/>'
                    . '<rect class="af-cyber-node" x="57" y="110" width="6" height="6" rx="1.5" fill="#38BDF8"/>'
                    . '</svg>';
        }
        return '';
    }
}
