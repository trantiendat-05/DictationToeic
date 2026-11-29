<?php
$policyHeading = 'Liên Hệ & Hỗ Trợ';
$policySubtitle = 'Kênh tiếp nhận hỗ trợ kỹ thuật, phản hồi nội dung học tập và yêu cầu liên quan đến tài khoản, điểm thưởng hoặc quyền riêng tư.';
$policyToc = [];

ob_start();
?>
<section class="policy-section">
    <h2>Kênh hỗ trợ trực tiếp trên website</h2>
    <p>
        Nếu bạn đã đăng nhập tài khoản <strong><?= htmlspecialchars($policy['site_name']) ?></strong>, cách nhanh nhất để gửi phản hồi hoặc báo lỗi là sử dụng tính năng
        <strong>Tin Nhắn Hỗ Trợ</strong> ngay trên thanh tài khoản (góc trên bên phải → <em>Tin Nhắn Hỗ Trợ</em>).
    </p>
    <ul>
        <li>Báo lỗi bài nghe, âm thanh hoặc chấm điểm câu.</li>
        <li>Yêu cầu kiểm tra giao dịch điểm thưởng hoặc khung avatar trong Frame Shop.</li>
        <li>Yêu cầu chỉnh sửa thông tin hoặc xóa tài khoản / dữ liệu cá nhân.</li>
    </ul>
</section>

<section class="policy-section">
    <h2>Thông tin đơn vị vận hành &amp; liên hệ chính thức</h2>
    <p class="policy-inline-note">
        Các trường đánh dấu ngoặc vuông dưới đây là placeholder để chủ sở hữu website cập nhật thông tin liên hệ chính thức tại file cấu hình <code>config/policies.php</code>:
    </p>
    <div class="policy-contact-box">
        <div><strong>Đơn vị / Cá nhân vận hành:</strong> <?= htmlspecialchars($policy['operator_name']) ?></div>
        <div><strong>Email liên hệ:</strong> <?= htmlspecialchars($policy['contact_email']) ?></div>
        <div><strong>Địa chỉ liên hệ:</strong> <?= htmlspecialchars($policy['operator_address']) ?></div>
        <div><strong>Phiên bản chính sách đang áp dụng:</strong> <?= htmlspecialchars($policy['policy_version']) ?> (cập nhật ngày <?= htmlspecialchars($policy['updated_date_display']) ?>)</div>
    </div>
</section>

<section class="policy-section">
    <h2>Tài liệu chính sách liên quan</h2>
    <ul>
        <li><a href="<?= htmlspecialchars($policy['urls']['terms']) ?>">Điều khoản sử dụng</a> — Quy định tài khoản, sử dụng hợp lệ và xử lý vi phạm.</li>
        <li><a href="<?= htmlspecialchars($policy['urls']['privacy']) ?>">Chính sách quyền riêng tư</a> — Cách thu thập, bảo vệ dữ liệu và đăng nhập Google.</li>
        <li><a href="<?= htmlspecialchars($policy['urls']['rewards']) ?>">Chính sách điểm thưởng</a> — Quy tắc cộng điểm, đổi khung avatar và chống gian lận.</li>
    </ul>
</section>
<?php
$policyBodyHtml = ob_get_clean();
require __DIR__ . '/_layout.php';
