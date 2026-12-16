package com.toeicdictation.controller;

import com.toeicdictation.repository.CategoryRepository;
import com.toeicdictation.repository.LessonRepository;
import com.toeicdictation.repository.PracticeRecordRepository;
import com.toeicdictation.service.AuthService;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.util.List;
import java.util.Map;

@Controller
public class LessonController {
    private final LessonRepository lessonRepository;
    private final CategoryRepository categoryRepository;
    private final PracticeRecordRepository practiceRecordRepository;
    private final AuthService authService;

    public LessonController(LessonRepository lessonRepository,
                            CategoryRepository categoryRepository,
                            PracticeRecordRepository practiceRecordRepository,
                            AuthService authService) {
        this.lessonRepository = lessonRepository;
        this.categoryRepository = categoryRepository;
        this.practiceRecordRepository = practiceRecordRepository;
        this.authService = authService;
    }

    @GetMapping({"/luyen-nghe", "/listening", "/home", "/tim-kiem", "/search"})
    public String index(@RequestParam(required = false) String level,
                        @RequestParam(required = false) String q,
                        @RequestParam(required = false) String year,
                        @RequestParam(required = false) String category,
                        @RequestParam(name = "category_slug", required = false) String categorySlug,
                        @RequestParam(required = false) String test,
                        @RequestParam(required = false) String search,
                        HttpServletRequest req,
                        HttpServletResponse res,
                        Model model) {
        return renderLessonList(level, q, year, category, categorySlug, test, search, req, res, model);
    }

    @GetMapping({"/danh-muc/{slug}", "/category/{slug}"})
    public String byCategory(@PathVariable String slug,
                             @RequestParam(required = false) String level,
                             @RequestParam(required = false) String test,
                             @RequestParam(required = false) String search,
                             HttpServletRequest req,
                             HttpServletResponse res,
                             Model model) {
        return renderLessonList(level, null, null, null, slug, test, search, req, res, model);
    }

    private String renderLessonList(String level, String q, String year, String category, String categorySlug,
                                    String test, String search, HttpServletRequest req, HttpServletResponse res, Model model) {
        String selectedYear = "2026";
        String qParam = q == null ? "" : q.trim();
        String yearParam = year == null ? "" : year.trim();
        String catParam = (category != null && !category.isBlank())
                ? category.trim()
                : (categorySlug == null ? "" : categorySlug.trim());

        if ("2023".equals(yearParam) || "series-2023".equals(yearParam)) {
            selectedYear = "2023";
        } else if ("2".equals(catParam) || "2023".equals(catParam) || catParam.contains("2023")) {
            selectedYear = "2023";
        } else if ("2023".equals(qParam) || "series-2023".equals(qParam)) {
            selectedYear = "2023";
            qParam = "";
        } else if ("2026".equals(qParam) || "series-2026".equals(qParam)) {
            selectedYear = "2026";
            qParam = "";
        } else if ("2026".equals(yearParam) || "1".equals(catParam) || catParam.contains("2026")) {
            selectedYear = "2026";
        }

        int categoryId = "2023".equals(selectedYear) ? 2 : 1;
        String activeTest = test == null ? "" : test.trim();
        String searchTerm = search == null ? "" : search.trim();
        if (searchTerm.isEmpty() && !qParam.isEmpty()) {
            searchTerm = qParam;
        }

        String searchQuery = !activeTest.isEmpty() ? activeTest : (!searchTerm.isEmpty() ? searchTerm : null);

        List<Map<String, Object>> categories = categoryRepository.getAll();
        List<Map<String, Object>> lessons = lessonRepository.getAll(level, categoryId, searchQuery, null);

        String userId = authService.isAuthenticated(req) ? authService.getEffectiveUserId(req, res) : null;
        Map<String, Object> stats = practiceRecordRepository.getStats(userId);
        int maxTest = "2023".equals(selectedYear) ? 10 : 8;

        model.addAttribute("categories", categories);
        model.addAttribute("lessons", lessons);
        model.addAttribute("stats", stats);
        model.addAttribute("selectedYear", selectedYear);
        model.addAttribute("categoryId", categoryId);
        model.addAttribute("activeTest", activeTest);
        model.addAttribute("searchTerm", searchTerm);
        model.addAttribute("level", level);
        model.addAttribute("maxTest", maxTest);
        model.addAttribute("pageTitle", "Luyện Nghe Chép Chính Tả Tiếng Anh - " + selectedYear);
        model.addAttribute("pageDescription", "Luyện nghe chép chính tả bộ đề " + selectedYear + " giọng bản xứ Part 1 & Part 2.");
        return "home";
    }

    @GetMapping({"/tao-bai-hoc", "/create"})
    public String create(HttpServletRequest req, Model model) {
        if (!authService.isAuthenticated(req)) {
            req.getSession(true).setAttribute("auth_notice", "Vui lòng đăng nhập để tạo bài học mới.");
            return "redirect:/dang-nhap?redirect=" + URLEncoder.encode("/tao-bai-hoc", StandardCharsets.UTF_8);
        }
        model.addAttribute("categories", categoryRepository.getAll());
        model.addAttribute("pageTitle", "Tạo Bài Học Mới");
        return "create";
    }

    @PostMapping("/store")
    public String store(@RequestParam(defaultValue = "") String title,
                        @RequestParam(defaultValue = "") String content,
                        @RequestParam(defaultValue = "B1") String level,
                        @RequestParam(name = "category_id", defaultValue = "1") int categoryId,
                        @RequestParam(defaultValue = "") String description,
                        HttpServletRequest req,
                        Model model) {
        if (!authService.isAuthenticated(req)) {
            return "redirect:/dang-nhap";
        }
        if (title.isBlank() || content.isBlank()) {
            model.addAttribute("error", "Please provide both title and content.");
            model.addAttribute("categories", categoryRepository.getAll());
            model.addAttribute("pageTitle", "Tạo Bài Học Mới");
            return "create";
        }
        int lessonId = lessonRepository.create(title, content, level, categoryId, description, "tts", null);
        return "redirect:/luyen-chep/" + lessonId;
    }
}
