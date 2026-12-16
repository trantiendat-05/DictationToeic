package com.toeicdictation.controller;

import com.toeicdictation.repository.SupportMessageRepository;
import com.toeicdictation.repository.UserRepository;
import com.toeicdictation.service.AuthService;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.RestController;

import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

@RestController
public class MessageController {
    private static final DateTimeFormatter MYSQL_DT = DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss");

    private final SupportMessageRepository supportMessageRepository;
    private final UserRepository userRepository;
    private final AuthService authService;

    public MessageController(SupportMessageRepository supportMessageRepository,
                             UserRepository userRepository,
                             AuthService authService) {
        this.supportMessageRepository = supportMessageRepository;
        this.userRepository = userRepository;
        this.authService = authService;
    }

    @GetMapping("/api/messages")
    public ResponseEntity<Map<String, Object>> apiGetMessages(
            @RequestParam(name = "user_id", required = false) Integer targetUserIdParam,
            @RequestParam(name = "poll", defaultValue = "0") String poll,
            HttpServletRequest req) {
        Map<String, Object> auth = authService.getCurrentUser(req);
        if (auth == null) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false, "message", "Vui lòng đăng nhập."
            ));
        }
        boolean isAdmin = "admin".equals(auth.get("role"));
        boolean shouldMarkRead = !"1".equals(poll);

        if (isAdmin) {
            int targetUserId = targetUserIdParam != null ? targetUserIdParam : 0;
            if (targetUserId <= 0) {
                return ResponseEntity.ok(Map.of("success", false, "message", "Thiếu thông tin user_id."));
            }
            if (shouldMarkRead) {
                supportMessageRepository.markAsRead(targetUserId, "admin");
            }
            List<Map<String, Object>> messages = supportMessageRepository.getConversation(targetUserId);
            int totalUnread = supportMessageRepository.getTotalUnreadCountForAdmin();

            Map<String, Object> resp = new LinkedHashMap<>();
            resp.put("success", true);
            resp.put("user_id", targetUserId);
            resp.put("messages", messages);
            resp.put("total_unread", totalUnread);
            return ResponseEntity.ok(resp);
        } else {
            int userId = ((Number) auth.get("id")).intValue();
            if (shouldMarkRead) {
                supportMessageRepository.markAsRead(userId, "user");
            }
            List<Map<String, Object>> messages = supportMessageRepository.getConversation(userId);
            int unreadCount = 0;
            if (!shouldMarkRead) {
                for (Map<String, Object> m : messages) {
                    if ("admin".equals(m.get("sender_role")) && asInt(m.get("is_read")) == 0) {
                        unreadCount++;
                    }
                }
            }

            Map<String, Object> resp = new LinkedHashMap<>();
            resp.put("success", true);
            resp.put("user_id", userId);
            resp.put("messages", messages);
            resp.put("unread_count", unreadCount);
            return ResponseEntity.ok(resp);
        }
    }

    @PostMapping("/api/messages/send")
    public ResponseEntity<Map<String, Object>> apiSendMessage(@RequestBody(required = false) Map<String, Object> input,
                                                              HttpServletRequest req) {
        Map<String, Object> auth = authService.getCurrentUser(req);
        if (auth == null) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false, "message", "Vui lòng đăng nhập để gửi tin nhắn."
            ));
        }

        String messageText = (input != null && input.get("message") != null) ? input.get("message").toString().trim() : "";
        if (messageText.isEmpty()) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Nội dung tin nhắn không được để trống."));
        }
        if (messageText.length() > 3000) {
            return ResponseEntity.ok(Map.of("success", false, "message", "Nội dung tin nhắn không được vượt quá 3000 ký tự."));
        }

        int authId = ((Number) auth.get("id")).intValue();
        boolean isAdmin = "admin".equals(auth.get("role"));
        String nowStr = LocalDateTime.now().format(MYSQL_DT);

        if (isAdmin) {
            int targetUserId = (input != null && input.get("user_id") instanceof Number n) ? n.intValue() : 0;
            if (targetUserId <= 0 && input != null && input.get("user_id") != null) {
                try { targetUserId = Integer.parseInt(input.get("user_id").toString()); } catch (Exception ignored) {}
            }
            if (targetUserId <= 0) {
                return ResponseEntity.ok(Map.of("success", false, "message", "Vui lòng chọn người dùng để trả lời."));
            }
            if (userRepository.findById(targetUserId) == null) {
                return ResponseEntity.ok(Map.of("success", false, "message", "Người dùng không tồn tại."));
            }
            int msgId = supportMessageRepository.create(targetUserId, authId, "admin", messageText);
            return ResponseEntity.ok(buildSendSuccess(msgId, targetUserId, authId, "admin", messageText, nowStr));
        } else {
            int msgId = supportMessageRepository.create(authId, authId, "user", messageText);
            return ResponseEntity.ok(buildSendSuccess(msgId, authId, authId, "user", messageText, nowStr));
        }
    }

    @GetMapping("/api/messages/conversations")
    public ResponseEntity<Map<String, Object>> apiGetConversations(HttpServletRequest req) {
        Map<String, Object> auth = authService.getCurrentUser(req);
        if (auth == null) {
            return ResponseEntity.status(HttpStatus.UNAUTHORIZED).body(Map.of(
                    "success", false, "message", "Vui lòng đăng nhập."
            ));
        }
        if (!"admin".equals(auth.get("role"))) {
            return ResponseEntity.status(HttpStatus.FORBIDDEN).body(Map.of(
                    "success", false, "message", "Bạn không có quyền truy cập danh sách hội thoại."
            ));
        }
        Map<String, Object> resp = new LinkedHashMap<>();
        resp.put("success", true);
        resp.put("conversations", supportMessageRepository.getConversationsForAdmin());
        resp.put("total_unread", supportMessageRepository.getTotalUnreadCountForAdmin());
        return ResponseEntity.ok(resp);
    }

    private Map<String, Object> buildSendSuccess(int msgId, int userId, int senderId, String role, String text, String createdAt) {
        Map<String, Object> msg = new LinkedHashMap<>();
        msg.put("id", msgId);
        msg.put("user_id", userId);
        msg.put("sender_id", senderId);
        msg.put("sender_role", role);
        msg.put("message", text);
        msg.put("is_read", 0);
        msg.put("created_at", createdAt);

        Map<String, Object> resp = new LinkedHashMap<>();
        resp.put("success", true);
        resp.put("message", msg);
        return resp;
    }

    private int asInt(Object o) {
        return o instanceof Number n ? n.intValue() : 0;
    }
}
