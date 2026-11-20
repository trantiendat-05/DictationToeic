<?php
/**
 * User Model
 * Manages user accounts and credentials
 * Strictly 2 authentication fields: username & password (BCRYPT hashed)
 */

require_once __DIR__ . '/../config/database.php';

class User {
    public static function create(array $data): int {
        $db = Database::getConnection();
        $username = strtolower(trim($data['username'] ?? ''));
        $password = $data['password'] ?? '';
        $role = $data['role'] ?? 'user';
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $name = trim($data['name'] ?? $username);

        $stmt = $db->prepare("INSERT INTO users (username, name, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $name, $hashed, $role]);
        return (int)$db->lastInsertId();
    }

    public static function findByUsername(string $username): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, name, email, password, role, created_at, updated_at FROM users WHERE LOWER(username) = ? LIMIT 1");
        $stmt->execute([strtolower(trim($username))]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, name, email, password, role, created_at, updated_at FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findByEmail(string $email): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, name, email, password, role, created_at, updated_at FROM users WHERE LOWER(email) = ? LIMIT 1");
        $stmt->execute([strtolower(trim($email))]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }
}
