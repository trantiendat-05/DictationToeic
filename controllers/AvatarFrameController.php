<?php
/**
 * AvatarFrame Controller
 * API endpoints for the compact Avatar Frame Shop in user account dropdown.
 */

require_once __DIR__ . '/../models/AvatarFrame.php';
require_once __DIR__ . '/../services/AuthService.php';

class AvatarFrameController {
    /**
     * Xác thực người dùng và trả về ID tài khoản
     */
    private function requireAuthenticatedUserId(): ?int {
        if (!AuthService::check()) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Vui lòng đăng nhập để sử dụng Cửa Hàng Khung Avatar.'
            ]);
            return null;
        }
        $user = AuthService::user();
        $userId = (int)($user['id'] ?? 0);
        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Phiên đăng nhập không hợp lệ.'
            ]);
            return null;
        }
        return $userId;
    }

    /**
     * GET /api/avatar-frames
     * Lấy điểm hiện tại, khung đã sở hữu và khung đang trang bị
     */
    public function apiGetState(): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $userId = $this->requireAuthenticatedUserId();
            if ($userId === null) {
                return;
            }
            $state = AvatarFrame::getUserState($userId);
            echo json_encode(array_merge(['success' => true], $state));
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Không thể tải dữ liệu Cửa Hàng Khung Avatar.'
            ]);
        }
    }

    /**
     * POST /api/avatar-frames/buy
     * Đổi khung avatar bằng điểm
     */
    public function apiPurchase(): void {
        header('Content-Type: application/json; charset=utf-8');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ.']);
            return;
        }

        try {
            $userId = $this->requireAuthenticatedUserId();
            if ($userId === null) {
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true);
            $frameKey = is_array($input) ? (string)($input['frame_key'] ?? '') : '';

            $result = AvatarFrame::purchaseFrame($userId, $frameKey);
            if (!$result['success']) {
                http_response_code(400);
            }
            echo json_encode($result);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi đổi khung avatar.'
            ]);
        }
    }

    /**
     * POST /api/avatar-frames/equip
     * Trang bị hoặc tháo khung avatar
     */
    public function apiEquip(): void {
        header('Content-Type: application/json; charset=utf-8');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ.']);
            return;
        }

        try {
            $userId = $this->requireAuthenticatedUserId();
            if ($userId === null) {
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true);
            $frameKey = (is_array($input) && array_key_exists('frame_key', $input) && $input['frame_key'] !== null)
                ? (string)$input['frame_key']
                : null;

            $result = AvatarFrame::equipFrame($userId, $frameKey);
            if (!$result['success']) {
                http_response_code(400);
            }
            echo json_encode($result);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật khung avatar.'
            ]);
        }
    }
}
