package com.toeicdictation.controller;

import com.toeicdictation.config.PolicyConfig;
import com.toeicdictation.repository.PracticeRecordRepository;
import com.toeicdictation.repository.UserRepository;
import com.toeicdictation.service.AuthService;
import com.toeicdictation.service.GoogleAuthService;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import jakarta.servlet.http.HttpSession;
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
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.LinkedHashMap;
import java.util.Map;

@Controller
public class AuthController {
    private static final DateTimeFormatter MYSQL_DT = DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss");

    private final UserRepository userRepository;
    private final PracticeRecordRepository practiceRecordRepository;
    private final AuthService authService;
    private final GoogleAuthService googleAuthService;
    private final PolicyConfig policyConfig;

    public AuthController(UserRepository userRepository,
                          PracticeRecordRepository practiceRecordRepository,
                          AuthService authService,
                          GoogleAuthService googleAuthService,
                          PolicyConfig policyConfig) {
        this.userRepository = userRepository;
        this.practiceRecordRepository = practiceRecordRepository;
        this.authService = authService;
        this.googleAuthService = googleAuthService;
        this.policyConfig = policyConfig;
    }

    @GetMapping({"/dang-nhap", "/login"})
    public String showLogin(@RequestParam(defaultValue = "") String redirect, HttpServletRequest req, Model model) {
        String cleanRedirect = redirect.trim();
        if (authService.isAuthenticated(req)) {
            return "redirect:" + (authService.isSafeLocalRedirect(cleanRedirect) ? cleanRedirect : "/luyen-nghe");
        }
        HttpSession session = req.getSession(false);
        if (session != null) {
            model.addAttribute("error", session.getAttribute("auth_error"));
            model.addAttribute("success", session.getAttribute("auth_success"));
            model.addAttribute("notice", session.getAttribute("auth_notice"));
            session.removeAttribute("auth_error");
            session.removeAttribute("auth_success");
            session.removeAttribute("auth_notice");
        }
        model.addAttribute("redirect", cleanRedirect);
        model.addAttribute("googleAuthContext", "login");
        model.addAttribute("pageTitle", "Đăng Nhập");
        return "auth/login";
    }

    @PostMapping({"/dang-nhap", "/login"})
    public String processLogin(@RequestParam(defaultValue = "") String username,
                               @RequestParam(defaultValue = "") String password,
                               @RequestParam(required = false) String remember,
                               @RequestParam(defaultValue = "") String redirect,
                               @RequestParam(name = "csrf_token", required = false) String csrfToken,
                               HttpServletRequest req,
                               HttpServletResponse res) {
        String cleanUser = username.trim();
        String cleanPass = password.trim();
        String cleanRedirect = redirect.trim();
        HttpSession session = req.getSession(true);

        if (!authService.verifyCsrfToken(req, csrfToken)) {
            session.setAttribute("auth_error", "Phiên bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.");
            return loginRedirect(cleanRedirect);
        }
        if (cleanUser.isEmpty() || cleanPass.isEmpty()) {
            session.setAttribute("auth_error", "Vui lòng nhập đầy đủ tên tài khoản và mật khẩu.");
            return loginRedirect(cleanRedirect);
        }

        Map<String, Object> user = userRepository.findByUsername(cleanUser);
        if (user == null && cleanUser.contains("@")) {
            user = userRepository.findByEmail(cleanUser);
        }
        if (user == null || !userRepository.verifyPassword(cleanPass, String.valueOf(user.get("password")))) {
            session.setAttribute("auth_error", "Tên tài khoản hoặc mật khẩu không chính xác.");
            return loginRedirect(cleanRedirect);
        }

        boolean rememberMe = remember != null && !remember.isBlank() && !"0".equals(remember);
        authService.login(user, rememberMe, req, res);

        if (authService.isSafeLocalRedirect(cleanRedirect)) {
            return "redirect:" + cleanRedirect;
        }
        return "redirect:/luyen-nghe";
    }

    @GetMapping({"/dang-ky", "/register"})
    public String showRegister(@RequestParam(defaultValue = "") String redirect, HttpServletRequest req, Model model) {
        String cleanRedirect = redirect.trim();
        if (authService.isAuthenticated(req)) {
            return "redirect:" + (authService.isSafeLocalRedirect(cleanRedirect) ? cleanRedirect : "/luyen-nghe");
        }
        HttpSession session = req.getSession(false);
        if (session != null) {
            model.addAttribute("error", session.getAttribute("auth_error"));
            model.addAttribute("notice", session.getAttribute("auth_notice"));
            session.removeAttribute("auth_error");
            session.removeAttribute("auth_notice");
        }
        model.addAttribute("redirect", cleanRedirect);
        model.addAttribute("googleAuthContext", "register");
        model.addAttribute("pageTitle", "Đăng Ký Tài Khoản");
        return "auth/register";
    }

    @PostMapping({"/dang-ky", "/register"})
    public String processRegister(@RequestParam(defaultValue = "") String username,
                                  @RequestParam(defaultValue = "") String password,
                                  @RequestParam(name = "password_confirm", defaultValue = "") String passwordConfirm,
                                  @RequestParam(name = "agree_terms", required = false) String agreeTerms,
                                  @RequestParam(defaultValue = "") String redirect,
                                  @RequestParam(name = "csrf_token", required = false) String csrfToken,
                                  HttpServletRequest req,
                                  HttpServletResponse res) {
        String cleanUser = username.trim();
        String cleanPass = password.trim();
        String cleanConfirm = passwordConfirm.trim();
        String cleanRedirect = redirect.trim();
        HttpSession session = req.getSession(true);

        if (!authService.verifyCsrfToken(req, csrfToken)) {
            session.setAttribute("auth_error", "Phiên bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.");
            return registerRedirect(cleanRedirect);
        }
        if (cleanUser.isEmpty() || cleanPass.isEmpty() || cleanConfirm.isEmpty()) {
            session.setAttribute("auth_error", "Vui lòng điền đầy đủ tên tài khoản và mật khẩu.");
            return registerRedirect(cleanRedirect);
        }
        if (!cleanPass.equals(cleanConfirm)) {
            session.setAttribute("auth_error", "Mật khẩu xác nhận không khớp.");
            return registerRedirect(cleanRedirect);
        }
        if (!cleanUser.matches("^[a-zA-Z0-9_.-]{3,30}$")) {
            session.setAttribute("auth_error", "Tên tài khoản phải từ 3 đến 30 ký tự, chỉ gồm chữ cái, số hoặc dấu gạch nối/dưới.");
            return registerRedirect(cleanRedirect);
        }
        if (cleanPass.length() < 6) {
            session.setAttribute("auth_error", "Mật khẩu phải có ít nhất 6 ký tự.");
            return registerRedirect(cleanRedirect);
        }
        if (agreeTerms == null || agreeTerms.isBlank() || "0".equals(agreeTerms)) {
            session.setAttribute("auth_error", "Bạn phải đọc và đồng ý với Điều khoản sử dụng và Chính sách quyền riêng tư trước khi đăng ký.");
            return registerRedirect(cleanRedirect);
        }
        if (userRepository.findByUsername(cleanUser) != null) {
            session.setAttribute("auth_error", "Tên tài khoản này đã được sử dụng. Vui lòng chọn tên khác hoặc đăng nhập.");
            return registerRedirect(cleanRedirect);
        }

        String policyVer = policyConfig.getVersion();
        String nowStr = LocalDateTime.now().format(MYSQL_DT);
        int userId = userRepository.create(cleanUser, cleanPass, "user", cleanUser, null,
                null, "local", null, nowStr, policyVer, policyVer);
        Map<String, Object> newUser = userRepository.findById(userId);
        authService.login(newUser, true, req, res);

        if (authService.isSafeLocalRedirect(cleanRedirect)) {
            return "redirect:" + cleanRedirect;
        }
        return "redirect:/luyen-nghe";
    }

    @GetMapping({"/dang-xuat", "/logout"})
    public String logout(HttpServletRequest req, HttpServletResponse res) {
        authService.logout(req, res);
        return "redirect:/";
    }

    @GetMapping({"/tai-khoan", "/profile"})
    public String profile(HttpServletRequest req, Model model) {
        Map<String, Object> user = authService.getCurrentUser(req);
        if (user == null) {
            req.getSession(true).setAttribute("auth_notice", "Vui lòng đăng nhập để xem hồ sơ tài khoản của bạn.");
            return "redirect:/dang-nhap?redirect=" + URLEncoder.encode("/tai-khoan", StandardCharsets.UTF_8);
        }
        String userId = String.valueOf(user.get("id"));
        model.addAttribute("user", user);
        model.addAttribute("stats", practiceRecordRepository.getStats(userId));
        model.addAttribute("recentRecords", practiceRecordRepository.getRecent(userId, 10));
        model.addAttribute("pageTitle", "Hồ Sơ Của Tôi");
        return "auth/profile";
    }

    @PostMapping({"/api/change-password", "/change-password"})
    @ResponseBody
    public ResponseEntity<Map<String, Object>> changePassword(@RequestBody(required = false) Map<String, Object> input,
                                                              HttpServletRequest req) {
        Map<String, Object> authUser = authService.getCurrentUser(req);
        if (authUser == null) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false, "require_login", true,
                    "message", "Phiên đăng nhập không hợp lệ hoặc đã hết hạn. Vui lòng đăng nhập lại."
            ));
        }
        String csrf = authService.extractCsrfToken(req, input);
        if (!authService.verifyCsrfToken(req, csrf)) {
            return ResponseEntity.status(HttpStatus.FORBIDDEN).body(Map.of(
                    "success", false,
                    "message", "Phiên bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang và thử lại."
            ));
        }

        String currentPass = input != null && input.get("current_password") != null ? input.get("current_password").toString().trim() : "";
        String newPass = input != null && input.get("new_password") != null ? input.get("new_password").toString().trim() : "";
        String confirmPass = input != null && input.get("confirm_password") != null ? input.get("confirm_password").toString().trim() : "";

        if (currentPass.isEmpty() || newPass.isEmpty() || confirmPass.isEmpty()) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Vui lòng điền đầy đủ các trường thông tin."));
        }
        if (newPass.length() < 6) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Mật khẩu mới phải có ít nhất 6 ký tự."));
        }
        if (!newPass.equals(confirmPass)) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Xác nhận mật khẩu mới không khớp."));
        }

        int uid = ((Number) authUser.get("id")).intValue();
        Map<String, Object> dbUser = userRepository.findById(uid);
        if (dbUser == null || !userRepository.verifyPassword(currentPass, String.valueOf(dbUser.get("password")))) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Mật khẩu hiện tại không chính xác."));
        }

        userRepository.updatePassword(uid, newPass);
        return ResponseEntity.ok(Map.of("success", true, "message", "Đổi mật khẩu thành công!"));
    }

    @PostMapping("/api/auth/google")
    @ResponseBody
    @SuppressWarnings("unchecked")
    public ResponseEntity<Map<String, Object>> googleLogin(@RequestBody(required = false) Map<String, Object> input,
                                                           HttpServletRequest req,
                                                           HttpServletResponse res) {
        if (input == null) {
            return ResponseEntity.badRequest().body(Map.of("success", false, "message", "Dữ liệu gửi lên không hợp lệ."));
        }
        String csrf = authService.extractCsrfToken(req, input);
        if (!authService.verifyCsrfToken(req, csrf)) {
            return ResponseEntity.status(HttpStatus.FORBIDDEN).body(Map.of(
                    "success", false,
                    "message", "Phiên bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang và thử lại."
            ));
        }
        if (!googleAuthService.isConfigured()) {
            return ResponseEntity.status(HttpStatus.SERVICE_UNAVAILABLE).body(Map.of(
                    "success", false,
                    "message", "Chức năng đăng nhập Google chưa được cấu hình GOOGLE_CLIENT_ID."
            ));
        }

        String credential = input.get("credential") == null ? "" : input.get("credential").toString().trim();
        if (credential.isEmpty()) {
            return ResponseEntity.badRequest().body(Map.of("success", false, "message", "Thiếu Google ID token (credential)."));
        }

        Map<String, Object> verification = googleAuthService.verifyIdToken(credential);
        if (!Boolean.TRUE.equals(verification.get("success")) || !(verification.get("claims") instanceof Map<?, ?>)) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false,
                    "message", String.valueOf(verification.getOrDefault("message", "Xác thực Google thất bại."))
            ));
        }

        Map<String, Object> claims = (Map<String, Object>) verification.get("claims");
        boolean termsAccepted = Boolean.TRUE.equals(input.get("terms_accepted"))
                || "true".equalsIgnoreCase(String.valueOf(input.get("terms_accepted")));
        String redirect = input.get("redirect") == null ? "" : input.get("redirect").toString().trim();
        String finalRedirect = authService.isSafeLocalRedirect(redirect) ? redirect : "/luyen-nghe";

        if (!termsAccepted && userRepository.needsPolicyConsentForGoogle(claims)) {
            Map<String, Object> pending = new LinkedHashMap<>();
            pending.put("claims", claims);
            pending.put("redirect", finalRedirect);
            pending.put("expires_at", (System.currentTimeMillis() / 1000L) + 300);
            req.getSession(true).setAttribute("pending_google_auth", pending);

            Map<String, Object> resp = new LinkedHashMap<>();
            resp.put("success", false);
            resp.put("requires_terms_consent", true);
            resp.put("email", claims.get("email"));
            resp.put("name", claims.getOrDefault("name", ""));
            resp.put("message", "Vui lòng xác nhận đồng ý Điều khoản sử dụng và Chính sách quyền riêng tư để hoàn tất.");
            return ResponseEntity.ok(resp);
        }

        String policyVer = policyConfig.getVersion();
        Map<String, Object> user = userRepository.findOrLinkGoogleAccount(
                claims, termsAccepted ? policyVer : null, termsAccepted ? policyVer : null);
        if (user == null || user.get("id") == null) {
            return ResponseEntity.status(HttpStatus.INTERNAL_SERVER_ERROR).body(Map.of(
                    "success", false,
                    "message", "Không thể liên kết hoặc tạo tài khoản Google lúc này."
            ));
        }

        authService.login(user, true, req, res);
        return ResponseEntity.ok(buildGoogleSuccessPayload(user, finalRedirect));
    }

    @PostMapping("/api/auth/google-confirm-consent")
    @ResponseBody
    @SuppressWarnings("unchecked")
    public ResponseEntity<Map<String, Object>> googleConfirmConsent(@RequestBody(required = false) Map<String, Object> input,
                                                                    HttpServletRequest req,
                                                                    HttpServletResponse res) {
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
        boolean termsAccepted = Boolean.TRUE.equals(input.get("terms_accepted"))
                || "true".equalsIgnoreCase(String.valueOf(input.get("terms_accepted")));
        if (!termsAccepted) {
            return ResponseEntity.badRequest().body(Map.of(
                    "success", false,
                    "message", "Bạn cần đánh dấu đồng ý với Điều khoản sử dụng và Chính sách quyền riêng tư."
            ));
        }

        HttpSession session = req.getSession(false);
        Map<String, Object> pending = (session != null && session.getAttribute("pending_google_auth") instanceof Map<?, ?> m)
                ? (Map<String, Object>) m : null;

        long now = System.currentTimeMillis() / 1000L;
        if (pending == null || !(pending.get("claims") instanceof Map<?, ?>)
                || !(pending.get("expires_at") instanceof Number exp) || exp.longValue() < now) {
            if (session != null) session.removeAttribute("pending_google_auth");
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false,
                    "message", "Phiên xác thực Google đã hết hạn. Vui lòng bấm Đăng nhập bằng Google lại."
            ));
        }

        Map<String, Object> claims = (Map<String, Object>) pending.get("claims");
        String finalRedirect = String.valueOf(pending.getOrDefault("redirect", "/luyen-nghe"));
        session.removeAttribute("pending_google_auth");

        String policyVer = policyConfig.getVersion();
        Map<String, Object> user = userRepository.findOrLinkGoogleAccount(claims, policyVer, policyVer);
        if (user == null || user.get("id") == null) {
            return ResponseEntity.status(HttpStatus.INTERNAL_SERVER_ERROR).body(Map.of(
                    "success", false,
                    "message", "Không thể hoàn tất tạo hoặc liên kết tài khoản Google."
            ));
        }

        authService.login(user, true, req, res);
        return ResponseEntity.ok(buildGoogleSuccessPayload(user, finalRedirect));
    }

    private Map<String, Object> buildGoogleSuccessPayload(Map<String, Object> user, String redirect) {
        Map<String, Object> u = new LinkedHashMap<>();
        u.put("id", ((Number) user.get("id")).intValue());
        u.put("username", user.get("username"));
        u.put("name", user.getOrDefault("name", user.get("username")));
        u.put("role", user.getOrDefault("role", "user"));

        Map<String, Object> body = new LinkedHashMap<>();
        body.put("success", true);
        body.put("redirect", redirect);
        body.put("user", u);
        return body;
    }

    private String loginRedirect(String redirect) {
        if (redirect != null && !redirect.isEmpty()) {
            return "redirect:/dang-nhap?redirect=" + URLEncoder.encode(redirect, StandardCharsets.UTF_8);
        }
        return "redirect:/dang-nhap";
    }

    private String registerRedirect(String redirect) {
        if (redirect != null && !redirect.isEmpty()) {
            return "redirect:/dang-ky?redirect=" + URLEncoder.encode(redirect, StandardCharsets.UTF_8);
        }
        return "redirect:/dang-ky";
    }
}
