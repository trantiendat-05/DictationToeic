<?php
/**
 * Database Connection & Initialization
 * DictaFlow - Minimalist English Dictation Platform
 * Supports MySQL (Default / Railway / XAMPP) with SQLite Fallback
 */

class Database {
    private static ?PDO $instance = null;
    private static string $driver = 'mysql';
    private static array $connectionInfo = [];
    private static ?string $lastError = null;
    private static ?array $envCache = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$instance;
    }

    public static function getDriver(): string {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$driver;
    }

    public static function getConnectionInfo(): array {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$connectionInfo;
    }

    public static function getLastError(): ?string {
        return self::$lastError;
    }

    private static function getEnv(string $key, ?string $default = null): ?string {
        if (self::$envCache === null) {
            self::$envCache = [];
            $envFile = __DIR__ . '/env.json';
            if (file_exists($envFile)) {
                $content = @file_get_contents($envFile);
                if ($content) {
                    $data = json_decode($content, true);
                    if (is_array($data)) {
                        self::$envCache = $data;
                    }
                }
            }
        }

        if (isset(self::$envCache[$key]) && self::$envCache[$key] !== '') {
            return (string)self::$envCache[$key];
        }
        if (!empty($_SERVER[$key])) return (string)$_SERVER[$key];
        if (!empty($_ENV[$key])) return (string)$_ENV[$key];
        $val = getenv($key);
        if ($val !== false && $val !== '') return (string)$val;
        return $default;
    }

    private static function connect(): void {
        // 1. Thu thập thông tin kết nối MySQL từ Railway / Môi trường / XAMPP
        $host = self::getEnv('MYSQLHOST') ?: self::getEnv('DB_HOST');
        $port = self::getEnv('MYSQLPORT') ?: self::getEnv('DB_PORT');
        $dbName = self::getEnv('MYSQLDATABASE') ?: self::getEnv('DB_NAME');
        $user = self::getEnv('MYSQLUSER') ?: self::getEnv('DB_USER');
        $pass = self::getEnv('MYSQLPASSWORD');
        if ($pass === null) {
            $pass = self::getEnv('DB_PASS');
        }

        $mysqlUrl = self::getEnv('MYSQL_URL') ?: (self::getEnv('DATABASE_URL') ?: self::getEnv('MYSQL_PRIVATE_URL'));
        // Dự phòng kết nối nội bộ Railway Private Network nếu biến chưa kịp nạp
        if (!$mysqlUrl && self::getEnv('RAILWAY_ENVIRONMENT')) {
            $mysqlUrl = 'mysql://root:IVnmzSZIOgkzXRADpUZJwYEedEBqExzY@mysql.railway.internal:3306/railway';
        }

        // Nếu chưa có host cụ thể mà có URL (Railway tự cấp MYSQL_URL)
        if ((!$host || $host === '127.0.0.1') && $mysqlUrl && strpos($mysqlUrl, 'mysql://') === 0) {
            $parsed = parse_url($mysqlUrl);
            if ($parsed && !empty($parsed['host'])) {
                $host = $parsed['host'];
                if (!empty($parsed['port'])) $port = (string)$parsed['port'];
                if (!empty($parsed['user'])) $user = urldecode($parsed['user']);
                if (isset($parsed['pass'])) $pass = urldecode($parsed['pass']);
                if (!empty($parsed['path'])) $dbName = ltrim($parsed['path'], '/');
            } elseif (preg_match('/^mysql:\/\/([^:]+):(.*)@([^:\/]+)(?::(\d+))?\/(.*)$/', $mysqlUrl, $matches)) {
                $user = urldecode($matches[1]);
                $pass = urldecode($matches[2]);
                $host = $matches[3];
                $port = !empty($matches[4]) ? (string)$matches[4] : '3306';
                $dbName = !empty($matches[5]) ? ltrim($matches[5], '/') : 'railway';
            }
        }

        // Giá trị mặc định nếu chạy local và chưa đặt biến
        $host = $host ?: '127.0.0.1';
        $port = (string)($port ?: '3306');
        $dbName = $dbName ?: 'dictaflow';
        $user = $user ?: 'root';
        $pass = $pass !== null ? (string)$pass : '';

        // Tự động giải quyết IPv6 cho mạng nội bộ Railway .railway.internal
        if (strpos($host, '.railway.internal') !== false) {
            $candidates = array_unique([$host, strtolower($host), 'mysql.railway.internal', 'MySQL.railway.internal']);
            foreach ($candidates as $cand) {
                $aaaa = @dns_get_record($cand, DNS_AAAA);
                if (!empty($aaaa[0]['ipv6'])) {
                    $host = '[' . $aaaa[0]['ipv6'] . ']';
                    break;
                }
                $a = @dns_get_record($cand, DNS_A);
                if (!empty($a[0]['ip'])) {
                    $host = $a[0]['ip'];
                    break;
                }
            }
        }

        // Thử kết nối MySQL trước
        try {
            $dsn = "mysql:host=$host;port=$port;dbname=$dbName;charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 4
            ]);
            self::$instance = $pdo;
            self::$driver = 'mysql';
            self::$connectionInfo = [
                'driver' => 'mysql',
                'host' => $host,
                'port' => $port,
                'database' => $dbName,
                'user' => $user
            ];
            self::ensureMySQLSchema(self::$instance);
            self::autoSeedIfEmpty(self::$instance);
            return;
        } catch (PDOException $e) {
            self::$lastError = "MySQL direct connection failed ($host:$port/$dbName): " . $e->getMessage();
            error_log(self::$lastError);

            // Thử kết nối mà chưa có db để tạo db nếu cần
            try {
                $rootPdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 3
                ]);
                $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                
                $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbName;charset=utf8mb4", $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]);
                self::$instance = $pdo;
                self::$driver = 'mysql';
                self::$connectionInfo = [
                    'driver' => 'mysql',
                    'host' => $host,
                    'port' => $port,
                    'database' => $dbName,
                    'user' => $user
                ];
                self::ensureMySQLSchema(self::$instance);
                self::autoSeedIfEmpty(self::$instance);
                return;
            } catch (PDOException $ex) {
                self::$lastError .= " | Root creation failed: " . $ex->getMessage();
                error_log(self::$lastError);

                // Fallback sang SQLite nếu không có MySQL server chạy
                self::connectSQLite();
            }
        }
    }

    private static function connectSQLite(): void {
        $dbPath = __DIR__ . '/../data/dictation.sqlite';
        
        try {
            $pdo = new PDO("sqlite:" . $dbPath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$instance = $pdo;
            self::$driver = 'sqlite';
            self::$connectionInfo = [
                'driver' => 'sqlite',
                'path' => $dbPath,
                'reason' => self::$lastError
            ];
            
            // Đảm bảo các bảng luôn tồn tại (bao gồm cả users)
            self::ensureSQLiteSchema($pdo);
        } catch (PDOException $e) {
            die("Database Connection Error: " . $e->getMessage());
        }
    }

    public static function ensureMySQLSchema(PDO $db): void {
        $schema = <<<SQL
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(64) NOT NULL UNIQUE,
            name VARCHAR(100) NULL,
            email VARCHAR(191) NULL,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(20) DEFAULT 'user',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL UNIQUE,
            description TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        CREATE TABLE IF NOT EXISTS lessons (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT NULL,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(255) NOT NULL,
            level VARCHAR(20) NOT NULL DEFAULT 'B1',
            description TEXT,
            content MEDIUMTEXT NOT NULL,
            sentences MEDIUMTEXT NOT NULL,
            audio_source VARCHAR(20) DEFAULT 'audio_file',
            audio_url VARCHAR(500) NULL,
            total_words INT DEFAULT 0,
            views_count INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        CREATE TABLE IF NOT EXISTS practice_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id VARCHAR(64) NULL,
            lesson_id INT NOT NULL,
            mode VARCHAR(30) DEFAULT 'sentence_by_sentence',
            accuracy_rate DECIMAL(5,2) NOT NULL,
            correct_words INT NOT NULL,
            incorrect_words INT NOT NULL,
            missing_words INT NOT NULL,
            time_spent_seconds INT NOT NULL,
            completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            user_transcript MEDIUMTEXT,
            FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        CREATE TABLE IF NOT EXISTS user_progress (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id VARCHAR(64) NOT NULL,
            lesson_id INT NOT NULL,
            current_index INT DEFAULT 0,
            total_sentences INT DEFAULT 0,
            completed_count INT DEFAULT 0,
            saved_state MEDIUMTEXT,
            results_json MEDIUMTEXT,
            is_finished TINYINT DEFAULT 0,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_lesson (user_id, lesson_id),
            FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
        $db->exec($schema);

        // Auto-migration for existing MySQL users table: ensure username column exists
        try {
            $cols = $db->query("SHOW COLUMNS FROM users LIKE 'username'")->fetchAll();
            if (empty($cols)) {
                $db->exec("ALTER TABLE users ADD COLUMN username VARCHAR(64) NULL AFTER id");
                $db->exec("UPDATE users SET username = CONCAT('user_', id) WHERE username IS NULL OR username = ''");
                $db->exec("ALTER TABLE users MODIFY COLUMN username VARCHAR(64) NOT NULL");
                $db->exec("ALTER TABLE users ADD UNIQUE KEY unique_username (username)");
                $db->exec("ALTER TABLE users MODIFY COLUMN name VARCHAR(100) NULL");
                $db->exec("ALTER TABLE users MODIFY COLUMN email VARCHAR(191) NULL");
            }
        } catch (Exception $e) {
            // Already migrated or handled
        }
    }

    public static function ensureSQLiteSchema(PDO $db): void {
        $schema = <<<SQL
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(64) NOT NULL UNIQUE,
            name VARCHAR(100),
            email VARCHAR(191),
            password VARCHAR(255) NOT NULL,
            role VARCHAR(20) DEFAULT 'user',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL UNIQUE,
            description TEXT
        );

        CREATE TABLE IF NOT EXISTS lessons (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(255) NOT NULL,
            level VARCHAR(20) NOT NULL DEFAULT 'B1',
            description TEXT,
            content TEXT NOT NULL,
            sentences TEXT NOT NULL,
            audio_source VARCHAR(20) DEFAULT 'audio_file',
            audio_url VARCHAR(500) NULL,
            total_words INTEGER DEFAULT 0,
            views_count INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS practice_records (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id VARCHAR(64) NULL,
            lesson_id INTEGER,
            mode VARCHAR(30) DEFAULT 'sentence_by_sentence',
            accuracy_rate REAL NOT NULL,
            correct_words INTEGER NOT NULL,
            incorrect_words INTEGER NOT NULL,
            missing_words INTEGER NOT NULL,
            time_spent_seconds INTEGER NOT NULL,
            completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            user_transcript TEXT
        );

        CREATE TABLE IF NOT EXISTS user_progress (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id VARCHAR(64) NOT NULL,
            lesson_id INTEGER NOT NULL,
            current_index INTEGER DEFAULT 0,
            total_sentences INTEGER DEFAULT 0,
            completed_count INTEGER DEFAULT 0,
            saved_state TEXT,
            results_json TEXT,
            is_finished INTEGER DEFAULT 0,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(user_id, lesson_id)
        );
SQL;
        $db->exec($schema);

        // Auto-migration for existing SQLite users table
        try {
            $cols = $db->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
            $colNames = array_column($cols, 'name');
            if (!in_array('username', $colNames)) {
                $db->exec("ALTER TABLE users ADD COLUMN username VARCHAR(64)");
                $db->exec("UPDATE users SET username = 'user_' || id WHERE username IS NULL OR username = ''");
                $db->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_users_username ON users(username)");
            }
        } catch (Exception $e) {
            // Already migrated or handled
        }
    }

    public static function autoSeedIfEmpty(PDO $mysqlDb): void {
        try {
            $stmt = $mysqlDb->query("SELECT COUNT(*) FROM lessons");
            if ($stmt && (int)$stmt->fetchColumn() === 0) {
                $sqlitePath = __DIR__ . '/../data/dictation.sqlite';
                if (file_exists($sqlitePath)) {
                    $sqlite = new PDO("sqlite:" . $sqlitePath);
                    $sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    
                    // Copy categories
                    $catStmt = $sqlite->query("SELECT * FROM categories");
                    $cats = $catStmt->fetchAll(PDO::FETCH_ASSOC);
                    if (!empty($cats)) {
                        $insertCat = $mysqlDb->prepare("INSERT INTO categories (id, name, slug, description) VALUES (:id, :name, :slug, :description) ON DUPLICATE KEY UPDATE name=VALUES(name)");
                        foreach ($cats as $cat) {
                            $insertCat->execute([
                                ':id' => $cat['id'],
                                ':name' => $cat['name'],
                                ':slug' => $cat['slug'],
                                ':description' => $cat['description'] ?? null
                            ]);
                        }
                    }
                    
                    // Copy lessons
                    $lesStmt = $sqlite->query("SELECT * FROM lessons");
                    $lessons = $lesStmt->fetchAll(PDO::FETCH_ASSOC);
                    if (!empty($lessons)) {
                        $insertLesson = $mysqlDb->prepare("INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at) VALUES (:id, :category_id, :title, :slug, :level, :description, :content, :sentences, :audio_source, :audio_url, :total_words, :views_count, :created_at) ON DUPLICATE KEY UPDATE title=VALUES(title)");
                        foreach ($lessons as $l) {
                            $insertLesson->execute([
                                ':id' => $l['id'],
                                ':category_id' => $l['category_id'] ?? null,
                                ':title' => $l['title'],
                                ':slug' => $l['slug'],
                                ':level' => $l['level'] ?? 'B1',
                                ':description' => $l['description'] ?? '',
                                ':content' => $l['content'] ?? '',
                                ':sentences' => $l['sentences'] ?? '[]',
                                ':audio_source' => $l['audio_source'] ?? 'audio_file',
                                ':audio_url' => $l['audio_url'] ?? null,
                                ':total_words' => $l['total_words'] ?? 0,
                                ':views_count' => $l['views_count'] ?? 0,
                                ':created_at' => $l['created_at'] ?? date('Y-m-d H:i:s')
                            ]);
                        }
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Auto-seed error: " . $e->getMessage());
        }
    }
}
