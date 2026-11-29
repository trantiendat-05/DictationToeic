<?php
/**
 * Policy Controller
 * Renders Terms of Service, Privacy Policy, Reward Policy, and Contact pages.
 */

class PolicyController {
    private function getPolicyConfig(): array {
        return require __DIR__ . '/../config/policies.php';
    }

    public function terms(): void {
        $policy = $this->getPolicyConfig();
        $policyKey = 'terms';
        $pageTitle = 'Điều Khoản Sử Dụng';
        $pageDescription = 'Điều khoản sử dụng dịch vụ học nghe chép chính tả TOEIC Dictation, quy định tài khoản, sử dụng hợp lệ và điểm thưởng.';
        require __DIR__ . '/../views/policies/terms.php';
    }

    public function privacy(): void {
        $policy = $this->getPolicyConfig();
        $policyKey = 'privacy';
        $pageTitle = 'Chính Sách Quyền Riêng Tư';
        $pageDescription = 'Chính sách bảo mật và xử lý dữ liệu cá nhân, đăng nhập Google Identity Services và quyền của người dùng tại TOEIC Dictation.';
        require __DIR__ . '/../views/policies/privacy.php';
    }

    public function rewards(): void {
        $policy = $this->getPolicyConfig();
        $policyKey = 'rewards';
        $pageTitle = 'Chính Sách Điểm Thưởng';
        $pageDescription = 'Quy tắc tích lũy điểm thưởng luyện nghe, trò chơi thử thách, đổi khung avatar và xử lý gian lận trên TOEIC Dictation.';
        require __DIR__ . '/../views/policies/rewards.php';
    }

    public function contact(): void {
        $policy = $this->getPolicyConfig();
        $policyKey = 'contact';
        $pageTitle = 'Liên Hệ & Hỗ Trợ';
        $pageDescription = 'Thông tin liên hệ, gửi yêu cầu hỗ trợ tài khoản, điểm thưởng và quyền riêng tư tại TOEIC Dictation.';
        require __DIR__ . '/../views/policies/contact.php';
    }
}
