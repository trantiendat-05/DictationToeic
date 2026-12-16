package com.toeicdictation.service;

import com.fasterxml.jackson.core.type.TypeReference;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.toeicdictation.config.AppEnvConfig;
import org.springframework.stereotype.Service;

import java.math.BigInteger;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.security.KeyFactory;
import java.security.PublicKey;
import java.security.Signature;
import java.security.spec.RSAPublicKeySpec;
import java.time.Duration;
import java.util.Base64;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Set;

@Service
public class GoogleAuthService {
    private static final String JWKS_URL = "https://www.googleapis.com/oauth2/v3/certs";
    private static final Set<String> VALID_ISSUERS = Set.of("accounts.google.com", "https://accounts.google.com");

    private final AppEnvConfig envConfig;
    private final ObjectMapper objectMapper;
    private final HttpClient httpClient = HttpClient.newBuilder()
            .connectTimeout(Duration.ofSeconds(8))
            .build();

    private volatile Map<String, Object> cachedJwks = null;
    private volatile long cachedAtEpochSec = 0;

    public GoogleAuthService(AppEnvConfig envConfig, ObjectMapper objectMapper) {
        this.envConfig = envConfig;
        this.objectMapper = objectMapper;
    }

    public String getClientId() {
        String id = envConfig.getEnv("GOOGLE_CLIENT_ID", "");
        return id == null ? "" : id.trim();
    }

    public boolean isConfigured() {
        return !getClientId().isEmpty();
    }

    public Map<String, Object> verifyIdToken(String idToken) {
        String clientId = getClientId();
        if (clientId.isEmpty()) {
            return fail("Đăng nhập Google chưa được cấu hình GOOGLE_CLIENT_ID trên máy chủ.");
        }
        if (idToken == null || idToken.isBlank()) {
            return fail("Thiếu Google ID token.");
        }

        String[] parts = idToken.trim().split("\\.");
        if (parts.length != 3) {
            return fail("Định dạng Google ID token không hợp lệ.");
        }

        try {
            Map<String, Object> header = objectMapper.readValue(
                    Base64.getUrlDecoder().decode(parts[0]), new TypeReference<>() {});
            String alg = String.valueOf(header.getOrDefault("alg", ""));
            String kid = String.valueOf(header.getOrDefault("kid", ""));
            if (!"RS256".equals(alg) || kid.isBlank()) {
                return fail("Header Google ID token không hợp lệ.");
            }

            Map<String, Object> jwk = findJwk(kid, false);
            if (jwk == null) {
                jwk = findJwk(kid, true);
            }
            if (jwk == null) {
                return fail("Không tìm thấy khóa công khai phù hợp cho Google token.");
            }

            PublicKey publicKey = buildRsaPublicKey(jwk);
            byte[] sigBytes = Base64.getUrlDecoder().decode(parts[2]);
            Signature verifier = Signature.getInstance("SHA256withRSA");
            verifier.initVerify(publicKey);
            verifier.update((parts[0] + "." + parts[1]).getBytes(StandardCharsets.UTF_8));
            if (!verifier.verify(sigBytes)) {
                return fail("Chữ ký Google ID token không hợp lệ.");
            }

            Map<String, Object> claims = objectMapper.readValue(
                    Base64.getUrlDecoder().decode(parts[1]), new TypeReference<>() {});

            String iss = String.valueOf(claims.getOrDefault("iss", ""));
            if (!VALID_ISSUERS.contains(iss)) {
                return fail("Issuer của Google token không hợp lệ.");
            }

            String aud = String.valueOf(claims.getOrDefault("aud", ""));
            if (!clientId.equals(aud)) {
                return fail("Audience (Client ID) của Google token không khớp.");
            }

            long now = System.currentTimeMillis() / 1000L;
            long exp = claims.get("exp") instanceof Number n ? n.longValue() : 0;
            if (exp <= 0 || exp < now - 30) {
                return fail("Google ID token đã hết hạn. Vui lòng thử lại.");
            }

            String sub = String.valueOf(claims.getOrDefault("sub", "")).trim();
            String email = String.valueOf(claims.getOrDefault("email", "")).trim();
            boolean emailVerified = Boolean.TRUE.equals(claims.get("email_verified"))
                    || "true".equalsIgnoreCase(String.valueOf(claims.get("email_verified")));

            if (sub.isEmpty() || email.isEmpty() || !email.contains("@") || !emailVerified) {
                return fail("Tài khoản Google chưa xác minh email hoặc thiếu thông tin định danh.");
            }

            Map<String, Object> result = new LinkedHashMap<>();
            result.put("success", true);
            result.put("claims", claims);
            return result;
        } catch (Exception e) {
            return fail("Xác thực Google ID token thất bại: " + e.getMessage());
        }
    }

    @SuppressWarnings("unchecked")
    private Map<String, Object> findJwk(String kid, boolean forceRefresh) {
        Map<String, Object> jwks = loadJwks(forceRefresh);
        if (jwks == null) return null;
        Object keysObj = jwks.get("keys");
        if (!(keysObj instanceof List<?> keys)) return null;
        for (Object item : keys) {
            if (item instanceof Map<?, ?> m && kid.equals(String.valueOf(m.get("kid")))) {
                return (Map<String, Object>) m;
            }
        }
        return null;
    }

    private Map<String, Object> loadJwks(boolean forceRefresh) {
        long now = System.currentTimeMillis() / 1000L;
        if (!forceRefresh && cachedJwks != null && (now - cachedAtEpochSec) < 3600) {
            return cachedJwks;
        }

        Path cacheFile = envConfig.resolveDataFile("data/google_jwks_cache.json");
        if (!forceRefresh && Files.isRegularFile(cacheFile)) {
            try {
                long mtime = Files.getLastModifiedTime(cacheFile).toMillis() / 1000L;
                if ((now - mtime) < 3600) {
                    Map<String, Object> parsed = objectMapper.readValue(Files.readAllBytes(cacheFile), new TypeReference<>() {});
                    if (parsed.containsKey("keys")) {
                        cachedJwks = parsed;
                        cachedAtEpochSec = now;
                        return parsed;
                    }
                }
            } catch (Exception ignored) {
            }
        }

        try {
            HttpRequest req = HttpRequest.newBuilder()
                    .uri(URI.create(JWKS_URL))
                    .timeout(Duration.ofSeconds(10))
                    .GET()
                    .build();
            HttpResponse<String> resp = httpClient.send(req, HttpResponse.BodyHandlers.ofString());
            if (resp.statusCode() == 200) {
                Map<String, Object> parsed = objectMapper.readValue(resp.body(), new TypeReference<>() {});
                if (parsed.containsKey("keys")) {
                    cachedJwks = parsed;
                    cachedAtEpochSec = now;
                    try {
                        Files.writeString(cacheFile, resp.body(), StandardCharsets.UTF_8);
                    } catch (Exception ignored) {
                    }
                    return parsed;
                }
            }
        } catch (Exception ignored) {
        }
        return cachedJwks;
    }

    private PublicKey buildRsaPublicKey(Map<String, Object> jwk) throws Exception {
        byte[] nBytes = Base64.getUrlDecoder().decode(String.valueOf(jwk.get("n")));
        byte[] eBytes = Base64.getUrlDecoder().decode(String.valueOf(jwk.get("e")));
        BigInteger modulus = new BigInteger(1, nBytes);
        BigInteger exponent = new BigInteger(1, eBytes);
        return KeyFactory.getInstance("RSA").generatePublic(new RSAPublicKeySpec(modulus, exponent));
    }

    private Map<String, Object> fail(String msg) {
        Map<String, Object> m = new LinkedHashMap<>();
        m.put("success", false);
        m.put("message", msg);
        return m;
    }
}
