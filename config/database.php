<?php
/**
 * Database Connection & Initialization
 * DictaFlow - Minimalist English Dictation Platform
 */

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $driver = 'sqlite'; // Có thể đổi thành 'mysql' khi cần
            
            if ($driver === 'sqlite') {
                $dbPath = __DIR__ . '/../data/dictation.sqlite';
                $isNew = !file_exists($dbPath);
                
                try {
                    self::$instance = new PDO("sqlite:" . $dbPath);
                    self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                    
                    if ($isNew) {
                        self::initializeSchema(self::$instance);
                        self::seedInitialData(self::$instance);
                    } else {
                        self::runMigrations(self::$instance);
                    }
                } catch (PDOException $e) {
                    die("Database SQLite Connection Error: " . $e->getMessage());
                }
            } else {
                // Cấu hình MySQL nếu cần
                $host = '127.0.0.1';
                $port = '3306';
                $dbName = 'dictaflow';
                $user = 'root';
                $pass = '';
                
                try {
                    self::$instance = new PDO("mysql:host=$host;port=$port;dbname=$dbName;charset=utf8mb4", $user, $pass);
                    self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    die("Database MySQL Connection Error: " . $e->getMessage());
                }
            }
        }
        return self::$instance;
    }

    private static function initializeSchema(PDO $db): void {
        $schema = <<<SQL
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
            sentences TEXT NOT NULL, -- JSON array of sentences
            audio_source VARCHAR(20) DEFAULT 'tts', -- 'tts' or 'url'
            audio_url VARCHAR(500) NULL,
            total_words INTEGER DEFAULT 0,
            views_count INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id)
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
            user_transcript TEXT,
            FOREIGN KEY (lesson_id) REFERENCES lessons(id)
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

        CREATE TABLE IF NOT EXISTS user_notes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            word VARCHAR(100) NOT NULL,
            phonetic VARCHAR(100),
            meaning TEXT,
            example_sentence TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
SQL;
        $db->exec($schema);
    }

    private static function runMigrations(PDO $db): void {
        try {
            $cols = $db->query("PRAGMA table_info(practice_records)")->fetchAll();
            $hasUserId = false;
            foreach ($cols as $col) {
                if ($col['name'] === 'user_id') {
                    $hasUserId = true;
                    break;
                }
            }
            if (!$hasUserId) {
                $db->exec("ALTER TABLE practice_records ADD COLUMN user_id VARCHAR(64) NULL");
            }

            $db->exec("CREATE TABLE IF NOT EXISTS user_progress (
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
            )");
        } catch (PDOException $e) {
            // Log or ignore migration conflicts
        }
    }

    private static function seedInitialData(PDO $db): void {
        // 1. Categories
        $categories = [
            ['Giao Tiếp & Đời Sống', 'daily-life', 'Các đoạn hội thoại tiếng Anh hàng ngày và tình huống thông dụng'],
            ['IELTS & Học Thuật', 'ielts-academic', 'Bài giảng, thuyết trình và thảo luận học thuật chuyên sâu'],
            ['Tiếng Anh Công Sở', 'business-work', 'Giao tiếp nơi làm việc, họp hành và trao đổi công việc'],
            ['Tin Tức & Truyện Ngắn', 'stories-news', 'Các câu chuyện thú vị, sự kiện thế giới và văn hóa']
        ];
        $catStmt = $db->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
        foreach ($categories as $cat) {
            $catStmt->execute($cat);
        }

        // 2. Lessons Sample Data
        $lessons = [
            [
                'category_id' => 1,
                'title' => 'Morning Routine & Healthy Habits',
                'slug' => 'morning-routine-healthy-habits',
                'level' => 'A2',
                'description' => 'A gentle introduction to English dictation. Clear pronunciation and practical daily vocabulary.',
                'content' => "A healthy morning routine sets the tone for a productive day. First, drink a large glass of warm water to rehydrate your body. Then, spend at least ten minutes stretching or going for a brisk walk. Eating a nutritious breakfast gives your brain the energy it needs. Finally, write down three key goals before starting your work.",
                'audio_source' => 'tts',
                'audio_url' => null
            ],
            [
                'category_id' => 1,
                'title' => 'Ordering Coffee at a Local Cafe',
                'slug' => 'ordering-coffee-local-cafe',
                'level' => 'A1',
                'description' => 'Essential conversational English for ordering drinks and pastries with natural spoken flow.',
                'content' => "Good morning! Can I get a medium hot latte with oat milk, please? I would also like a blueberry muffin if it is fresh. Is there any extra charge for plant-based milk? Thank you very much, I will pay with a credit card.",
                'audio_source' => 'tts',
                'audio_url' => null
            ],
            [
                'category_id' => 2,
                'title' => 'The Power of Sleep on Memory Consolidation',
                'slug' => 'power-of-sleep-memory-consolidation',
                'level' => 'B2',
                'description' => 'Academic lecture excerpt exploring neuroscience, cognitive performance, and memory retention.',
                'content' => "Neuroscientists have long established that adequate sleep is vital for cognitive function. During deep non-rapid eye movement sleep, the brain actively replays memories acquired throughout the day. This biological process transfers short-term memories from the hippocampus to the neocortex for long-term storage. Consequently, chronic sleep deprivation severely impairs critical thinking, emotional stability, and language acquisition.",
                'audio_source' => 'tts',
                'audio_url' => null
            ],
            [
                'category_id' => 3,
                'title' => 'Effective Communication in Remote Teams',
                'slug' => 'effective-communication-remote-teams',
                'level' => 'B1',
                'description' => 'Workplace English on asynchronous communication, setting expectations, and team collaboration.',
                'content' => "Asynchronous communication has become the backbone of modern remote work. Instead of expecting immediate replies, team members document project updates in shared workspaces. Clarity and brevity are essential when writing project specifications. When conflicts arise, scheduling a brief video call is often far more effective than exchanging lengthy email threads.",
                'audio_source' => 'tts',
                'audio_url' => null
            ],
            [
                'category_id' => 4,
                'title' => 'The Architecture of Ancient Libraries',
                'slug' => 'architecture-ancient-libraries',
                'level' => 'C1',
                'description' => 'Rich historical narrative with advanced vocabulary, complex sentence structures, and varied cadence.',
                'content' => "Throughout antiquity, magnificent libraries served not merely as repositories for precious scrolls, but as intellectual sanctuaries of civilization. The famed Library of Alexandria epitomized humanity's relentless quest to aggregate all universal knowledge under a singular roof. Scholars congregated within colonnaded courtyards, debating philosophy while painstakingly transcribing fragile papyrus manuscripts.",
                'audio_source' => 'tts',
                'audio_url' => null
            ]
        ];

        $lessonStmt = $db->prepare("INSERT INTO lessons (category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($lessons as $l) {
            // Tách câu thông minh
            $sentences = self::splitSentences($l['content']);
            $totalWords = str_word_count($l['content']);
            $lessonStmt->execute([
                $l['category_id'],
                $l['title'],
                $l['slug'],
                $l['level'],
                $l['description'],
                $l['content'],
                json_encode($sentences, JSON_UNESCAPED_UNICODE),
                $l['audio_source'],
                $l['audio_url'],
                $totalWords
            ]);
        }
    }

    public static function splitSentences(string $text): array {
        // Tách câu theo dấu chấm, chấm hỏi, chấm than mà không làm hỏng từ viết tắt thông thường
        $cleaned = trim($text);
        $regex = '/(?<=[.?!])\s+(?=[A-Z0-9"\'“])/u';
        $parts = preg_split($regex, $cleaned, -1, PREG_SPLIT_NO_EMPTY);
        
        $sentences = [];
        $index = 1;
        foreach ($parts as $p) {
            $p = trim($p);
            if (!empty($p)) {
                $sentences[] = [
                    'index' => $index++,
                    'text' => $p,
                    'word_count' => str_word_count($p)
                ];
            }
        }
        return $sentences;
    }
}

