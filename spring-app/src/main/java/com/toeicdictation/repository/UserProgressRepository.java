package com.toeicdictation.repository;

import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;

import java.util.List;
import java.util.Map;

@Repository
public class UserProgressRepository {
    private final JdbcTemplate jdbc;

    public UserProgressRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    public boolean saveProgress(String userId, int lessonId, int currentIndex, int totalSentences,
                                int completedCount, String savedState, String resultsJson, int isFinished) {
        String sql = """
            INSERT INTO user_progress
            (user_id, lesson_id, current_index, total_sentences, completed_count, saved_state, results_json, is_finished, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                current_index = VALUES(current_index),
                total_sentences = VALUES(total_sentences),
                completed_count = VALUES(completed_count),
                saved_state = VALUES(saved_state),
                results_json = VALUES(results_json),
                is_finished = VALUES(is_finished),
                updated_at = NOW()
        """;
        return jdbc.update(sql, userId, lessonId, currentIndex, totalSentences, completedCount,
                savedState == null ? "" : savedState,
                resultsJson == null ? "" : resultsJson,
                isFinished) >= 0;
    }

    public Map<String, Object> getProgress(String userId, int lessonId) {
        List<Map<String, Object>> rows = jdbc.queryForList(
                "SELECT * FROM user_progress WHERE user_id = ? AND lesson_id = ?", userId, lessonId);
        return rows.isEmpty() ? null : rows.get(0);
    }

    public boolean clearProgress(String userId, int lessonId) {
        return jdbc.update("DELETE FROM user_progress WHERE user_id = ? AND lesson_id = ?", userId, lessonId) >= 0;
    }

    public void migrateGuestToUser(String guestUid, String userId) {
        if (guestUid == null || guestUid.isBlank() || guestUid.equals(userId)) {
            return;
        }
        try {
            jdbc.update("UPDATE practice_records SET user_id = ? WHERE user_id = ?", userId, guestUid);
            List<Map<String, Object>> guestRows = jdbc.queryForList("SELECT * FROM user_progress WHERE user_id = ?", guestUid);
            for (Map<String, Object> row : guestRows) {
                saveProgress(
                        userId,
                        asInt(row.get("lesson_id")),
                        asInt(row.get("current_index")),
                        asInt(row.get("total_sentences")),
                        asInt(row.get("completed_count")),
                        row.get("saved_state") == null ? "" : row.get("saved_state").toString(),
                        row.get("results_json") == null ? "" : row.get("results_json").toString(),
                        asInt(row.get("is_finished"))
                );
            }
            jdbc.update("DELETE FROM user_progress WHERE user_id = ?", guestUid);
        } catch (Exception ignored) {
        }
    }

    private int asInt(Object o) {
        return o instanceof Number n ? n.intValue() : 0;
    }
}
