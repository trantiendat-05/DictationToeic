<?php
/**
 * Auth Controller
 * Handles User Login, Registration, Logout, and Profile
 * Strictly 2 authentication credentials: username and password (JWT protected)
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/PracticeRecord.php';
require_once __DIR__ . '/../models/SupportMessage.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../services/GoogleAuthService.php';

class AuthController {
    public function showLogin(): void {
        $redirect = trim($_GET['redirect'] ?? '');

        if (AuthService::check()) {
            $target = !empty($redirect) ? $redirect : '/luyen-nghe';
            header('Location: ' . $target);
            exit;
        }

        $error = $_SESSION['auth_error'] ?? null;
        $success = $_SESSION['auth_success'] ?? null;
        $notice = $_SESSION['auth_notice'] ?? null;
        unset($_SESSION['auth_error'], $_SESSION['auth_success'], $_SESSION['auth_notice']);

        $pageTitle = 'Đăng Nhập';
        require __DIR__ . '/../views/auth/login.php';
    }

    public function processLogin(): void {
        AuthService::init();

        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);
        $redirect = trim($_POST['redirect'] ?? '');

        if (!AuthService::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $_SESSION['auth_error'] = 'Phiên bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.';
            $target = 'index.php?route=login';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        if (empty($username) || empty($password)) {
            $_SESSION['auth_error'] = 'Vui lòng nhập đầy đủ tên tài khoản và mật khẩu.';
            $target = 'index.php?route=login';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        $user = User::findByUsername($username);
        // Fallback for users registered prior with email
        if (!$user && filter_var($username, FILTER_VALIDATE_EMAIL)) {
            $user = User::findByEmail($username);
        }

        if (!$user || !User::verifyPassword($password, $user['password'])) {
            $_SESSION['auth_error'] = 'Tên tài khoản hoặc mật khẩu không chính xác.';
            $target = 'index.php?route=login';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        // Tạo JWT và cấp cho người dùng
        AuthService::login($user, $remember);

        // Chuyển hướng về bài làm trước đó nếu có, mặc định là trang Luyện nghe
        if (!empty($redirect) && (strpos($redirect, 'index.php') === 0 || strpos($redirect, '/') === 0)) {
            header('Location: ' . $redirect);
        } else {
            header('Location: /luyen-nghe');
        }
        exit;
    }

    public function showRegister(): void {
        $redirect = trim($_GET['redirect'] ?? '');

        if (AuthService::check()) {
            $target = !empty($redirect) ? $redirect : '/luyen-nghe';
            header('Location: ' . $target);
            exit;
        }

        $error = $_SESSION['auth_error'] ?? null;
        $notice = $_SESSION['auth_notice'] ?? null;
        unset($_SESSION['auth_error'], $_SESSION['auth_notice']);

        $pageTitle = 'Đăng Ký Tài Khoản';
        require __DIR__ . '/../views/auth/register.php';
    }

    public function processRegister(): void {
        AuthService::init();

        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $passwordConfirm = trim($_POST['password_confirm'] ?? '');
        $redirect = trim($_POST['redirect'] ?? '');

        if (!AuthService::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $_SESSION['auth_error'] = 'Phiên bảo mật CSRF không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.';
            $target = 'index.php?route=register';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        if (empty($username) || empty($password) || empty($passwordConfirm)) {
            $_SESSION['auth_error'] = 'Vui lòng điền đầy đủ tên tài khoản và mật khẩu.';
            $target = 'index.php?route=register';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        // Kiểm tra xác nhận mật khẩu
        if ($password !== $passwordConfirm) {
            $_SESSION['auth_error'] = 'Mật khẩu xác nhận không khớp.';
            $target = 'index.php?route=register';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        // Validate username (chỉ chứa chữ cái, số, gạch dưới, gạch ngang, 3-30 ký tự)
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
            $_SESSION['auth_error'] = 'Tên tài khoản phải từ 3 đến 30 ký tự, chỉ gồm chữ cái, số hoặc dấu gạch nối/dưới.';
            $target = 'index.php?route=register';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['auth_error'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
            $target = 'index.php?route=register';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        // Kiểm tra xác nhận đồng ý Điều khoản sử dụng & Chính sách quyền riêng tư tại backend
        if (empty($_POST['agree_terms'])) {
            $_SESSION['auth_error'] = 'Bạn phải đọc và đồng ý với Điều khoản sử dụng và Chính sách quyền riêng tư trước khi đăng ký.';
            $target = 'index.php?route=register';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        // Kiểm tra trùng username
        if (User::findByUsername($username)) {
            $_SESSION['auth_error'] = 'Tên tài khoản này đã được sử dụng. Vui lòng chọn tên khác hoặc đăng nhập.';
            $target = 'index.php?route=register';
            if (!empty($redirect)) $target .= '&redirect=' . urlencode($redirect);
            header('Location: ' . $target);
            exit;
        }

        $policyCfg = require __DIR__ . '/../config/policies.php';
        $policyVer = (string)($policyCfg['policy_version'] ?? '2026-11-29');

        // Tạo tài khoản, băm mật khẩu BCRYPT và lưu thời điểm + phiên bản chính sách đã đồng ý
        $userId = User::create([
            'username' => $username,
            'password' => $password,
            'role' => 'user',
            'terms_accepted_at' => date('Y-m-d H:i:s'),
            'terms_version' => $policyVer,
            'privacy_version' => $policyVer,
        ]);

        $newUser = User::findById($userId);

        // Tự động đăng nhập và phát hành JWT
        AuthService::login($newUser, true);

        // Chuyển hướng thẳng vào bài học nếu người dùng đang chuyển hướng từ bài làm, mặc định vào Luyện nghe
        if (!empty($redirect) && (strpos($redirect, 'index.php') === 0 || strpos($redirect, '/') === 0)) {
            header('Location: ' . $redirect);
        } else {
            header('Location: /luyen-nghe');
        }
        exit;
    }

    public function logout(): void {
        AuthService::logout();
        header('Location: /');
        exit;
    }

    public function changePassword(): void {
        header('Content-Type: application/json; charset=utf-8');

        $authUser = AuthService::requireApiAuth();
        if (!$authUser) {
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        if (!AuthService::requireCsrfJson(is_array($input) ? $input : null)) {
            exit;
        }

        $currentPassword = trim($input['current_password'] ?? '');
        $newPassword = trim($input['new_password'] ?? '');
        $confirmPassword = trim($input['confirm_password'] ?? '');

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            echo json_encode(['success' => false, 'message' => 'Vui lòng điền đầy đủ các trường thông tin.']);
            exit;
        }

        if (strlen($newPassword) < 6) {
            echo json_encode(['success' => false, 'message' => 'Mật khẩu mới phải có ít nhất 6 ký tự.']);
            exit;
        }

        if ($newPassword !== $confirmPassword) {
            echo json_encode(['success' => false, 'message' => 'Xác nhận mật khẩu mới không khớp.']);
            exit;
        }

        $currentUser = AuthService::user();
        $user = User::findById((int)$currentUser['id']);
        
        if (!$user || !User::verifyPassword($currentPassword, $user['password'])) {
            echo json_encode(['success' => false, 'message' => 'Mật khẩu hiện tại không chính xác.']);
            exit;
        }

        User::updatePassword((int)$user['id'], $newPassword);
        echo json_encode(['success' => true, 'message' => 'Đổi mật khẩu thành công!']);
        exit;
    }

    public function profile(): void {
        AuthService::requireAuth('index.php?route=profile');
        $user = AuthService::user();

        $userId = (string)$user['id'];
        $stats = PracticeRecord::getStats($userId);
        $recentRecords = PracticeRecord::getRecent($userId, 10);

        $pageTitle = 'Hồ Sơ Của Tôi';
        require __DIR__ . '/../views/auth/profile.php';
    }

    /**
     * API Đăng nhập bằng Google Identity Services (POST /api/auth/google)
     * Chỉ tin tưởng credential ID token đã được xác minh chữ ký RS256, iss, aud, exp ở backend.
     */
    public function googleLogin(): void {
        header('Content-Type: application/json; charset=utf-8');
        AuthService::init();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ.']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dữ liệu gửi lên không hợp lệ.']);
            return;
        }

        if (!AuthService::requireCsrfJson($input)) {
            return;
        }

        if (!GoogleAuthService::isConfigured()) {
            http_response_code(503);
            echo json_encode(['success' => false, 'message' => 'Chức năng đăng nhập Google chưa được cấu hình GOOGLE_CLIENT_ID.']);
            return;
        }

        // Chỉ đọc credential ID token, tuyệt đối không nhận email/username/google_id tự gửi từ client
        $credential = trim((string)($input['credential'] ?? ''));
        if ($credential === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Thiếu Google ID token (credential).']);
            return;
        }

        $verification = GoogleAuthService::verifyIdToken($credential);
        if (!$verification['success'] || empty($verification['claims'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => $verification['message'] ?? 'Xác thực Google thất bại.'
            ]);
            return;
        }

        $claims = $verification['claims'];
        $termsAccepted = !empty($input['terms_accepted']);
        $redirect = trim((string)($input['redirect'] ?? ''));
        $isSafeLocalRedirect = $redirect !== '' && (
            (str_starts_with($redirect, '/') && !str_starts_with($redirect, '//') && !str_contains($redirect, '\\')) ||
            str_starts_with($redirect, 'index.php')
        );
        $finalRedirect = $isSafeLocalRedirect ? $redirect : '/luyen-nghe';

        // Không tự động coi việc bấm Đăng nhập Google là đồng ý điều khoản nếu người dùng chưa xác nhận
        if (!$termsAccepted && User::needsPolicyConsentForGoogle($claims)) {
            $_SESSION['pending_google_auth'] = [
                'claims' => $claims,
                'redirect' => $finalRedirect,
                'expires_at' => time() + 300,
            ];
            echo json_encode([
                'success' => false,
                'requires_terms_consent' => true,
                'email' => $claims['email'],
                'name' => $claims['name'] ?? '',
                'message' => 'Vui lòng xác nhận đồng ý Điều khoản sử dụng và Chính sách quyền riêng tư để hoàn tất.'
            ]);
            return;
        }

        $policyCfg = require __DIR__ . '/../config/policies.php';
        $policyVer = (string)($policyCfg['policy_version'] ?? '2026-11-29');
        $consentPayload = $termsAccepted
            ? ['terms_version' => $policyVer, 'privacy_version' => $policyVer]
            : null;

        $user = User::findOrLinkGoogleAccount($claims, $consentPayload);
        if (!$user || empty($user['id'])) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Không thể liên kết hoặc tạo tài khoản Google lúc này.'
            ]);
            return;
        }

        // Tạo session + JWT cookie theo cơ chế bảo mật hiện tại của website
        AuthService::login($user, true);

        echo json_encode([
            'success' => true,
            'redirect' => $finalRedirect,
            'user' => [
                'id' => (int)$user['id'],
                'username' => $user['username'],
                'name' => $user['name'] ?? $user['username'],
                'role' => $user['role'] ?? 'user',
            ],
        ]);
    }

    /**
     * Xác nhận đồng ý Điều khoản sử dụng & Chính sách quyền riêng tư sau khi đã xác minh Google token
     * POST /api/auth/google-confirm-consent
     */
    public function googleConfirmConsent(): void {
        header('Content-Type: application/json; charset=utf-8');
        AuthService::init();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ.']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
            return;
        }

        if (!AuthService::requireCsrfJson($input)) {
            return;
        }

        if (empty($input['terms_accepted'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Bạn cần đánh dấu đồng ý với Điều khoản sử dụng và Chính sách quyền riêng tư.'
            ]);
            return;
        }

        $pending = $_SESSION['pending_google_auth'] ?? null;
        if (!is_array($pending) || empty($pending['claims']) || ((int)($pending['expires_at'] ?? 0) < time())) {
            unset($_SESSION['pending_google_auth']);
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Phiên xác thực Google đã hết hạn. Vui lòng bấm Đăng nhập bằng Google lại.'
            ]);
            return;
        }

        $claims = $pending['claims'];
        $finalRedirect = $pending['redirect'] ?? '/luyen-nghe';
        unset($_SESSION['pending_google_auth']);

        $policyCfg = require __DIR__ . '/../config/policies.php';
        $policyVer = (string)($policyCfg['policy_version'] ?? '2026-11-29');

        $user = User::findOrLinkGoogleAccount($claims, [
            'terms_version' => $policyVer,
            'privacy_version' => $policyVer,
        ]);

        if (!$user || empty($user['id'])) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Không thể hoàn tất tạo hoặc liên kết tài khoản Google.'
            ]);
            return;
        }

        AuthService::login($user, true);

        echo json_encode([
            'success' => true,
            'redirect' => $finalRedirect,
            'user' => [
                'id' => (int)$user['id'],
                'username' => $user['username'],
                'name' => $user['name'] ?? $user['username'],
                'role' => $user['role'] ?? 'user',
            ],
        ]);
    }
}
