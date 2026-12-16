package com.toeicdictation.repository;

import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;

import java.util.List;
import java.util.Map;

@Repository
public class CategoryRepository {
    private final JdbcTemplate jdbc;

    public CategoryRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    public List<Map<String, Object>> getAll() {
        return jdbc.queryForList("SELECT * FROM categories ORDER BY id ASC");
    }

    public Map<String, Object> findById(int id) {
        List<Map<String, Object>> rows = jdbc.queryForList("SELECT * FROM categories WHERE id = ?", id);
        return rows.isEmpty() ? null : rows.get(0);
    }

    public Map<String, Object> findBySlug(String slug) {
        List<Map<String, Object>> rows = jdbc.queryForList("SELECT * FROM categories WHERE slug = ? OR name = ?", slug, slug);
        if (!rows.isEmpty()) return rows.get(0);
        String numOnly = slug == null ? "" : slug.replaceAll("[^\\d]", "");
        if (!numOnly.isEmpty()) {
            rows = jdbc.queryForList("SELECT * FROM categories WHERE slug = ? OR name = ?", numOnly, numOnly);
            if (!rows.isEmpty()) return rows.get(0);
        }
        return null;
    }
}
