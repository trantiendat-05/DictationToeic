<?php
/**
 * User Model
 * Manages user accounts, credentials, and secure Google OAuth account linking.
 */

require_once __DIR__ . '/../config/database.php';

class User {
    private static bool $googleColumnsEnsured = false;

    /**
     * Đảm bảo bảng users có sẵn các cột liên kết Google OAuth trên DB hiện có
     */
    public static function ensureGoogleColumns(): void {
        if (self::$googleColumnsEnsured) {
            return;
        }
        try {
            $db = Database::getConnection();
            $cols = [];
            $stmt = $db->query('SHOW COLUMNS FROM users');
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
                    $cols[strtolower((string)$col['Field'])] = true;
                }
            }

            if (!isset($cols['google_id'])) {
                $db->exec('ALTER TABLE users ADD COLUMN google_id VARCHAR(128) NULL AFTER role');
                try {
                    $db->exec('ALTER TABLE users ADD UNIQUE KEY uniq_users_google_id (google_id)');
                } catch (Throwable $ignore) {
                }
            }
            if (!isset($cols['auth_provider'])) {
                $db->exec("ALTER TABLE users ADD COLUMN auth_provider VARCHAR(30) NOT NULL DEFAULT 'local' AFTER google_id");
            }
            if (!isset($cols['avatar_url'])) {
                $db->exec('ALTER TABLE users ADD COLUMN avatar_url VARCHAR(500) NULL AFTER auth_provider');
            }

            self::$googleColumnsEnsured = true;
        } catch (Throwable $e) {
            error_log('User::ensureGoogleColumns failed: ' . $e->getMessage());
        }
    }

    public static function create(array $data): int {
        self::ensureGoogleColumns();
        $db = Database::getConnection();
        $username = strtolower(trim($data['username'] ?? ''));
        $password = $data['password'] ?? '';
        $role = $data['role'] ?? 'user';
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $name = trim($data['name'] ?? $username);
        // Luôn cung cấp email tự động dựa theo username để tương thích 100% với ràng buộc NOT NULL của mọi Database
        $email = strtolower(trim($data['email'] ?? ($username . '@dictaflow.app')));
        $googleId = !empty($data['google_id']) ? trim((string)$data['google_id']) : null;
        $authProvider = trim((string)($data['auth_provider'] ?? 'local'));
        $avatarUrl = !empty($data['avatar_url']) ? trim((string)$data['avatar_url']) : null;

        $stmt = $db->prepare('
            INSERT INTO users (username, name, email, password, role, google_id, auth_provider, avatar_url)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$username, $name, $email, $hashed, $role, $googleId, $authProvider, $avatarUrl]);
        return (int)$db->lastInsertId();
    }

    public static function findByUsername(string $username): ?array {
        self::ensureGoogleColumns();
        $db = Database::getConnection();
        $stmt = $db->prepare('
            SELECT id, username, name, email, password, role, google_id, auth_provider, avatar_url, created_at, updated_at
            FROM users WHERE LOWER(username) = ? LIMIT 1
        ');
        $stmt->execute([strtolower(trim($username))]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findById(int $id): ?array {
        self::ensureGoogleColumns();
        $db = Database::getConnection();
        $stmt = $db->prepare('
            SELECT id, username, name, email, password, role, google_id, auth_provider, avatar_url, created_at, updated_at
            FROM users WHERE id = ? LIMIT 1
        ');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findByEmail(string $email): ?array {
        self::ensureGoogleColumns();
        $db = Database::getConnection();
        $stmt = $db->prepare('
            SELECT id, username, name, email, password, role, google_id, auth_provider, avatar_url, created_at, updated_at
            FROM users WHERE LOWER(email) = ? LIMIT 1
        ');
        $stmt->execute([strtolower(trim($email))]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findByGoogleId(string $googleId): ?array {
        self::ensureGoogleColumns();
        $db = Database::getConnection();
        $stmt = $db->prepare('
            SELECT id, username, name, email, password, role, google_id, auth_provider, avatar_url, created_at, updated_at
            FROM users WHERE google_id = ? LIMIT 1
        ');
        $stmt->execute([trim($googleId)]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Đăng nhập hoặc liên kết an toàn tài khoản Google đã xác minh token:
     * 1. Nếu google_id (sub) đã tồn tại -> đăng nhập đúng tài khoản đó.
     * 2. Nếu email Google đã xác minh trùng với tài khoản cũ -> liên kết google_id vào tài khoản cũ,
     *    bảo toàn toàn bộ điểm, khung avatar, lịch sử học, tin nhắn & role (không tự nâng admin).
     * 3. Nếu chưa tồn tại -> tạo mới tài khoản với role = 'user'.
     */
    public static function findOrLinkGoogleAccount(array $claims): ?array {
        self::ensureGoogleColumns();
        $googleId = trim((string)($claims['sub'] ?? ''));
        $email = strtolower(trim((string)($claims['email'] ?? '')));
        $displayName = trim((string)($claims['name'] ?? ''));
        $avatarUrl = trim((string)($claims['picture'] ?? ''));
        $isVerified = !empty($claims['email_verified']);

        if ($googleId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$isVerified) {
            return null;
        }

        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            // 1. Ưu tiên tìm theo google_id
            $stmtByGoogle = $db->prepare('SELECT * FROM users WHERE google_id = ? LIMIT 1 FOR UPDATE');
            $stmtByGoogle->execute([$googleId]);
            $existing = $stmtByGoogle->fetch();

            if ($existing) {
                $nextName = ($existing['name'] === '' || $existing['name'] === null) && $displayName !== ''
                    ? $displayName
                    : $existing['name'];
                $nextAvatar = ($avatarUrl !== '' && empty($existing['avatar_url'])) ? $avatarUrl : $existing['avatar_url'];

                if ($nextName !== $existing['name'] || $nextAvatar !== $existing['avatar_url']) {
                    $upd = $db->prepare('UPDATE users SET name = ?, avatar_url = ? WHERE id = ?');
                    $upd->execute([$nextName, $nextAvatar, (int)$existing['id']]);
                    $existing['name'] = $nextName;
                    $existing['avatar_url'] = $nextAvatar;
                }

                $db->commit();
                return $existing;
            }

            // 2. Tìm tài khoản cũ theo email đã xác minh để liên kết an toàn (không tạo trùng)
            $stmtByEmail = $db->prepare('SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1 FOR UPDATE');
            $stmtByEmail->execute([$email]);
            $emailMatch = $stmtByEmail->fetch();

            if ($emailMatch) {
                // Nếu tài khoản này đã gắn với một google_id khác -> từ chối gộp nhầm
                if (!empty($emailMatch['google_id']) && $emailMatch['google_id'] !== $googleId) {
                    $db->rollBack();
                    return null;
                }

                $currentProvider = (string)($emailMatch['auth_provider'] ?? 'local');
                $nextProvider = ($currentProvider === 'google') ? 'google' : 'local+google';
                $nextName = (!empty($emailMatch['name']) ? $emailMatch['name'] : ($displayName ?: $emailMatch['username']));
                $nextAvatar = (!empty($emailMatch['avatar_url']) ? $emailMatch['avatar_url'] : ($avatarUrl ?: null));

                $updLink = $db->prepare('
                    UPDATE users
                    SET google_id = ?, auth_provider = ?, name = ?, avatar_url = ?
                    WHERE id = ?
                ');
                $updLink->execute([$googleId, $nextProvider, $nextName, $nextAvatar, (int)$emailMatch['id']]);

                $emailMatch['google_id'] = $googleId;
                $emailMatch['auth_provider'] = $nextProvider;
                $emailMatch['name'] = $nextName;
                $emailMatch['avatar_url'] = $nextAvatar;

                $db->commit();
                return $emailMatch;
            }

            // 3. Tạo tài khoản mới với role = 'user' (tuyệt đối không tự nâng quyền admin)
            $username = self::generateUniqueUsername($db, $email, $displayName);
            $randomPassword = bin2hex(random_bytes(32));
            $hashed = password_hash($randomPassword, PASSWORD_BCRYPT);
            $finalName = $displayName !== '' ? mb_substr($displayName, 0, 100, 'UTF-8') : $username;

            $ins = $db->prepare('
                INSERT INTO users (username, name, email, password, role, google_id, auth_provider, avatar_url)
                VALUES (?, ?, ?, ?, "user", ?, "google", ?)
            ');
            $ins->execute([
                $username,
                $finalName,
                $email,
                $hashed,
                $googleId,
                $avatarUrl !== '' ? $avatarUrl : null,
            ]);
            $newId = (int)$db->lastInsertId();

            $stmtNew = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmtNew->execute([$newId]);
            $newUser = $stmtNew->fetch();

            $db->commit();
            return $newUser ?: null;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('User::findOrLinkGoogleAccount failed: ' . $e->getMessage());
            return null;
        }
    }

    private static function generateUniqueUsername(PDO $db, string $email, string $displayName): string {
        $localPart = strstr($email, '@', true) ?: $displayName ?: 'user';
        $base = strtolower(preg_replace('/[^a-zA-Z0-9_.-]/', '_', $localPart) ?? 'user');
        $base = trim($base, '._-');
        if (strlen($base) < 3) {
            $base = 'user_' . $base;
        }
        $base = substr($base, 0, 22);

        $candidate = $base;
        for ($i = 0; $i < 20; $i++) {
            $check = $db->prepare('SELECT 1 FROM users WHERE LOWER(username) = ? LIMIT 1');
            $check->execute([$candidate]);
            if (!$check->fetchColumn()) {
                return $candidate;
            }
            $candidate = substr($base, 0, 18) . '_' . random_int(100, 9999);
        }
        return 'user_' . bin2hex(random_bytes(4));
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    public static function updatePassword(int $id, string $newPassword): bool {
        $db = Database::getConnection();
        $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
        return $stmt->execute([$hashed, $id]);
    }
}
