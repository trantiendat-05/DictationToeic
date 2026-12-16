package com.toeicdictation.repository;

import com.fasterxml.jackson.core.type.TypeReference;
import com.fasterxml.jackson.databind.ObjectMapper;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.stereotype.Repository;

import java.sql.PreparedStatement;
import java.sql.Statement;
import java.util.ArrayList;
import java.util.Collections;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

@Repository
public class GameRecordRepository {
    private final JdbcTemplate jdbc;
    private final ObjectMapper objectMapper;
    private volatile List<Map<String, Object>> cachedPool = null;

    public GameRecordRepository(JdbcTemplate jdbc, ObjectMapper objectMapper) {
        this.jdbc = jdbc;
        this.objectMapper = objectMapper;
    }

    public int create(String userId, String gameType, String level, int score, int totalQuestions,
                      int correctAnswers, int wrongAnswers, double accuracyRate, int timeSpentSeconds, Object details) {
        String detailsJson = null;
        if (details != null) {
            if (details instanceof String s) {
                detailsJson = s;
            } else {
                try {
                    detailsJson = objectMapper.writeValueAsString(details);
                } catch (Exception ignored) {
                }
            }
        }
        final String finalDetails = detailsJson;
        KeyHolder keyHolder = new GeneratedKeyHolder();
        jdbc.update(con -> {
            PreparedStatement ps = con.prepareStatement(
                    "INSERT INTO game_records (user_id, game_type, level, score, total_questions, correct_answers, wrong_answers, accuracy_rate, time_spent_seconds, details_json) " +
                    "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    Statement.RETURN_GENERATED_KEYS
            );
            ps.setString(1, userId);
            ps.setString(2, gameType);
            ps.setString(3, (level == null || level.isBlank()) ? "easy" : level);
            ps.setInt(4, score);
            ps.setInt(5, totalQuestions);
            ps.setInt(6, correctAnswers);
            ps.setInt(7, wrongAnswers);
            ps.setDouble(8, accuracyRate);
            ps.setInt(9, timeSpentSeconds);
            ps.setString(10, finalDetails);
            return ps;
        }, keyHolder);
        Number key = keyHolder.getKey();
        return key != null ? key.intValue() : 0;
    }

    public List<Map<String, Object>> getRecent(String userId, String gameType, int limit) {
        if (userId == null || userId.isBlank()) return Collections.emptyList();
        List<Map<String, Object>> rows;
        if (gameType != null && !gameType.isBlank()) {
            rows = jdbc.queryForList(
                    "SELECT * FROM game_records WHERE user_id = ? AND game_type = ? ORDER BY created_at DESC LIMIT ?",
                    userId, gameType, limit
            );
        } else {
            rows = jdbc.queryForList(
                    "SELECT * FROM game_records WHERE user_id = ? ORDER BY created_at DESC LIMIT ?",
                    userId, limit
            );
        }
        java.time.format.DateTimeFormatter fmt = java.time.format.DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm");
        for (Map<String, Object> r : rows) {
            Object raw = r.get("details_json");
            if (raw != null && !raw.toString().isBlank()) {
                try {
                    r.put("details", objectMapper.readValue(raw.toString(), Object.class));
                } catch (Exception e) {
                    r.put("details", Collections.emptyList());
                }
            } else {
                r.put("details", Collections.emptyList());
            }
            Object created = r.get("created_at");
            if (created instanceof java.time.LocalDateTime ldt) {
                r.put("created_at_fmt", ldt.format(fmt));
            } else if (created instanceof java.sql.Timestamp ts) {
                r.put("created_at_fmt", ts.toLocalDateTime().format(fmt));
            } else {
                r.put("created_at_fmt", created == null ? "" : created.toString());
            }
        }
        return rows;
    }

    public Map<String, Object> getStats(String userId, String gameType) {
        Map<String, Object> stats = new LinkedHashMap<>();
        if (userId == null || userId.isBlank()) {
            stats.put("total_games", 0);
            stats.put("total_score", 0);
            stats.put("best_score", 0);
            stats.put("avg_accuracy", 0.0);
            stats.put("total_time_seconds", 0);
            return stats;
        }
        String sql = "SELECT COUNT(*) as total_games, COALESCE(SUM(score), 0) as total_score, " +
                     "COALESCE(MAX(score), 0) as best_score, COALESCE(AVG(accuracy_rate), 0) as avg_accuracy, " +
                     "COALESCE(SUM(time_spent_seconds), 0) as total_time_seconds FROM game_records WHERE user_id = ?";
        Map<String, Object> row;
        if (gameType != null && !gameType.isBlank()) {
            row = jdbc.queryForMap(sql + " AND game_type = ?", userId, gameType);
        } else {
            row = jdbc.queryForMap(sql, userId);
        }
        stats.put("total_games", asInt(row.get("total_games")));
        stats.put("total_score", asInt(row.get("total_score")));
        stats.put("best_score", asInt(row.get("best_score")));
        double avg = row.get("avg_accuracy") instanceof Number n ? n.doubleValue() : 0.0;
        stats.put("avg_accuracy", Math.round(avg * 10.0) / 10.0);
        stats.put("total_time_seconds", asInt(row.get("total_time_seconds")));
        return stats;
    }

    public List<Map<String, Object>> getAllPoolSentences() {
        if (cachedPool != null && !cachedPool.isEmpty()) {
            return cachedPool;
        }
        List<Map<String, Object>> rows = jdbc.queryForList("SELECT id, title, sentences FROM lessons ORDER BY id ASC");
        List<Map<String, Object>> pool = new ArrayList<>();
        for (Map<String, Object> row : rows) {
            Object raw = row.get("sentences");
            if (raw == null) continue;
            try {
                List<Map<String, Object>> sents = objectMapper.readValue(raw.toString(), new TypeReference<>() {});
                for (Map<String, Object> s : sents) {
                    String text = LessonRepository.cleanSentenceText(s.get("text") == null ? "" : s.get("text").toString());
                    String audioUrl = s.get("audio_url") == null ? "" : s.get("audio_url").toString().trim();
                    String vi = s.get("vi_translation") == null ? "" : s.get("vi_translation").toString().trim();
                    if (text.isEmpty() || audioUrl.isEmpty() || text.length() < 5
                            || text.toLowerCase().contains("go on to the next page")) {
                        continue;
                    }
                    int wc = text.split("\\s+").length;
                    Map<String, Object> entry = new LinkedHashMap<>();
                    entry.put("lesson_id", asInt(row.get("id")));
                    entry.put("lesson_title", row.get("title"));
                    entry.put("text", text);
                    entry.put("audio_url", audioUrl);
                    entry.put("vi_translation", vi);
                    entry.put("word_count", wc);
                    pool.add(entry);
                }
            } catch (Exception ignored) {
            }
        }
        if (!pool.isEmpty()) {
            cachedPool = pool;
        }
        return pool;
    }

    private int asInt(Object o) {
        return o instanceof Number n ? n.intValue() : 0;
    }
}
