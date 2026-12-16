package com.toeicdictation.controller;

import com.fasterxml.jackson.core.type.TypeReference;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.toeicdictation.repository.AvatarFrameRepository;
import com.toeicdictation.repository.LessonRepository;
import com.toeicdictation.repository.PracticeRecordRepository;
import com.toeicdictation.repository.UserProgressRepository;
import com.toeicdictation.service.AuthService;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.ResponseBody;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

@Controller
public class PracticeController {
    private final LessonRepository lessonRepository;
    private final PracticeRecordRepository practiceRecordRepository;
    private final UserProgressRepository userProgressRepository;
    private final AvatarFrameRepository avatarFrameRepository;
    private final AuthService authService;
    private final ObjectMapper objectMapper;

    public PracticeController(LessonRepository lessonRepository,
                              PracticeRecordRepository practiceRecordRepository,
                              UserProgressRepository userProgressRepository,
                              AvatarFrameRepository avatarFrameRepository,
                              AuthService authService,
                              ObjectMapper objectMapper) {
        this.lessonRepository = lessonRepository;
        this.practiceRecordRepository = practiceRecordRepository;
        this.userProgressRepository = userProgressRepository;
        this.avatarFrameRepository = avatarFrameRepository;
        this.authService = authService;
        this.objectMapper = objectMapper;
    }

    @GetMapping({"/luyen-chep/{idOrSlug}", "/practice/{idOrSlug}"})
    public String practice(@PathVariable String idOrSlug, HttpServletRequest req, HttpServletResponse res, Model model) {
        if (idOrSlug == null || idOrSlug.isBlank()) {
            return "redirect:/";
        }
        if (!authService.isAuthenticated(req)) {
            req.getSession(true).setAttribute("auth_notice",
                    "Vui lòng đăng nhập để bắt đầu bài luyện nghe và lưu lại tiến độ học tập của bạn.");
            String targetUrl = "/luyen-chep/" + URLEncoder.encode(idOrSlug, StandardCharsets.UTF_8);
            return "redirect:/dang-nhap?redirect=" + URLEncoder.encode(targetUrl, StandardCharsets.UTF_8);
        }

        Map<String, Object> lesson = idOrSlug.matches("\\d+")
                ? lessonRepository.findById(Integer.parseInt(idOrSlug))
                : lessonRepository.findBySlug(idOrSlug);

        if (lesson == null) {
            return "redirect:/";
        }

        int id = ((Number) lesson.get("id")).intValue();
        lessonRepository.incrementViews(id);

        String userId = authService.getEffectiveUserId(req, res);
        Map<String, Object> savedProgress = userProgressRepository.getProgress(userId, id);

        String sentencesJson = "[]";
        String savedProgressJson = "null";
        try {
            sentencesJson = objectMapper.writeValueAsString(lesson.get("sentences_data"));
            if (savedProgress != null) {
                savedProgressJson = objectMapper.writeValueAsString(savedProgress);
            }
        } catch (Exception ignored) {
        }

        model.addAttribute("lesson", lesson);
        model.addAttribute("savedProgress", savedProgress);
        model.addAttribute("sentencesJson", sentencesJson);
        model.addAttribute("savedProgressJson", savedProgressJson);
        model.addAttribute("effectiveUserId", userId);
        model.addAttribute("pageTitle", "Luyện nghe chép: " + lesson.get("title"));
        model.addAttribute("pageDescription", "Luyện nghe chép chính tả tiếng Anh: " + lesson.get("title")
                + ". Giọng đọc bản xứ chuẩn phòng thu, chia ô từng từ thông minh, hỗ trợ sửa lỗi tức thì.");
        return "practice";
    }

    @PostMapping("/api/save-record")
    @ResponseBody
    public ResponseEntity<Map<String, Object>> saveRecord(@RequestBody(required = false) Map<String, Object> input,
                                                          HttpServletRequest req, HttpServletResponse res) {
        if (!authService.isAuthenticated(req)) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false,
                    "require_login", true,
                    "message", "Vui lòng đăng nhập để lưu kết quả bài làm."
            ));
        }
        if (input == null || input.get("lesson_id") == null) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Missing data"));
        }

        String userId = authService.getEffectiveUserId(req, res);
        int lessonId = asInt(input.get("lesson_id"));
        String mode = input.get("mode") == null ? "word_boxes" : input.get("mode").toString();
        double accuracy = asDouble(input.get("accuracy_rate"));
        int correctWords = asInt(input.get("correct_words"));
        int incorrectWords = asInt(input.get("incorrect_words"));
        int missingWords = asInt(input.get("missing_words"));
        int timeSpent = asInt(input.get("time_spent_seconds"));
        String transcript = input.get("user_transcript") == null ? "" : input.get("user_transcript").toString();

        int recordId = practiceRecordRepository.create(
                userId, lessonId, mode, accuracy, correctWords, incorrectWords, missingWords, timeSpent, transcript
        );

        int totalSentences = asInt(input.get("total_sentences"));
        userProgressRepository.saveProgress(
                userId, lessonId,
                totalSentences > 0 ? totalSentences - 1 : 0,
                totalSentences, totalSentences, "", "", 1
        );

        Map<String, Integer> pointResult = Map.of("points_awarded", 0, "total_points", 0);
        Integer authId = authService.getCurrentUserId(req);
        if (authId != null && authId > 0) {
            pointResult = avatarFrameRepository.awardPracticeCompletion(authId, recordId, correctWords);
        }

        Map<String, Object> body = new LinkedHashMap<>();
        body.put("success", true);
        body.put("record_id", recordId);
        body.put("user_id", userId);
        body.put("points_awarded", pointResult.get("points_awarded"));
        body.put("total_points", pointResult.get("total_points"));
        return ResponseEntity.ok(body);
    }

    @PostMapping("/api/save-progress")
    @ResponseBody
    @SuppressWarnings("unchecked")
    public ResponseEntity<Map<String, Object>> saveProgress(@RequestBody(required = false) Map<String, Object> input,
                                                            HttpServletRequest req, HttpServletResponse res) {
        if (!authService.isAuthenticated(req)) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false,
                    "require_login", true,
                    "message", "Vui lòng đăng nhập để lưu tiến độ bài làm."
            ));
        }
        if (input == null || input.get("lesson_id") == null) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Missing lesson_id"));
        }

        String userId = authService.getEffectiveUserId(req, res);
        int lessonId = asInt(input.get("lesson_id"));
        int currentIndex = asInt(input.get("current_index"));
        int totalSentences = asInt(input.get("total_sentences"));
        int completedCount = asInt(input.get("completed_count"));

        String savedState = toJsonString(input.get("saved_state"));
        String resultsJson = toJsonString(input.get("results_json"));

        userProgressRepository.saveProgress(userId, lessonId, currentIndex, totalSentences, completedCount, savedState, resultsJson, 0);

        Map<String, Integer> pointResult = Map.of("points_awarded", 0, "total_points", 0);
        Integer authId = authService.getCurrentUserId(req);
        if (authId != null && authId > 0) {
            List<Map<String, Object>> decodedResults = null;
            Object rawRes = input.get("results_json");
            if (rawRes instanceof List<?> list) {
                decodedResults = (List<Map<String, Object>>) list;
            } else if (resultsJson != null && !resultsJson.isBlank()) {
                try {
                    decodedResults = objectMapper.readValue(resultsJson, new TypeReference<>() {});
                } catch (Exception ignored) {
                }
            }
            if (decodedResults != null) {
                pointResult = avatarFrameRepository.awardListeningResults(authId, lessonId, decodedResults);
            }
        }

        Map<String, Object> body = new LinkedHashMap<>();
        body.put("success", true);
        body.put("user_id", userId);
        body.put("points_awarded", pointResult.get("points_awarded"));
        body.put("total_points", pointResult.get("total_points"));
        return ResponseEntity.ok(body);
    }

    @RequestMapping("/api/clear-progress")
    @ResponseBody
    public ResponseEntity<Map<String, Object>> clearProgress(
            @RequestParam(name = "lesson_id", required = false) Integer lessonIdParam,
            @RequestBody(required = false) Map<String, Object> input,
            HttpServletRequest req, HttpServletResponse res) {
        int lessonId = lessonIdParam != null ? lessonIdParam : (input != null ? asInt(input.get("lesson_id")) : 0);
        if (lessonId <= 0) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Missing lesson_id"));
        }
        String userId = authService.getEffectiveUserId(req, res);
        userProgressRepository.clearProgress(userId, lessonId);
        return ResponseEntity.ok(Map.of("success", true));
    }

    private String toJsonString(Object val) {
        if (val == null) return "[]";
        if (val instanceof String s) return s;
        try {
            return objectMapper.writeValueAsString(val);
        } catch (Exception e) {
            return "[]";
        }
    }

    private int asInt(Object o) {
        if (o instanceof Number n) return n.intValue();
        if (o instanceof String s) {
            try { return Integer.parseInt(s.trim()); } catch (Exception ignored) {}
        }
        return 0;
    }

    private double asDouble(Object o) {
        if (o instanceof Number n) return n.doubleValue();
        if (o instanceof String s) {
            try { return Double.parseDouble(s.trim()); } catch (Exception ignored) {}
        }
        return 0.0;
    }
}
