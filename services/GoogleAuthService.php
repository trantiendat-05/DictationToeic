<?php
/**
 * Google Identity Services Authentication Service
 * Verifies Google OAuth2 ID tokens (RS256 JWT) strictly on the server side
 * using Google's official JWKS public certificates, validating signature,
 * issuer, audience, expiration, subject, and verified email.
 */

require_once __DIR__ . '/../config/database.php';

class GoogleAuthService {
    private const JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
    private const JWKS_CACHE_FILE = __DIR__ . '/../data/google_jwks_cache.json';
    private const VALID_ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    /**
     * Đọc OAuth Client ID từ biến môi trường (không hardcode, không đọc secret)
     */
    public static function getClientId(): string {
        return trim((string)Database::getEnv('GOOGLE_CLIENT_ID', ''));
    }

    public static function isConfigured(): bool {
        return self::getClientId() !== '';
    }

    /**
     * Xác minh Google ID token nhận từ Google Identity Services ở backend
     *
     * @return array{success:bool, message?:string, claims?:array}
     */
    public static function verifyIdToken(string $idToken): array {
        $clientId = self::getClientId();
        if ($clientId === '') {
            return ['success' => false, 'message' => 'Đăng nhập Google chưa được cấu hình GOOGLE_CLIENT_ID trên máy chủ.'];
        }

        $idToken = trim($idToken);
        if ($idToken === '') {
            return ['success' => false, 'message' => 'Thiếu Google ID token.'];
        }

        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            return ['success' => false, 'message' => 'Định dạng Google ID token không hợp lệ.'];
        }

        $headerJson = self::base64UrlDecode($parts[0]);
        $header = $headerJson ? json_decode($headerJson, true) : null;
        if (!is_array($header) || empty($header['kid']) || ($header['alg'] ?? '') !== 'RS256') {
            return ['success' => false, 'message' => 'Header Google ID token không hợp lệ.'];
        }

        $kid = (string)$header['kid'];
        $jwks = self::fetchGoogleJwks(false, $kid);
        if (empty($jwks['keys'])) {
            return ['success' => false, 'message' => 'Không thể tải khóa công khai xác thực từ Google.'];
        }

        return self::verifyIdTokenWithJwks($idToken, $clientId, $jwks);
    }

    /**
     * Xác minh RS256 ID token với tập JWKS đã cung cấp (dùng cho production & test)
     *
     * @return array{success:bool, message?:string, claims?:array}
     */
    public static function verifyIdTokenWithJwks(string $idToken, string $expectedClientId, array $jwks, ?int $now = null): array {
        $now = $now ?? time();
        $expectedClientId = trim($expectedClientId);
        if ($expectedClientId === '') {
            return ['success' => false, 'message' => 'Thiếu Client ID để đối chiếu token.'];
        }

        $parts = explode('.', trim($idToken));
        if (count($parts) !== 3) {
            return ['success' => false, 'message' => 'Định dạng Google ID token không hợp lệ.'];
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;

        $headerJson = self::base64UrlDecode($headerB64);
        $header = $headerJson ? json_decode($headerJson, true) : null;
        if (!is_array($header) || ($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) {
            return ['success' => false, 'message' => 'Thuật toán hoặc key ID của token không hợp lệ.'];
        }

        $kid = (string)$header['kid'];
        $jwk = self::findJwkByKid($jwks, $kid);
        if ($jwk === null) {
            return ['success' => false, 'message' => 'Không tìm thấy khóa công khai phù hợp cho Google token.'];
        }

        $pem = self::jwkToPem($jwk);
        if ($pem === null) {
            return ['success' => false, 'message' => 'Khóa công khai RSA từ Google không hợp lệ.'];
        }

        $sigBytes = self::base64UrlDecode($sigB64);
        if ($sigBytes === null) {
            return ['success' => false, 'message' => 'Chữ ký Google token bị hỏng.'];
        }

        $verified = openssl_verify($headerB64 . '.' . $payloadB64, $sigBytes, $pem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            return ['success' => false, 'message' => 'Xác minh chữ ký Google ID token thất bại.'];
        }

        $payloadJson = self::base64UrlDecode($payloadB64);
        $payload = $payloadJson ? json_decode($payloadJson, true) : null;
        if (!is_array($payload)) {
            return ['success' => false, 'message' => 'Payload Google token không hợp lệ.'];
        }

        // 1. Kiểm tra Issuer (iss)
        $iss = (string)($payload['iss'] ?? '');
        if (!in_array($iss, self::VALID_ISSUERS, true)) {
            return ['success' => false, 'message' => 'Token không được cấp bởi Google Accounts hợp lệ.'];
        }

        // 2. Kiểm tra Audience (aud) khớp chính xác Web OAuth Client ID
        $aud = (string)($payload['aud'] ?? '');
        if ($aud === '' || !hash_equals($expectedClientId, $aud)) {
            return ['success' => false, 'message' => 'Google Client ID (aud) của token không khớp với hệ thống.'];
        }

        // 3. Kiểm tra thời hạn token (exp, nbf, iat)
        $exp = isset($payload['exp']) ? (int)$payload['exp'] : 0;
        if ($exp <= $now) {
            return ['success' => false, 'message' => 'Phiên xác thực Google đã hết hạn. Vui lòng thử lại.'];
        }

        if (isset($payload['nbf']) && (int)$payload['nbf'] > ($now + 300)) {
            return ['success' => false, 'message' => 'Google token chưa đến thời điểm có hiệu lực.'];
        }

        $iat = isset($payload['iat']) ? (int)$payload['iat'] : 0;
        if ($iat <= 0 || $iat > ($now + 300)) {
            return ['success' => false, 'message' => 'Thời gian cấp token (iat) không hợp lệ.'];
        }

        // 4. Kiểm tra Subject (sub) và email đã được Google xác minh
        $sub = trim((string)($payload['sub'] ?? ''));
        $email = strtolower(trim((string)($payload['email'] ?? '')));
        $emailVerified = $payload['email_verified'] ?? false;
        $isVerifiedEmail = ($emailVerified === true || $emailVerified === 'true' || $emailVerified === 1);

        if ($sub === '' || strlen($sub) > 128) {
            return ['success' => false, 'message' => 'Token thiếu định danh tài khoản Google (sub).'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !$isVerifiedEmail) {
            return ['success' => false, 'message' => 'Email Google chưa được xác minh nên không thể đăng nhập.'];
        }

        return [
            'success' => true,
            'claims' => [
                'sub' => $sub,
                'email' => $email,
                'email_verified' => true,
                'name' => trim((string)($payload['name'] ?? '')),
                'picture' => trim((string)($payload['picture'] ?? '')),
            ],
        ];
    }

    /**
     * Tải JWKS chính thức từ Google (có cache local + tự động làm mới khi gặp kid mới)
     */
    private static function fetchGoogleJwks(bool $forceRefresh = false, ?string $requiredKid = null): array {
        if (!$forceRefresh && file_exists(self::JWKS_CACHE_FILE)) {
            $rawCache = @file_get_contents(self::JWKS_CACHE_FILE);
            $cached = $rawCache ? json_decode($rawCache, true) : null;
            if (is_array($cached) && !empty($cached['keys']) && ((int)($cached['expires_at'] ?? 0) > time())) {
                if ($requiredKid === null || self::findJwkByKid($cached, $requiredKid) !== null) {
                    return $cached;
                }
            }
        }

        $ch = curl_init(self::JWKS_URL);
        if ($ch === false) {
            return [];
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADER => true,
        ]);

        $response = curl_exec($ch);
        $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        if ($response === false || $statusCode !== 200) {
            // Fallback cache cũ nếu mạng tạm lỗi trong ngắn hạn
            if (file_exists(self::JWKS_CACHE_FILE)) {
                $stale = json_decode((string)@file_get_contents(self::JWKS_CACHE_FILE), true);
                if (is_array($stale) && !empty($stale['keys'])) {
                    return $stale;
                }
            }
            return [];
        }

        $headersText = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);
        $decoded = json_decode($body, true);
        if (!is_array($decoded) || empty($decoded['keys'])) {
            return [];
        }

        $maxAge = 3600;
        if (preg_match('/cache-control:[^\r\n]*max-age=(\d+)/i', $headersText, $m)) {
            $maxAge = max(60, min(86400, (int)$m[1]));
        }

        $cachePayload = [
            'keys' => $decoded['keys'],
            'expires_at' => time() + $maxAge,
        ];

        $cacheDir = dirname(self::JWKS_CACHE_FILE);
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        @file_put_contents(self::JWKS_CACHE_FILE, json_encode($cachePayload));

        return $cachePayload;
    }

    private static function findJwkByKid(array $jwks, string $kid): ?array {
        foreach (($jwks['keys'] ?? []) as $k) {
            if (is_array($k) && ($k['kid'] ?? '') === $kid && ($k['kty'] ?? '') === 'RSA') {
                return $k;
            }
        }
        return null;
    }

    /**
     * Chuyển đổi JWK RSA (n, e) sang X.509 SubjectPublicKeyInfo PEM cho openssl_verify
     */
    public static function jwkToPem(array $jwk): ?string {
        if (($jwk['kty'] ?? '') !== 'RSA' || empty($jwk['n']) || empty($jwk['e'])) {
            return null;
        }

        $modulus = self::base64UrlDecode((string)$jwk['n']);
        $exponent = self::base64UrlDecode((string)$jwk['e']);
        if ($modulus === null || $exponent === null || $modulus === '' || $exponent === '') {
            return null;
        }

        $modulusInt = self::asn1Integer($modulus);
        $exponentInt = self::asn1Integer($exponent);
        $rsaPublicKey = self::asn1Sequence($modulusInt . $exponentInt);

        // OID 1.2.840.113549.1.1.1 (rsaEncryption) + NULL
        $rsaOid = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $bitString = "\x03" . self::asn1Length(strlen($rsaPublicKey) + 1) . "\x00" . $rsaPublicKey;
        $spki = self::asn1Sequence($rsaOid . $bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
             . chunk_split(base64_encode($spki), 64, "\n")
             . "-----END PUBLIC KEY-----\n";
    }

    private static function asn1Length(int $length): string {
        if ($length <= 0x7f) {
            return chr($length);
        }
        $temp = ltrim(pack('N', $length), "\x00");
        return chr(0x80 | strlen($temp)) . $temp;
    }

    private static function asn1Integer(string $unsignedBytes): string {
        $trimmed = ltrim($unsignedBytes, "\x00");
        if ($trimmed === '') {
            $trimmed = "\x00";
        }
        if (ord($trimmed[0]) > 0x7f) {
            $trimmed = "\x00" . $trimmed;
        }
        return "\x02" . self::asn1Length(strlen($trimmed)) . $trimmed;
    }

    private static function asn1Sequence(string $content): string {
        return "\x30" . self::asn1Length(strlen($content)) . $content;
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
