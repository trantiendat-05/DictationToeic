package com.toeicdictation.repository;

import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.stereotype.Repository;

import java.sql.PreparedStatement;
import java.sql.Statement;
import java.util.List;
import java.util.Map;

@Repository
public class SupportMessageRepository {
    private final JdbcTemplate jdbc;

    public SupportMessageRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    public int create(int userId, int senderId, String senderRole, String message) {
        KeyHolder keyHolder = new GeneratedKeyHolder();
        jdbc.update(con -> {
            PreparedStatement ps = con.prepareStatement(
                    "INSERT INTO support_messages (user_id, sender_id, sender_role, message, is_read, created_at) " +
                    "VALUES (?, ?, ?, ?, 0, NOW())",
                    Statement.RETURN_GENERATED_KEYS
            );
            ps.setInt(1, userId);
            ps.setInt(2, senderId);
            ps.setString(3, senderRole);
            ps.setString(4, message.trim());
            return ps;
        }, keyHolder);
        Number key = keyHolder.getKey();
        return key != null ? key.intValue() : 0;
    }

    public List<Map<String, Object>> getConversation(int userId) {
        return jdbc.queryForList(
                "SELECT m.*, u.username as sender_username, u.name as sender_name " +
                "FROM support_messages m LEFT JOIN users u ON m.sender_id = u.id " +
                "WHERE m.user_id = ? ORDER BY m.created_at ASC, m.id ASC",
                userId
        );
    }

    public void markAsRead(int userId, String readerRole) {
        String targetSenderRole = "admin".equals(readerRole) ? "user" : "admin";
        jdbc.update(
                "UPDATE support_messages SET is_read = 1, read_at = NOW() WHERE user_id = ? AND sender_role = ? AND is_read = 0",
                userId, targetSenderRole
        );
    }

    public int getUnreadCountForUser(int userId) {
        Integer c = jdbc.queryForObject(
                "SELECT COUNT(*) FROM support_messages WHERE user_id = ? AND sender_role = 'admin' AND is_read = 0",
                Integer.class, userId
        );
        return c != null ? c : 0;
    }

    public int getTotalUnreadCountForAdmin() {
        Integer c = jdbc.queryForObject(
                "SELECT COUNT(*) FROM support_messages WHERE sender_role = 'user' AND is_read = 0",
                Integer.class
        );
        return c != null ? c : 0;
    }

    public List<Map<String, Object>> getConversationsForAdmin() {
        return jdbc.queryForList("""
            SELECT
                u.id as user_id,
                u.username,
                u.name,
                u.email,
                MAX(m.created_at) as last_message_at,
                (SELECT message FROM support_messages WHERE user_id = u.id ORDER BY created_at DESC, id DESC LIMIT 1) as last_message,
                (SELECT sender_role FROM support_messages WHERE user_id = u.id ORDER BY created_at DESC, id DESC LIMIT 1) as last_sender_role,
                (SELECT COUNT(*) FROM support_messages WHERE user_id = u.id AND sender_role = 'user' AND is_read = 0) as unread_count
            FROM users u
            INNER JOIN support_messages m ON u.id = m.user_id
            WHERE u.role != 'admin'
            GROUP BY u.id, u.username, u.name, u.email
            ORDER BY unread_count DESC, last_message_at DESC
        """);
    }
}
