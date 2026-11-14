-- ===================================================
-- DictaFlow - Minimalist English Dictation Platform
-- SQL Schema (MySQL & SQLite Compatible)
-- ===================================================

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    level VARCHAR(20) NOT NULL DEFAULT 'B1',
    description TEXT,
    content TEXT NOT NULL,
    sentences TEXT NOT NULL,
    audio_source VARCHAR(20) DEFAULT 'tts',
    audio_url VARCHAR(500) NULL,
    total_words INT DEFAULT 0,
    views_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS practice_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lesson_id INT,
    mode VARCHAR(30) DEFAULT 'sentence_by_sentence',
    accuracy_rate DECIMAL(5,2) NOT NULL,
    correct_words INT NOT NULL,
    incorrect_words INT NOT NULL,
    missing_words INT NOT NULL,
    time_spent_seconds INT NOT NULL,
    completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    user_transcript TEXT,
    FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

