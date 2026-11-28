<?php
/**
 * AvatarFrame Model
 * Manages animated avatar frames catalog, point balance calculation,
 * per-account ownership, and equipped frame persistence in MySQL.
 */

require_once __DIR__ . '/../config/database.php';

class AvatarFrame {
    private static bool $tablesEnsured = false;

    /**
     * Danh mục khung avatar có hiệu ứng động
     */
    public const CATALOG = [
        'border_light' => [
            'key' => 'border_light',
            'name' => 'Ánh Sáng Chạy Viền',
            'description' => 'Vệt sáng ngọc lam và xanh lục chạy xoay mượt mà quanh viền avatar.',
            'effect_label' => 'Ánh sáng chạy viền',
            'cost' => 50,
            'accent' => '#0D9488'
        ],
        'twinkle_stars' => [
            'key' => 'twinkle_stars',
            'name' => 'Ngôi Sao Lấp Lánh',
            'description' => 'Những vì sao vàng ánh kim nhấp nháy tỏa sáng xung quanh ảnh đại diện.',
            'effect_label' => 'Ngôi sao lấp lánh',
            'cost' => 120,
            'accent' => '#F59E0B'
        ],
        'neon_pulse' => [
            'key' => 'neon_pulse',
            'name' => 'Neon Phát Sáng',
            'description' => 'Hào quang neon kép rực rỡ với nhịp sáng hiện đại nổi bật.',
            'effect_label' => 'Neon phát sáng',
            'cost' => 220,
            'accent' => '#06B6D4'
        ],
        'flutter_butterflies' => [
            'key' => 'flutter_butterflies',
            'name' => 'Bướm Bay',
            'description' => 'Đàn bướm nhỏ vỗ cánh bay lượn nhẹ nhàng quanh viền khung.',
            'effect_label' => 'Bướm bay',
            'cost' => 350,
            'accent' => '#8B5CF6'
        ],
        'moving_sparks' => [
            'key' => 'moving_sparks',
            'name' => 'Tia Lửa Chuyển Động',
            'description' => 'Các tia lửa vàng cam rực rỡ chuyển động liên tục đầy năng lượng.',
            'effect_label' => 'Tia lửa chuyển động',
            'cost' => 500,
            'accent' => '#EA580C'
        ]
    ];

    /**
     * Tự động khởi tạo bảng lưu khung avatar nếu chưa tồn tại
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
                equipped_frame VARCHAR(64) NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            self::$tablesEnsured = true;
        } catch (Throwable $e) {
            error_log('AvatarFrame::ensureTablesExists failed: ' . $e->getMessage());
        }
    }

    /**
     * Tính tổng điểm kiếm được từ hệ thống hiện có (Game + Luyện nghe)
     *
     * @return array{game_points:int, practice_points:int, earned_points:int}
     */
    private static function getEarnedPointsBreakdown(PDO $db, int $userId): array {
        $uidStr = (string)$userId;
        $gamePoints = 0;
        $practicePoints = 0;

        try {
            $stmtGame = $db->prepare('SELECT COALESCE(SUM(score), 0) FROM game_records WHERE user_id = ?');
            $stmtGame->execute([$uidStr]);
            $gamePoints = max(0, (int)$stmtGame->fetchColumn());
        } catch (Throwable $e) {
            $gamePoints = 0;
        }

        try {
            $stmtPractice = $db->prepare('SELECT COALESCE(SUM(correct_words), 0) FROM practice_records WHERE user_id = ?');
            $stmtPractice->execute([$uidStr]);
            $practicePoints = max(0, (int)$stmtPractice->fetchColumn());
        } catch (Throwable $e) {
            $practicePoints = 0;
        }

        return [
            'game_points' => $gamePoints,
            'practice_points' => $practicePoints,
            'earned_points' => $gamePoints + $practicePoints
        ];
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
            $stmt = $db->prepare("
                SELECT s.equipped_frame
                FROM user_avatar_settings s
                INNER JOIN user_avatar_frames f
                    ON f.user_id = s.user_id AND f.frame_key = s.equipped_frame
                WHERE s.user_id = ?
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            $frameKey = $stmt->fetchColumn();
            if (is_string($frameKey) && isset(self::CATALOG[$frameKey])) {
                return $frameKey;
            }
        } catch (Throwable $e) {
            error_log('AvatarFrame::getEquippedFrame failed: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Lấy toàn bộ trạng thái điểm, khung đã sở hữu và danh sách cửa hàng
     */
    public static function getUserState(int $userId): array {
        self::ensureTablesExists();
        $db = Database::getConnection();

        $earned = self::getEarnedPointsBreakdown($db, $userId);

        $stmtOwned = $db->prepare('SELECT frame_key, cost_paid, purchased_at FROM user_avatar_frames WHERE user_id = ?');
        $stmtOwned->execute([$userId]);
        $ownedRows = $stmtOwned->fetchAll(PDO::FETCH_ASSOC);

        $ownedMap = [];
        $spentPoints = 0;
        foreach ($ownedRows as $row) {
            $k = (string)$row['frame_key'];
            $ownedMap[$k] = $row['purchased_at'] ?? null;
            $spentPoints += max(0, (int)$row['cost_paid']);
        }

        $equippedFrame = self::getEquippedFrame($userId);
        $availablePoints = max(0, $earned['earned_points'] - $spentPoints);

        $frames = [];
        foreach (self::CATALOG as $key => $meta) {
            $isOwned = isset($ownedMap[$key]);
            $frames[] = array_merge($meta, [
                'owned' => $isOwned,
                'equipped' => ($equippedFrame === $key && $isOwned),
                'purchased_at' => $ownedMap[$key] ?? null
            ]);
        }

        return [
            'points' => $availablePoints,
            'earned_points' => $earned['earned_points'],
            'spent_points' => $spentPoints,
            'game_points' => $earned['game_points'],
            'practice_points' => $earned['practice_points'],
            'owned_frames' => array_keys($ownedMap),
            'equipped_frame' => $equippedFrame,
            'frames' => $frames
        ];
    }

    /**
     * Đổi khung avatar bằng điểm hiện có (atomic transaction)
     *
     * @return array{success:bool, message:string, state?:array}
     */
    public static function purchaseFrame(int $userId, string $frameKey): array {
        $frameKey = trim($frameKey);
        if (!isset(self::CATALOG[$frameKey])) {
            return ['success' => false, 'message' => 'Khung avatar không tồn tại.'];
        }

        self::ensureTablesExists();
        $db = Database::getConnection();
        $cost = (int)self::CATALOG[$frameKey]['cost'];

        try {
            $db->beginTransaction();

            $stmtLock = $db->prepare('SELECT frame_key, cost_paid FROM user_avatar_frames WHERE user_id = ? FOR UPDATE');
            $stmtLock->execute([$userId]);
            $ownedRows = $stmtLock->fetchAll(PDO::FETCH_ASSOC);

            $spentPoints = 0;
            foreach ($ownedRows as $row) {
                if ((string)$row['frame_key'] === $frameKey) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'Bạn đã sở hữu khung avatar này rồi.'];
                }
                $spentPoints += max(0, (int)$row['cost_paid']);
            }

            $earned = self::getEarnedPointsBreakdown($db, $userId);
            $availablePoints = max(0, $earned['earned_points'] - $spentPoints);

            if ($availablePoints < $cost) {
                $db->rollBack();
                $missing = $cost - $availablePoints;
                return [
                    'success' => false,
                    'message' => "Bạn cần thêm {$missing} điểm để đổi khung này (Luyện nghe hoặc chơi Thử thách để tích điểm)."
                ];
            }

            $stmtInsert = $db->prepare('
                INSERT INTO user_avatar_frames (user_id, frame_key, cost_paid, purchased_at)
                VALUES (?, ?, ?, NOW())
            ');
            $stmtInsert->execute([$userId, $frameKey, $cost]);

            $db->commit();

            return [
                'success' => true,
                'message' => 'Đổi khung "' . self::CATALOG[$frameKey]['name'] . '" thành công!',
                'state' => self::getUserState($userId)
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
     *
     * @return array{success:bool, message:string, state?:array}
     */
    public static function equipFrame(int $userId, ?string $frameKey): array {
        self::ensureTablesExists();
        $db = Database::getConnection();

        $normalized = ($frameKey !== null) ? trim($frameKey) : '';

        if ($normalized === '') {
            $stmtClear = $db->prepare('
                INSERT INTO user_avatar_settings (user_id, equipped_frame, updated_at)
                VALUES (?, NULL, NOW())
                ON DUPLICATE KEY UPDATE equipped_frame = NULL, updated_at = NOW()
            ');
            $stmtClear->execute([$userId]);

            return [
                'success' => true,
                'message' => 'Đã tháo khung avatar.',
                'state' => self::getUserState($userId)
            ];
        }

        if (!isset(self::CATALOG[$normalized])) {
            return ['success' => false, 'message' => 'Khung avatar không hợp lệ.'];
        }

        $stmtCheck = $db->prepare('SELECT 1 FROM user_avatar_frames WHERE user_id = ? AND frame_key = ? LIMIT 1');
        $stmtCheck->execute([$userId, $normalized]);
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
            'state' => self::getUserState($userId)
        ];
    }

    /**
     * Render HTML lớp hiệu ứng khung avatar đồng bộ giữa SSR PHP và JS live update
     */
    public static function renderFrameFxHtml(?string $frameKey): string {
        if ($frameKey === null || !isset(self::CATALOG[$frameKey])) {
            return '';
        }

        $html = '<span class="avatar-frame-fx" aria-hidden="true">';
        $html .= '<span class="af-ring"></span><span class="af-orbit-glow"></span>';

        if ($frameKey === 'twinkle_stars') {
            $starSvg = '<path fill="currentColor" d="M12 1.5l2.35 6.65L21 10.5l-6.65 2.35L12 19.5l-2.35-6.65L3 10.5l6.65-2.35z"/>';
            for ($i = 1; $i <= 5; $i++) {
                $html .= '<svg class="af-star af-s' . $i . '" viewBox="0 0 24 24">' . $starSvg . '</svg>';
            }
        } elseif ($frameKey === 'flutter_butterflies') {
            $butterflySvg = '<g class="af-bf-wings">'
                . '<path class="af-wing-l" d="M12 12C9 7 3.5 5.5 2.5 9.5c-.8 3.2 3.2 5.2 6.8 4.2-2.8 1.5-4.3 4.2-2.3 5.8 2 1.6 4.4-.8 5-4.5z"/>'
                . '<path class="af-wing-r" d="M12 12c3-5 8.5-6.5 9.5-2.5.8 3.2-3.2 5.2-6.8 4.2 2.8 1.5 4.3 4.2 2.3 5.8-2 1.6-4.4-.8-5-4.5z"/>'
                . '</g><line class="af-bf-body" x1="12" y1="8.5" x2="12" y2="17" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>';
            $html .= '<svg class="af-butterfly af-b1" viewBox="0 0 24 24">' . $butterflySvg . '</svg>';
            $html .= '<svg class="af-butterfly af-b2" viewBox="0 0 24 24">' . $butterflySvg . '</svg>';
        } elseif ($frameKey === 'moving_sparks') {
            for ($i = 1; $i <= 6; $i++) {
                $html .= '<i class="af-spark af-k' . $i . '"></i>';
            }
        }

        $html .= '</span>';
        return $html;
    }
}
