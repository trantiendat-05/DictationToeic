<?php
/**
 * Message Controller
 * Handles support messages API (sending, receiving, polling)
 * Strictly enforces access permissions at server-side
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/SupportMessage.php';
require_once __DIR__ . '/../services/AuthService.php';

class MessageController {
    public function apiGetMessages(): void {
        header('Content-Type: application/json; charset=utf-8');

        try {
            if (!AuthService::check()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập.']);
                exit;
            }

            $auth = AuthService::user();
            $isAdmin = ($auth['role'] === 'admin');
            $shouldMarkRead = (($_GET['poll'] ?? '0') !== '1');

            if ($isAdmin) {
                $targetUserId = (int)($_GET['user_id'] ?? 0);
                if ($targetUserId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin user_id.']);
                    exit;
                }
                if ($shouldMarkRead) {
                    SupportMessage::markAsRead($targetUserId, 'admin');
                }
                $messages = SupportMessage::getConversation($targetUserId);
                $totalUnread = SupportMessage::getTotalUnreadCountForAdmin();
                echo json_encode([
                    'success' => true,
                    'user_id' => $targetUserId,
                    'messages' => $messages,
                    'total_unread' => $totalUnread
                ]);
                exit;
            } else {
                $userId = (int)$auth['id'];
                if ($shouldMarkRead) {
                    SupportMessage::markAsRead($userId, 'user');
                }
                $messages = SupportMessage::getConversation($userId);
                $unreadCount = 0;
                if (!$shouldMarkRead) {
                    foreach ($messages as $m) {
                        if (($m['sender_role'] ?? '') === 'admin' && (int)($m['is_read'] ?? 0) === 0) {
                            $unreadCount++;
                        }
                    }
                }
                echo json_encode([
                    'success' => true,
                    'user_id' => $userId,
                    'messages' => $messages,
                    'unread_count' => $unreadCount
                ]);
                exit;
            }
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Lỗi máy chủ: ' . $e->getMessage()]);
            exit;
        }
    }

    public function apiSendMessage(): void {
        header('Content-Type: application/json; charset=utf-8');

        try {
            if (!AuthService::check()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để gửi tin nhắn.']);
                exit;
            }

            $auth = AuthService::user();
            $isAdmin = ($auth['role'] === 'admin');

            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $messageText = trim($input['message'] ?? '');

            if (empty($messageText)) {
                echo json_encode(['success' => false, 'message' => 'Nội dung tin nhắn không được để trống.']);
                exit;
            }

            if (mb_strlen($messageText, 'UTF-8') > 3000) {
                echo json_encode(['success' => false, 'message' => 'Nội dung tin nhắn không được vượt quá 3000 ký tự.']);
                exit;
            }

            if ($isAdmin) {
                $targetUserId = (int)($input['user_id'] ?? 0);
                if ($targetUserId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Vui lòng chọn người dùng để trả lời.']);
                    exit;
                }

                $targetUser = User::findById($targetUserId);
                if (!$targetUser) {
                    echo json_encode(['success' => false, 'message' => 'Người dùng không tồn tại.']);
                    exit;
                }

                $msgId = SupportMessage::create($targetUserId, (int)$auth['id'], 'admin', $messageText);
                echo json_encode([
                    'success' => true,
                    'message' => [
                        'id' => $msgId,
                        'user_id' => $targetUserId,
                        'sender_id' => (int)$auth['id'],
                        'sender_role' => 'admin',
                        'message' => $messageText,
                        'is_read' => 0,
                        'created_at' => date('Y-m-d H:i:s')
                    ]
                ]);
                exit;
            } else {
                $userId = (int)$auth['id'];
                $msgId = SupportMessage::create($userId, $userId, 'user', $messageText);
                echo json_encode([
                    'success' => true,
                    'message' => [
                        'id' => $msgId,
                        'user_id' => $userId,
                        'sender_id' => $userId,
                        'sender_role' => 'user',
                        'message' => $messageText,
                        'is_read' => 0,
                        'created_at' => date('Y-m-d H:i:s')
                    ]
                ]);
                exit;
            }
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Lỗi máy chủ khi gửi tin nhắn: ' . $e->getMessage()]);
            exit;
        }
    }

    public function apiGetConversations(): void {
        header('Content-Type: application/json; charset=utf-8');

        try {
            if (!AuthService::check()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập.']);
                exit;
            }

            $auth = AuthService::user();
            if ($auth['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Bạn không có quyền truy cập danh sách hội thoại.']);
                exit;
            }

            $conversations = SupportMessage::getConversationsForAdmin();
            $totalUnread = SupportMessage::getTotalUnreadCountForAdmin();

            echo json_encode([
                'success' => true,
                'conversations' => $conversations,
                'total_unread' => $totalUnread
            ]);
            exit;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Lỗi máy chủ: ' . $e->getMessage()]);
            exit;
        }
    }
}
