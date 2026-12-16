package com.toeicdictation.config;

import com.fasterxml.jackson.databind.ObjectMapper;
import com.toeicdictation.repository.AvatarFrameRepository;
import com.toeicdictation.service.AuthService;
import com.toeicdictation.service.GoogleAuthService;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.ControllerAdvice;
import org.springframework.web.bind.annotation.ModelAttribute;

import java.util.Locale;
import java.util.Map;

@ControllerAdvice
public class GlobalModelAdvice {
    private static final long STARTUP_VERSION = System.currentTimeMillis() / 1000L;

    private final AuthService authService;
    private final AvatarFrameRepository avatarFrameRepository;
    private final GoogleAuthService googleAuthService;
    private final PolicyConfig policyConfig;
    private final String avatarFrameArtworksJson;

    public GlobalModelAdvice(AuthService authService,
                             AvatarFrameRepository avatarFrameRepository,
                             GoogleAuthService googleAuthService,
                             PolicyConfig policyConfig,
                             ObjectMapper objectMapper) {
        this.authService = authService;
        this.avatarFrameRepository = avatarFrameRepository;
        this.googleAuthService = googleAuthService;
        this.policyConfig = policyConfig;
        String json;
        try {
            json = objectMapper.writeValueAsString(AvatarFrameRepository.getAllSvgArtworks());
        } catch (Exception e) {
            json = "{}";
        }
        this.avatarFrameArtworksJson = json;
    }

    @ModelAttribute
    public void injectCommonAttributes(HttpServletRequest req, Model model) {
        String path = req.getRequestURI() == null ? "/" : req.getRequestURI();
        if (path.startsWith("/api/") || path.startsWith("/audio/")) {
            return;
        }

        Map<String, Object> currentUser = authService.getCurrentUser(req);
        String equippedFrame = null;
        String equippedFrameHtml = "";
        String avatarInitial = "U";

        if (currentUser != null) {
            int uid = ((Number) currentUser.get("id")).intValue();
            equippedFrame = avatarFrameRepository.getEquippedFrame(uid);
            equippedFrameHtml = AvatarFrameRepository.renderFrameFxHtml(equippedFrame);
            String uname = String.valueOf(currentUser.getOrDefault("username",
                    currentUser.getOrDefault("name", "U")));
            if (!uname.isBlank()) {
                avatarInitial = uname.substring(0, 1).toUpperCase(Locale.ROOT);
            }
        }

        String trimmedPath = path.replaceAll("^/+|/+$", "");
        boolean isLanding = (currentUser == null) && (trimmedPath.isEmpty() || "landing".equals(trimmedPath));
        boolean isNavListening = trimmedPath.startsWith("luyen-nghe") || trimmedPath.startsWith("practice")
                || trimmedPath.startsWith("luyen-chep") || trimmedPath.startsWith("listening")
                || trimmedPath.startsWith("home") || trimmedPath.startsWith("danh-muc")
                || trimmedPath.startsWith("category") || trimmedPath.startsWith("tao-bai-hoc");
        boolean isNavVocab = trimmedPath.startsWith("tu-vung") || trimmedPath.startsWith("vocabulary");
        boolean isNavChallenge = trimmedPath.startsWith("thu-thach") || trimmedPath.startsWith("challenges")
                || trimmedPath.startsWith("giai-tri") || trimmedPath.startsWith("entertainment")
                || trimmedPath.startsWith("sound-quiz") || trimmedPath.startsWith("sentence-puzzle");
        boolean isNavStats = trimmedPath.startsWith("thong-ke") || trimmedPath.startsWith("stats");
        boolean isNavProfile = trimmedPath.startsWith("tai-khoan") || trimmedPath.startsWith("profile");

        String scheme = authService.isHttps(req) ? "https" : req.getScheme();
        String host = req.getHeader("Host") != null ? req.getHeader("Host") : req.getServerName();
        String canonicalUrl = scheme + "://" + host + path;

        model.addAttribute("currentUser", currentUser);
        model.addAttribute("equippedAvatarFrame", equippedFrame);
        model.addAttribute("equippedAvatarFrameHtml", equippedFrameHtml);
        model.addAttribute("userAvatarInitial", avatarInitial);
        model.addAttribute("csrfToken", authService.getCsrfToken(req));
        model.addAttribute("assetVersion", STARTUP_VERSION);
        model.addAttribute("googleClientId", googleAuthService.getClientId());
        model.addAttribute("avatarFrameArtworksJson", avatarFrameArtworksJson);
        model.addAttribute("policy", policyConfig.toMap());
        model.addAttribute("isLanding", isLanding);
        model.addAttribute("isNavListening", isNavListening);
        model.addAttribute("isNavVocab", isNavVocab);
        model.addAttribute("isNavChallenge", isNavChallenge);
        model.addAttribute("isNavStats", isNavStats);
        model.addAttribute("isNavProfile", isNavProfile);
        model.addAttribute("canonicalUrl", canonicalUrl);
    }
}
