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

            // Hàm phân giải DNS trực tiếp qua UDP fd12::10
            function resolveDnsDirect($host, $type = 1) { // 1 = A, 28 = AAAA
                $fp = @fsockopen("udp://[fd12::10]", 53, $errno, $errstr, 2);
                if (!$fp) return null;
                $packet = pack('nnnnnn', rand(1000, 9999), 0x0100, 1, 0, 0, 0);
                foreach (explode('.', $host) as $p) {
                    $packet .= chr(strlen($p)) . $p;
                }
                $packet .= chr(0) . pack('nn', $type, 1);
                fwrite($fp, $packet);
                stream_set_timeout($fp, 2);
                $res = fread($fp, 512);
                fclose($fp);
                if (!$res || strlen($res) < 12) return null;
                
                $rcode = ord($res[3]) & 0x0F;
                $ancount = (ord($res[6]) << 8) | ord($res[7]);
                if ($rcode !== 0 || $ancount === 0) return ['rcode' => $rcode, 'ancount' => $ancount];

                // Bỏ qua header (12 bytes) + question
                $offset = 12;
                while ($offset < strlen($res) && ord($res[$offset]) !== 0) {
                    $offset += ord($res[$offset]) + 1;
                }
                $offset += 5; // null byte + type(2) + class(2)

                $ips = [];
                for ($i = 0; $i < $ancount && $offset < strlen($res); $i++) {
                    if ((ord($res[$offset]) & 0xC0) === 0xC0) {
                        $offset += 2; // compressed name pointer
                    } else {
                        while ($offset < strlen($res) && ord($res[$offset]) !== 0) $offset += ord($res[$offset]) + 1;
                        $offset++;
                    }
                    $rtype = (ord($res[$offset]) << 8) | ord($res[$offset + 1]);
                    $rdlength = (ord($res[$offset + 8]) << 8) | ord($res[$offset + 9]);
                    $rdata = substr($res, $offset + 10, $rdlength);
                    $offset += 10 + $rdlength;

                    if ($rtype === 1 && $rdlength === 4) { // IPv4
                        $ips[] = inet_ntop($rdata);
                    } elseif ($rtype === 28 && $rdlength === 16) { // IPv6
                        $ips[] = inet_ntop($rdata);
                    }
                }
                return ['rcode' => $rcode, 'ips' => $ips];
            }

            $candidates = [
                'mysql.railway.internal',
                'MySQL.railway.internal',
                'mysql-volume.railway.internal',
                'mysql-production.railway.internal',
                'mysql-db.railway.internal',
                'database.railway.internal',
                'db.railway.internal',
                'mysql-service.railway.internal',
                'mysql-1.railway.internal',
                'mysql.production.railway.internal'
            ];

            $foundHost = null;
            $dnsResults = [];
            foreach ($candidates as $cand) {
                $res = resolveDnsDirect($cand, 1);
                if (!empty($res['ips'])) {
                    $dnsResults[$cand] = $res;
                    $foundHost = $cand;
                    break;
                }
                $res6 = resolveDnsDirect($cand, 28);
                if (!empty($res6['ips'])) {
                    $dnsResults[$cand] = $res6;
                    $foundHost = $cand;
                    break;
                }
                $dnsResults[$cand] = $res ? $res['rcode'] : 'timeout';
            }

            echo json_encode([
                'status' => 'success',
                'driver' => $driver,
                'connection' => $info,
                'private_domain' => getenv('RAILWAY_PRIVATE_DOMAIN'),
                'found_host' => $foundHost,
                'dns_probe' => $dnsResults,
                'detected_db_keys' => $relevantKeys,
                'users_in_db' => $userCount,
                'tables' => $tables,
                'last_error' => Database::getLastError(),
                'server_time' => date('Y-m-d H:i:s'),
                'deploy_version' => 'v3.0-multi-host-probe'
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
