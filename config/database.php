<?php
/**
 * Database Connection & Schema Management
 * DictaFlow - Minimalist English Dictation Platform
 * Dedicated MySQL Engine (Railway / XAMPP / Production)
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
        return self::$driver;
    }

    public static function getConnectionInfo(): array {
        if (self::$instance === null) {
            try {
                self::connect();
            } catch (Throwable $e) {}
        }
        return self::$connectionInfo;
    }

    public static function getLastError(): ?string {
        return self::$lastError;
    }

    public static function getEnv(string $key, ?string $default = null): ?string {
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
        // 1. Thu thập thông tin kết nối từ Railway / Môi trường / XAMPP
        $host = self::getEnv('MYSQLHOST') 
            ?: (self::getEnv('MYSQL_HOST') 
            ?: self::getEnv('DB_HOST'));

        $port = self::getEnv('MYSQLPORT') 
            ?: (self::getEnv('MYSQL_PORT') 
            ?: self::getEnv('DB_PORT'));

        $dbName = self::getEnv('MYSQLDATABASE') 
            ?: (self::getEnv('MYSQL_DATABASE') 
            ?: self::getEnv('DB_NAME'));

        $user = self::getEnv('MYSQLUSER') 
            ?: (self::getEnv('MYSQL_USER') 
            ?: self::getEnv('DB_USER'));

        $pass = self::getEnv('MYSQLPASSWORD');
        if ($pass === null || $pass === '') {
            $pass = self::getEnv('MYSQL_PASSWORD') 
                ?: (self::getEnv('MYSQL_ROOT_PASSWORD') 
                ?: self::getEnv('DB_PASS'));
        }

        // Kiểm tra connection URL (Railway cấp MYSQL_URL, MYSQL_PUBLIC_URL, DATABASE_URL)
        $mysqlUrl = self::getEnv('MYSQL_URL') 
            ?: (self::getEnv('MYSQL_PUBLIC_URL') 
            ?: (self::getEnv('DATABASE_URL') 
            ?: self::getEnv('MYSQL_PRIVATE_URL')));

        if ($mysqlUrl && strpos($mysqlUrl, 'mysql://') === 0) {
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

        // Mặc định kết nối local (XAMPP) nếu không có thông tin môi trường
        $host = $host ?: '127.0.0.1';
        $port = (string)($port ?: '3306');
        $dbName = $dbName ?: 'dictaflow';
        $user = $user ?: 'root';
        $pass = $pass !== null ? (string)$pass : '';

        self::$connectionInfo = [
            'driver' => 'mysql',
            'host' => $host,
            'port' => $port,
            'database' => $dbName,
            'user' => $user
        ];

        // 2. Thực hiện kết nối PDO MySQL (thử hostname ban đầu, nếu lỗi phân giải nội bộ Railway thì thử DNS A/AAAA)
        $hostCandidates = [$host];
        if (strpos($host, '.railway.internal') !== false) {
            $hostCandidates[] = 'mysql.railway.internal';
            // Thử phân giải IPv4 / IPv6 thuần không kèm dấu ngoặc vuông
            $a = @dns_get_record($host, DNS_A);
            if (!empty($a[0]['ip'])) {
                $hostCandidates[] = $a[0]['ip'];
            }
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if (!empty($aaaa[0]['ipv6'])) {
                $hostCandidates[] = $aaaa[0]['ipv6'];
            }
        }
        $hostCandidates = array_unique(array_filter($hostCandidates));

        $connected = false;
        $lastException = null;

        foreach ($hostCandidates as $currentHost) {
            try {
                $dsn = "mysql:host=$currentHost;port=$port;dbname=$dbName;charset=utf8mb4";
                $pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_TIMEOUT => 5
                ]);
                self::$instance = $pdo;
                self::$driver = 'mysql';
                self::$connectionInfo['host'] = $currentHost;

                self::ensureMySQLSchema(self::$instance);
                self::autoSeedIfEmpty(self::$instance);
                $connected = true;
                return;
            } catch (PDOException $e) {
                $lastException = $e;
                self::$lastError = "MySQL connection attempt failed ($currentHost:$port/$dbName): " . $e->getMessage();
                error_log(self::$lastError);

                // Thử kết nối không có dbname để tạo database nếu lỗi là database chưa tồn tại
                try {
                    $rootPdo = new PDO("mysql:host=$currentHost;port=$port;charset=utf8mb4", $user, $pass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_TIMEOUT => 4
                    ]);
                    $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    
                    $pdo = new PDO("mysql:host=$currentHost;port=$port;dbname=$dbName;charset=utf8mb4", $user, $pass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]);
                    self::$instance = $pdo;
                    self::$driver = 'mysql';
                    self::$connectionInfo['host'] = $currentHost;

                    self::ensureMySQLSchema(self::$instance);
                    self::autoSeedIfEmpty(self::$instance);
                    $connected = true;
                    return;
                } catch (PDOException $ex) {
                    self::$lastError .= " | Root creation failed: " . $ex->getMessage();
                    error_log(self::$lastError);
                }
            }
        }

        if (!$connected) {
            // Local SQLite fallback nếu máy local chưa bật MySQL và không chạy trên Railway
            $isRailway = !empty(self::getEnv('RAILWAY_ENVIRONMENT')) || !empty(self::getEnv('MYSQL_URL')) || !empty(self::getEnv('MYSQLHOST'));
            $sqlitePath = realpath(__DIR__ . '/../data/dictation.sqlite');
            if (!$isRailway && $sqlitePath && file_exists($sqlitePath)) {
                try {
                    $pdo = new PDO("sqlite:" . $sqlitePath, null, null, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]);
                    self::$instance = $pdo;
                    self::$driver = 'sqlite';
                    self::$connectionInfo['host'] = 'localhost (SQLite Local)';
                    self::ensureSQLiteSchema(self::$instance);
                    return;
                } catch (Throwable $sqle) {}
            }
            self::renderConnectionError($host, $port, $dbName, $user, self::$lastError ?: ($lastException ? $lastException->getMessage() : 'Unknown error'));
        }
    }

    public static function ensureSQLiteSchema(PDO $db): void {
        $db->exec("CREATE TABLE IF NOT EXISTS game_records (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id VARCHAR(64) NOT NULL,
            game_type VARCHAR(30) NOT NULL,
            level VARCHAR(20) NOT NULL DEFAULT 'easy',
            score INTEGER NOT NULL DEFAULT 0,
            total_questions INTEGER NOT NULL DEFAULT 10,
            correct_answers INTEGER NOT NULL DEFAULT 0,
            wrong_answers INTEGER NOT NULL DEFAULT 0,
            accuracy_rate REAL NOT NULL DEFAULT 0.00,
            time_spent_seconds INTEGER NOT NULL DEFAULT 0,
            details_json TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_game_records_user ON game_records(user_id, game_type, created_at)");
        $db->exec("CREATE TABLE IF NOT EXISTS support_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            sender_id INTEGER NOT NULL,
            sender_role VARCHAR(20) NOT NULL DEFAULT 'user',
            message TEXT NOT NULL,
            is_read INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            read_at DATETIME NULL
        )");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_support_user ON support_messages(user_id, sender_role, is_read)");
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

        CREATE TABLE IF NOT EXISTS game_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id VARCHAR(64) NOT NULL,
            game_type VARCHAR(30) NOT NULL,
            level VARCHAR(20) NOT NULL DEFAULT 'easy',
            score INT NOT NULL DEFAULT 0,
            total_questions INT NOT NULL DEFAULT 10,
            correct_answers INT NOT NULL DEFAULT 0,
            wrong_answers INT NOT NULL DEFAULT 0,
            accuracy_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            time_spent_seconds INT NOT NULL DEFAULT 0,
            details_json MEDIUMTEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_game (user_id, game_type, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        CREATE TABLE IF NOT EXISTS support_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            sender_id INT NOT NULL,
            sender_role VARCHAR(20) NOT NULL DEFAULT 'user',
            message TEXT NOT NULL,
            is_read TINYINT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            read_at DATETIME NULL,
            INDEX idx_user_id (user_id),
            INDEX idx_sender_role_read (sender_role, is_read),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
        $db->exec($schema);

        try {
            $chkAdmin = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' OR username = 'admin'");
            if ($chkAdmin && (int)$chkAdmin->fetchColumn() === 0) {
                $adminPass = password_hash('admin123', PASSWORD_BCRYPT);
                $db->exec("INSERT INTO users (username, name, email, password, role) VALUES ('admin', 'Quản Trị Viên', 'admin@dictaflow.app', '{$adminPass}', 'admin')");
            }
        } catch (Throwable $e) {}
    }

    public static function autoSeedIfEmpty(PDO $mysqlDb): void {
        try {
            $stmt = $mysqlDb->query("SELECT COUNT(*) FROM lessons");
            if ($stmt && (int)$stmt->fetchColumn() === 0) {
                $sqlPath = __DIR__ . '/../data/mysql_schema.sql';
                if (file_exists($sqlPath)) {
                    $sqlContent = file_get_contents($sqlPath);
                    if ($sqlContent) {
                        $mysqlDb->exec($sqlContent);
                    }
                }
            } else {
                // Tự động nạp hoặc cập nhật bộ 10 đề 2023 nếu chưa có Category 2 hoặc bài học còn dính tiền tố A/B/C/D hoặc "Go on to the next page"
                $mysqlDb->exec("CREATE TABLE IF NOT EXISTS sys_migrations (name VARCHAR(100) PRIMARY KEY, applied_at DATETIME)");
                $needsUpdate = false;

                $chkMig = $mysqlDb->query("SELECT COUNT(*) FROM sys_migrations WHERE name = 'v_2023_clean_audio_and_text_v3'");
                if ($chkMig && (int)$chkMig->fetchColumn() === 0) {
                    $needsUpdate = true;
                } else {
                    $chkCorrupted = $mysqlDb->query("SELECT COUNT(*) FROM lessons WHERE category_id = 2 AND (
                        sentences LIKE '%Go on to the next page%'
                        OR sentences LIKE '%\"text\": \"A. %'
                        OR sentences LIKE '%\"text\": \"B. %'
                        OR sentences LIKE '%\"text\": \"C. %'
                        OR sentences LIKE '%\"text\": \"D. %'
                        OR sentences LIKE '%Part 1.mp3%'
                        OR title LIKE 'ETS%'
                        OR slug LIKE 'toeic-%'
                    )");
                    if ($chkCorrupted && (int)$chkCorrupted->fetchColumn() > 0) {
                        $needsUpdate = true;
                    } else {
                        $chkCat = $mysqlDb->query("SELECT COUNT(*) FROM categories WHERE id = 2 AND slug = 'series-2023'");
                        if ($chkCat && (int)$chkCat->fetchColumn() === 0) {
                            $needsUpdate = true;
                        } else {
                            $chkCount = $mysqlDb->query("SELECT COUNT(*) FROM lessons WHERE category_id = 2");
                            if ($chkCount && (int)$chkCount->fetchColumn() < 20) {
                                $needsUpdate = true;
                            }
                        }
                    }
                }

                if ($needsUpdate) {
                    $mysqlDb->exec("DELETE FROM lessons WHERE category_id = 2;");
                    $ets23 = __DIR__ . '/../data/ets_2023.sql';
                    if (file_exists($ets23)) {
                        $sqlContent = file_get_contents($ets23);
                        if ($sqlContent) {
                            $mysqlDb->exec($sqlContent);
                        }
                    }
                    $mysqlDb->exec("INSERT INTO sys_migrations (name, applied_at) VALUES ('v_2023_clean_audio_and_text_v3', NOW()) ON DUPLICATE KEY UPDATE applied_at = NOW()");
                }
            }
        } catch (Exception $e) {
            error_log("Auto-seed error: " . $e->getMessage());
        }
    }

    private static function renderConnectionError(string $host, string $port, string $dbName, string $user, string $errorDetails): void {
        http_response_code(500);

        if (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'driver' => 'mysql',
                'message' => 'Không thể kết nối cơ sở dữ liệu MySQL',
                'host' => $host,
                'port' => $port,
                'database' => $dbName,
                'user' => $user,
                'details' => $errorDetails
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        }

        ?>
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Lỗi Kết Nối MySQL | DictaFlow</title>
            <style>
                * { box-sizing: border-box; margin: 0; padding: 0; }
                body {
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                    background-color: #FFFFFF;
                    color: #111111;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    min-height: 100vh;
                    padding: 24px;
                }
                .card {
                    max-width: 680px;
                    width: 100%;
                    border: 1px solid #E5E5E5;
                    border-radius: 0px;
                    padding: 40px;
                    background: #FFFFFF;
                }
                .badge {
                    display: inline-block;
                    background: #000000;
                    color: #FFFFFF;
                    font-size: 11px;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.05em;
                    padding: 4px 10px;
                    margin-bottom: 20px;
                }
                h1 {
                    font-size: 24px;
                    font-weight: 700;
                    letter-spacing: -0.02em;
                    margin-bottom: 12px;
                }
                p {
                    font-size: 14px;
                    line-height: 1.6;
                    color: #555555;
                    margin-bottom: 20px;
                }
                .info-box {
                    background: #F9F9F9;
                    border: 1px solid #EEEEEE;
                    padding: 16px;
                    font-family: monospace;
                    font-size: 12px;
                    color: #333333;
                    margin-bottom: 24px;
                    word-break: break-all;
                }
                .steps {
                    border-top: 1px solid #EEEEEE;
                    padding-top: 20px;
                }
                .steps h2 {
                    font-size: 14px;
                    font-weight: 700;
                    margin-bottom: 12px;
                    text-transform: uppercase;
                    letter-spacing: 0.05em;
                }
                .steps ol {
                    padding-left: 20px;
                    font-size: 13px;
                    color: #444444;
                    line-height: 1.8;
                }
            </style>
        </head>
        <body>
            <div class="card">
                <span class="badge">MySQL Required</span>
                <h1>Chưa thể kết nối MySQL</h1>
                <p>Hệ thống DictaFlow đã được cấu hình hoạt động độc quyền trên cơ sở dữ liệu <strong>MySQL</strong> (đã ngừng sử dụng SQLite theo yêu cầu). Máy chủ hiện chưa nhận được phản hồi từ cơ sở dữ liệu MySQL.</p>
                
                <div class="info-box">
                    <strong>Host:</strong> <?= htmlspecialchars($host) ?>:<?= htmlspecialchars($port) ?><br>
                    <strong>Database:</strong> <?= htmlspecialchars($dbName) ?><br>
                    <strong>User:</strong> <?= htmlspecialchars($user) ?><br>
                    <strong>Chi tiết lỗi:</strong> <?= htmlspecialchars($errorDetails) ?>
                </div>

                <div class="steps">
                    <h2>Cách khắc phục:</h2>
                    <ol>
                        <li><strong>Trên Railway:</strong> Vào service <strong>DictationToeic</strong> &rarr; tab <strong>Variables</strong> &rarr; Thêm biến <code>MYSQL_URL</code> tham chiếu đến MySQL (hoặc dùng URL Public của MySQL).</li>
                        <li><strong>Dưới máy Local (XAMPP):</strong> Mở XAMPP Control Panel và bấm <strong>Start</strong> tại MySQL (cổng 3306).</li>
                        <li>Sau khi cấu hình xong, hãy tải lại trang này.</li>
                    </ol>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}
