package com.toeicdictation.controller;

import com.fasterxml.jackson.core.type.TypeReference;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.toeicdictation.repository.LessonRepository;
import com.toeicdictation.service.AuthService;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;

import java.time.Year;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

@Controller
public class LandingController {
    private final AuthService authService;
    private final LessonRepository lessonRepository;
    private final ObjectMapper objectMapper;

    public LandingController(AuthService authService, LessonRepository lessonRepository, ObjectMapper objectMapper) {
        this.authService = authService;
        this.lessonRepository = lessonRepository;
        this.objectMapper = objectMapper;
    }

    @GetMapping({"/", "/landing"})
    public String index(HttpServletRequest req, Model model) {
        if (authService.isAuthenticated(req)) {
            return "redirect:/luyen-nghe";
        }
        List<Map<String, Object>> allLessons = lessonRepository.getAll(null, null, null, null);
        List<Map<String, Object>> slice = allLessons.size() > 6 ? allLessons.subList(0, 6) : allLessons;

        List<Map<String, Object>> popularLessons = new ArrayList<>();
        for (Map<String, Object> row : slice) {
            Map<String, Object> item = new LinkedHashMap<>(row);
            String title = row.get("title") != null ? row.get("title").toString() : "Bài luyện nghe";
            String lower = title.toLowerCase(Locale.ROOT);
            boolean isPart1 = lower.contains("part 1");
            boolean isPart2 = lower.contains("part 2");
            String partLabel = isPart1 ? "PART 1 • TRANH"
                    : (isPart2 ? "PART 2 • HỎI ĐÁP"
                    : String.valueOf(row.getOrDefault("category_name", "TOEIC LISTENING")));

            int sentenceCount = 0;
            Object rawSents = row.get("sentences");
            if (rawSents != null) {
                try {
                    List<?> parsed = objectMapper.readValue(rawSents.toString(), new TypeReference<>() {});
                    sentenceCount = parsed.size();
                } catch (Exception ignored) {
                }
            }
            item.put("isPart1", isPart1);
            item.put("isPart2", isPart2);
            item.put("partLabel", partLabel);
            item.put("sentenceCount", sentenceCount);
            popularLessons.add(item);
        }

        model.addAttribute("pageTitle", "Luyện Nghe Tiếng Anh Online – TOEIC Dictation");
        model.addAttribute("pageDescription", "Luyện nghe chép chính tả tiếng Anh với bài nghe TOEIC Part 1 & Part 2, bộ 600 từ vựng theo chủ đề và thử thách tương tác tại TOEIC Dictation.");
        model.addAttribute("popularLessons", popularLessons);
        model.addAttribute("currentYear", Year.now().getValue());
        return "landing";
    }
}
