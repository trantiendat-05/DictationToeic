package com.toeicdictation.config;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.boot.ApplicationArguments;
import org.springframework.boot.ApplicationRunner;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.security.crypto.bcrypt.BCryptPasswordEncoder;
import org.springframework.stereotype.Component;

import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.HashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;

@Component
public class DatabaseInitializer implements ApplicationRunner {
    private static final Logger log = LoggerFactory.getLogger(DatabaseInitializer.class);

    private final JdbcTemplate jdbc;
    private final AppEnvConfig envConfig;
    private final BCryptPasswordEncoder passwordEncoder = new BCryptPasswordEncoder();

    public DatabaseInitializer(JdbcTemplate jdbc, AppEnvConfig envConfig) {
        this.jdbc = jdbc;
        this.envConfig = envConfig;
    }

    @Override
    public void run(ApplicationArguments args) {
        try {
            ensureCoreTables();
            ensureUserExtraColumns();
            ensureDefaultAdmin();
            autoSeedLessonsIfEmpty();
        } catch (Exception e) {
            log.warn("DatabaseInitializer encountered an issue: {}", e.getMessage());
        }
    }

    private void ensureCoreTables() {
        jdbc.execute("""
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(64) NOT NULL UNIQUE,
                name VARCHAR(100) NULL,
                email VARCHAR(191) NULL,
                password VARCHAR(255) NOT NULL,
                role VARCHAR(20) DEFAULT 'user',
                google_id VARCHAR(128) NULL UNIQUE,
                auth_provider VARCHAR(30) NOT NULL DEFAULT 'local',
                avatar_url VARCHAR(500) NULL,
                terms_accepted_at DATETIME NULL,
                terms_version VARCHAR(32) NULL,
                privacy_version VARCHAR(32) NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
            CREATE TABLE IF NOT EXISTS categories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL UNIQUE,
                description TEXT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
            CREATE TABLE IF NOT EXISTS user_vocabulary_mastered (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                word_id INT NOT NULL,
                mastered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_word (user_id, word_id),
                INDEX idx_user_id (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
            CREATE TABLE IF NOT EXISTS user_avatar_frames (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                frame_key VARCHAR(64) NOT NULL,
                cost_paid INT NOT NULL DEFAULT 0,
                purchased_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_frame (user_id, frame_key),
                INDEX idx_user_id (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
            CREATE TABLE IF NOT EXISTS user_avatar_settings (
                user_id INT PRIMARY KEY,
                total_points INT NOT NULL DEFAULT 0,
                equipped_frame VARCHAR(64) NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);

        jdbc.execute("""
            CREATE TABLE IF NOT EXISTS user_point_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                source_type VARCHAR(40) NOT NULL,
                source_ref VARCHAR(120) NOT NULL,
                points INT NOT NULL DEFAULT 0,
                description VARCHAR(255) NOT NULL DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_source (user_id, source_ref),
                INDEX idx_user_created (user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """);
    }

    private void ensureUserExtraColumns() {
        List<Map<String, Object>> cols = jdbc.queryForList("SHOW COLUMNS FROM users");
        Set<String> existing = new HashSet<>();
        for (Map<String, Object> col : cols) {
            Object field = col.get("Field");
            if (field != null) existing.add(field.toString().toLowerCase());
        }
        if (!existing.contains("google_id")) {
            jdbc.execute("ALTER TABLE users ADD COLUMN google_id VARCHAR(128) NULL AFTER role");
            try { jdbc.execute("ALTER TABLE users ADD UNIQUE KEY uniq_users_google_id (google_id)"); } catch (Exception ignored) {}
        }
        if (!existing.contains("auth_provider")) {
            jdbc.execute("ALTER TABLE users ADD COLUMN auth_provider VARCHAR(30) NOT NULL DEFAULT 'local' AFTER google_id");
        }
        if (!existing.contains("avatar_url")) {
            jdbc.execute("ALTER TABLE users ADD COLUMN avatar_url VARCHAR(500) NULL AFTER auth_provider");
        }
        if (!existing.contains("terms_accepted_at")) {
            jdbc.execute("ALTER TABLE users ADD COLUMN terms_accepted_at DATETIME NULL AFTER avatar_url");
        }
        if (!existing.contains("terms_version")) {
            jdbc.execute("ALTER TABLE users ADD COLUMN terms_version VARCHAR(32) NULL AFTER terms_accepted_at");
        }
        if (!existing.contains("privacy_version")) {
            jdbc.execute("ALTER TABLE users ADD COLUMN privacy_version VARCHAR(32) NULL AFTER terms_version");
        }

        // Ensure total_points on user_avatar_settings
        List<Map<String, Object>> uasCols = jdbc.queryForList("SHOW COLUMNS FROM user_avatar_settings");
        boolean hasTotalPoints = uasCols.stream().anyMatch(c -> "total_points".equalsIgnoreCase(String.valueOf(c.get("Field"))));
        if (!hasTotalPoints) {
            jdbc.execute("ALTER TABLE user_avatar_settings ADD COLUMN total_points INT NOT NULL DEFAULT 0 AFTER user_id");
        }
    }

    private void ensureDefaultAdmin() {
        Integer count = jdbc.queryForObject("SELECT COUNT(*) FROM users WHERE role = 'admin' OR username = 'admin'", Integer.class);
        if (count != null && count == 0) {
            String adminHash = passwordEncoder.encode("admin123");
            jdbc.update("INSERT INTO users (username, name, email, password, role) VALUES ('admin', 'Quản Trị Viên', 'admin@dictaflow.app', ?, 'admin')", adminHash);
            log.info("Created default admin account.");
        }
    }

    private void autoSeedLessonsIfEmpty() {
        Integer lessonCount = jdbc.queryForObject("SELECT COUNT(*) FROM lessons", Integer.class);
        if (lessonCount == null || lessonCount == 0) {
            executeSqlFile("data/mysql_schema.sql");
            executeSqlFile("data/ets_2023.sql");
        }
    }

    private void executeSqlFile(String relativePath) {
        Path p = envConfig.resolveDataFile(relativePath);
        if (!Files.isRegularFile(p)) {
            return;
        }
        try {
            String sql = Files.readString(p, StandardCharsets.UTF_8);
            if (!sql.isBlank()) {
                jdbc.execute(sql);
                log.info("Executed SQL seed file: {}", relativePath);
            }
        } catch (Exception e) {
            log.warn("Could not auto-seed {}: {}", relativePath, e.getMessage());
        }
    }
}
