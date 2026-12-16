package com.toeicdictation.controller;

import com.toeicdictation.config.AppEnvConfig;
import org.springframework.http.CacheControl;
import org.springframework.http.HttpHeaders;
import org.springframework.http.HttpRange;
import org.springframework.http.HttpStatus;
import org.springframework.http.MediaType;
import org.springframework.http.ResponseEntity;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.RequestHeader;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.ResponseBody;
import org.springframework.web.servlet.mvc.method.annotation.StreamingResponseBody;

import java.io.IOException;
import java.io.RandomAccessFile;
import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.concurrent.TimeUnit;

@Controller
public class AudioStreamController {
    private static final MediaType AUDIO_MPEG = MediaType.parseMediaType("audio/mpeg");

    private final AppEnvConfig envConfig;
    private final JdbcTemplate jdbc;

    public AudioStreamController(AppEnvConfig envConfig, JdbcTemplate jdbc) {
        this.envConfig = envConfig;
        this.jdbc = jdbc;
    }

    @GetMapping("/audio/{test}/{file}")
    public ResponseEntity<StreamingResponseBody> streamAudioPath(@PathVariable String test,
                                                                 @PathVariable String file,
                                                                 @RequestHeader HttpHeaders headers) throws IOException {
        return streamAudioFile(test, file, headers);
    }

    @GetMapping(value = "/index.php", params = "route=stream-audio")
    public ResponseEntity<StreamingResponseBody> legacyStreamAudio(@RequestParam(defaultValue = "") String test,
                                                                   @RequestParam(defaultValue = "") String file,
                                                                   @RequestHeader HttpHeaders headers) throws IOException {
        return streamAudioFile(test, file, headers);
    }

    @GetMapping("/index.php")
    public String legacyIndexPhp(@RequestParam(defaultValue = "") String route,
                                 @RequestParam(required = false) String id,
                                 @RequestParam(required = false) String slug,
                                 @RequestParam(required = false) String redirect) {
        return switch (route.toLowerCase()) {
            case "login" -> "redirect:/dang-nhap" + (redirect != null && !redirect.isBlank()
                    ? "?redirect=" + URLEncoder.encode(redirect, StandardCharsets.UTF_8) : "");
            case "register" -> "redirect:/dang-ky" + (redirect != null && !redirect.isBlank()
                    ? "?redirect=" + URLEncoder.encode(redirect, StandardCharsets.UTF_8) : "");
            case "logout" -> "redirect:/dang-xuat";
            case "profile" -> "redirect:/tai-khoan";
            case "practice" -> "redirect:/luyen-chep/" + (slug != null && !slug.isBlank() ? slug : (id != null ? id : ""));
            case "create" -> "redirect:/tao-bai-hoc";
            case "stats" -> "redirect:/thong-ke";
            case "vocabulary", "tu-vung" -> "redirect:/tu-vung";
            case "challenges", "thu-thach", "entertainment", "giai-tri" -> "redirect:/thu-thach";
            case "sound-quiz" -> "redirect:/thu-thach/sound-quiz";
            case "sentence-puzzle" -> "redirect:/thu-thach/sentence-puzzle";
            case "terms" -> "redirect:/dieu-khoan-su-dung";
            case "privacy" -> "redirect:/chinh-sach-quyen-rieng-tu";
            case "rewards" -> "redirect:/chinh-sach-diem-thuong";
            case "contact" -> "redirect:/lien-he";
            case "home", "listening" -> "redirect:/luyen-nghe";
            default -> "redirect:/";
        };
    }

    private ResponseEntity<StreamingResponseBody> streamAudioFile(String test, String file, HttpHeaders headers) throws IOException {
        if (test == null || test.isBlank() || file == null || file.isBlank()) {
            return ResponseEntity.notFound().build();
        }
        String safeTest = Path.of(test).getFileName().toString();
        String safeFile = Path.of(file).getFileName().toString();

        Path clipsCandidate = envConfig.resolveDataFile("AUDIO_CLIPS").resolve(safeTest).resolve(safeFile).normalize();
        Path audioCandidate = envConfig.resolveDataFile("AUDIO").resolve(safeTest).resolve(safeFile).normalize();

        Path target = null;
        if (Files.isRegularFile(clipsCandidate)) {
            target = clipsCandidate;
        } else if (Files.isRegularFile(audioCandidate)) {
            target = audioCandidate;
        }

        if (target == null) {
            return ResponseEntity.notFound().build();
        }

        final Path finalTarget = target;
        long fileSize = Files.size(finalTarget);
        List<HttpRange> ranges = headers.getRange();

        long start = 0;
        long end = fileSize - 1;
        boolean partial = false;

        if (!ranges.isEmpty()) {
            HttpRange range = ranges.get(0);
            start = range.getRangeStart(fileSize);
            end = range.getRangeEnd(fileSize);
            if (start > end || start >= fileSize) {
                return ResponseEntity.status(HttpStatus.REQUESTED_RANGE_NOT_SATISFIABLE)
                        .header(HttpHeaders.CONTENT_RANGE, "bytes */" + fileSize)
                        .build();
            }
            partial = true;
        }

        final long finalStart = start;
        final long contentLength = end - start + 1;

        StreamingResponseBody body = outputStream -> {
            byte[] buffer = new byte[64 * 1024];
            try (RandomAccessFile raf = new RandomAccessFile(finalTarget.toFile(), "r")) {
                raf.seek(finalStart);
                long remaining = contentLength;
                while (remaining > 0) {
                    int toRead = (int) Math.min(buffer.length, remaining);
                    int read = raf.read(buffer, 0, toRead);
                    if (read == -1) break;
                    outputStream.write(buffer, 0, read);
                    remaining -= read;
                }
                outputStream.flush();
            }
        };

        ResponseEntity.BodyBuilder builder = ResponseEntity.status(partial ? HttpStatus.PARTIAL_CONTENT : HttpStatus.OK)
                .contentType(AUDIO_MPEG)
                .cacheControl(CacheControl.maxAge(1, TimeUnit.DAYS).cachePublic())
                .header(HttpHeaders.ACCEPT_RANGES, "bytes")
                .contentLength(contentLength);

        if (partial) {
            builder.header(HttpHeaders.CONTENT_RANGE, "bytes " + start + "-" + end + "/" + fileSize);
        }
        return builder.body(body);
    }

    @GetMapping("/api/db-status")
    @ResponseBody
    public ResponseEntity<Map<String, Object>> dbStatus() {
        Map<String, Object> resp = new LinkedHashMap<>();
        try {
            Integer userCount = jdbc.queryForObject("SELECT COUNT(*) FROM users", Integer.class);
            Integer lessonCount = jdbc.queryForObject("SELECT COUNT(*) FROM lessons", Integer.class);
            List<String> tables = jdbc.queryForList("SHOW TABLES", String.class);

            resp.put("status", "success");
            resp.put("driver", "mysql");
            resp.put("connection", envConfig.getConnectionInfo());
            resp.put("users_in_db", userCount != null ? userCount : 0);
            resp.put("lessons_in_db", lessonCount != null ? lessonCount : 0);
            resp.put("tables", tables);
            resp.put("server_time", LocalDateTime.now().format(DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss")));
            resp.put("engine", "Spring Boot 3 + HikariCP MySQL Engine");
            return ResponseEntity.ok(resp);
        } catch (Exception e) {
            resp.put("status", "error");
            resp.put("driver", "mysql");
            resp.put("message", e.getMessage());
            return ResponseEntity.status(HttpStatus.INTERNAL_SERVER_ERROR).body(resp);
        }
    }
}
