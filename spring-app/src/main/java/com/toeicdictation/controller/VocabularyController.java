package com.toeicdictation.controller;

import com.fasterxml.jackson.databind.ObjectMapper;
import com.toeicdictation.repository.VocabularyProgressRepository;
import com.toeicdictation.service.AuthService;
import com.toeicdictation.service.VocabularyDataService;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.ResponseBody;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

@Controller
public class VocabularyController {
    private final VocabularyDataService vocabularyDataService;
    private final VocabularyProgressRepository vocabularyProgressRepository;
    private final AuthService authService;
    private final ObjectMapper objectMapper;

    public VocabularyController(VocabularyDataService vocabularyDataService,
                                VocabularyProgressRepository vocabularyProgressRepository,
                                AuthService authService,
                                ObjectMapper objectMapper) {
        this.vocabularyDataService = vocabularyDataService;
        this.vocabularyProgressRepository = vocabularyProgressRepository;
        this.authService = authService;
        this.objectMapper = objectMapper;
    }

    @GetMapping({"/tu-vung", "/vocabulary"})
    public String index(HttpServletRequest req, Model model) {
        Map<String, Object> authUser = authService.getCurrentUser(req);
        if (authUser == null) {
            req.getSession(true).setAttribute("auth_notice",
                    "Vui lòng đăng nhập để truy cập bộ thẻ từ vựng Flashcards và lưu từ đã thuộc.");
            return "redirect:/dang-nhap?redirect=" + URLEncoder.encode("/tu-vung", StandardCharsets.UTF_8);
        }

        List<Map<String, Object>> groups = vocabularyDataService.getGroups();
        List<Map<String, Object>> topics = vocabularyDataService.getTopics();
        List<Map<String, Object>> words = vocabularyDataService.getWords();

        Map<String, Integer> topicCounts = new LinkedHashMap<>();
        for (Map<String, Object> t : topics) {
            topicCounts.put(String.valueOf(t.get("id")), 0);
        }
        Map<String, Integer> groupCounts = new LinkedHashMap<>();
        for (Map<String, Object> g : groups) {
            groupCounts.put(String.valueOf(g.get("id")), 0);
        }
        for (Map<String, Object> w : words) {
            String tid = String.valueOf(w.getOrDefault("topic_id", ""));
            String gid = String.valueOf(w.getOrDefault("group_id", ""));
            if (topicCounts.containsKey(tid)) topicCounts.put(tid, topicCounts.get(tid) + 1);
            if (groupCounts.containsKey(gid)) groupCounts.put(gid, groupCounts.get(gid) + 1);
        }

        int userId = ((Number) authUser.get("id")).intValue();
        List<Integer> masteredWordIds = vocabularyProgressRepository.getMasteredWordIds(userId);

        String vocabDataJson = "{\"groups\":[],\"topics\":[],\"words\":[]}";
        String masteredJson = "[]";
        try {
            vocabDataJson = objectMapper.writeValueAsString(vocabularyDataService.loadData());
            masteredJson = objectMapper.writeValueAsString(masteredWordIds);
        } catch (Exception ignored) {
        }

        model.addAttribute("groups", groups);
        model.addAttribute("topics", topics);
        model.addAttribute("words", words);
        model.addAttribute("topicCounts", topicCounts);
        model.addAttribute("groupCounts", groupCounts);
        model.addAttribute("masteredWordIds", masteredWordIds);
        model.addAttribute("vocabDataJson", vocabDataJson);
        model.addAttribute("masteredJson", masteredJson);
        model.addAttribute("pageTitle", "600 Từ Vựng Tiếng Anh Theo 50 Chủ Đề - TOEIC Dictation");
        model.addAttribute("pageDescription", "Hệ thống 600 từ vựng tiếng Anh thương mại chia theo 10 nhóm và 50 chủ đề với Flashcard 3D, phát âm IPA chuẩn bản xứ, câu ví dụ và trắc nghiệm ghi nhớ nhanh.");
        return "vocabulary/index";
    }

    @GetMapping("/api/vocabulary/words")
    @ResponseBody
    public ResponseEntity<Map<String, Object>> apiGetWords(
            @RequestParam(defaultValue = "all") String group,
            @RequestParam(defaultValue = "all") String topic,
            @RequestParam(defaultValue = "all") String level,
            @RequestParam(defaultValue = "") String q,
            HttpServletRequest req) {
        if (!authService.isAuthenticated(req)) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false,
                    "require_login", true,
                    "message", "Vui lòng đăng nhập để truy cập từ vựng."
            ));
        }

        List<Map<String, Object>> words = new ArrayList<>(vocabularyDataService.getWords());
        if (!"all".equals(group) && !group.isBlank()) {
            words.removeIf(w -> !group.equals(String.valueOf(w.getOrDefault("group_id", ""))));
        }
        if (!"all".equals(topic) && !topic.isBlank()) {
            words.removeIf(w -> !topic.equals(String.valueOf(w.getOrDefault("topic_id", ""))));
        }
        if (!"all".equals(level) && !level.isBlank()) {
            words.removeIf(w -> !level.equals(String.valueOf(w.getOrDefault("level", ""))));
        }
        if (!q.isBlank()) {
            String s = q.trim().toLowerCase(Locale.ROOT);
            words.removeIf(w -> {
                String word = String.valueOf(w.getOrDefault("word", "")).toLowerCase(Locale.ROOT);
                String meaning = String.valueOf(w.getOrDefault("meaning_vi", "")).toLowerCase(Locale.ROOT);
                String ex = String.valueOf(w.getOrDefault("example_en", "")).toLowerCase(Locale.ROOT);
                return !word.contains(s) && !meaning.contains(s) && !ex.contains(s);
            });
        }

        Map<String, Object> resp = new LinkedHashMap<>();
        resp.put("success", true);
        resp.put("total", words.size());
        resp.put("words", words);
        resp.put("groups", vocabularyDataService.getGroups());
        resp.put("topics", vocabularyDataService.getTopics());
        return ResponseEntity.ok(resp);
    }

    @PostMapping("/api/vocabulary/toggle-mastered")
    @ResponseBody
    public ResponseEntity<Map<String, Object>> apiToggleMastered(@RequestBody(required = false) Map<String, Object> input,
                                                                 HttpServletRequest req) {
        Map<String, Object> authUser = authService.getCurrentUser(req);
        if (authUser == null) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false, "require_login", true,
                    "message", "Phiên đăng nhập không hợp lệ hoặc đã hết hạn. Vui lòng đăng nhập lại."
            ));
        }
        if (input == null) {
            return ResponseEntity.badRequest().body(Map.of("success", false, "message", "Dữ liệu không hợp lệ."));
        }
        String csrf = authService.extractCsrfToken(req, input);
        if (!authService.verifyCsrfToken(req, csrf)) {
            return ResponseEntity.status(HttpStatus.FORBIDDEN).body(Map.of(
                    "success", false,
                    "message", "Phiên bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang và thử lại."
            ));
        }

        int wordId = input.get("word_id") instanceof Number n ? n.intValue() : 0;
        if (wordId <= 0) {
            return ResponseEntity.badRequest().body(Map.of("success", false, "message", "Thiếu mã từ vựng hợp lệ."));
        }
        boolean mastered = Boolean.TRUE.equals(input.get("mastered"))
                || "true".equalsIgnoreCase(String.valueOf(input.get("mastered")))
                || "1".equals(String.valueOf(input.get("mastered")));

        int uid = ((Number) authUser.get("id")).intValue();
        List<Integer> masteredIds = vocabularyProgressRepository.setWordMastered(uid, wordId, mastered);

        Map<String, Object> resp = new LinkedHashMap<>();
        resp.put("success", true);
        resp.put("word_id", wordId);
        resp.put("mastered", mastered);
        resp.put("mastered_count", masteredIds.size());
        resp.put("mastered_ids", masteredIds);
        return ResponseEntity.ok(resp);
    }
}
