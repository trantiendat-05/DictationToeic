package com.toeicdictation.repository;

import com.fasterxml.jackson.core.type.TypeReference;
import com.fasterxml.jackson.databind.ObjectMapper;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.stereotype.Repository;

import java.sql.PreparedStatement;
import java.sql.Statement;
import java.text.Normalizer;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.Set;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

@Repository
public class LessonRepository {
    private static final Pattern TEST_QUERY_PATTERN = Pattern.compile("^Test\\s*(\\d+)$", Pattern.CASE_INSENSITIVE);
    private static final Pattern BRACKET_OPTION = Pattern.compile("^[(\\[{]\\s*[A-Da-d]\\s*[)\\]}][.:,\\-\\s]*");
    private static final Pattern PUNCT_OPTION = Pattern.compile("^[A-Da-d]\\s*[.:,\\-)][\\s\\u00A0]*");
    private static final Pattern STANDALONE_BCD = Pattern.compile("^[B-Db-d]\\b[\\s\\u00A0\\-:]*");
    private static final Pattern LEADING_PUNCT = Pattern.compile("^[.\\-:\\s]+");
    private static final Set<String> VALID_LEVELS = Set.of("A1", "A2", "B1", "B2", "C1", "C2");

    private final JdbcTemplate jdbc;
    private final ObjectMapper objectMapper;

    public LessonRepository(JdbcTemplate jdbc, ObjectMapper objectMapper) {
        this.jdbc = jdbc;
        this.objectMapper = objectMapper;
    }

    public List<Map<String, Object>> getAll(String level, Integer categoryId, String search, String part) {
        StringBuilder sql = new StringBuilder(
                "SELECT l.*, c.name as category_name, c.slug as category_slug " +
                "FROM lessons l LEFT JOIN categories c ON l.category_id = c.id WHERE 1=1"
        );
        List<Object> params = new ArrayList<>();

        if (level != null && !level.isBlank() && !"ALL".equalsIgnoreCase(level)) {
            sql.append(" AND l.level = ?");
            params.add(level.trim());
        }

        if (categoryId != null && categoryId > 0) {
            sql.append(" AND l.category_id = ?");
            params.add(categoryId);
        }

        if (part != null && !part.isBlank()) {
            String p = part.trim().toLowerCase(Locale.ROOT);
            if ("1".equals(p) || "part 1".equals(p)) {
                sql.append(" AND (l.title LIKE '%Part 1%' OR l.slug LIKE '%part-1%')");
            } else if ("2".equals(p) || "part 2".equals(p)) {
                sql.append(" AND (l.title LIKE '%Part 2%' OR l.slug LIKE '%part-2%')");
            }
        }

        if (search != null && !search.isBlank()) {
            Matcher m = TEST_QUERY_PATTERN.matcher(search.trim());
            if (m.matches()) {
                int num = Integer.parseInt(m.group(1));
                String numPad = String.format("%02d", num);
                sql.append(" AND (l.title LIKE ? OR l.title LIKE ? OR l.slug LIKE ? OR l.slug LIKE ?)");
                params.add("%Test " + num + " -%");
                params.add("%Test " + numPad + " -%");
                params.add("%test-" + num + "-%");
                params.add("%test-" + numPad + "-%");
            } else {
                sql.append(" AND (l.title LIKE ? OR l.description LIKE ? OR l.content LIKE ? OR c.name LIKE ?)");
                String term = "%" + search.trim() + "%";
                params.add(term);
                params.add(term);
                params.add(term);
                params.add(term);
            }
        }

        sql.append(" ORDER BY l.id ASC");
        return jdbc.queryForList(sql.toString(), params.toArray());
    }

    public static String cleanSentenceText(String text) {
        if (text == null || text.isEmpty()) return "";
        String s = text.trim();
        s = BRACKET_OPTION.matcher(s).replaceFirst("");
        s = PUNCT_OPTION.matcher(s).replaceFirst("");
        s = STANDALONE_BCD.matcher(s).replaceFirst("");
        s = LEADING_PUNCT.matcher(s).replaceFirst("");
        return s.trim();
    }

    public Map<String, Object> findById(int id) {
        List<Map<String, Object>> rows = jdbc.queryForList(
                "SELECT l.*, c.name as category_name FROM lessons l LEFT JOIN categories c ON l.category_id = c.id WHERE l.id = ?",
                id
        );
        if (rows.isEmpty()) return null;
        return attachParsedSentences(rows.get(0));
    }

    public Map<String, Object> findBySlug(String slug) {
        if (slug == null || slug.isBlank()) return null;
        String cleanSlug = slug.trim();
        if (cleanSlug.matches("\\d+")) {
            return findById(Integer.parseInt(cleanSlug));
        }

        List<Map<String, Object>> rows = jdbc.queryForList(
                "SELECT l.*, c.name as category_name FROM lessons l LEFT JOIN categories c ON l.category_id = c.id WHERE l.slug = ?",
                cleanSlug
        );

        if (rows.isEmpty()) {
            String altSlug = cleanSlug.replaceFirst("(?i)^ets[-_]", "");
            if (!altSlug.equals(cleanSlug)) {
                rows = jdbc.queryForList(
                        "SELECT l.*, c.name as category_name FROM lessons l LEFT JOIN categories c ON l.category_id = c.id WHERE l.slug = ?",
                        altSlug
                );
            }
        }

        if (rows.isEmpty()) {
            String normalized = cleanSlug.replaceFirst("(?i)^ets[-_]", "");
            rows = jdbc.queryForList(
                    "SELECT l.*, c.name as category_name FROM lessons l LEFT JOIN categories c ON l.category_id = c.id WHERE l.slug LIKE ?",
                    "%" + normalized
            );
        }

        return rows.isEmpty() ? null : attachParsedSentences(rows.get(0));
    }

    private Map<String, Object> attachParsedSentences(Map<String, Object> row) {
        Map<String, Object> copy = new LinkedHashMap<>(row);
        List<Map<String, Object>> sents = new ArrayList<>();
        Object rawSents = row.get("sentences");
        if (rawSents != null) {
            try {
                sents = objectMapper.readValue(rawSents.toString(), new TypeReference<>() {});
                for (Map<String, Object> s : sents) {
                    Object txt = s.get("text");
                    if (txt != null && !txt.toString().isEmpty()) {
                        s.put("text", cleanSentenceText(txt.toString()));
                    }
                }
            } catch (Exception ignored) {
            }
        }
        copy.put("sentences_data", sents);
        return copy;
    }

    public int create(String title, String content, String level, int categoryId, String description, String audioSource, String audioUrl) {
        String cleanTitle = title.trim();
        String slug = slugify(cleanTitle) + "-" + (System.currentTimeMillis() / 1000L);
        String validLevel = (level != null && VALID_LEVELS.contains(level)) ? level : "B1";
        int validCat = categoryId > 0 ? categoryId : 1;
        String cleanDesc = description == null ? "" : description.trim();
        String cleanContent = content.trim();
        String validAudioSource = (audioSource == null || audioSource.isBlank()) ? "tts" : audioSource.trim();

        List<Map<String, Object>> sentences = splitSentences(cleanContent);
        int totalWords = cleanContent.isEmpty() ? 0 : cleanContent.split("\\s+").length;

        String sentencesJson;
        try {
            sentencesJson = objectMapper.writeValueAsString(sentences);
        } catch (Exception e) {
            sentencesJson = "[]";
        }

        final String finalJson = sentencesJson;
        KeyHolder keyHolder = new GeneratedKeyHolder();
        jdbc.update(con -> {
            PreparedStatement ps = con.prepareStatement(
                    "INSERT INTO lessons (category_id, title, slug, level, description, content, sentences, audio_source, audio_url, total_words) " +
                    "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    Statement.RETURN_GENERATED_KEYS
            );
            ps.setInt(1, validCat);
            ps.setString(2, cleanTitle);
            ps.setString(3, slug);
            ps.setString(4, validLevel);
            ps.setString(5, cleanDesc);
            ps.setString(6, cleanContent);
            ps.setString(7, finalJson);
            ps.setString(8, validAudioSource);
            ps.setString(9, (audioUrl == null || audioUrl.isBlank()) ? null : audioUrl.trim());
            ps.setInt(10, totalWords);
            return ps;
        }, keyHolder);

        Number key = keyHolder.getKey();
        return key != null ? key.intValue() : 0;
    }

    public void incrementViews(int id) {
        jdbc.update("UPDATE lessons SET views_count = views_count + 1 WHERE id = ?", id);
    }

    public int getCount() {
        Integer cnt = jdbc.queryForObject("SELECT COUNT(*) FROM lessons", Integer.class);
        return cnt != null ? cnt : 0;
    }

    private List<Map<String, Object>> splitSentences(String content) {
        List<Map<String, Object>> list = new ArrayList<>();
        String[] rawParts = content.split("(?<=[.!?])\\s+|\\r?\\n+");
        int idx = 1;
        for (String part : rawParts) {
            String t = part.trim();
            if (t.isEmpty()) continue;
            Map<String, Object> item = new LinkedHashMap<>();
            item.put("index", idx);
            item.put("label", "Câu " + idx);
            item.put("text", t);
            item.put("word_count", t.split("\\s+").length);
            item.put("vi_translation", "");
            list.add(item);
            idx++;
        }
        return list;
    }

    private String slugify(String text) {
        String normalized = Normalizer.normalize(text, Normalizer.Form.NFD)
                .replaceAll("\\p{InCombiningDiacriticalMarks}+", "")
                .replace('đ', 'd').replace('Đ', 'D')
                .replaceAll("[^a-zA-Z0-9]+", "-")
                .replaceAll("^-+|-+$", "")
                .toLowerCase(Locale.ROOT);
        return normalized.isEmpty() ? "lesson" : normalized;
    }
}
