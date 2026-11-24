<?php
$pageTitle = 'Hồ Sơ & Thống Kê Cá Nhân';
require __DIR__ . '/../layouts/header.php';

$isAdmin = ($user['role'] ?? '') === 'admin';
?>

<div class="container profile-page">
    <div class="profile-header-card">
        <div class="profile-user-info">
            <div class="profile-avatar">
                <?= strtoupper(mb_substr($user['username'] ?? $user['name'] ?? 'U', 0, 1, 'UTF-8')) ?>
            </div>
            <div class="profile-meta">
                <span class="profile-badge <?= $isAdmin ? 'profile-badge-admin' : '' ?>">
                    <?= $isAdmin ? 'QUẢN TRỊ VIÊN HỆ THỐNG' : 'THÀNH VIÊN DICTATIONFLOW' ?>
                </span>
                <h1 class="profile-name">@<?= htmlspecialchars($user['username'] ?? $user['name']) ?></h1>
                <p class="profile-email">Dữ liệu tài khoản & tin nhắn được bảo mật trên MySQL</p>
            </div>
        </div>
        <div class="profile-header-actions">
            <a href="/dang-xuat" class="btn btn-outline btn-logout">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Đăng Xuất
            </a>
        </div>
    </div>

    <!-- THỐNG KÊ TỔNG QUAN -->
    <div class="stats-overview-grid">
        <div class="stat-card">
            <span class="stat-card-label">SỐ LƯỢT LUYỆN TẬP</span>
            <div class="stat-card-value"><?= number_format($stats['total_sessions']) ?></div>
            <span class="stat-card-sub">Lần hoàn thành bài</span>
        </div>
        <div class="stat-card">
            <span class="stat-card-label">TỔNG TỪ ĐÃ GÕ</span>
            <div class="stat-card-value"><?= number_format($stats['total_words']) ?></div>
            <span class="stat-card-sub">Từ vựng tiếng Anh</span>
        </div>
        <div class="stat-card">
            <span class="stat-card-label">ĐỘ CHÍNH XÁC TRUNG BÌNH</span>
            <div class="stat-card-value stat-highlight"><?= $stats['average_accuracy'] ?>%</div>
            <span class="stat-card-sub">Tỉ lệ gõ đúng</span>
        </div>
        <div class="stat-card">
            <span class="stat-card-label">THỜI GIAN LUYỆN TẬP</span>
            <div class="stat-card-value"><?= number_format($stats['total_time_minutes']) ?></div>
            <span class="stat-card-sub">Phút nghe chép</span>
        </div>
    </div>

    <!-- KHU VỰC NHẮN TIN TÍCH HỢP TRONG HỒ SƠ -->
    <?php if ($isAdmin): ?>
        <!-- ============================================== -->
        <!-- GIAO DIỆN HỒ SƠ ADMIN: TIN NHẮN TỪ NGƯỜI DÙNG -->
        <!-- ============================================== -->
        <div class="profile-section support-messaging-section" id="adminMessagesSection">
            <div class="section-title-row">
                <div class="title-with-badge">
                    <h2 class="section-title">Tin Nhắn Từ Người Dùng</h2>
                    <span class="chat-status-pill <?= $adminTotalUnread > 0 ? 'pill-unread' : 'pill-all-read' ?>" id="adminUnreadPill">
                        <?= $adminTotalUnread > 0 ? ($adminTotalUnread . ' tin chưa đọc') : 'Tất cả đã đọc' ?>
                    </span>
                </div>
                <div class="chat-section-hint">Quản lý phản hồi trực tiếp cho từng học viên</div>
            </div>

            <div class="admin-chat-layout">
                <!-- Cột trái: Danh sách hội thoại người dùng -->
                <div class="admin-chat-sidebar">
                    <div class="chat-sidebar-header">
                        <span class="sidebar-title">DANH SÁCH HỘI THOẠI (<?= count($conversations) ?>)</span>
                    </div>
                    <div class="admin-user-list" id="adminUserList">
                        <?php if (empty($conversations)): ?>
                            <div class="empty-conversations-notice">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#9CA3AF" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                                <p>Chưa có người dùng nào gửi tin nhắn hỗ trợ.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($conversations as $conv): 
                                $isSelected = ($selectedChatUser && (int)$selectedChatUser['id'] === (int)$conv['user_id']);
                                $unread = (int)($conv['unread_count'] ?? 0);
                            ?>
                                <a href="/tai-khoan?chat_user=<?= (int)$conv['user_id'] ?>#adminMessagesSection" 
                                   class="admin-user-item <?= $isSelected ? 'active' : '' ?>"
                                   data-user-id="<?= (int)$conv['user_id'] ?>">
                                    <div class="user-item-avatar">
                                        <?= strtoupper(mb_substr($conv['username'] ?? 'U', 0, 1, 'UTF-8')) ?>
                                    </div>
                                    <div class="user-item-content">
                                        <div class="user-item-top">
                                            <span class="user-item-name">@<?= htmlspecialchars($conv['username']) ?></span>
                                            <span class="user-item-time"><?= date('H:i d/m', strtotime($conv['last_message_at'])) ?></span>
                                        </div>
                                        <div class="user-item-bottom">
                                            <span class="user-item-snippet">
                                                <?= ($conv['last_sender_role'] === 'admin') ? '<strong>Bạn:</strong> ' : '' ?>
                                                <?= htmlspecialchars(mb_substr($conv['last_message'] ?? '', 0, 36, 'UTF-8')) ?>
                                            </span>
                                            <?php if ($unread > 0): ?>
                                                <span class="user-item-unread-badge"><?= $unread ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Cột phải: Khung hội thoại chi tiết với người dùng được chọn -->
                <div class="admin-chat-main">
                    <?php if ($selectedChatUser): ?>
                        <div class="admin-chat-user-header">
                            <div class="selected-user-meta">
                                <div class="selected-user-avatar">
                                    <?= strtoupper(mb_substr($selectedChatUser['username'] ?? 'U', 0, 1, 'UTF-8')) ?>
                                </div>
                                <div>
                                    <h3 class="selected-user-title">@<?= htmlspecialchars($selectedChatUser['username']) ?></h3>
                                    <span class="selected-user-sub">Mã người dùng: #<?= $selectedChatUser['id'] ?> • Trực tuyến</span>
                                </div>
                            </div>
                        </div>

                        <!-- Khung cuộn tin nhắn -->
                        <div class="chat-messages-container" id="chatMessagesBox">
                            <?php if (empty($chatMessages)): ?>
                                <div class="empty-chat-state" id="emptyChatNotice">
                                    <p>Chưa có tin nhắn nào trong hội thoại này.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($chatMessages as $msg): 
                                    $isAdminSender = ($msg['sender_role'] === 'admin');
                                ?>
                                    <div class="chat-message-row <?= $isAdminSender ? 'row-sent' : 'row-received' ?>" data-msg-id="<?= $msg['id'] ?>">
                                        <div class="chat-bubble <?= $isAdminSender ? 'bubble-admin-sent' : 'bubble-user-received' ?>">
                                            <div class="bubble-header">
                                                <span class="bubble-sender"><?= $isAdminSender ? 'Bạn (Admin)' : ('@' . htmlspecialchars($selectedChatUser['username'])) ?></span>
                                                <span class="bubble-time"><?= date('H:i d/m', strtotime($msg['created_at'])) ?></span>
                                            </div>
                                            <div class="bubble-body"><?= nl2br(htmlspecialchars($msg['message'])) ?></div>
                                            <?php if ($isAdminSender): ?>
                                                <div class="bubble-status">
                                                    <?= ((int)$msg['is_read'] === 1) ? '<span class="status-read">✓ Người dùng đã đọc</span>' : '<span class="status-sent">Đã gửi</span>' ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Form nhập tin nhắn phản hồi -->
                        <form id="formAdminReply" class="chat-input-form" data-target-user-id="<?= $selectedChatUser['id'] ?>">
                            <div class="chat-input-wrapper">
                                <textarea id="adminReplyText" 
                                          class="chat-textarea" 
                                          placeholder="Nhập nội dung phản hồi cho @<?= htmlspecialchars($selectedChatUser['username']) ?>... (Ctrl+Enter để gửi)" 
                                          rows="2" 
                                          required></textarea>
                                <button type="submit" class="btn btn-primary btn-chat-submit" id="btnAdminSend">
                                    <span>Gửi Phản Hồi</span>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="no-conversation-selected">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            <h3>Chưa chọn hội thoại</h3>
                            <p>Vui lòng chọn một người dùng từ danh sách bên trái để xem lịch sử trò chuyện và phản hồi tin nhắn.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- ============================================== -->
        <!-- GIAO DIỆN HỒ SƠ USER: TIN NHẮN HỖ TRỢ VỚI ADMIN -->
        <!-- ============================================== -->
        <div class="profile-section support-messaging-section" id="userMessagesSection">
            <div class="section-title-row">
                <div class="title-with-badge">
                    <h2 class="section-title">Tin Nhắn Hỗ Trợ</h2>
                    <span class="chat-status-pill <?= $userUnreadCount > 0 ? 'pill-unread' : 'pill-all-read' ?>" id="userUnreadPill">
                        <?= $userUnreadCount > 0 ? ($userUnreadCount . ' phản hồi mới') : 'Hỗ trợ trực tiếp 24/7' ?>
                    </span>
                </div>
                <div class="chat-section-hint">Gửi câu hỏi hoặc phản hồi trực tiếp đến Ban Quản Trị DICTATIONFLOW</div>
            </div>

            <div class="user-chat-box">
                <!-- Khung cuộn tin nhắn -->
                <div class="chat-messages-container" id="chatMessagesBox">
                    <?php if (empty($chatMessages)): ?>
                        <div class="empty-chat-state" id="emptyChatNotice">
                            <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#9CA3AF" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            <p>Bạn chưa có tin nhắn nào. Đặt câu hỏi về bài nghe, tính năng hoặc góp ý cho Ban Quản Trị tại đây.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($chatMessages as $msg): 
                            $isUserSender = ($msg['sender_role'] === 'user');
                        ?>
                            <div class="chat-message-row <?= $isUserSender ? 'row-sent' : 'row-received' ?>" data-msg-id="<?= $msg['id'] ?>">
                                <div class="chat-bubble <?= $isUserSender ? 'bubble-user-sent' : 'bubble-admin-received' ?>">
                                    <div class="bubble-header">
                                        <span class="bubble-sender"><?= $isUserSender ? 'Bạn' : 'Quản Trị Viên' ?></span>
                                        <span class="bubble-time"><?= date('H:i d/m', strtotime($msg['created_at'])) ?></span>
                                    </div>
                                    <div class="bubble-body"><?= nl2br(htmlspecialchars($msg['message'])) ?></div>
                                    <?php if ($isUserSender): ?>
                                        <div class="bubble-status">
                                            <?= ((int)$msg['is_read'] === 1) ? '<span class="status-read">✓ Admin đã đọc</span>' : '<span class="status-sent">Đã gửi</span>' ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Form nhập tin nhắn cho User -->
                <form id="formUserSendMessage" class="chat-input-form">
                    <div class="chat-input-wrapper">
                        <textarea id="userMessageText" 
                                  class="chat-textarea" 
                                  placeholder="Nhập nội dung cần hỗ trợ hoặc góp ý... (Nhấn Ctrl+Enter hoặc nút Gửi)" 
                                  rows="2" 
                                  required></textarea>
                        <button type="submit" class="btn btn-primary btn-chat-submit" id="btnUserSend">
                            <span>Gửi Tin Nhắn</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- LỊCH SỬ LUYỆN TẬP GẦN ĐÂY -->
    <div class="profile-section">
        <div class="section-title-row">
            <h2 class="section-title">Lịch Sử Làm Bài Gần Đây (Lưu Trong MySQL)</h2>
            <a href="/luyen-nghe" class="btn btn-outline btn-sm">Luyện Đề Mới</a>
        </div>

        <?php if (empty($recentRecords)): ?>
            <div class="empty-state-card">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#666" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                <h3>Chưa có bài làm nào được hoàn thành</h3>
                <p>Hãy bắt đầu chọn một đề thi và luyện tập ngay. Toàn bộ điểm số sẽ được tự động lưu vào tài khoản của bạn.</p>
                <a href="/luyen-nghe" class="btn btn-primary" style="margin-top:16px;">Bắt Đầu Luyện Nghe Ngay</a>
            </div>
        <?php else: ?>
            <div class="table-responsive-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>BÀI THI</th>
                            <th>ĐỘ CHÍNH XÁC</th>
                            <th>TỪ ĐÚNG / SAI</th>
                            <th>THỜI GIAN</th>
                            <th>NGÀY HOÀN THÀNH</th>
                            <th>THAO TÁC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRecords as $rec): ?>
                            <tr>
                                <td>
                                    <div class="table-lesson-name"><?= htmlspecialchars($rec['lesson_title']) ?></div>
                                    <span class="badge badge-level"><?= htmlspecialchars($rec['lesson_level'] ?? 'B1') ?></span>
                                </td>
                                <td>
                                    <span class="accuracy-pill <?= $rec['accuracy_rate'] >= 80 ? 'pill-high' : ($rec['accuracy_rate'] >= 50 ? 'pill-med' : 'pill-low') ?>">
                                        <?= round($rec['accuracy_rate'], 1) ?>%
                                    </span>
                                </td>
                                <td>
                                    <span style="color:#059669;font-weight:600;"><?= $rec['correct_words'] ?> đúng</span> / 
                                    <span style="color:#DC2626;font-weight:600;"><?= $rec['incorrect_words'] ?> sai</span>
                                </td>
                                <td><?= round($rec['time_spent_seconds'] / 60, 1) ?> phút</td>
                                <td><?= date('d/m/Y H:i', strtotime($rec['completed_at'])) ?></td>
                                <td>
                                    <a href="/luyen-chep/<?= htmlspecialchars($rec['lesson_slug'] ?? $rec['lesson_id']) ?>" class="btn btn-outline btn-xs">Luyện Lại</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- JAVASCRIPT XỬ LÝ NHẮN TIN REALTIME & CUỘN TRANG -->
<script>
(function() {
    const isAdmin = <?= json_encode($isAdmin) ?>;
    const currentUserId = <?= json_encode((int)$user['id']) ?>;
    const chatBox = document.getElementById('chatMessagesBox');
    const formUser = document.getElementById('formUserSendMessage');
    const formAdmin = document.getElementById('formAdminReply');
    const selectedTargetUserId = formAdmin ? parseInt(formAdmin.getAttribute('data-target-user-id')) : null;

    // Cuộn xuống cuối khung tin nhắn
    function scrollToBottom(smooth = false) {
        if (!chatBox) return;
        if (smooth) {
            chatBox.scrollTo({ top: chatBox.scrollHeight, behavior: 'smooth' });
        } else {
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    }
    scrollToBottom();

    // Hỗ trợ phím tắt Ctrl+Enter gửi tin nhắn
    const textareas = document.querySelectorAll('.chat-textarea');
    textareas.forEach(t => {
        t.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                const form = this.closest('form');
                if (form) form.dispatchEvent(new Event('submit', { cancelable: true }));
            }
        });
    });

    // Escape HTML an toàn
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML.replace(/\n/g, '<br>');
    }

    // 1. GỬI TIN NHẮN TỪ PHÍA USER
    if (formUser) {
        formUser.addEventListener('submit', async function(e) {
            e.preventDefault();
            const textarea = document.getElementById('userMessageText');
            const submitBtn = document.getElementById('btnUserSend');
            const message = textarea.value.trim();
            if (!message) return;

            textarea.disabled = true;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Đang gửi...</span>';

            try {
                const res = await fetch('/api/messages/send', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message: message })
                });
                const data = await res.json();
                if (data.success && data.message) {
                    const notice = document.getElementById('emptyChatNotice');
                    if (notice) notice.remove();

                    const row = document.createElement('div');
                    row.className = 'chat-message-row row-sent';
                    row.setAttribute('data-msg-id', data.message.id);
                    row.innerHTML = `
                        <div class="chat-bubble bubble-user-sent">
                            <div class="bubble-header">
                                <span class="bubble-sender">Bạn</span>
                                <span class="bubble-time">${new Date().toLocaleTimeString('vi-VN', {hour: '2-digit', minute:'2-digit'})}</span>
                            </div>
                            <div class="bubble-body">${escapeHtml(data.message.message)}</div>
                            <div class="bubble-status"><span class="status-sent">Đã gửi</span></div>
                        </div>
                    `;
                    chatBox.appendChild(row);
                    textarea.value = '';
                    scrollToBottom(true);
                } else {
                    alert(data.message || 'Không thể gửi tin nhắn. Vui lòng thử lại.');
                }
            } catch (err) {
                console.error(err);
                alert('Lỗi kết nối khi gửi tin nhắn.');
            } finally {
                textarea.disabled = false;
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<span>Gửi Tin Nhắn</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>`;
                textarea.focus();
            }
        });
    }

    // 2. GỬI TIN NHẮN PHẢN HỒI TỪ ADMIN
    if (formAdmin && selectedTargetUserId) {
        formAdmin.addEventListener('submit', async function(e) {
            e.preventDefault();
            const textarea = document.getElementById('adminReplyText');
            const submitBtn = document.getElementById('btnAdminSend');
            const message = textarea.value.trim();
            if (!message) return;

            textarea.disabled = true;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Đang gửi...</span>';

            try {
                const res = await fetch('/api/messages/send', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        user_id: selectedTargetUserId,
                        message: message 
                    })
                });
                const data = await res.json();
                if (data.success && data.message) {
                    const notice = document.getElementById('emptyChatNotice');
                    if (notice) notice.remove();

                    const row = document.createElement('div');
                    row.className = 'chat-message-row row-sent';
                    row.setAttribute('data-msg-id', data.message.id);
                    row.innerHTML = `
                        <div class="chat-bubble bubble-admin-sent">
                            <div class="bubble-header">
                                <span class="bubble-sender">Bạn (Admin)</span>
                                <span class="bubble-time">${new Date().toLocaleTimeString('vi-VN', {hour: '2-digit', minute:'2-digit'})}</span>
                            </div>
                            <div class="bubble-body">${escapeHtml(data.message.message)}</div>
                            <div class="bubble-status"><span class="status-sent">Đã gửi</span></div>
                        </div>
                    `;
                    chatBox.appendChild(row);
                    textarea.value = '';
                    scrollToBottom(true);
                } else {
                    alert(data.message || 'Không thể gửi phản hồi.');
                }
            } catch (err) {
                console.error(err);
                alert('Lỗi kết nối khi gửi phản hồi.');
            } finally {
                textarea.disabled = false;
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<span>Gửi Phản Hồi</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>`;
                textarea.focus();
            }
        });
    }

    // 3. TỰ ĐỘNG ĐỒNG BỘ TIN NHẮN (POLLING MỖI 5 GIÂY)
    async function syncMessages() {
        if (!chatBox) return;
        try {
            let url = '/api/messages';
            if (isAdmin && selectedTargetUserId) {
                url += '?user_id=' + selectedTargetUserId;
            } else if (isAdmin && !selectedTargetUserId) {
                return; // Chưa chọn user nào
            }

            const res = await fetch(url);
            const data = await res.json();
            if (!data.success || !Array.isArray(data.messages)) return;

            let hasNew = false;
            const existingIds = new Set(
                Array.from(chatBox.querySelectorAll('[data-msg-id]'))
                    .map(el => parseInt(el.getAttribute('data-msg-id')))
            );

            data.messages.forEach(msg => {
                if (!existingIds.has(parseInt(msg.id))) {
                    hasNew = true;
                    const notice = document.getElementById('emptyChatNotice');
                    if (notice) notice.remove();

                    const row = document.createElement('div');
                    const isSelf = isAdmin ? (msg.sender_role === 'admin') : (msg.sender_role === 'user');
                    row.className = `chat-message-row ${isSelf ? 'row-sent' : 'row-received'}`;
                    row.setAttribute('data-msg-id', msg.id);

                    let senderLabel = '';
                    let bubbleClass = '';
                    if (isAdmin) {
                        senderLabel = isSelf ? 'Bạn (Admin)' : ('@' + (msg.sender_username || 'Học viên'));
                        bubbleClass = isSelf ? 'bubble-admin-sent' : 'bubble-user-received';
                    } else {
                        senderLabel = isSelf ? 'Bạn' : 'Quản Trị Viên';
                        bubbleClass = isSelf ? 'bubble-user-sent' : 'bubble-admin-received';
                    }

                    const timeStr = new Date(msg.created_at.replace(/-/g, '/')).toLocaleTimeString('vi-VN', {hour: '2-digit', minute:'2-digit'});

                    let statusHtml = '';
                    if (isSelf) {
                        statusHtml = `<div class="bubble-status">${parseInt(msg.is_read) === 1 ? '<span class="status-read">✓ Đã đọc</span>' : '<span class="status-sent">Đã gửi</span>'}</div>`;
                    }

                    row.innerHTML = `
                        <div class="chat-bubble ${bubbleClass}">
                            <div class="bubble-header">
                                <span class="bubble-sender">${senderLabel}</span>
                                <span class="bubble-time">${timeStr}</span>
                            </div>
                            <div class="bubble-body">${escapeHtml(msg.message)}</div>
                            ${statusHtml}
                        </div>
                    `;
                    chatBox.appendChild(row);
                } else {
                    // Cập nhật trạng thái đã đọc của tin nhắn mình gửi
                    const existingRow = chatBox.querySelector(`[data-msg-id="${msg.id}"]`);
                    if (existingRow && parseInt(msg.is_read) === 1) {
                        const statusEl = existingRow.querySelector('.bubble-status');
                        if (statusEl && statusEl.querySelector('.status-sent')) {
                            statusEl.innerHTML = '<span class="status-read">✓ Đã đọc</span>';
                        }
                    }
                }
            });

            if (hasNew) {
                scrollToBottom(true);
            }
        } catch (e) {
            // bỏ qua lỗi gián đoạn mạng khi polling
        }
    }

    // Bắt đầu chu kỳ polling
    setInterval(syncMessages, 5000);
})();
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
