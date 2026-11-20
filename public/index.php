<?php
/**
 * Application Entry Point & Router
 * DictaFlow - Clean, Minimalist English Dictation Platform
 */

// Error handling in development
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Autoload config, models, services & controllers
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../controllers/LessonController.php';
require_once __DIR__ . '/../controllers/PracticeController.php';
require_once __DIR__ . '/../controllers/StatsController.php';
require_once __DIR__ . '/../controllers/AudioStreamer.php';
require_once __DIR__ . '/../controllers/AuthController.php';

// Khởi tạo session an toàn
AuthService::init();

$route = $_GET['route'] ?? 'home';

switch ($route) {
    case 'home':
        (new LessonController())->index();
        break;

    case 'create':
        (new LessonController())->create();
        break;

    case 'store':
        (new LessonController())->store();
        break;

    case 'practice':
        (new PracticeController())->practice();
        break;

    case 'stats':
        (new StatsController())->index();
        break;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new AuthController())->processLogin();
        } else {
            (new AuthController())->showLogin();
        }
        break;

    case 'register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new AuthController())->processRegister();
        } else {
            (new AuthController())->showRegister();
        }
        break;

    case 'logout':
        (new AuthController())->logout();
        break;

    case 'profile':
        (new AuthController())->profile();
        break;

    case 'api/change-password':
    case 'change-password':
        (new AuthController())->changePassword();
        break;

    case 'api/save-record':
        (new PracticeController())->saveRecord();
        break;

    case 'api/save-progress':
        (new PracticeController())->saveProgress();
        break;

    case 'api/clear-progress':
        (new PracticeController())->clearProgress();
        break;

    case 'stream-audio':
        $test = $_GET['test'] ?? '';
        $file = $_GET['file'] ?? '';
        AudioStreamer::stream($test, $file);
        break;

    case 'api/db-status':
        header('Content-Type: application/json; charset=utf-8');
        try {
            $pdo = Database::getConnection();
            $driver = Database::getDriver();
            $info = Database::getConnectionInfo();
            $userCount = 0;
            try {
                $userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            } catch (Exception $e) {}
            
            $tables = [];
            if ($driver === 'mysql') {
                $stmt = $pdo->query("SHOW TABLES");
                $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } else {
                $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'");
                $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }

            $envKeys = [];
            $envFile = __DIR__ . '/../config/env.json';
            if (file_exists($envFile)) {
                $rawEnv = json_decode(@file_get_contents($envFile), true);
                if (is_array($rawEnv)) {
                    $envKeys = array_keys($rawEnv);
                }
            }
            // Lọc các key liên quan đến DB và hệ thống (không lộ password)
            $relevantKeys = array_values(array_filter($envKeys, function($k) {
                return preg_match('/(MYSQL|DATABASE|DB_|PORT|RAILWAY)/i', $k);
            }));

            $dnsA = @dns_get_record('mysql.railway.internal', DNS_A);
            $dnsAAAA = @dns_get_record('mysql.railway.internal', DNS_AAAA);
            $resolvConf = @file_get_contents('/etc/resolv.conf');

            // Truy vấn trực tiếp DNS server fd12::10 qua UDP socket
            $rawDnsResult = 'none';
            try {
                $fp = @fsockopen("udp://[fd12::10]", 53, $errno, $errstr, 2);
                if ($fp) {
                    $id = 0x1234;
                    $packet = pack('nnnnnn', $id, 0x0100, 1, 0, 0, 0);
                    foreach (explode('.', 'mysql.railway.internal') as $part) {
                        $packet .= chr(strlen($part)) . $part;
                    }
                    $packet .= chr(0);
                    $packet .= pack('nn', 28, 1); // AAAA
                    fwrite($fp, $packet);
                    stream_set_timeout($fp, 2);
                    $raw = fread($fp, 512);
                    fclose($fp);
                    $rawDnsResult = $raw ? ('Hex response: ' . bin2hex($raw)) : 'No response from fd12::10';
                } else {
                    $rawDnsResult = "Cannot connect to [fd12::10]:53 - $errno: $errstr";
                }
            } catch (Throwable $t) {
                $rawDnsResult = "Exception: " . $t->getMessage();
            }

            echo json_encode([
                'status' => 'success',
                'driver' => $driver,
                'connection' => $info,
                'private_domain' => getenv('RAILWAY_PRIVATE_DOMAIN'),
                'dns_check' => [
                    'A' => $dnsA,
                    'AAAA' => $dnsAAAA,
                    'resolv_conf' => $resolvConf,
                    'raw_dns_socket' => $rawDnsResult
                ],
                'detected_db_keys' => $relevantKeys,
                'users_in_db' => $userCount,
                'tables' => $tables,
                'last_error' => Database::getLastError(),
                'server_time' => date('Y-m-d H:i:s'),
                'deploy_version' => 'v2.8-dns-socket'
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        } catch (Exception $e) {
            echo json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
        exit;

    default:
        http_response_code(404);
        echo "<!DOCTYPE html><html><head><title>404 Not Found</title></head><body style='font-family:sans-serif;padding:50px;text-align:center;'><h1>404 - Page Not Found</h1><p><a href='index.php'>Return to DictaFlow</a></p></body></html>";
        break;
}
