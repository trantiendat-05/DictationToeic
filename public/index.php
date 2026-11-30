<?php
/**
 * Application Entry Point & Clean URL Router
 * DictaFlow - Clean, Minimalist English Dictation Platform
 * Supports both Clean SEO URLs (/luyen-chep/slug) & Classic Query Parameters
 */

// Bỏ qua và phục vụ file tĩnh trực tiếp nếu đang chạy PHP Built-in Web Server
if (php_sapi_name() === 'cli-server') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $realPath = __DIR__ . $uriPath;
    if ($uriPath !== '/' && file_exists($realPath) && !is_dir($realPath)) {
        return false;
    }
}

// Error handling & Vietnam timezone
error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Autoload config, models, services & controllers
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../controllers/LessonController.php';
require_once __DIR__ . '/../controllers/PracticeController.php';
require_once __DIR__ . '/../controllers/StatsController.php';
require_once __DIR__ . '/../controllers/AudioStreamer.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/EntertainmentController.php';
require_once __DIR__ . '/../controllers/VocabularyController.php';
require_once __DIR__ . '/../controllers/LandingController.php';
require_once __DIR__ . '/../controllers/MessageController.php';
require_once __DIR__ . '/../controllers/AvatarFrameController.php';
require_once __DIR__ . '/../controllers/PolicyController.php';

// Khởi tạo session an toàn
AuthService::init();

// ========================================================
// CLEAN URL ROUTER
// ========================================================
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$parsedUrl = parse_url($requestUri);
$rawPath = trim($parsedUrl['path'] ?? '', '/');

// Loại bỏ prefix thư mục con hoặc index.php nếu có
$scriptName = trim($_SERVER['SCRIPT_NAME'] ?? '', '/');
$scriptDir = dirname($scriptName);
if ($scriptDir !== '.' && $scriptDir !== '') {
    if (str_starts_with($rawPath, $scriptDir)) {
        $rawPath = trim(substr($rawPath, strlen($scriptDir)), '/');
    }
}
if ($rawPath === 'index.php') {
    $rawPath = '';
} elseif (str_starts_with($rawPath, 'index.php/')) {
    $rawPath = substr($rawPath, 10);
}

// Ưu tiên param route truyền thống nếu có (backwards compatibility)
$route = $_GET['route'] ?? '';

if (empty($route)) {
    if ($rawPath === '' || $rawPath === 'landing') {
        // Trang chủ: Chưa đăng nhập hiển thị Landing Page, đã đăng nhập chuyển thẳng vào Luyện nghe
        if (AuthService::check()) {
            $route = 'listening';
        } else {
            $route = 'landing';
        }
    } elseif ($rawPath === 'luyen-nghe' || $rawPath === 'listening' || $rawPath === 'home') {
        $route = 'listening';
    } elseif (preg_match('#^(luyen-chep|practice)/([^/]+)$#i', $rawPath, $m)) {
        $route = 'practice';
        $slug = urldecode($m[2]);
        if (is_numeric($slug)) {
            $_GET['id'] = (int)$slug;
        } else {
            $_GET['slug'] = $slug;
        }
    } elseif (preg_match('#^(danh-muc|category)/([^/]+)$#i', $rawPath, $m)) {
        $route = 'listening';
        $_GET['category_slug'] = urldecode($m[2]);
    } elseif ($rawPath === 'thong-ke' || $rawPath === 'stats') {
        $route = 'stats';
    } elseif ($rawPath === 'tu-vung' || $rawPath === 'vocabulary') {
        $route = 'vocabulary';
    } elseif ($rawPath === 'thu-thach' || $rawPath === 'challenges' || $rawPath === 'giai-tri' || $rawPath === 'entertainment') {
        $route = 'challenges';
    } elseif ($rawPath === 'thu-thach/sound-quiz' || $rawPath === 'giai-tri/sound-quiz' || $rawPath === 'sound-quiz') {
        $route = 'sound-quiz';
    } elseif ($rawPath === 'thu-thach/sentence-puzzle' || $rawPath === 'giai-tri/sentence-puzzle' || $rawPath === 'sentence-puzzle') {
        $route = 'sentence-puzzle';
    } elseif ($rawPath === 'tao-bai-hoc' || $rawPath === 'create') {
        $route = 'create';
    } elseif ($rawPath === 'store') {
        $route = 'store';
    } elseif ($rawPath === 'dang-nhap' || $rawPath === 'login') {
        $route = 'login';
    } elseif ($rawPath === 'dang-ky' || $rawPath === 'register') {
        $route = 'register';
    } elseif ($rawPath === 'dang-xuat' || $rawPath === 'logout') {
        $route = 'logout';
    } elseif ($rawPath === 'tai-khoan' || $rawPath === 'profile') {
        $route = 'profile';
    } elseif ($rawPath === 'dieu-khoan-su-dung' || $rawPath === 'terms' || $rawPath === 'terms-of-service') {
        $route = 'terms';
    } elseif ($rawPath === 'chinh-sach-quyen-rieng-tu' || $rawPath === 'privacy' || $rawPath === 'privacy-policy') {
        $route = 'privacy';
    } elseif ($rawPath === 'chinh-sach-diem-thuong' || $rawPath === 'rewards-policy' || $rawPath === 'reward-policy') {
        $route = 'rewards';
    } elseif ($rawPath === 'lien-he' || $rawPath === 'contact') {
        $route = 'contact';
    } elseif ($rawPath === 'tim-kiem' || $rawPath === 'search') {
        $route = 'home';
    } elseif (preg_match('#^audio/([^/]+)/([^/]+)$#i', $rawPath, $m)) {
        $route = 'stream-audio';
        $_GET['test'] = urldecode($m[1]);
        $_GET['file'] = urldecode($m[2]);
    } elseif (str_starts_with($rawPath, 'api/')) {
        $route = $rawPath;
    } else {
        $route = $rawPath;
    }
}

// Ghi nhận route đã giải quyết vào $_GET để tất cả view & layout nhận diện chính xác trang hiện tại
$_GET['route'] = $route;

// ========================================================
// CONTROLLER DISPATCHER
// ========================================================
switch ($route) {
    case 'landing':
        (new LandingController())->index();
        break;

    case 'listening':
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

    case 'vocabulary':
    case 'tu-vung':
        (new VocabularyController())->index();
        break;

    case 'api/vocabulary/words':
        (new VocabularyController())->apiGetWords();
        break;

    case 'challenges':
    case 'thu-thach':
    case 'entertainment':
    case 'giai-tri':
        (new EntertainmentController())->hub();
        break;

    case 'sound-quiz':
    case 'thu-thach/sound-quiz':
    case 'giai-tri/sound-quiz':
        (new EntertainmentController())->soundQuiz();
        break;

    case 'sentence-puzzle':
    case 'thu-thach/sentence-puzzle':
    case 'giai-tri/sentence-puzzle':
        (new EntertainmentController())->sentencePuzzle();
        break;

    case 'api/game/sound-quiz-data':
        (new EntertainmentController())->getSoundQuizData();
        break;

    case 'api/game/sentence-puzzle-data':
        (new EntertainmentController())->getSentencePuzzleData();
        break;

    case 'api/game/save-record':
        (new EntertainmentController())->saveRecord();
        break;

    case 'api/game/history':
        (new EntertainmentController())->getHistory();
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

    case 'api/auth/google':
        (new AuthController())->googleLogin();
        break;

    case 'api/auth/google-confirm-consent':
        (new AuthController())->googleConfirmConsent();
        break;

    case 'profile':
        (new AuthController())->profile();
        break;

    case 'terms':
        (new PolicyController())->terms();
        break;

    case 'privacy':
        (new PolicyController())->privacy();
        break;

    case 'rewards':
        (new PolicyController())->rewards();
        break;

    case 'contact':
        (new PolicyController())->contact();
        break;

    case 'api/messages':
        (new MessageController())->apiGetMessages();
        break;

    case 'api/messages/send':
        (new MessageController())->apiSendMessage();
        break;

    case 'api/messages/conversations':
        (new MessageController())->apiGetConversations();
        break;

    case 'api/vocabulary/toggle-mastered':
        (new VocabularyController())->apiToggleMastered();
        break;

    case 'api/avatar-frames':
        (new AvatarFrameController())->apiGetState();
        break;

    case 'api/avatar-frames/buy':
        (new AvatarFrameController())->apiPurchase();
        break;

    case 'api/avatar-frames/equip':
        (new AvatarFrameController())->apiEquip();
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
            $lessonCount = 0;
            try {
                $userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
                $lessonCount = (int)$pdo->query("SELECT COUNT(*) FROM lessons")->fetchColumn();
            } catch (Exception $e) {}
            
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $envKeys = [];
            $envFile = __DIR__ . '/../config/env.json';
            if (file_exists($envFile)) {
                $rawEnv = json_decode(@file_get_contents($envFile), true);
                if (is_array($rawEnv)) {
                    $envKeys = array_keys($rawEnv);
                }
            }
            $relevantKeys = array_values(array_filter($envKeys, function($k) {
                return preg_match('/(MYSQL|DATABASE|DB_|PORT|RAILWAY)/i', $k);
            }));

            echo json_encode([
                'status' => 'success',
                'driver' => $driver,
                'connection' => $info,
                'users_in_db' => $userCount,
                'lessons_in_db' => $lessonCount,
                'tables' => $tables,
                'detected_env_keys' => $relevantKeys,
                'server_time' => date('Y-m-d H:i:s'),
                'engine' => 'Dedicated MySQL Engine (No SQLite Fallback)'
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode([
                'status' => 'error',
                'driver' => 'mysql',
                'message' => $e->getMessage(),
                'last_error' => Database::getLastError()
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        exit;

    default:
        http_response_code(404);
        echo "<!DOCTYPE html><html lang='vi'><head><meta charset='UTF-8'><title>404 - Không tìm thấy trang | DictaFlow</title><style>body{font-family:Inter,sans-serif;background:#fff;color:#111;text-align:center;padding:80px 20px;}h1{font-size:2.5rem;font-weight:900;margin-bottom:12px;}p{color:#666;font-size:1.05rem;margin-bottom:28px;}a{display:inline-block;background:#000;color:#fff;padding:12px 24px;text-decoration:none;font-weight:600;font-size:0.9rem;}a:hover{background:#333;}</style></head><body><h1>404 - Không Tìm Thấy Trang</h1><p>Đường dẫn bạn yêu cầu không tồn tại hoặc đã được thay đổi.</p><a href='/'>Quay Về Trang Chủ DictaFlow</a></body></html>";
        break;
}
