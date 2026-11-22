<?php
/**
 * Category Model
 */

require_once __DIR__ . '/../config/database.php';

class Category {
    public static function getAll(): array {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM categories ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function findBySlug(string $slug): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM categories WHERE slug = ? OR name = ?");
        $stmt->execute([$slug, $slug]);
        $res = $stmt->fetch();
        if (!$res) {
            $numOnly = preg_replace('/[^\d]/', '', $slug);
            if (!empty($numOnly)) {
                $stmt->execute([$numOnly, $numOnly]);
                $res = $stmt->fetch();
            }
        }
        return $res ?: null;
    }
}

