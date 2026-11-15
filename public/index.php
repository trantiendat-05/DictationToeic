<?php
/**
 * Application Entry Point & Router
 * DictaFlow - Clean, Minimalist English Dictation Platform
 */

// Error handling in development
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Autoload config & controllers
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/LessonController.php';
require_once __DIR__ . '/../controllers/PracticeController.php';
require_once __DIR__ . '/../controllers/StatsController.php';
require_once __DIR__ . '/../controllers/AudioStreamer.php';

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

    default:
        http_response_code(404);
        echo "<!DOCTYPE html><html><head><title>404 Not Found</title></head><body style='font-family:sans-serif;padding:50px;text-align:center;'><h1>404 - Page Not Found</h1><p><a href='index.php'>Return to DictaFlow</a></p></body></html>";
        break;
}

