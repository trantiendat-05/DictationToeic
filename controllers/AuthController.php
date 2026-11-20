<?php
/**
 * Auth Controller
 * Handles User Login, Registration, Logout, and Profile
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/PracticeRecord.php';
require_once __DIR__ . '/../services/AuthService.php';

class AuthController {
    public function showLogin(): void {
        if (AuthService::check()) {
            header('Location: index.php');
            exit;
        }

        $error = $_SESSION['auth_error'] ?? null;
        $success = $_SESSION['auth_success'] ?? null;
        unset($_SESSION['auth_error'], $_SESSION['auth_success']);

        $pageTitle = 'Đăng Nhập';
        require __DIR__ . '/../views/auth/login.php';
    }

    public function processLogin(): void {
        AuthService::init();

        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);

        if (empty($email) || empty($password)) {
            $_SESSION['auth_error'] = 'Vui lòng nhập đầy đủ email và mật khẩu.';
            header('Location: index.php?route=login');
            exit;
        }

        $user = User::findByEmail($email);
        if (!$user || !User::verifyPassword($password, $user['password'])) {
            $_SESSION['auth_error'] = 'Email hoặc mật khẩu không chính xác.';
            header('Location: index.php?route=login');
            exit;
        }

        AuthService::login($user, $remember);
        header('Location: index.php');
        exit;
    }

    public function showRegister(): void {
        if (AuthService::check()) {
            header('Location: index.php');
            exit;
        }

        $error = $_SESSION['auth_error'] ?? null;
        unset($_SESSION['auth_error']);

        $pageTitle = 'Đăng Ký Tài Khoản';
        require __DIR__ . '/../views/auth/register.php';
    }

    public function processRegister(): void {
        AuthService::init();

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $passwordConfirm = trim($_POST['password_confirm'] ?? '');

        if (empty($name) || empty($email) || empty($password)) {
            $_SESSION['auth_error'] = 'Vui lòng điền đầy đủ các trường thông tin.';
            header('Location: index.php?route=register');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['auth_error'] = 'Địa chỉ email không hợp lệ.';
            header('Location: index.php?route=register');
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['auth_error'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
            header('Location: index.php?route=register');
            exit;
        }

        if ($password !== $passwordConfirm) {
            $_SESSION['auth_error'] = 'Mật khẩu xác nhận không khớp.';
            header('Location: index.php?route=register');
            exit;
        }

        // Kiểm tra email đã tồn tại chưa
        if (User::findByEmail($email)) {
            $_SESSION['auth_error'] = 'Email này đã được sử dụng. Vui lòng đăng nhập hoặc dùng email khác.';
            header('Location: index.php?route=register');
            exit;
        }

        try {
            $userId = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password
            ]);

            $user = User::findById($userId);
            AuthService::login($user, true);

            header('Location: index.php');
            exit;
        } catch (Exception $e) {
            $_SESSION['auth_error'] = 'Đăng ký thất bại: ' . $e->getMessage();
            header('Location: index.php?route=register');
            exit;
        }
    }

    public function logout(): void {
        AuthService::logout();
        header('Location: index.php');
        exit;
    }

    public function profile(): void {
        if (!AuthService::check()) {
            header('Location: index.php?route=login');
            exit;
        }

        $user = AuthService::user();
        $userId = (string)$user['id'];
        $stats = PracticeRecord::getStats($userId);
        $recentRecords = PracticeRecord::getRecent($userId, 20);

        $pageTitle = 'Hồ Sơ & Tiến Độ Cá Nhân';
        require __DIR__ . '/../views/auth/profile.php';
    }
}
