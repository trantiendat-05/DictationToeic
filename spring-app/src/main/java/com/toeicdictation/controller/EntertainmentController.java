package com.toeicdictation.controller;

import com.toeicdictation.repository.GameRecordRepository;
import com.toeicdictation.repository.LessonRepository;
import com.toeicdictation.service.AuthService;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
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
import java.util.Arrays;
import java.util.Collections;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

@Controller
public class EntertainmentController {
    private final GameRecordRepository gameRecordRepository;
    private final AuthService authService;

    public EntertainmentController(GameRecordRepository gameRecordRepository, AuthService authService) {
        this.gameRecordRepository = gameRecordRepository;
        this.authService = authService;
    }

    @GetMapping({"/thu-thach", "/challenges", "/giai-tri", "/entertainment"})
    public String hub(HttpServletRequest req, HttpServletResponse res, Model model) {
        if (!authService.isAuthenticated(req)) {
            req.getSession(true).setAttribute("auth_notice",
                    "Vui lòng đăng nhập để tham gia các thử thách và lưu bảng xếp hạng điểm số.");
            return "redirect:/dang-nhap?redirect=" + URLEncoder.encode("/thu-thach", StandardCharsets.UTF_8);
        }
        String userId = authService.getEffectiveUserId(req, res);
        model.addAttribute("soundStats", gameRecordRepository.getStats(userId, "sound_quiz"));
        model.addAttribute("puzzleStats", gameRecordRepository.getStats(userId, "sentence_puzzle"));
        model.addAttribute("recentGames", gameRecordRepository.getRecent(userId, null, 10));
        model.addAttribute("pageTitle", "Thử Thách Tiếng Anh - Sound Quiz & Sentence Puzzle");
        model.addAttribute("pageDescription", "Rèn luyện phản xạ đôi tai và tư duy ngữ pháp qua 2 thử thách Sound Quiz (Đoán Âm Thanh) và Sentence Puzzle (Sắp Xếp Câu).");
        return "entertainment/hub";
    }

    @GetMapping({"/thu-thach/sound-quiz", "/giai-tri/sound-quiz", "/sound-quiz"})
    public String soundQuiz(HttpServletRequest req, HttpServletResponse res, Model model) {
        if (!authService.isAuthenticated(req)) {
            req.getSession(true).setAttribute("auth_notice",
                    "Vui lòng đăng nhập để chơi Sound Quiz và ghi danh bảng xếp hạng.");
            return "redirect:/dang-nhap?redirect=" + URLEncoder.encode("/thu-thach/sound-quiz", StandardCharsets.UTF_8);
        }
        String userId = authService.getEffectiveUserId(req, res);
        model.addAttribute("stats", gameRecordRepository.getStats(userId, "sound_quiz"));
        model.addAttribute("history", gameRecordRepository.getRecent(userId, "sound_quiz", 15));
        model.addAttribute("pageTitle", "Sound Quiz - Trò Chơi Đoán Âm Thanh");
        model.addAttribute("pageDescription", "Luyện phản xạ nghe tiếng Anh chuẩn bản xứ qua trò chơi đoán âm thanh Sound Quiz.");
        return "entertainment/sound_quiz";
    }

    @GetMapping({"/thu-thach/sentence-puzzle", "/giai-tri/sentence-puzzle", "/sentence-puzzle"})
    public String sentencePuzzle(HttpServletRequest req, HttpServletResponse res, Model model) {
        if (!authService.isAuthenticated(req)) {
            req.getSession(true).setAttribute("auth_notice",
                    "Vui lòng đăng nhập để chơi Sentence Puzzle và rèn luyện ngữ pháp.");
            return "redirect:/dang-nhap?redirect=" + URLEncoder.encode("/thu-thach/sentence-puzzle", StandardCharsets.UTF_8);
        }
        String userId = authService.getEffectiveUserId(req, res);
        model.addAttribute("stats", gameRecordRepository.getStats(userId, "sentence_puzzle"));
        model.addAttribute("history", gameRecordRepository.getRecent(userId, "sentence_puzzle", 15));
        model.addAttribute("pageTitle", "Sentence Puzzle - Trò Chơi Sắp Xếp Câu");
        model.addAttribute("pageDescription", "Củng cố ngữ pháp và cấu trúc câu tiếng Anh thông qua trò chơi xếp từ Sentence Puzzle.");
        return "entertainment/sentence_puzzle";
    }

    @GetMapping("/api/game/sound-quiz-data")
    @ResponseBody
    public ResponseEntity<Map<String, Object>> getSoundQuizData(@RequestParam(defaultValue = "easy") String level,
                                                                HttpServletRequest req) {
        if (!authService.isAuthenticated(req)) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false, "require_login", true, "message", "Vui lòng đăng nhập để tham gia thử thách."
            ));
        }
        String lv = level.toLowerCase(Locale.ROOT);
        if (!List.of("easy", "medium", "hard").contains(lv)) lv = "easy";

        List<Map<String, Object>> allPool = gameRecordRepository.getAllPoolSentences();
        if (allPool.isEmpty()) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Không có dữ liệu bài học"));
        }

        final String targetLevel = lv;
        List<Map<String, Object>> filtered = new ArrayList<>();
        for (Map<String, Object> s : allPool) {
            int wc = ((Number) s.get("word_count")).intValue();
            boolean match = switch (targetLevel) {
                case "easy" -> wc >= 3 && wc <= 6;
                case "medium" -> wc >= 7 && wc <= 10;
                default -> wc >= 11;
            };
            if (match) filtered.add(s);
        }
        if (filtered.size() < 15) {
            if ("hard".equals(targetLevel)) {
                filtered = new ArrayList<>(allPool.stream()
                        .filter(s -> ((Number) s.get("word_count")).intValue() >= 9).toList());
            } else {
                filtered = new ArrayList<>(allPool);
            }
        }

        Collections.shuffle(filtered);
        List<Map<String, Object>> selected = filtered.subList(0, Math.min(10, filtered.size()));

        List<Map<String, Object>> questions = new ArrayList<>();
        int qId = 1;
        for (Map<String, Object> q : selected) {
            String correctText = LessonRepository.cleanSentenceText(String.valueOf(q.get("text")));
            List<String> distractors = new ArrayList<>();
            List<Map<String, Object>> candidates = new ArrayList<>(filtered);
            Collections.shuffle(candidates);
            for (Map<String, Object> cand : candidates) {
                String ct = LessonRepository.cleanSentenceText(String.valueOf(cand.get("text")));
                if (!ct.equals(correctText) && !distractors.contains(ct)) {
                    distractors.add(ct);
                    if (distractors.size() >= 3) break;
                }
            }
            if (distractors.size() < 3) {
                List<Map<String, Object>> others = new ArrayList<>(allPool);
                Collections.shuffle(others);
                for (Map<String, Object> cand : others) {
                    String ct = LessonRepository.cleanSentenceText(String.valueOf(cand.get("text")));
                    if (!ct.equals(correctText) && !distractors.contains(ct)) {
                        distractors.add(ct);
                        if (distractors.size() >= 3) break;
                    }
                }
            }

            List<String> options = new ArrayList<>();
            options.add(correctText);
            options.addAll(distractors);
            Collections.shuffle(options);
            int correctIdx = options.indexOf(correctText);

            String vi = q.get("vi_translation") == null || q.get("vi_translation").toString().isBlank()
                    ? "Câu trắc nghiệm nghe hiểu" : q.get("vi_translation").toString();

            Map<String, Object> item = new LinkedHashMap<>();
            item.put("id", qId++);
            item.put("audio_url", q.get("audio_url"));
            item.put("correct_answer", correctText);
            item.put("correct_index", correctIdx);
            item.put("options", options);
            item.put("vi_translation", vi);
            item.put("word_count", q.get("word_count"));
            questions.add(item);
        }

        Map<String, Object> resp = new LinkedHashMap<>();
        resp.put("success", true);
        resp.put("level", lv);
        resp.put("total", questions.size());
        resp.put("questions", questions);
        return ResponseEntity.ok(resp);
    }

    @GetMapping("/api/game/sentence-puzzle-data")
    @ResponseBody
    public ResponseEntity<Map<String, Object>> getSentencePuzzleData(@RequestParam(defaultValue = "easy") String level,
                                                                     HttpServletRequest req) {
        if (!authService.isAuthenticated(req)) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false, "require_login", true, "message", "Vui lòng đăng nhập để tham gia thử thách."
            ));
        }
        String lv = level.toLowerCase(Locale.ROOT);
        if (!List.of("easy", "medium", "hard").contains(lv)) lv = "easy";

        List<Map<String, Object>> allPool = gameRecordRepository.getAllPoolSentences();
        if (allPool.isEmpty()) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Không có dữ liệu bài học"));
        }

        final String targetLevel = lv;
        List<Map<String, Object>> filtered = new ArrayList<>();
        for (Map<String, Object> s : allPool) {
            int wc = ((Number) s.get("word_count")).intValue();
            boolean match = switch (targetLevel) {
                case "easy" -> wc >= 4 && wc <= 7;
                case "medium" -> wc >= 8 && wc <= 11;
                default -> wc >= 12;
            };
            if (match) filtered.add(s);
        }
        if (filtered.size() < 15) {
            if ("hard".equals(targetLevel)) {
                filtered = new ArrayList<>(allPool.stream()
                        .filter(s -> ((Number) s.get("word_count")).intValue() >= 10).toList());
            } else {
                filtered = new ArrayList<>(allPool);
            }
        }

        Collections.shuffle(filtered);
        List<Map<String, Object>> selected = filtered.subList(0, Math.min(10, filtered.size()));

        List<Map<String, Object>> puzzles = new ArrayList<>();
        int pId = 1;
        for (Map<String, Object> item : selected) {
            String rawText = LessonRepository.cleanSentenceText(String.valueOf(item.get("text")));
            if (rawText.isEmpty()) continue;
            char last = rawText.charAt(rawText.length() - 1);
            String punctuation = (last == '.' || last == '?' || last == '!') ? String.valueOf(last) : "";
            String cleanText = punctuation.isEmpty() ? rawText : rawText.substring(0, rawText.length() - 1).trim();

            List<String> words = Arrays.stream(cleanText.split(" "))
                    .map(String::trim).filter(w -> !w.isEmpty()).toList();
            if (words.size() < 3) continue;

            List<String> scrambled = new ArrayList<>(words);
            for (int i = 0; i < 10 && scrambled.equals(words); i++) {
                Collections.shuffle(scrambled);
            }

            Map<String, Object> p = new LinkedHashMap<>();
            p.put("id", pId++);
            p.put("target_text", rawText);
            p.put("target_words", words);
            p.put("scrambled_words", scrambled);
            p.put("punctuation", punctuation);
            p.put("audio_url", item.get("audio_url"));
            p.put("vi_translation", item.get("vi_translation"));
            p.put("word_count", words.size());
            puzzles.add(p);
        }

        Map<String, Object> resp = new LinkedHashMap<>();
        resp.put("success", true);
        resp.put("level", lv);
        resp.put("total", puzzles.size());
        resp.put("puzzles", puzzles);
        return ResponseEntity.ok(resp);
    }

    @PostMapping("/api/game/save-record")
    @ResponseBody
    public ResponseEntity<Map<String, Object>> saveRecord(@RequestBody(required = false) Map<String, Object> input,
                                                          HttpServletRequest req, HttpServletResponse res) {
        if (!authService.isAuthenticated(req)) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false, "require_login", true, "message", "Vui lòng đăng nhập để lưu kết quả."
            ));
        }
        if (input == null) {
            return ResponseEntity.badRequest().body(Map.of("success", false, "message", "Invalid JSON"));
        }
        String gameType = input.get("game_type") == null ? "" : input.get("game_type").toString();
        if (!List.of("sound_quiz", "sentence_puzzle").contains(gameType)) {
            return ResponseEntity.badRequest().body(Map.of("success", false, "message", "Invalid game type"));
        }

        String userId = authService.getEffectiveUserId(req, res);
        int recordId = gameRecordRepository.create(
                userId,
                gameType,
                input.get("level") == null ? "easy" : input.get("level").toString(),
                asInt(input.get("score")),
                input.get("total_questions") == null ? 10 : asInt(input.get("total_questions")),
                asInt(input.get("correct_answers")),
                asInt(input.get("wrong_answers")),
                asDouble(input.get("accuracy_rate")),
                asInt(input.get("time_spent_seconds")),
                input.get("details")
        );

        Map<String, Object> resp = new LinkedHashMap<>();
        resp.put("success", true);
        resp.put("record_id", recordId);
        resp.put("stats", gameRecordRepository.getStats(userId, gameType));
        return ResponseEntity.ok(resp);
    }

    @GetMapping("/api/game/history")
    @ResponseBody
    public ResponseEntity<Map<String, Object>> getHistory(
            @RequestParam(name = "game_type", required = false) String gameType,
            HttpServletRequest req, HttpServletResponse res) {
        if (!authService.isAuthenticated(req)) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false, "require_login", true, "message", "Vui lòng đăng nhập."
            ));
        }
        String validType = (gameType != null && List.of("sound_quiz", "sentence_puzzle").contains(gameType))
                ? gameType : null;
        String userId = authService.getEffectiveUserId(req, res);

        Map<String, Object> resp = new LinkedHashMap<>();
        resp.put("success", true);
        resp.put("history", gameRecordRepository.getRecent(userId, validType, 20));
        resp.put("stats", gameRecordRepository.getStats(userId, validType));
        return ResponseEntity.ok(resp);
    }

    private int asInt(Object o) {
        return o instanceof Number n ? n.intValue() : 0;
    }

    private double asDouble(Object o) {
        return o instanceof Number n ? n.doubleValue() : 0.0;
    }
}
