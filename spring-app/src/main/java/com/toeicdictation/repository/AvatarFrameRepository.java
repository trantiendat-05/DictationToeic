package com.toeicdictation.repository;

import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;
import org.springframework.transaction.annotation.Transactional;

import java.text.NumberFormat;
import java.util.ArrayList;
import java.util.Collections;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

@Repository
public class AvatarFrameRepository {

    private static final Map<String, String> LEGACY_KEY_MAP = Map.of(
            "border_light", "silver_music",
            "twinkle_stars", "golden_crown",
            "flutter_butterflies", "mystic_butterfly",
            "moving_sparks", "fire_dragon",
            "neon_pulse", "neon_cyber"
    );

    public static final Map<String, Map<String, Object>> CATALOG = buildCatalog();

    private final JdbcTemplate jdbc;

    public AvatarFrameRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    private static Map<String, Map<String, Object>> buildCatalog() {
        Map<String, Map<String, Object>> map = new LinkedHashMap<>();
        map.put("silver_music", frameMeta("silver_music", "Silver Music",
                "Khung bạc ánh kim khắc họa nhịp điệu âm nhạc với nốt nhạc bay lên và ánh sáng xanh chạy quanh viền.",
                "Nốt nhạc & ánh sáng chạy viền", "Hiếm", "rare", 100, "#38BDF8"));
        map.put("golden_crown", frameMeta("golden_crown", "Golden Crown",
                "Khung vàng hoàng gia nổi bật với vương miện đính ngọc ở đỉnh, ngôi sao lấp lánh và hào quang vàng chuyển động.",
                "Vương miện & sao lấp lánh", "Sử thi", "epic", 300, "#F59E0B"));
        map.put("mystic_butterfly", frameMeta("mystic_butterfly", "Mystic Butterfly",
                "Khung tím huyền bí mang đôi bướm vỗ cánh bay lượn quanh avatar cùng các hạt ma thuật phát sáng.",
                "Bướm bay & hạt sáng", "Sử thi", "epic", 600, "#A855F7"));
        map.put("kitty_frame", frameMeta("kitty_frame", "Kitty Frame",
                "Khung mèo pastel dễ thương với tai mèo nhọn ở đỉnh, dấu chân mèo tinh nghịch và tim lấp lánh.",
                "Tai mèo & dấu chân đáng yêu", "Cực hiếm", "special", 800, "#F472B6"));
        map.put("angel_frame", frameMeta("angel_frame", "Angel Frame",
                "Khung thiên thần thanh khiết với đôi cánh trắng vỗ nhẹ hai bên và vòng hào quang vàng tỏa sáng.",
                "Cánh thiên thần & hào quang", "Cực hiếm", "special", 800, "#38BDF8"));
        map.put("fire_dragon", frameMeta("fire_dragon", "Fire Dragon",
                "Khung rồng lửa uy lực với cặp sừng rồng, vòng lửa chuyển động rực cháy và tia lửa bay không ngừng.",
                "Sừng rồng, lửa & tia lửa bay", "Huyền thoại", "legendary", 1000, "#EA580C"));
        map.put("galaxy_frame", frameMeta("galaxy_frame", "Galaxy Frame",
                "Khung vũ trụ sâu thẳm với hành tinh có vành đai xoay quanh quỹ đạo và chòm sao lấp lánh.",
                "Hành tinh xoay & chòm sao", "Huyền thoại", "legendary", 1200, "#6366F1"));
        map.put("neon_cyber", frameMeta("neon_cyber", "Neon Cyber",
                "Khung công nghệ tương lai với vòng radar HUD kép xoay ngược chiều và ánh sáng neon xanh nhấp nháy.",
                "HUD công nghệ & neon nhấp nháy", "Thần thoại", "mythic", 1500, "#06B6D4"));
        return Collections.unmodifiableMap(map);
    }

    private static Map<String, Object> frameMeta(String key, String name, String desc, String effect,
                                                 String rarity, String rarityKey, int cost, String accent) {
        Map<String, Object> m = new LinkedHashMap<>();
        m.put("key", key);
        m.put("name", name);
        m.put("description", desc);
        m.put("effect_label", effect);
        m.put("rarity", rarity);
        m.put("rarity_key", rarityKey);
        m.put("cost", cost);
        m.put("accent", accent);
        return Collections.unmodifiableMap(m);
    }

    public static String normalizeFrameKey(String frameKey) {
        if (frameKey == null || frameKey.isBlank()) return null;
        String clean = frameKey.trim();
        clean = LEGACY_KEY_MAP.getOrDefault(clean, clean);
        return CATALOG.containsKey(clean) ? clean : null;
    }

    private Map<String, Integer> syncLedgerAndGetBreakdown(int userId) {
        String uidStr = String.valueOf(userId);

        // 1. Sync game_records points
        try {
            List<Map<String, Object>> games = jdbc.queryForList(
                    "SELECT id, game_type, score FROM game_records WHERE user_id = ? AND score > 0", uidStr);
            for (Map<String, Object> g : games) {
                int gid = asInt(g.get("id"));
                int score = Math.max(0, asInt(g.get("score")));
                String label = "Thử thách " + (g.get("game_type") == null ? "game" : g.get("game_type").toString());
                jdbc.update(
                        "INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at) VALUES (?, 'game', ?, ?, ?, NOW())",
                        userId, "game:" + gid, score, label
                );
            }
        } catch (Exception ignored) {
        }

        // 2. Sync practice_records points
        try {
            List<Map<String, Object>> practices = jdbc.queryForList(
                    "SELECT id, lesson_id, correct_words FROM practice_records WHERE user_id = ? AND correct_words > 0", uidStr);
            for (Map<String, Object> p : practices) {
                int pid = asInt(p.get("id"));
                int lid = asInt(p.get("lesson_id"));
                int pts = Math.max(1, asInt(p.get("correct_words")));
                jdbc.update(
                        "INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at) VALUES (?, 'listening_record', ?, ?, ?, NOW())",
                        userId, "prac:" + pid, pts, "Hoàn thành bài nghe #" + lid
                );
            }
        } catch (Exception ignored) {
        }

        // 3. Sync frame purchase spendings
        try {
            List<Map<String, Object>> frames = jdbc.queryForList(
                    "SELECT frame_key, cost_paid FROM user_avatar_frames WHERE user_id = ? AND cost_paid > 0", userId);
            for (Map<String, Object> fr : frames) {
                String rawKey = fr.get("frame_key") == null ? "" : fr.get("frame_key").toString();
                int cost = Math.abs(asInt(fr.get("cost_paid")));
                jdbc.update(
                        "INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at) VALUES (?, 'frame_purchase', ?, ?, ?, NOW())",
                        userId, "buy:" + rawKey, -cost, "Đổi khung " + rawKey
                );
            }
        } catch (Exception ignored) {
        }

        Map<String, Object> agg = jdbc.queryForMap("""
            SELECT
                COALESCE(SUM(CASE WHEN points > 0 THEN points ELSE 0 END), 0) AS earned_points,
                COALESCE(SUM(CASE WHEN points < 0 THEN -points ELSE 0 END), 0) AS spent_points,
                COALESCE(SUM(CASE WHEN source_type = 'game' AND points > 0 THEN points ELSE 0 END), 0) AS game_points,
                COALESCE(SUM(CASE WHEN source_type IN ('listening_sentence', 'listening_record') AND points > 0 THEN points ELSE 0 END), 0) AS listening_points
            FROM user_point_logs
            WHERE user_id = ?
        """, userId);

        int earned = Math.max(0, asInt(agg.get("earned_points")));
        int spent = Math.max(0, asInt(agg.get("spent_points")));
        int totalPoints = Math.max(0, earned - spent);

        try {
            jdbc.update("""
                INSERT INTO user_avatar_settings (user_id, total_points, updated_at)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE total_points = VALUES(total_points), updated_at = NOW()
            """, userId, totalPoints);
        } catch (Exception ignored) {
        }

        Map<String, Integer> res = new LinkedHashMap<>();
        res.put("total_points", totalPoints);
        res.put("earned_points", earned);
        res.put("spent_points", spent);
        res.put("game_points", Math.max(0, asInt(agg.get("game_points"))));
        res.put("listening_points", Math.max(0, asInt(agg.get("listening_points"))));
        return res;
    }

    public Map<String, Integer> awardListeningResults(int userId, int lessonId, List<Map<String, Object>> results) {
        if (userId <= 0 || lessonId <= 0 || results == null || results.isEmpty()) {
            return Map.of("points_awarded", 0, "total_points", 0);
        }
        int awardedNow = 0;
        for (Map<String, Object> item : results) {
            if (item == null) continue;
            int sentIndex = item.containsKey("index") ? asInt(item.get("index")) : -1;
            int accuracy = asInt(item.get("accuracy"));
            int correctWords = asInt(item.get("correctWords"));
            if (sentIndex < 0 || correctWords <= 0 || accuracy < 60) continue;

            int pts = accuracy >= 80 ? 10 : 5;
            String ref = "listen:" + lessonId + ":s:" + sentIndex;
            String desc = "Trả lời đúng câu " + (sentIndex + 1) + " (Bài #" + lessonId + ")";
            int rows = jdbc.update(
                    "INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at) VALUES (?, 'listening_sentence', ?, ?, ?, NOW())",
                    userId, ref, pts, desc
            );
            if (rows > 0) {
                awardedNow += pts;
            }
        }
        Map<String, Integer> breakdown = syncLedgerAndGetBreakdown(userId);
        return Map.of("points_awarded", awardedNow, "total_points", breakdown.get("total_points"));
    }

    public Map<String, Integer> awardPracticeCompletion(int userId, int recordId, int correctWords) {
        if (userId <= 0 || recordId <= 0) {
            return Map.of("points_awarded", 0, "total_points", 0);
        }
        int bonus = Math.max(1, correctWords);
        int rows = jdbc.update(
                "INSERT IGNORE INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at) VALUES (?, 'listening_record', ?, ?, ?, NOW())",
                userId, "prac:" + recordId, bonus, "Hoàn thành bài nghe (#" + recordId + ")"
        );
        int awardedNow = rows > 0 ? bonus : 0;
        Map<String, Integer> breakdown = syncLedgerAndGetBreakdown(userId);
        return Map.of("points_awarded", awardedNow, "total_points", breakdown.get("total_points"));
    }

    public String getEquippedFrame(int userId) {
        if (userId <= 0) return null;
        try {
            List<String> rawList = jdbc.queryForList(
                    "SELECT equipped_frame FROM user_avatar_settings WHERE user_id = ? LIMIT 1", String.class, userId);
            if (rawList.isEmpty() || rawList.get(0) == null || rawList.get(0).isBlank()) {
                return null;
            }
            String normalized = normalizeFrameKey(rawList.get(0));
            if (normalized == null) return null;
            if (userOwnsFrame(userId, normalized)) {
                return normalized;
            }
        } catch (Exception ignored) {
        }
        return null;
    }

    private boolean userOwnsFrame(int userId, String normalizedKey) {
        List<String> candidates = getCandidateKeys(normalizedKey);
        String placeholders = String.join(",", Collections.nCopies(candidates.size(), "?"));
        List<Object> params = new ArrayList<>();
        params.add(userId);
        params.addAll(candidates);
        Integer count = jdbc.queryForObject(
                "SELECT COUNT(*) FROM user_avatar_frames WHERE user_id = ? AND frame_key IN (" + placeholders + ")",
                Integer.class, params.toArray()
        );
        return count != null && count > 0;
    }

    private List<String> getCandidateKeys(String normalizedKey) {
        List<String> candidates = new ArrayList<>();
        candidates.add(normalizedKey);
        for (Map.Entry<String, String> entry : LEGACY_KEY_MAP.entrySet()) {
            if (entry.getValue().equals(normalizedKey)) {
                candidates.add(entry.getKey());
            }
        }
        return candidates;
    }

    public Map<String, Object> getUserState(int userId) {
        Map<String, Integer> points = syncLedgerAndGetBreakdown(userId);
        List<Map<String, Object>> ownedRows = jdbc.queryForList(
                "SELECT frame_key, cost_paid, purchased_at FROM user_avatar_frames WHERE user_id = ? ORDER BY purchased_at DESC",
                userId
        );

        Map<String, Object> ownedMap = new LinkedHashMap<>();
        List<Map<String, Object>> purchaseHistory = new ArrayList<>();
        for (Map<String, Object> row : ownedRows) {
            String normKey = normalizeFrameKey(row.get("frame_key") == null ? null : row.get("frame_key").toString());
            if (normKey != null) {
                ownedMap.put(normKey, row.get("purchased_at"));
                Map<String, Object> hist = new LinkedHashMap<>();
                hist.put("frame_key", normKey);
                hist.put("frame_name", CATALOG.get(normKey).get("name"));
                hist.put("cost_paid", asInt(row.get("cost_paid")));
                hist.put("purchased_at", row.get("purchased_at") == null ? null : row.get("purchased_at").toString());
                purchaseHistory.add(hist);
            }
        }

        String equippedFrame = getEquippedFrame(userId);
        List<Map<String, Object>> frames = new ArrayList<>();
        for (Map.Entry<String, Map<String, Object>> entry : CATALOG.entrySet()) {
            String key = entry.getKey();
            boolean isOwned = ownedMap.containsKey(key);
            Map<String, Object> item = new LinkedHashMap<>(entry.getValue());
            item.put("owned", isOwned);
            item.put("equipped", key.equals(equippedFrame) && isOwned);
            item.put("purchased_at", ownedMap.get(key) == null ? null : ownedMap.get(key).toString());
            frames.add(item);
        }

        Map<String, Object> state = new LinkedHashMap<>();
        state.put("points", points.get("total_points"));
        state.put("earned_points", points.get("earned_points"));
        state.put("spent_points", points.get("spent_points"));
        state.put("game_points", points.get("game_points"));
        state.put("practice_points", points.get("listening_points"));
        state.put("listening_points", points.get("listening_points"));
        state.put("owned_frames", new ArrayList<>(ownedMap.keySet()));
        state.put("equipped_frame", equippedFrame);
        state.put("frames", frames);
        state.put("purchase_history", purchaseHistory);
        return state;
    }

    @Transactional
    public Map<String, Object> purchaseFrame(int userId, String frameKey) {
        String normalized = normalizeFrameKey(frameKey);
        if (normalized == null) {
            return Map.of("success", false, "message", "Khung avatar không tồn tại.");
        }
        int cost = asInt(CATALOG.get(normalized).get("cost"));
        String frameName = String.valueOf(CATALOG.get(normalized).get("name"));

        syncLedgerAndGetBreakdown(userId);

        List<String> ownedRaw = jdbc.queryForList(
                "SELECT frame_key FROM user_avatar_frames WHERE user_id = ? FOR UPDATE", String.class, userId);
        for (String existing : ownedRaw) {
            if (normalized.equals(normalizeFrameKey(existing))) {
                return Map.of("success", false, "message", "Bạn đã sở hữu khung avatar này rồi.");
            }
        }

        Integer sumObj = jdbc.queryForObject(
                "SELECT COALESCE(SUM(points), 0) FROM user_point_logs WHERE user_id = ? FOR UPDATE", Integer.class, userId);
        int availablePoints = Math.max(0, sumObj != null ? sumObj : 0);

        if (availablePoints < cost) {
            int missing = cost - availablePoints;
            return Map.of("success", false, "message",
                    "Bạn còn thiếu " + missing + " điểm để đổi khung " + frameName + " (trả lời đúng câu luyện nghe hoặc chơi Thử thách để nhận thêm điểm).");
        }

        jdbc.update("INSERT INTO user_avatar_frames (user_id, frame_key, cost_paid, purchased_at) VALUES (?, ?, ?, NOW())",
                userId, normalized, cost);
        jdbc.update("INSERT INTO user_point_logs (user_id, source_type, source_ref, points, description, created_at) VALUES (?, 'frame_purchase', ?, ?, ?, NOW())",
                userId, "buy:" + normalized, -cost, "Đổi khung " + frameName);
        int newPoints = Math.max(0, availablePoints - cost);
        jdbc.update("""
            INSERT INTO user_avatar_settings (user_id, total_points, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE total_points = VALUES(total_points), updated_at = NOW()
        """, userId, newPoints);

        String formattedCost = NumberFormat.getNumberInstance(Locale.GERMANY).format(cost);
        Map<String, Object> res = new LinkedHashMap<>();
        res.put("success", true);
        res.put("message", "Đổi khung \"" + frameName + "\" thành công! (-" + formattedCost + " điểm)");
        res.put("state", getUserState(userId));
        return res;
    }

    public Map<String, Object> equipFrame(int userId, String frameKey) {
        if (frameKey == null || frameKey.isBlank()) {
            jdbc.update("""
                INSERT INTO user_avatar_settings (user_id, equipped_frame, updated_at)
                VALUES (?, NULL, NOW())
                ON DUPLICATE KEY UPDATE equipped_frame = NULL, updated_at = NOW()
            """, userId);
            Map<String, Object> res = new LinkedHashMap<>();
            res.put("success", true);
            res.put("message", "Đã tháo khung avatar.");
            res.put("state", getUserState(userId));
            return res;
        }

        String normalized = normalizeFrameKey(frameKey);
        if (normalized == null) {
            return Map.of("success", false, "message", "Khung avatar không hợp lệ.");
        }
        if (!userOwnsFrame(userId, normalized)) {
            return Map.of("success", false, "message", "Bạn chưa sở hữu khung avatar này.");
        }

        jdbc.update("""
            INSERT INTO user_avatar_settings (user_id, equipped_frame, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE equipped_frame = VALUES(equipped_frame), updated_at = NOW()
        """, userId, normalized);

        Map<String, Object> res = new LinkedHashMap<>();
        res.put("success", true);
        res.put("message", "Đã trang bị khung \"" + CATALOG.get(normalized).get("name") + "\"!");
        res.put("state", getUserState(userId));
        return res;
    }

    public static String renderFrameFxHtml(String frameKey) {
        String normalized = normalizeFrameKey(frameKey);
        if (normalized == null) return "";
        String svg = buildSvgArtwork(normalized, "af_" + normalized);
        return "<span class=\"avatar-frame-outer\" aria-hidden=\"true\">"
                + "<span class=\"af-glow-layer\"></span>"
                + "<span class=\"af-plasma-ring\"></span>"
                + "<span class=\"af-holo-scan\"></span>"
                + "<span class=\"af-energy-orbit\"><i></i><i></i><i></i><i></i><i></i><i></i></span>"
                + "<span class=\"af-surge-ring\"></span>"
                + svg
                + "</span>";
    }

    public static Map<String, String> getAllSvgArtworks() {
        Map<String, String> map = new LinkedHashMap<>();
        for (String key : CATALOG.keySet()) {
            map.put(key, buildSvgArtwork(key, "af_" + key));
        }
        return map;
    }

    private static String buildSvgArtwork(String key, String idPrefix) {
        return switch (key) {
            case "silver_music" -> "<svg class=\"af-svg-art af-art-silver-music\" viewBox=\"0 0 120 120\" fill=\"none\">"
                    + "<defs><linearGradient id=\"" + idPrefix + "_grad\" x1=\"0\" y1=\"0\" x2=\"120\" y2=\"120\" gradientUnits=\"userSpaceOnUse\">"
                    + "<stop offset=\"0%\" stop-color=\"#F8FAFC\"/><stop offset=\"35%\" stop-color=\"#94A3B8\"/><stop offset=\"70%\" stop-color=\"#38BDF8\"/><stop offset=\"100%\" stop-color=\"#00F5D4\"/>"
                    + "</linearGradient></defs>"
                    + "<circle cx=\"60\" cy=\"60\" r=\"44.5\" stroke=\"url(#" + idPrefix + "_grad)\" stroke-width=\"5\"/>"
                    + "<circle class=\"af-spin-cw\" cx=\"60\" cy=\"60\" r=\"44.5\" stroke=\"#00F5D4\" stroke-width=\"3\" stroke-linecap=\"round\" stroke-dasharray=\"46 234\"/>"
                    + "<path class=\"af-bolt af-bolt-1\" d=\"M22 36l6-6 3 4 7-7M98 84l-6 6-3-4-7 7\" stroke=\"#38BDF8\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/>"
                    + "<path class=\"af-bolt af-bolt-hover\" d=\"M88 20l5-5 2 4 6-5M32 100l-5 5-2-4-6 5\" stroke=\"#00F5D4\" stroke-width=\"2.2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/>"
                    + "<g class=\"af-note af-note-1\"><path d=\"M15 74V60l9-3v10\" stroke=\"#00F5D4\" stroke-width=\"2.4\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/><circle cx=\"12.5\" cy=\"74.5\" r=\"3\" fill=\"#38BDF8\"/><circle cx=\"21.5\" cy=\"71\" r=\"3\" fill=\"#00F5D4\"/></g>"
                    + "<g class=\"af-note af-note-2\"><path d=\"M101 50V37l7-2.5v10\" stroke=\"#38BDF8\" stroke-width=\"2.2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/><circle cx=\"98.5\" cy=\"50.5\" r=\"2.8\" fill=\"#7DD3FC\"/></g>"
                    + "<g class=\"af-note af-note-3\"><path d=\"M62 111v-9l6-2v7\" stroke=\"#00F5D4\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/><circle cx=\"60\" cy=\"111.5\" r=\"2.4\" fill=\"#38BDF8\"/></g>"
                    + "</svg>";
            case "golden_crown" -> "<svg class=\"af-svg-art af-art-golden-crown\" viewBox=\"0 0 120 120\" fill=\"none\">"
                    + "<defs><linearGradient id=\"" + idPrefix + "_gold\" x1=\"15\" y1=\"10\" x2=\"105\" y2=\"110\" gradientUnits=\"userSpaceOnUse\">"
                    + "<stop offset=\"0%\" stop-color=\"#FEF08A\"/><stop offset=\"45%\" stop-color=\"#F59E0B\"/><stop offset=\"100%\" stop-color=\"#B45309\"/>"
                    + "</linearGradient></defs>"
                    + "<circle cx=\"60\" cy=\"60\" r=\"44.5\" stroke=\"url(#" + idPrefix + "_gold)\" stroke-width=\"5.5\"/>"
                    + "<circle class=\"af-spin-cw\" cx=\"60\" cy=\"60\" r=\"48.5\" stroke=\"#FDE047\" stroke-width=\"2.2\" stroke-dasharray=\"38 36 14 40\" stroke-linecap=\"round\"/>"
                    + "<path class=\"af-bolt af-bolt-1\" d=\"M14 58l4-6 4 3 5-7M106 62l-4 6-4-3-5 7\" stroke=\"#FEF08A\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/>"
                    + "<g class=\"af-crown-bob\">"
                    + "<path d=\"M40 20L44 6l11 7 5-10 5 10 11-7 4 14z\" fill=\"url(#" + idPrefix + "_gold)\" stroke=\"#92400E\" stroke-width=\"1.4\" stroke-linejoin=\"round\"/>"
                    + "<rect x=\"41\" y=\"18.5\" width=\"38\" height=\"3.8\" rx=\"1.6\" fill=\"#FDE047\" stroke=\"#92400E\" stroke-width=\"1\"/>"
                    + "<circle cx=\"60\" cy=\"13\" r=\"2.3\" fill=\"#EF4444\"/><circle cx=\"48\" cy=\"15.5\" r=\"1.8\" fill=\"#38BDF8\"/><circle cx=\"72\" cy=\"15.5\" r=\"1.8\" fill=\"#10B981\"/>"
                    + "</g>"
                    + "<g class=\"af-orbit-stars\">"
                    + "<path class=\"af-twinkle af-tw-1\" d=\"M15 44l2 4.5 4.5 2-4.5 2-2 4.5-2-4.5-4.5-2 4.5-2z\" fill=\"#FEF08A\"/>"
                    + "<path class=\"af-twinkle af-tw-2\" d=\"M105 76l2 4.5 4.5 2-4.5 2-2 4.5-2-4.5-4.5-2 4.5-2z\" fill=\"#FDE047\"/>"
                    + "<path class=\"af-twinkle af-tw-3\" d=\"M30 100l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z\" fill=\"#FFFFFF\"/>"
                    + "<path class=\"af-twinkle af-tw-2\" d=\"M95 25l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z\" fill=\"#FEF08A\"/>"
                    + "</g></svg>";
            case "mystic_butterfly" -> "<svg class=\"af-svg-art af-art-mystic-butterfly\" viewBox=\"0 0 120 120\" fill=\"none\">"
                    + "<defs><linearGradient id=\"" + idPrefix + "_mystic\" x1=\"0\" y1=\"120\" x2=\"120\" y2=\"0\" gradientUnits=\"userSpaceOnUse\">"
                    + "<stop offset=\"0%\" stop-color=\"#6B21A8\"/><stop offset=\"50%\" stop-color=\"#C084FC\"/><stop offset=\"100%\" stop-color=\"#F472B6\"/>"
                    + "</linearGradient></defs>"
                    + "<circle cx=\"60\" cy=\"60\" r=\"44.5\" stroke=\"url(#" + idPrefix + "_mystic)\" stroke-width=\"5\"/>"
                    + "<circle class=\"af-spin-ccw\" cx=\"60\" cy=\"60\" r=\"48.5\" stroke=\"#E879F9\" stroke-width=\"2\" stroke-dasharray=\"22 14 6 14\" stroke-linecap=\"round\"/>"
                    + "<path class=\"af-bolt af-bolt-1\" d=\"M24 22l5-4 2 4 6-4M96 96l-5 4-2-4-6 4\" stroke=\"#E879F9\" stroke-width=\"2\" stroke-linecap=\"round\"/>"
                    + "<g class=\"af-bf af-bf-main\" transform=\"translate(96, 22) rotate(18)\"><g class=\"af-wing-flap\">"
                    + "<path d=\"M0 0C-5-7-13-6-11 0c1 3 6 4 10 2-4 2-6 6-3 8 3 2 5-3 4-10z\" fill=\"#E879F9\" stroke=\"#7E22CE\" stroke-width=\"0.9\"/>"
                    + "<path d=\"M0 0C5-7 13-6 11 0c-1 3-6 4-10 2 4 2 6 6 3 8-3 2-5-3-4-10z\" fill=\"#C084FC\" stroke=\"#7E22CE\" stroke-width=\"0.9\"/>"
                    + "</g><line x1=\"0\" y1=\"-4\" x2=\"0\" y2=\"7\" stroke=\"#4C1D95\" stroke-width=\"1.5\" stroke-linecap=\"round\"/></g>"
                    + "<g class=\"af-bf af-bf-sub\" transform=\"translate(20, 94) rotate(-24) scale(0.84)\"><g class=\"af-wing-flap\">"
                    + "<path d=\"M0 0C-5-7-13-6-11 0c1 3 6 4 10 2-4 2-6 6-3 8 3 2 5-3 4-10z\" fill=\"#38BDF8\"/>"
                    + "<path d=\"M0 0C5-7 13-6 11 0c-1 3-6 4-10 2 4 2 6 6 3 8-3 2-5-3-4-10z\" fill=\"#A855F7\"/>"
                    + "</g><line x1=\"0\" y1=\"-4\" x2=\"0\" y2=\"7\" stroke=\"#3B0764\" stroke-width=\"1.5\" stroke-linecap=\"round\"/></g>"
                    + "<circle class=\"af-mote af-m1\" cx=\"13\" cy=\"44\" r=\"2.4\" fill=\"#F0ABFC\"/>"
                    + "<circle class=\"af-mote af-m2\" cx=\"107\" cy=\"70\" r=\"2.6\" fill=\"#C084FC\"/>"
                    + "<circle class=\"af-mote af-m3\" cx=\"56\" cy=\"9\" r=\"2.2\" fill=\"#E879F9\"/>"
                    + "</svg>";
            case "kitty_frame" -> "<svg class=\"af-svg-art af-art-kitty\" viewBox=\"0 0 120 120\" fill=\"none\">"
                    + "<defs><linearGradient id=\"" + idPrefix + "_pink\" x1=\"10\" y1=\"10\" x2=\"110\" y2=\"110\" gradientUnits=\"userSpaceOnUse\">"
                    + "<stop offset=\"0%\" stop-color=\"#FBCFE8\"/><stop offset=\"50%\" stop-color=\"#F472B6\"/><stop offset=\"100%\" stop-color=\"#00F5D4\"/>"
                    + "</linearGradient></defs>"
                    + "<g class=\"af-kitty-ears\">"
                    + "<path d=\"M23 32L20 9l19 10z\" fill=\"#FDF2F8\" stroke=\"#EC4899\" stroke-width=\"2.4\" stroke-linejoin=\"round\"/><path d=\"M25 26L23.5 14.5l10 5.5z\" fill=\"#F472B6\"/>"
                    + "<path d=\"M97 32L100 9 81 19z\" fill=\"#FDF2F8\" stroke=\"#EC4899\" stroke-width=\"2.4\" stroke-linejoin=\"round\"/><path d=\"M95 26L96.5 14.5l-10 5.5z\" fill=\"#F472B6\"/>"
                    + "</g>"
                    + "<circle cx=\"60\" cy=\"60\" r=\"44.5\" stroke=\"url(#" + idPrefix + "_pink)\" stroke-width=\"5.5\"/>"
                    + "<circle class=\"af-spin-cw\" cx=\"60\" cy=\"60\" r=\"48.5\" stroke=\"#F472B6\" stroke-width=\"2\" stroke-dasharray=\"14 10 4 10\"/>"
                    + "<g class=\"af-kitty-paw\" transform=\"translate(95, 93) rotate(-18)\">"
                    + "<ellipse cx=\"0\" cy=\"3\" rx=\"6.5\" ry=\"5\" fill=\"#F472B6\" stroke=\"#FFFFFF\" stroke-width=\"1.4\"/>"
                    + "<circle cx=\"-5.5\" cy=\"-4\" r=\"2.2\" fill=\"#F472B6\" stroke=\"#FFFFFF\" stroke-width=\"1\"/>"
                    + "<circle cx=\"0\" cy=\"-6\" r=\"2.3\" fill=\"#F472B6\" stroke=\"#FFFFFF\" stroke-width=\"1\"/>"
                    + "<circle cx=\"5.5\" cy=\"-4\" r=\"2.2\" fill=\"#F472B6\" stroke=\"#FFFFFF\" stroke-width=\"1\"/>"
                    + "</g>"
                    + "<path class=\"af-heart af-h1\" d=\"M20 82c-2-2.2-5.5-.8-5.5 2 0 2.4 3.2 4.5 5.5 6.3 2.3-1.8 5.5-3.9 5.5-6.3 0-2.8-3.5-4.2-5.5-2z\" fill=\"#FB7185\"/>"
                    + "<circle class=\"af-twinkle af-tw-1\" cx=\"60\" cy=\"11\" r=\"2.2\" fill=\"#F9A8D4\"/>"
                    + "</svg>";
            case "angel_frame" -> "<svg class=\"af-svg-art af-art-angel\" viewBox=\"0 0 120 120\" fill=\"none\">"
                    + "<defs><linearGradient id=\"" + idPrefix + "_sky\" x1=\"0\" y1=\"0\" x2=\"120\" y2=\"120\" gradientUnits=\"userSpaceOnUse\">"
                    + "<stop offset=\"0%\" stop-color=\"#FFFFFF\"/><stop offset=\"50%\" stop-color=\"#38BDF8\"/><stop offset=\"100%\" stop-color=\"#00F5D4\"/>"
                    + "</linearGradient></defs>"
                    + "<g class=\"af-wing-l\"><path d=\"M17 55C6 44 2 30 9 27c4 4 8 8 10 14-5-2-9 2-6 8 3 3 6 4 6 6z\" fill=\"#F8FAFC\" stroke=\"#38BDF8\" stroke-width=\"1.6\" stroke-linejoin=\"round\"/>"
                    + "<path d=\"M16 64C7 59 5 49 11 48c4 2 6 6 7 11z\" fill=\"#E0F2FE\" stroke=\"#7DD3FC\" stroke-width=\"1.4\"/></g>"
                    + "<g class=\"af-wing-r\"><path d=\"M103 55c11-11 15-25 8-28-4 4-8 8-10 14 5-2 9 2 6 8-3 3-6 4-6 6z\" fill=\"#F8FAFC\" stroke=\"#38BDF8\" stroke-width=\"1.6\" stroke-linejoin=\"round\"/>"
                    + "<path d=\"M104 64c9-5 11-15 5-16-4 2-6 6-7 11z\" fill=\"#E0F2FE\" stroke=\"#7DD3FC\" stroke-width=\"1.4\"/></g>"
                    + "<circle cx=\"60\" cy=\"60\" r=\"44.5\" stroke=\"url(#" + idPrefix + "_sky)\" stroke-width=\"5\"/>"
                    + "<circle class=\"af-spin-ccw\" cx=\"60\" cy=\"60\" r=\"48.5\" stroke=\"#BAE6FD\" stroke-width=\"1.8\" stroke-dasharray=\"24 18\"/>"
                    + "<ellipse class=\"af-halo-float\" cx=\"60\" cy=\"9.5\" rx=\"19\" ry=\"4.8\" stroke=\"#FACC15\" stroke-width=\"3\" fill=\"rgba(254, 240, 138, 0.25)\"/>"
                    + "<path class=\"af-twinkle af-tw-1\" d=\"M96 90l1.8 4 4 1.8-4 1.8-1.8 4-1.8-4-4-1.8 4-1.8z\" fill=\"#BAE6FD\"/>"
                    + "<path class=\"af-twinkle af-tw-2\" d=\"M24 92l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z\" fill=\"#FEF08A\"/>"
                    + "</svg>";
            case "fire_dragon" -> "<svg class=\"af-svg-art af-art-fire-dragon\" viewBox=\"0 0 120 120\" fill=\"none\">"
                    + "<defs><linearGradient id=\"" + idPrefix + "_fire\" x1=\"0\" y1=\"120\" x2=\"120\" y2=\"0\" gradientUnits=\"userSpaceOnUse\">"
                    + "<stop offset=\"0%\" stop-color=\"#DC2626\"/><stop offset=\"48%\" stop-color=\"#F97316\"/><stop offset=\"100%\" stop-color=\"#FACC15\"/>"
                    + "</linearGradient></defs>"
                    + "<path d=\"M35 20C28 11 26 5 33 4c2 6 7 11 12 14z\" fill=\"#EA580C\" stroke=\"#7C2D12\" stroke-width=\"1.4\"/>"
                    + "<path d=\"M85 20C92 11 94 5 87 4c-2 6-7 11-12 14z\" fill=\"#EA580C\" stroke=\"#7C2D12\" stroke-width=\"1.4\"/>"
                    + "<circle cx=\"60\" cy=\"60\" r=\"44.5\" stroke=\"url(#" + idPrefix + "_fire)\" stroke-width=\"5.5\"/>"
                    + "<circle class=\"af-spin-cw\" cx=\"60\" cy=\"60\" r=\"49\" stroke=\"#FACC15\" stroke-width=\"2.5\" stroke-dasharray=\"28 24 12 24\" stroke-linecap=\"round\"/>"
                    + "<g class=\"af-corner-flare\"><path d=\"M14 14l9 6-5 5z\" fill=\"#EF4444\"/><path d=\"M106 14l-9 6 5 5z\" fill=\"#F97316\"/><path d=\"M14 106l9-6-5-5z\" fill=\"#F97316\"/><path d=\"M106 106l-9-6 5-5z\" fill=\"#EF4444\"/></g>"
                    + "<g class=\"af-flame-lick\"><path d=\"M11 62c-6-9-1-18 5-19-1 6 3 9 2 17z\" fill=\"#F97316\"/><path d=\"M109 62c6-9 1-18-5-19 1 6-3 9-2 17z\" fill=\"#EF4444\"/><path d=\"M55 112c4-4 6-8 5-14 5 3 8 8 4 14z\" fill=\"#FACC15\"/><path d=\"M60 8c3 4 2 8-1 11 5-1 7-6 3-11z\" fill=\"#FDE047\"/></g>"
                    + "<path class=\"af-bolt af-bolt-1\" d=\"M22 30l4-6 4 3 4-7M98 90l-4 6-4-3-4 7\" stroke=\"#FDE047\" stroke-width=\"2\" stroke-linecap=\"round\"/>"
                    + "<circle class=\"af-ember af-e1\" cx=\"22\" cy=\"86\" r=\"2.6\" fill=\"#FDE047\"/><circle class=\"af-ember af-e2\" cx=\"98\" cy=\"84\" r=\"2.8\" fill=\"#FB923C\"/><circle class=\"af-ember af-e3\" cx=\"60\" cy=\"10\" r=\"2.4\" fill=\"#FEF08A\"/><circle class=\"af-ember af-e4\" cx=\"15\" cy=\"34\" r=\"2.2\" fill=\"#EF4444\"/>"
                    + "</svg>";
            case "galaxy_frame" -> "<svg class=\"af-svg-art af-art-galaxy\" viewBox=\"0 0 120 120\" fill=\"none\">"
                    + "<defs><linearGradient id=\"" + idPrefix + "_cosmos\" x1=\"0\" y1=\"0\" x2=\"120\" y2=\"120\" gradientUnits=\"userSpaceOnUse\">"
                    + "<stop offset=\"0%\" stop-color=\"#312E81\"/><stop offset=\"45%\" stop-color=\"#7C3AED\"/><stop offset=\"80%\" stop-color=\"#38BDF8\"/><stop offset=\"100%\" stop-color=\"#00F5D4\"/>"
                    + "</linearGradient></defs>"
                    + "<circle cx=\"60\" cy=\"60\" r=\"44.5\" stroke=\"url(#" + idPrefix + "_cosmos)\" stroke-width=\"5.5\"/>"
                    + "<ellipse class=\"af-spin-ccw\" cx=\"60\" cy=\"60\" rx=\"53\" ry=\"22\" transform=\"rotate(-24 60 60)\" stroke=\"#38BDF8\" stroke-width=\"1.4\" stroke-opacity=\"0.78\" stroke-dasharray=\"7 4\"/>"
                    + "<ellipse class=\"af-spin-cw\" cx=\"60\" cy=\"60\" rx=\"51\" ry=\"18\" transform=\"rotate(28 60 60)\" stroke=\"#C084FC\" stroke-width=\"1.1\" stroke-opacity=\"0.65\" stroke-dasharray=\"4 6\"/>"
                    + "<g class=\"af-planet-orbit\"><circle cx=\"101\" cy=\"33\" r=\"6.5\" fill=\"#6366F1\" stroke=\"#C4B5FD\" stroke-width=\"1.2\"/><ellipse cx=\"101\" cy=\"33\" rx=\"11.5\" ry=\"3.2\" transform=\"rotate(-22 101 33)\" stroke=\"#00F5D4\" stroke-width=\"1.6\" fill=\"none\"/></g>"
                    + "<circle class=\"af-planet-moon\" cx=\"19\" cy=\"87\" r=\"4.2\" fill=\"#F472B6\" stroke=\"#FCE7F3\" stroke-width=\"1\"/>"
                    + "<path class=\"af-twinkle af-tw-1\" d=\"M24 22l1.8 4 4 1.8-4 1.8-1.8 4-1.8-4-4-1.8 4-1.8z\" fill=\"#FFFFFF\"/>"
                    + "<path class=\"af-twinkle af-tw-2\" d=\"M96 92l1.6 3.5 3.5 1.6-3.5 1.6-1.6 3.5-1.6-3.5-3.5-1.6 3.5-1.6z\" fill=\"#00F5D4\"/>"
                    + "<circle class=\"af-twinkle af-tw-3\" cx=\"60\" cy=\"9\" r=\"2.2\" fill=\"#E0E7FF\"/>"
                    + "</svg>";
            case "neon_cyber" -> "<svg class=\"af-svg-art af-art-neon-cyber\" viewBox=\"0 0 120 120\" fill=\"none\">"
                    + "<defs><linearGradient id=\"" + idPrefix + "_cyber\" x1=\"0\" y1=\"0\" x2=\"120\" y2=\"120\" gradientUnits=\"userSpaceOnUse\">"
                    + "<stop offset=\"0%\" stop-color=\"#00F5D4\"/><stop offset=\"50%\" stop-color=\"#0EA5E9\"/><stop offset=\"100%\" stop-color=\"#A855F7\"/>"
                    + "</linearGradient></defs>"
                    + "<circle cx=\"60\" cy=\"60\" r=\"44.5\" stroke=\"url(#" + idPrefix + "_cyber)\" stroke-width=\"5\"/>"
                    + "<circle class=\"af-spin-cw\" cx=\"60\" cy=\"60\" r=\"49.5\" stroke=\"#00F5D4\" stroke-width=\"2.3\" stroke-dasharray=\"18 8 4 8\"/>"
                    + "<circle class=\"af-spin-ccw\" cx=\"60\" cy=\"60\" r=\"53.5\" stroke=\"#38BDF8\" stroke-width=\"1.5\" stroke-dasharray=\"12 22\" stroke-linecap=\"square\"/>"
                    + "<path class=\"af-circuit-trace\" d=\"M16 42H9l-4-6M104 42h7l4-6M16 78H9l-4 6M104 78h7l4 6M46 14V7l-6-3M74 106v7l6 3\" stroke=\"#00F5D4\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/>"
                    + "<path class=\"af-bolt af-bolt-1\" d=\"M24 22l5-5 2 4 6-5M96 98l-5 5-2-4-6 5\" stroke=\"#38BDF8\" stroke-width=\"2\" stroke-linecap=\"round\"/>"
                    + "<circle class=\"af-cyber-node\" cx=\"5\" cy=\"36\" r=\"2.2\" fill=\"#00F5D4\"/><circle class=\"af-cyber-node\" cx=\"115\" cy=\"36\" r=\"2.2\" fill=\"#38BDF8\"/>"
                    + "<circle class=\"af-cyber-node\" cx=\"5\" cy=\"84\" r=\"2.2\" fill=\"#38BDF8\"/><circle class=\"af-cyber-node\" cx=\"115\" cy=\"84\" r=\"2.2\" fill=\"#F43F5E\"/>"
                    + "<rect class=\"af-cyber-node\" x=\"57\" y=\"4\" width=\"6\" height=\"6\" rx=\"1.5\" fill=\"#00F5D4\"/>"
                    + "<rect class=\"af-cyber-node\" x=\"57\" y=\"110\" width=\"6\" height=\"6\" rx=\"1.5\" fill=\"#38BDF8\"/>"
                    + "</svg>";
            default -> "";
        };
    }

    private int asInt(Object o) {
        return o instanceof Number n ? n.intValue() : 0;
    }
}
