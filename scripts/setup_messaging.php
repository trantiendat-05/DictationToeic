<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

echo "Setting up messaging system...\n";

// 1. MySQL
try {
    $db = Database::getConnection();
    
    // Create support_messages table
    $sql = "CREATE TABLE IF NOT EXISTS support_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        sender_id INT NOT NULL,
        sender_role VARCHAR(20) NOT NULL DEFAULT 'user',
        message TEXT NOT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        read_at DATETIME NULL,
        INDEX idx_user_id (user_id),
        INDEX idx_sender_id (sender_id),
        INDEX idx_sender_role (sender_role),
        INDEX idx_is_read (is_read),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $db->exec($sql);
    echo "  [MySQL] support_messages table created/verified.\n";

    // Check or create admin account
    $admin = User::findByUsername('admin');
    if (!$admin) {
        $adminId = User::create([
            'username' => 'admin',
            'password' => 'admin123',
            'name' => 'Quản Trị Viên',
            'role' => 'admin',
            'email' => 'admin@dictaflow.app'
        ]);
        echo "  [MySQL] Created default admin account: admin / admin123 (ID: $adminId)\n";
    } else {
        // Ensure role is admin
        $db->exec("UPDATE users SET role = 'admin' WHERE id = " . (int)$admin['id']);
        echo "  [MySQL] Admin account exists (ID: {$admin['id']}). Ensured role='admin'.\n";
    }

} catch (Exception $e) {
    echo "  [MySQL Error]: " . $e->getMessage() . "\n";
}

echo "Messaging setup completed successfully.\n";
