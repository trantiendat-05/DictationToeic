package com.toeicdictation.controller;

import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;

@Controller
public class PolicyController {

    @GetMapping({"/dieu-khoan-su-dung", "/terms", "/terms-of-service"})
    public String terms(Model model) {
        model.addAttribute("policyKey", "terms");
        model.addAttribute("pageTitle", "Điều Khoản Sử Dụng");
        model.addAttribute("pageDescription", "Điều khoản sử dụng dịch vụ học nghe chép chính tả TOEIC Dictation, quy định tài khoản, sử dụng hợp lệ và điểm thưởng.");
        return "policies/terms";
    }

    @GetMapping({"/chinh-sach-quyen-rieng-tu", "/privacy", "/privacy-policy"})
    public String privacy(Model model) {
        model.addAttribute("policyKey", "privacy");
        model.addAttribute("pageTitle", "Chính Sách Quyền Riêng Tư");
        model.addAttribute("pageDescription", "Chính sách bảo mật và xử lý dữ liệu cá nhân, đăng nhập Google Identity Services và quyền của người dùng tại TOEIC Dictation.");
        return "policies/privacy";
    }

    @GetMapping({"/chinh-sach-diem-thuong", "/rewards-policy", "/reward-policy"})
    public String rewards(Model model) {
        model.addAttribute("policyKey", "rewards");
        model.addAttribute("pageTitle", "Chính Sách Điểm Thưởng");
        model.addAttribute("pageDescription", "Quy tắc tích lũy điểm thưởng luyện nghe, trò chơi thử thách, đổi khung avatar và xử lý gian lận trên TOEIC Dictation.");
        return "policies/rewards";
    }

    @GetMapping({"/lien-he", "/contact"})
    public String contact(Model model) {
        model.addAttribute("policyKey", "contact");
        model.addAttribute("pageTitle", "Liên Hệ & Hỗ Trợ");
        model.addAttribute("pageDescription", "Thông tin liên hệ, gửi yêu cầu hỗ trợ tài khoản, điểm thưởng và quyền riêng tư tại TOEIC Dictation.");
        return "policies/contact";
    }
}
