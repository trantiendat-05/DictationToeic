<?php
require_once __DIR__ . '/../config/database.php';
try {
    $db = Database::getConnection();
    $sqlFile = $argv[1] ?? (__DIR__ . '/../data/ets_2023.sql');
    if (!file_exists($sqlFile)) {
        die("SQL file not found: $sqlFile\n");
    }
    $sql = file_get_contents($sqlFile);
    $db->exec($sql);
    echo "MySQL executed $sqlFile successfully.\n";
} catch (Exception $e) {
    echo "MySQL import error: " . $e->getMessage() . "\n";
    exit(1);
}
