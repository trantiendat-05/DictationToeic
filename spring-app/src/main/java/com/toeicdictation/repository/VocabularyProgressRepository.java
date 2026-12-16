package com.toeicdictation.repository;

import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;

import java.util.Collections;
import java.util.List;

@Repository
public class VocabularyProgressRepository {
    private final JdbcTemplate jdbc;

    public VocabularyProgressRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    public List<Integer> getMasteredWordIds(int userId) {
        if (userId <= 0) return Collections.emptyList();
        return jdbc.queryForList(
                "SELECT word_id FROM user_vocabulary_mastered WHERE user_id = ? ORDER BY id ASC",
                Integer.class, userId
        );
    }

    public List<Integer> setWordMastered(int userId, int wordId, boolean mastered) {
        if (mastered) {
            jdbc.update(
                    "INSERT IGNORE INTO user_vocabulary_mastered (user_id, word_id, mastered_at) VALUES (?, ?, NOW())",
                    userId, wordId
            );
        } else {
            jdbc.update(
                    "DELETE FROM user_vocabulary_mastered WHERE user_id = ? AND word_id = ?",
                    userId, wordId
            );
        }
        return getMasteredWordIds(userId);
    }
}
