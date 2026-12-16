# TOEIC Dictation — Java Spring Boot 3 + Thymeleaf

Nền tảng luyện nghe chép chính tả tiếng Anh TOEIC Part 1 & Part 2, 600 từ vựng theo 50 chủ đề, trò chơi thử thách phản xạ (Sound Quiz & Sentence Puzzle), cửa hàng khung Avatar đổi bằng điểm và tin nhắn hỗ trợ trực tiếp.

## Công nghệ sử dụng
- **Backend:** Java 17, Spring Boot 3.4, Spring Web MVC/REST, Spring JDBC (`JdbcTemplate`), HikariCP
- **Template & Frontend:** Thymeleaf, HTML5, CSS3, Vanilla JS (ES6+), Web Audio API, Web Speech API
- **Database:** MySQL (`mysql-connector-j`)
- **Xác thực & Bảo mật:** JWT (HS256, HttpOnly Cookie), BCrypt (`spring-security-crypto`), CSRF Token, Google Identity Services (RS256 JWKS)
- **Audio Streaming:** HTTP Range Requests (`206 Partial Content`)
- **Deploy:** Docker (`maven:3.9.9-eclipse-temurin-17` + `eclipse-temurin:17-jre`) tương thích Railway

## Cấu trúc thư mục
- `spring-app/` — Toàn bộ mã nguồn Java Spring Boot, Thymeleaf templates và tài nguyên tĩnh (`css/`, `js/`, `images/`)
- `data/` — Schema MySQL (`mysql_schema.sql`), bộ đề ETS 2023 (`ets_2023.sql`), 600 từ vựng (`vocabulary_data.json`)
- `AUDIO/`, `AUDIO_CLIPS/` — Kho file âm thanh `.mp3` của các đề luyện nghe
- `Dockerfile` — File build & deploy Docker/Railway
- `run.bat` — Script khởi động nhanh trên Windows (tự bật MySQL XAMPP nếu cần)

## Chạy cục bộ (Local)
1. Đảm bảo đã cài **JDK 17+** và bật **MySQL** (cổng `3306`).
2. Cấu hình file `.env` (tham khảo `.env.example`): `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `JWT_SECRET`, `GOOGLE_CLIENT_ID`.
3. Chạy `run.bat` hoặc trong thư mục `spring-app/` chạy:
   ```bash
   .\mvnw.cmd spring-boot:run
   ```
4. Mở trình duyệt tại: **http://localhost:8000**
