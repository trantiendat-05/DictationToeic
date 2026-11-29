<?php
$policyHeading = 'Liên Hệ & Hỗ Trợ';
$policySubtitle = 'Hướng dẫn liên hệ khi cần hỗ trợ học tập, báo lỗi bài nghe, kiểm tra điểm thưởng hoặc gửi yêu cầu liên quan đến tài khoản.';
$policyToc = [];

ob_start();
?>
<section class="policy-section">
    <h2>1. Gửi tin nhắn hỗ trợ trực tiếp trên website</h2>
    <p>
        Nếu bạn đang đăng nhập tài khoản <strong><?= htmlspecialchars($policy['site_name']) ?></strong>, cách nhanh nhất để liên hệ là bấm vào tên tài khoản ở góc trên bên phải và chọn mục
        <strong>Tin Nhắn Hỗ Trợ</strong>.
    </p>
    <ul>
        <li>Báo lỗi bài nghe, âm thanh hoặc chấm điểm câu chưa chính xác.</li>
        <li>Hỗ trợ kiểm tra điểm thưởng và khung ảnh đại diện đã đổi.</li>
        <li>Gửi yêu cầu chỉnh sửa thông tin hoặc xóa tài khoản và dữ liệu cá nhân.</li>
    </ul>
</section>

<section class="policy-section">
    <h2>2. Thông tin liên hệ chính thức</h2>
    <p class="policy-inline-note">
        Các mục trong ngoặc vuông dưới đây là thông tin chờ chủ sở hữu website cập nhật chính thức:
    </p>
    <div class="policy-contact-box">
        <div><strong>Đơn vị vận hành:</strong> <?= htmlspecialchars($policy['operator_name']) ?></div>
        <div><strong>Email liên hệ:</strong> <?= htmlspecialchars($policy['contact_email']) ?></div>
        <div><strong>Địa chỉ liên hệ:</strong> <?= htmlspecialchars($policy['operator_address']) ?></div>
        <div><strong>Phiên bản chính sách hiện hành:</strong> <?= htmlspecialchars($policy['policy_version']) ?> (cập nhật ngày <?= htmlspecialchars($policy['updated_date_display']) ?>)</div>
    </div>
</section>

<section class="policy-section">
    <h2>3. Các văn bản chính sách khác</h2>
    <ul>
        <li><a href="<?= htmlspecialchars($policy['urls']['terms']) ?>">Điều khoản sử dụng</a> — Quy định tài khoản, sử dụng hợp lệ và xử lý vi phạm.</li>
        <li><a href="<?= htmlspecialchars($policy['urls']['privacy']) ?>">Chính sách quyền riêng tư</a> — Cách thu thập, bảo vệ dữ liệu và đăng nhập Google.</li>
        <li><a href="<?= htmlspecialchars($policy['urls']['rewards']) ?>">Chính sách điểm thưởng</a> — Cách kiếm điểm, đổi khung ảnh đại diện và quy tắc công bằng.</li>
    </ul>
</section>
<?php
$policyBodyHtml = ob_get_clean();
require __DIR__ . '/_layout.php';
