package com.toeicdictation.service;

import com.toeicdictation.repository.UserProgressRepository;
import jakarta.servlet.http.Cookie;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import jakarta.servlet.http.HttpSession;
import org.springframework.http.HttpHeaders;
import org.springframework.http.ResponseCookie;
import org.springframework.stereotype.Service;

import java.security.MessageDigest;
import java.security.SecureRandom;
import java.nio.charset.StandardCharsets;
import java.time.Duration;
import java.util.HexFormat;
import java.util.LinkedHashMap;
import java.util.Map;

@Service
public class AuthService {
    public static final String JWT_COOKIE = "dictaflow_jwt";
    public static final String GUEST_UID_COOKIE = "dictaflow_uid";
    private static final SecureRandom RANDOM = new SecureRandom();

    private final JwtService jwtService;
    private final UserProgressRepository userProgressRepository;

    public AuthService(JwtService jwtService, UserProgressRepository userProgressRepository) {
        this.jwtService = jwtService;
        this.userProgressRepository = userProgressRepository;
    }

    public boolean isHttps(HttpServletRequest req) {
        if (req.isSecure()) return true;
        String forwarded = req.getHeader("X-Forwarded-Proto");
        return "https".equalsIgnoreCase(forwarded);
    }

    public String getCsrfToken(HttpServletRequest req) {
        HttpSession session = req.getSession(true);
        Object existing = session.getAttribute("csrf_token");
        if (existing instanceof String s && !s.isBlank()) {
            return s;
        }
        byte[] bytes = new byte[32];
        RANDOM.nextBytes(bytes);
        String token = HexFormat.of().formatHex(bytes);
        session.setAttribute("csrf_token", token);
        return token;
    }

    public boolean verifyCsrfToken(HttpServletRequest req, String providedToken) {
        HttpSession session = req.getSession(false);
        if (session == null) return false;
        Object expectedObj = session.getAttribute("csrf_token");
        if (!(expectedObj instanceof String expected) || expected.isBlank()) return false;
        if (providedToken == null || providedToken.isBlank()) return false;
        return MessageDigest.isEqual(
                expected.getBytes(StandardCharsets.UTF_8),
                providedToken.trim().getBytes(StandardCharsets.UTF_8)
        );
    }

    public String extractCsrfToken(HttpServletRequest req, Map<String, Object> body) {
        String header = req.getHeader("X-CSRF-Token");
        if (header != null && !header.isBlank()) return header.trim();
        if (body != null && body.get("csrf_token") != null) {
            String b = body.get("csrf_token").toString().trim();
            if (!b.isEmpty()) return b;
        }
        String param = req.getParameter("csrf_token");
        if (param != null && !param.isBlank()) return param.trim();
        return null;
    }

    public String login(Map<String, Object> user, boolean remember, HttpServletRequest req, HttpServletResponse res) {
        HttpSession session = req.getSession(true);
        try {
            req.changeSessionId();
        } catch (Exception ignored) {
        }

        long ttl = remember ? (86400L * 30) : 86400L;
        int userId = ((Number) user.get("id")).intValue();
        String username = user.get("username") != null ? user.get("username").toString()
                : String.valueOf(user.getOrDefault("name", "User"));
        String role = user.get("role") != null ? user.get("role").toString() : "user";

        Map<String, Object> claims = new LinkedHashMap<>();
        claims.put("sub", userId);
        claims.put("username", username);
        claims.put("role", role);

        String token = jwtService.encode(claims, ttl);

        ResponseCookie cookie = ResponseCookie.from(JWT_COOKIE, token)
                .httpOnly(true)
                .secure(isHttps(req))
                .sameSite("Lax")
                .path("/")
                .maxAge(Duration.ofSeconds(ttl))
                .build();
        res.addHeader(HttpHeaders.SET_COOKIE, cookie.toString());

        session.setAttribute("dictaflow_jwt_token", token);
        getCsrfToken(req);

        // Migrate any guest progress
        String guestUid = getCookieValue(req, GUEST_UID_COOKIE);
        if (guestUid != null && !guestUid.isBlank()) {
            userProgressRepository.migrateGuestToUser(guestUid, String.valueOf(userId));
        }
        return token;
    }

    public void logout(HttpServletRequest req, HttpServletResponse res) {
        HttpSession session = req.getSession(false);
        if (session != null) {
            session.invalidate();
        }
        ResponseCookie clearJwt = ResponseCookie.from(JWT_COOKIE, "")
                .httpOnly(true)
                .secure(isHttps(req))
                .sameSite("Lax")
                .path("/")
                .maxAge(0)
                .build();
        res.addHeader(HttpHeaders.SET_COOKIE, clearJwt.toString());
    }

    public Map<String, Object> getCurrentUser(HttpServletRequest req) {
        String jwt = getCookieValue(req, JWT_COOKIE);
        if (jwt == null || jwt.isBlank()) {
            HttpSession session = req.getSession(false);
            if (session != null && session.getAttribute("dictaflow_jwt_token") instanceof String s) {
                jwt = s;
            }
        }
        if (jwt == null || jwt.isBlank()) {
            String auth = req.getHeader("Authorization");
            if (auth != null && auth.regionMatches(true, 0, "Bearer ", 0, 7)) {
                jwt = auth.substring(7).trim();
            }
        }
        if (jwt == null || jwt.isBlank()) return null;

        Map<String, Object> payload = jwtService.decode(jwt);
        if (payload == null || !(payload.get("sub") instanceof Number subNum)) {
            return null;
        }
        int id = subNum.intValue();
        String username = payload.get("username") != null ? payload.get("username").toString() : "User";
        String role = payload.get("role") != null ? payload.get("role").toString() : "user";

        Map<String, Object> user = new LinkedHashMap<>();
        user.put("id", id);
        user.put("username", username);
        user.put("name", username);
        user.put("role", role);
        return user;
    }

    public boolean isAuthenticated(HttpServletRequest req) {
        return getCurrentUser(req) != null;
    }

    public Integer getCurrentUserId(HttpServletRequest req) {
        Map<String, Object> user = getCurrentUser(req);
        return user == null ? null : ((Number) user.get("id")).intValue();
    }

    public String getEffectiveUserId(HttpServletRequest req, HttpServletResponse res) {
        Integer authId = getCurrentUserId(req);
        if (authId != null) {
            return String.valueOf(authId);
        }
        String headerUid = req.getHeader("X-User-Id");
        if (isValidUid(headerUid)) {
            return headerUid.trim();
        }
        String cookieUid = getCookieValue(req, GUEST_UID_COOKIE);
        if (isValidUid(cookieUid)) {
            return cookieUid.trim();
        }
        byte[] rnd = new byte[12];
        RANDOM.nextBytes(rnd);
        String newUid = "usr_" + HexFormat.of().formatHex(rnd);
        if (res != null) {
            ResponseCookie cookie = ResponseCookie.from(GUEST_UID_COOKIE, newUid)
                    .httpOnly(false)
                    .sameSite("Lax")
                    .path("/")
                    .maxAge(Duration.ofDays(365))
                    .build();
            res.addHeader(HttpHeaders.SET_COOKIE, cookie.toString());
        }
        return newUid;
    }

    public boolean isSafeLocalRedirect(String redirect) {
        if (redirect == null || redirect.isBlank()) return false;
        String r = redirect.trim();
        return (r.startsWith("/") && !r.startsWith("//") && !r.contains("\\"))
                || r.startsWith("index.php");
    }

    private String getCookieValue(HttpServletRequest req, String name) {
        Cookie[] cookies = req.getCookies();
        if (cookies == null) return null;
        for (Cookie c : cookies) {
            if (name.equals(c.getName())) {
                return c.getValue();
            }
        }
        return null;
    }

    private boolean isValidUid(String uid) {
        return uid != null && uid.trim().matches("^[a-zA-Z0-9_\\-]{1,64}$");
    }
}
