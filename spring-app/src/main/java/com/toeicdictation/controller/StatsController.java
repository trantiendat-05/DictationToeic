package com.toeicdictation.controller;

import com.toeicdictation.repository.PracticeRecordRepository;
import com.toeicdictation.service.AuthService;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;

@Controller
public class StatsController {
    private final PracticeRecordRepository practiceRecordRepository;
    private final AuthService authService;

    public StatsController(PracticeRecordRepository practiceRecordRepository, AuthService authService) {
        this.practiceRecordRepository = practiceRecordRepository;
        this.authService = authService;
    }

    @GetMapping({"/thong-ke", "/stats"})
    public String index(HttpServletRequest req, HttpServletResponse res, Model model) {
        if (!authService.isAuthenticated(req)) {
            req.getSession(true).setAttribute("auth_notice",
                    "Vui lòng đăng nhập để xem chi tiết tiến độ học tập và lịch sử rèn luyện của bạn.");
            return "redirect:/dang-nhap?redirect=" + URLEncoder.encode("/thong-ke", StandardCharsets.UTF_8);
        }
        String userId = authService.getEffectiveUserId(req, res);
        model.addAttribute("stats", practiceRecordRepository.getStats(userId));
        model.addAttribute("recentRecords", practiceRecordRepository.getRecent(userId, 30));
        model.addAttribute("pageTitle", "Tiến Độ & Thống Kê");
        return "stats";
    }
}
