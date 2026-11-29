<?php
/**
 * JWT (JSON Web Token) Service
 * DictaFlow - Secure Authentication Token Generator & Validator
 * Pure-PHP implementation of HMAC-SHA256 (HS256) per RFC 7519 standard
 */

class JwtService {
    private const DEFAULT_SECRET = 'dictaflow_jwt_toeic_2026_super_secure_key_#892!';

    private static function getSecret(): string {
        if (class_exists('Database')) {
            $env = Database::getEnv('JWT_SECRET');
            if (!empty($env)) {
                return $env;
            }
        }
        $env = getenv('JWT_SECRET');
        return !empty($env) ? $env : self::DEFAULT_SECRET;
    }

    /**
     * Encode payload into a signed JWT token
     */
    public static function encode(array $payload, int $ttl = 86400 * 30): string {
        $header = ['typ' => 'JWT', 'alg' => 'HS256'];
        $now = time();
        $payload['iat'] = $now;
        $payload['exp'] = $now + $ttl;

        $encodedHeader = self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $encodedPayload = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $signature = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, self::getSecret(), true);
        $encodedSignature = self::base64UrlEncode($signature);

        return $encodedHeader . '.' . $encodedPayload . '.' . $encodedSignature;
    }

    /**
     * Decode and verify a signed JWT token
     * Returns payload array if valid and not expired, null otherwise
     */
    public static function decode(string $token): ?array {
        $token = trim($token);
        if (empty($token)) {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;

        $headerJson = self::base64UrlDecode($headerB64);
        if (!$headerJson) {
            return null;
        }

        $header = json_decode($headerJson, true);
        if (!$header || ($header['alg'] ?? '') !== 'HS256') {
            return null;
        }

        // Verify HMAC-SHA256 signature
        $validSignature = hash_hmac('sha256', $headerB64 . '.' . $payloadB64, self::getSecret(), true);
        $expectedSigB64 = self::base64UrlEncode($validSignature);

        if (!hash_equals($expectedSigB64, $sigB64)) {
            return null;
        }

        $payloadJson = self::base64UrlDecode($payloadB64);
        if (!$payloadJson) {
            return null;
        }

        $payload = json_decode($payloadJson, true);
        if (!$payload) {
            return null;
        }

        // Verify expiration
        if (!isset($payload['exp']) || $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): ?string {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded !== false ? $decoded : null;
    }
}
