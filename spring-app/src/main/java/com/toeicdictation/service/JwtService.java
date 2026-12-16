package com.toeicdictation.service;

import com.fasterxml.jackson.core.type.TypeReference;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.toeicdictation.config.AppEnvConfig;
import org.springframework.stereotype.Service;

import javax.crypto.Mac;
import javax.crypto.spec.SecretKeySpec;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.util.Base64;
import java.util.LinkedHashMap;
import java.util.Map;

@Service
public class JwtService {
    private static final String DEFAULT_SECRET = "dictaflow_jwt_toeic_2026_super_secure_key_#892!";

    private final AppEnvConfig envConfig;
    private final ObjectMapper objectMapper;

    public JwtService(AppEnvConfig envConfig, ObjectMapper objectMapper) {
        this.envConfig = envConfig;
        this.objectMapper = objectMapper;
    }

    private String getSecret() {
        String env = envConfig.getEnv("JWT_SECRET");
        return (env != null && !env.isBlank()) ? env : DEFAULT_SECRET;
    }

    public String encode(Map<String, Object> payload, long ttlSeconds) {
        try {
            Map<String, Object> header = new LinkedHashMap<>();
            header.put("typ", "JWT");
            header.put("alg", "HS256");

            long now = System.currentTimeMillis() / 1000L;
            Map<String, Object> fullPayload = new LinkedHashMap<>(payload);
            fullPayload.put("iat", now);
            fullPayload.put("exp", now + ttlSeconds);

            String encodedHeader = base64UrlEncode(objectMapper.writeValueAsBytes(header));
            String encodedPayload = base64UrlEncode(objectMapper.writeValueAsBytes(fullPayload));
            String signingInput = encodedHeader + "." + encodedPayload;
            byte[] signature = hmacSha256(signingInput, getSecret());

            return signingInput + "." + base64UrlEncode(signature);
        } catch (Exception e) {
            throw new IllegalStateException("Unable to sign JWT", e);
        }
    }

    public Map<String, Object> decode(String token) {
        if (token == null || token.isBlank()) return null;
        String[] parts = token.trim().split("\\.");
        if (parts.length != 3) return null;

        try {
            byte[] headerBytes = Base64.getUrlDecoder().decode(parts[0]);
            Map<String, Object> header = objectMapper.readValue(headerBytes, new TypeReference<>() {});
            if (!"HS256".equals(header.get("alg"))) {
                return null;
            }

            byte[] expectedSig = hmacSha256(parts[0] + "." + parts[1], getSecret());
            String expectedSigB64 = base64UrlEncode(expectedSig);
            if (!MessageDigest.isEqual(expectedSigB64.getBytes(StandardCharsets.UTF_8),
                    parts[2].getBytes(StandardCharsets.UTF_8))) {
                return null;
            }

            byte[] payloadBytes = Base64.getUrlDecoder().decode(parts[1]);
            Map<String, Object> payload = objectMapper.readValue(payloadBytes, new TypeReference<>() {});
            Object expObj = payload.get("exp");
            if (!(expObj instanceof Number expNum)) {
                return null;
            }
            long now = System.currentTimeMillis() / 1000L;
            if (expNum.longValue() < now) {
                return null;
            }
            return payload;
        } catch (Exception e) {
            return null;
        }
    }

    private byte[] hmacSha256(String data, String secret) throws Exception {
        Mac mac = Mac.getInstance("HmacSHA256");
        mac.init(new SecretKeySpec(secret.getBytes(StandardCharsets.UTF_8), "HmacSHA256"));
        return mac.doFinal(data.getBytes(StandardCharsets.UTF_8));
    }

    private String base64UrlEncode(byte[] bytes) {
        return Base64.getUrlEncoder().withoutPadding().encodeToString(bytes);
    }
}
