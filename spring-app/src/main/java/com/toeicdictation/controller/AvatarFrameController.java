package com.toeicdictation.controller;

import com.toeicdictation.repository.AvatarFrameRepository;
import com.toeicdictation.service.AuthService;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RestController;

import java.util.LinkedHashMap;
import java.util.Map;

@RestController
public class AvatarFrameController {
    private final AvatarFrameRepository avatarFrameRepository;
    private final AuthService authService;

    public AvatarFrameController(AvatarFrameRepository avatarFrameRepository, AuthService authService) {
        this.avatarFrameRepository = avatarFrameRepository;
        this.authService = authService;
    }

    @GetMapping("/api/avatar-frames")
    public ResponseEntity<Map<String, Object>> apiGetState(HttpServletRequest req) {
        Integer uid = authService.getCurrentUserId(req);
        if (uid == null || uid <= 0) {
            return unauthorized();
        }
        Map<String, Object> resp = new LinkedHashMap<>();
        resp.put("success", true);
        resp.putAll(avatarFrameRepository.getUserState(uid));
        return ResponseEntity.ok(resp);
    }

    @PostMapping("/api/avatar-frames/buy")
    public ResponseEntity<Map<String, Object>> apiPurchase(@RequestBody(required = false) Map<String, Object> input,
                                                           HttpServletRequest req) {
        Integer uid = authService.getCurrentUserId(req);
        if (uid == null || uid <= 0) {
            return unauthorized();
        }
        String csrf = authService.extractCsrfToken(req, input);
        if (!authService.verifyCsrfToken(req, csrf)) {
            return csrfForbidden();
        }
        String frameKey = input != null && input.get("frame_key") != null ? input.get("frame_key").toString() : "";
        Map<String, Object> result = avatarFrameRepository.purchaseFrame(uid, frameKey);
        if (!Boolean.TRUE.equals(result.get("success"))) {
            return ResponseEntity.badRequest().body(result);
        }
        return ResponseEntity.ok(result);
    }

    @PostMapping("/api/avatar-frames/equip")
    public ResponseEntity<Map<String, Object>> apiEquip(@RequestBody(required = false) Map<String, Object> input,
                                                        HttpServletRequest req) {
        Integer uid = authService.getCurrentUserId(req);
        if (uid == null || uid <= 0) {
            return unauthorized();
        }
        String csrf = authService.extractCsrfToken(req, input);
        if (!authService.verifyCsrfToken(req, csrf)) {
            return csrfForbidden();
        }
        String frameKey = (input != null && input.containsKey("frame_key") && input.get("frame_key") != null)
                ? input.get("frame_key").toString() : null;
        Map<String, Object> result = avatarFrameRepository.equipFrame(uid, frameKey);
        if (!Boolean.TRUE.equals(result.get("success"))) {
            return ResponseEntity.badRequest().body(result);
        }
        return ResponseEntity.ok(result);
    }

    private ResponseEntity<Map<String, Object>> unauthorized() {
        return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                "success", false, "require_login", true,
                "message", "Phiên đăng nhập không hợp lệ hoặc đã hết hạn. Vui lòng đăng nhập lại."
        ));
    }

    private ResponseEntity<Map<String, Object>> csrfForbidden() {
        return ResponseEntity.status(HttpStatus.FORBIDDEN).body(Map.of(
                "success", false,
                "message", "Phiên bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang và thử lại."
        ));
    }
}
