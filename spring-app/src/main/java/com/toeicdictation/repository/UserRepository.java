package com.toeicdictation.repository;

import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.security.crypto.bcrypt.BCryptPasswordEncoder;
import org.springframework.stereotype.Repository;
import org.springframework.transaction.annotation.Transactional;

import java.security.SecureRandom;
import java.sql.PreparedStatement;
import java.sql.Statement;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.HexFormat;
import java.util.List;
import java.util.Locale;
import java.util.Map;

@Repository
public class UserRepository {
    private static final DateTimeFormatter MYSQL_DT = DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss");
    private static final SecureRandom RANDOM = new SecureRandom();
    private final JdbcTemplate jdbc;
    private final BCryptPasswordEncoder passwordEncoder = new BCryptPasswordEncoder();

    public UserRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    public int create(String username, String rawPassword, String role, String name, String email,
                      String googleId, String authProvider, String avatarUrl,
                      String termsAcceptedAt, String termsVersion, String privacyVersion) {
        String cleanUsername = username == null ? "" : username.trim().toLowerCase(Locale.ROOT);
        String finalName = (name == null || name.isBlank()) ? cleanUsername : name.trim();
        String finalEmail = (email == null || email.isBlank())
                ? (cleanUsername + "@dictaflow.app")
                : email.trim().toLowerCase(Locale.ROOT);
        String finalRole = (role == null || role.isBlank()) ? "user" : role.trim();
        String finalProvider = (authProvider == null || authProvider.isBlank()) ? "local" : authProvider.trim();
        String hashed = passwordEncoder.encode(rawPassword == null ? "" : rawPassword);

        KeyHolder keyHolder = new GeneratedKeyHolder();
        jdbc.update(con -> {
            PreparedStatement ps = con.prepareStatement(
                    "INSERT INTO users (username, name, email, password, role, google_id, auth_provider, avatar_url, terms_accepted_at, terms_version, privacy_version) " +
                    "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    Statement.RETURN_GENERATED_KEYS
            );
            ps.setString(1, cleanUsername);
            ps.setString(2, finalName);
            ps.setString(3, finalEmail);
            ps.setString(4, hashed);
            ps.setString(5, finalRole);
            ps.setString(6, blankToNull(googleId));
            ps.setString(7, finalProvider);
            ps.setString(8, blankToNull(avatarUrl));
            ps.setString(9, blankToNull(termsAcceptedAt));
            ps.setString(10, blankToNull(termsVersion));
            ps.setString(11, blankToNull(privacyVersion));
            return ps;
        }, keyHolder);

        Number key = keyHolder.getKey();
        return key != null ? key.intValue() : 0;
    }

    public Map<String, Object> findByUsername(String username) {
        if (username == null || username.isBlank()) return null;
        List<Map<String, Object>> rows = jdbc.queryForList(
                "SELECT id, username, name, email, password, role, google_id, auth_provider, avatar_url, terms_accepted_at, terms_version, privacy_version, created_at, updated_at " +
                "FROM users WHERE LOWER(username) = ? LIMIT 1",
                username.trim().toLowerCase(Locale.ROOT)
        );
        return rows.isEmpty() ? null : rows.get(0);
    }

    public Map<String, Object> findById(int id) {
        List<Map<String, Object>> rows = jdbc.queryForList(
                "SELECT id, username, name, email, password, role, google_id, auth_provider, avatar_url, terms_accepted_at, terms_version, privacy_version, created_at, updated_at " +
                "FROM users WHERE id = ? LIMIT 1",
                id
        );
        return rows.isEmpty() ? null : rows.get(0);
    }

    public Map<String, Object> findByEmail(String email) {
        if (email == null || email.isBlank()) return null;
        List<Map<String, Object>> rows = jdbc.queryForList(
                "SELECT id, username, name, email, password, role, google_id, auth_provider, avatar_url, terms_accepted_at, terms_version, privacy_version, created_at, updated_at " +
                "FROM users WHERE LOWER(email) = ? LIMIT 1",
                email.trim().toLowerCase(Locale.ROOT)
        );
        return rows.isEmpty() ? null : rows.get(0);
    }

    public Map<String, Object> findByGoogleId(String googleId) {
        if (googleId == null || googleId.isBlank()) return null;
        List<Map<String, Object>> rows = jdbc.queryForList(
                "SELECT id, username, name, email, password, role, google_id, auth_provider, avatar_url, terms_accepted_at, terms_version, privacy_version, created_at, updated_at " +
                "FROM users WHERE google_id = ? LIMIT 1",
                googleId.trim()
        );
        return rows.isEmpty() ? null : rows.get(0);
    }

    public boolean needsPolicyConsentForGoogle(Map<String, Object> claims) {
        String googleId = str(claims.get("sub"));
        String email = str(claims.get("email")).toLowerCase(Locale.ROOT);

        if (!googleId.isEmpty()) {
            Map<String, Object> byGoogle = findByGoogleId(googleId);
            if (byGoogle != null) {
                return byGoogle.get("terms_accepted_at") == null;
            }
        }
        if (!email.isEmpty() && email.contains("@")) {
            Map<String, Object> byEmail = findByEmail(email);
            if (byEmail != null) {
                return byEmail.get("terms_accepted_at") == null;
            }
        }
        return true;
    }

    @Transactional
    public Map<String, Object> findOrLinkGoogleAccount(Map<String, Object> claims, String termsVersion, String privacyVersion) {
        String googleId = str(claims.get("sub"));
        String email = str(claims.get("email")).toLowerCase(Locale.ROOT);
        String displayName = str(claims.get("name"));
        String avatarUrl = str(claims.get("picture"));
        boolean verified = Boolean.TRUE.equals(claims.get("email_verified"))
                || "true".equalsIgnoreCase(String.valueOf(claims.get("email_verified")));

        if (googleId.isEmpty() || !email.contains("@") || !verified) {
            return null;
        }

        boolean hasConsentNow = termsVersion != null && !termsVersion.isBlank()
                && privacyVersion != null && !privacyVersion.isBlank();
        String nowStr = LocalDateTime.now().format(MYSQL_DT);

        // 1. Lookup by google_id
        List<Map<String, Object>> byGoogleRows = jdbc.queryForList(
                "SELECT * FROM users WHERE google_id = ? LIMIT 1 FOR UPDATE", googleId);
        if (!byGoogleRows.isEmpty()) {
            Map<String, Object> existing = byGoogleRows.get(0);
            int existingId = ((Number) existing.get("id")).intValue();
            String existingName = str(existing.get("name"));
            String nextName = (existingName.isEmpty() && !displayName.isEmpty()) ? displayName : existingName;
            String existingAvatar = str(existing.get("avatar_url"));
            String nextAvatar = (!avatarUrl.isEmpty() && existingAvatar.isEmpty()) ? avatarUrl : blankToNull(existingAvatar);
            Object existingAccepted = existing.get("terms_accepted_at");
            String nextAcceptedAt = existingAccepted != null ? existingAccepted.toString() : null;
            String nextTermsVer = blankToNull(str(existing.get("terms_version")));
            String nextPrivacyVer = blankToNull(str(existing.get("privacy_version")));

            if (hasConsentNow && nextAcceptedAt == null) {
                nextAcceptedAt = nowStr;
                nextTermsVer = termsVersion;
                nextPrivacyVer = privacyVersion;
            }

            jdbc.update(
                    "UPDATE users SET name = ?, avatar_url = ?, terms_accepted_at = ?, terms_version = ?, privacy_version = ? WHERE id = ?",
                    nextName, nextAvatar, nextAcceptedAt, nextTermsVer, nextPrivacyVer, existingId
            );
            return findById(existingId);
        }

        // 2. Link existing account with matching verified email
        List<Map<String, Object>> byEmailRows = jdbc.queryForList(
                "SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1 FOR UPDATE", email);
        if (!byEmailRows.isEmpty()) {
            Map<String, Object> match = byEmailRows.get(0);
            String existingGoogleId = str(match.get("google_id"));
            if (!existingGoogleId.isEmpty() && !existingGoogleId.equals(googleId)) {
                return null;
            }
            int matchId = ((Number) match.get("id")).intValue();
            String currentProvider = str(match.get("auth_provider"));
            String nextProvider = "google".equals(currentProvider) ? "google" : "local+google";
            String existingName = str(match.get("name"));
            String nextName = !existingName.isEmpty() ? existingName : (!displayName.isEmpty() ? displayName : str(match.get("username")));
            String existingAvatar = str(match.get("avatar_url"));
            String nextAvatar = !existingAvatar.isEmpty() ? existingAvatar : blankToNull(avatarUrl);
            Object existingAccepted = match.get("terms_accepted_at");
            String nextAcceptedAt = existingAccepted != null ? existingAccepted.toString() : null;
            String nextTermsVer = blankToNull(str(match.get("terms_version")));
            String nextPrivacyVer = blankToNull(str(match.get("privacy_version")));

            if (hasConsentNow && nextAcceptedAt == null) {
                nextAcceptedAt = nowStr;
                nextTermsVer = termsVersion;
                nextPrivacyVer = privacyVersion;
            }

            jdbc.update(
                    "UPDATE users SET google_id = ?, auth_provider = ?, name = ?, avatar_url = ?, terms_accepted_at = ?, terms_version = ?, privacy_version = ? WHERE id = ?",
                    googleId, nextProvider, nextName, nextAvatar, nextAcceptedAt, nextTermsVer, nextPrivacyVer, matchId
            );
            return findById(matchId);
        }

        // 3. Create new user with role = 'user'
        String username = generateUniqueUsername(email, displayName);
        byte[] rnd = new byte[32];
        RANDOM.nextBytes(rnd);
        String randomPassword = HexFormat.of().formatHex(rnd);
        String finalName = !displayName.isEmpty()
                ? (displayName.length() > 100 ? displayName.substring(0, 100) : displayName)
                : username;

        int newId = create(
                username,
                randomPassword,
                "user",
                finalName,
                email,
                googleId,
                "google",
                blankToNull(avatarUrl),
                hasConsentNow ? nowStr : null,
                hasConsentNow ? termsVersion : null,
                hasConsentNow ? privacyVersion : null
        );
        return findById(newId);
    }

    private String generateUniqueUsername(String email, String displayName) {
        int at = email.indexOf('@');
        String localPart = at > 0 ? email.substring(0, at) : (!displayName.isEmpty() ? displayName : "user");
        String base = localPart.replaceAll("[^a-zA-Z0-9_.-]", "_").toLowerCase(Locale.ROOT);
        base = base.replaceAll("^[._-]+|[._-]+$", "");
        if (base.length() < 3) {
            base = "user_" + base;
        }
        if (base.length() > 22) {
            base = base.substring(0, 22);
        }
        String candidate = base;
        for (int i = 0; i < 20; i++) {
            Integer exists = jdbc.queryForObject(
                    "SELECT COUNT(*) FROM users WHERE LOWER(username) = ?", Integer.class, candidate);
            if (exists == null || exists == 0) {
                return candidate;
            }
            String prefix = base.length() > 18 ? base.substring(0, 18) : base;
            candidate = prefix + "_" + (100 + RANDOM.nextInt(9900));
        }
        byte[] b = new byte[4];
        RANDOM.nextBytes(b);
        return "user_" + HexFormat.of().formatHex(b);
    }

    public boolean verifyPassword(String rawPassword, String storedHash) {
        if (rawPassword == null || storedHash == null || storedHash.isBlank()) {
            return false;
        }
        try {
            return passwordEncoder.matches(rawPassword, storedHash);
        } catch (IllegalArgumentException e) {
            return false;
        }
    }

    public boolean updatePassword(int id, String newPassword) {
        String hashed = passwordEncoder.encode(newPassword);
        return jdbc.update("UPDATE users SET password = ? WHERE id = ?", hashed, id) > 0;
    }

    private String str(Object o) {
        return o == null ? "" : o.toString().trim();
    }

    private String blankToNull(String s) {
        return (s == null || s.isBlank()) ? null : s.trim();
    }
}
