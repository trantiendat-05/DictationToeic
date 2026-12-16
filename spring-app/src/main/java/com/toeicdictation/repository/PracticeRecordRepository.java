package com.toeicdictation.repository;

import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.stereotype.Repository;

import java.sql.PreparedStatement;
import java.sql.Statement;
import java.util.Collections;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

@Repository
public class PracticeRecordRepository {
    private final JdbcTemplate jdbc;
    private final LessonRepository lessonRepository;

    public PracticeRecordRepository(JdbcTemplate jdbc, LessonRepository lessonRepository) {
        this.jdbc = jdbc;
        this.lessonRepository = lessonRepository;
    }

    public int create(String userId, int lessonId, String mode, double accuracyRate,
                      int correctWords, int incorrectWords, int missingWords,
                      int timeSpentSeconds, String userTranscript) {
        KeyHolder keyHolder = new GeneratedKeyHolder();
        jdbc.update(con -> {
            PreparedStatement ps = con.prepareStatement(
                    "INSERT INTO practice_records (user_id, lesson_id, mode, accuracy_rate, correct_words, incorrect_words, missing_words, time_spent_seconds, user_transcript) " +
                    "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    Statement.RETURN_GENERATED_KEYS
            );
            ps.setString(1, userId);
            ps.setInt(2, lessonId);
            ps.setString(3, (mode == null || mode.isBlank()) ? "sentence_by_sentence" : mode);
            ps.setDouble(4, accuracyRate);
            ps.setInt(5, correctWords);
            ps.setInt(6, incorrectWords);
            ps.setInt(7, missingWords);
            ps.setInt(8, timeSpentSeconds);
            ps.setString(9, userTranscript == null ? "" : userTranscript);
            return ps;
        }, keyHolder);
        Number key = keyHolder.getKey();
        return key != null ? key.intValue() : 0;
    }

    public List<Map<String, Object>> getRecent(String userId, int limit) {
        if (userId == null || userId.isBlank()) {
            return Collections.emptyList();
        }
        List<Map<String, Object>> rows = jdbc.queryForList(
                "SELECT r.*, l.title as lesson_title, l.slug as lesson_slug, l.level as lesson_level " +
                "FROM practice_records r JOIN lessons l ON r.lesson_id = l.id " +
                "WHERE r.user_id = ? ORDER BY r.completed_at DESC LIMIT ?",
                userId, limit
        );
        java.time.format.DateTimeFormatter fmt = java.time.format.DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm");
        for (Map<String, Object> r : rows) {
            r.put("completed_at_fmt", formatDateObj(r.get("completed_at"), fmt));
        }
        return rows;
    }

    private String formatDateObj(Object dt, java.time.format.DateTimeFormatter fmt) {
        if (dt == null) return "";
        if (dt instanceof java.time.LocalDateTime ldt) return ldt.format(fmt);
        if (dt instanceof java.sql.Timestamp ts) return ts.toLocalDateTime().format(fmt);
        return dt.toString();
    }

    public Map<String, Object> getStats(String userId) {
        int totalSessions = 0;
        int totalWords = 0;
        double avgAccuracy = 0.0;
        int totalSeconds = 0;

        if (userId != null && !userId.isBlank()) {
            Integer s = jdbc.queryForObject("SELECT COUNT(*) FROM practice_records WHERE user_id = ?", Integer.class, userId);
            Integer w = jdbc.queryForObject("SELECT COALESCE(SUM(correct_words + incorrect_words), 0) FROM practice_records WHERE user_id = ?", Integer.class, userId);
            Double a = jdbc.queryForObject("SELECT COALESCE(AVG(accuracy_rate), 0) FROM practice_records WHERE user_id = ?", Double.class, userId);
            Integer t = jdbc.queryForObject("SELECT COALESCE(SUM(time_spent_seconds), 0) FROM practice_records WHERE user_id = ?", Integer.class, userId);
            totalSessions = s != null ? s : 0;
            totalWords = w != null ? w : 0;
            avgAccuracy = a != null ? a : 0.0;
            totalSeconds = t != null ? t : 0;
        }

        Map<String, Object> stats = new LinkedHashMap<>();
        stats.put("total_sessions", totalSessions);
        stats.put("total_words", totalWords);
        stats.put("average_accuracy", Math.round(avgAccuracy * 10.0) / 10.0);
        stats.put("total_time_minutes", Math.round((totalSeconds / 60.0) * 10.0) / 10.0);
        stats.put("total_lessons", lessonRepository.getCount());
        return stats;
    }
}
