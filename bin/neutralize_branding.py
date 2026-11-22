import sqlite3
import os
import json

WORKSPACE = "E:/ai"
DATA_DIR = os.path.join(WORKSPACE, "data")
DB_PATH = os.path.join(DATA_DIR, "dictation.sqlite")

conn = sqlite3.connect(DB_PATH)
cur = conn.cursor()

# 1. Update categories
cur.execute("""
    UPDATE categories 
    SET slug = 'series-2026', 
        description = 'Bộ bài tập luyện nghe chép chính tả Series 2026 chuẩn giọng bản xứ' 
    WHERE id = 1
""")
cur.execute("""
    UPDATE categories 
    SET slug = 'series-2023', 
        description = 'Bộ bài tập luyện nghe chép chính tả Series 2023 chuẩn giọng bản xứ' 
    WHERE id = 2
""")

# 2. Neutralize descriptions in all lessons
cur.execute("UPDATE lessons SET description = REPLACE(description, 'đề thi thật', 'bài luyện')")
cur.execute("UPDATE lessons SET description = REPLACE(description, 'đề thi', 'bài luyện')")
cur.execute("UPDATE lessons SET description = REPLACE(description, 'đề ETS', 'bộ')")
cur.execute("UPDATE lessons SET description = REPLACE(description, 'đề 2023', 'Series 2023')")
cur.execute("UPDATE lessons SET description = REPLACE(description, 'đề 2026', 'Series 2026')")
cur.execute("UPDATE lessons SET slug = REPLACE(slug, 'toeic-', 'series-')")
conn.commit()

# 3. Export data/ets_2023.sql
def sql_escape(val):
    if val is None:
        return "NULL"
    return "'" + str(val).replace("\\", "\\\\").replace("'", "''") + "'"

lessons_2023 = cur.execute("SELECT * FROM lessons WHERE category_id = 2 ORDER BY id").fetchall()
conn.row_factory = sqlite3.Row
cur_dict = conn.cursor()
lessons_2023_dict = cur_dict.execute("SELECT * FROM lessons WHERE category_id = 2 ORDER BY id").fetchall()

ets_sql_path = os.path.join(DATA_DIR, "ets_2023.sql")
with open(ets_sql_path, "w", encoding="utf-8") as f:
    f.write("-- DictaFlow - Series 2023 Practice Lessons Schema & Seed\n")
    f.write("INSERT INTO categories (id, name, slug, description) VALUES (2, '2023', 'series-2023', 'Bộ bài tập luyện nghe chép chính tả Series 2023 chuẩn giọng bản xứ') ON DUPLICATE KEY UPDATE name=VALUES(name), slug=VALUES(slug), description=VALUES(description);\n\n")
    for l in lessons_2023_dict:
        f.write(f"INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at) VALUES ("
                f"{l['id']}, {l['category_id']}, {sql_escape(l['title'])}, {sql_escape(l['slug'])}, {sql_escape(l['level'])}, "
                f"{sql_escape(l['description'])}, {sql_escape(l['content'])}, {sql_escape(l['sentences'])}, "
                f"{sql_escape(l['audio_source'])}, {sql_escape(l['audio_url'])}, {l['total_words']}, 0, NOW()) "
                f"ON DUPLICATE KEY UPDATE title=VALUES(title), slug=VALUES(slug), description=VALUES(description), content=VALUES(content), sentences=VALUES(sentences), total_words=VALUES(total_words);\n")

# 4. Export data/mysql_schema.sql
cats = cur_dict.execute("SELECT * FROM categories ORDER BY id").fetchall()
all_lessons = cur_dict.execute("SELECT * FROM lessons ORDER BY id").fetchall()

schema_sql_path = os.path.join(DATA_DIR, "mysql_schema.sql")
with open(schema_sql_path, "w", encoding="utf-8") as f:
    f.write("-- =====================================================\n")
    f.write("-- DICTAFLOW - FULL PRODUCTION MYSQL SCHEMA & SEED\n")
    f.write("-- Neutral Branding for Production Safety\n")
    f.write("-- =====================================================\n\n")
    f.write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n")
    f.write("""CREATE TABLE IF NOT EXISTS categories (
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
    level VARCHAR(20) DEFAULT 'B1',
    description TEXT,
    content MEDIUMTEXT,
    sentences MEDIUMTEXT,
    audio_source VARCHAR(50) DEFAULT 'tts',
    audio_url VARCHAR(500),
    total_words INT DEFAULT 0,
    views_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

""")
    for c in cats:
        f.write(f"INSERT INTO categories (id, name, slug, description) VALUES ({c['id']}, {sql_escape(c['name'])}, {sql_escape(c['slug'])}, {sql_escape(c['description'])}) ON DUPLICATE KEY UPDATE name=VALUES(name), slug=VALUES(slug), description=VALUES(description);\n")
    f.write("\n")
    for l in all_lessons:
        f.write(f"INSERT INTO lessons (id, category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words, views_count, created_at) VALUES ("
                f"{l['id']}, {l['category_id']}, {sql_escape(l['title'])}, {sql_escape(l['slug'])}, {sql_escape(l['level'])}, "
                f"{sql_escape(l['description'])}, {sql_escape(l['content'])}, {sql_escape(l['sentences'])}, "
                f"{sql_escape(l['audio_source'])}, {sql_escape(l['audio_url'])}, {l['total_words']}, 0, NOW()) "
                f"ON DUPLICATE KEY UPDATE title=VALUES(title), slug=VALUES(slug), description=VALUES(description), content=VALUES(content), sentences=VALUES(sentences), total_words=VALUES(total_words);\n")
    f.write("\nSET FOREIGN_KEY_CHECKS = 1;\n")

conn.close()
print("Successfully neutralized branding and regenerated SQL files!")
