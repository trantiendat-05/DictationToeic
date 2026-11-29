<?php
$policyHeading = 'Chính Sách Quyền Riêng Tư';
$policySubtitle = 'Giải thích minh bạch các dữ liệu được thu thập thực tế, cách bảo vệ tài khoản, cơ chế đăng nhập Google và quyền kiểm soát dữ liệu của người dùng.';
$policyToc = [
    ['id' => 'du-lieu-thu-thap', 'label' => '1. Dữ liệu chúng tôi thu thập'],
    ['id' => 'muc-dich-su-dung', 'label' => '2. Mục đích sử dụng dữ liệu'],
    ['id' => 'dang-nhap-google', 'label' => '3. Đăng nhập bằng Google'],
    ['id' => 'bao-ve-du-lieu', 'label' => '4. Bảo vệ dữ liệu & bảo mật'],
    ['id' => 'quyen-nguoi-dung', 'label' => '5. Quyền của người dùng'],
    ['id' => 'lien-he-rieng-tu', 'label' => '6. Thông tin liên hệ'],
];

ob_start();
?>
<section id="du-lieu-thu-thap" class="policy-section">
    <h2>1. Dữ liệu chúng tôi thu thập</h2>
    <p><?= htmlspecialchars($policy['site_name']) ?> chỉ thu thập và lưu trữ trong cơ sở dữ liệu MySQL những thông tin phục vụ trực tiếp cho các chức năng thực tế của website:</p>
    <ul>
        <li><strong>Thông tin tài khoản:</strong> Tên tài khoản (<code>username</code>), tên hiển thị (<code>name</code>), địa chỉ email (khi bạn cung cấp hoặc đăng nhập qua Google), ảnh đại diện (<code>avatar_url</code> nếu có từ Google), và mật khẩu được băm bằng thuật toán BCRYPT đối với tài khoản truyền thống.</li>
        <li><strong>Thông tin liên kết Google:</strong> Mã định danh duy nhất từ Google (<code>google_id</code> lấy từ trường <code>sub</code> của ID token đã xác minh) và phương thức xác thực tài khoản (<code>auth_provider</code>).</li>
        <li><strong>Xác nhận đồng ý điều khoản:</strong> Thời điểm đồng ý (<code>terms_accepted_at</code>) và phiên bản Điều khoản / Chính sách tại thời điểm đăng ký hoặc xác nhận tài khoản.</li>
        <li><strong>Dữ liệu học tập &amp; thống kê:</strong> Tiến độ từng câu đang làm (<code>user_progress</code>), kết quả hoàn thành bài luyện nghe, độ chính xác, số từ gõ đúng/sai và thời gian làm bài (<code>practice_records</code>).</li>
        <li><strong>Điểm thưởng &amp; vật phẩm tài khoản:</strong> Điểm trò chơi thử thách (<code>game_records</code>), sổ cái cộng/trừ điểm (<code>user_point_logs</code>), khung avatar đã sở hữu và khung đang trang bị (<code>user_avatar_frames</code>, <code>user_avatar_settings</code>).</li>
        <li><strong>Thú cưng &amp; vật phẩm mở rộng (Pet English / Lucky Listening):</strong> Website chỉ ghi nhận và lưu dữ liệu thú cưng hoặc vật phẩm khi các tính năng này được chính thức kích hoạt trên hệ thống và bạn sử dụng chúng.</li>
        <li><strong>Lịch sử hỗ trợ:</strong> Nội dung trao đổi giữa bạn và quản trị viên qua mục <em>Tin Nhắn Hỗ Trợ</em> (<code>support_messages</code>).</li>
    </ul>
</section>

<section id="muc-dich-su-dung" class="policy-section">
    <h2>2. Mục đích sử dụng dữ liệu</h2>
    <ul>
        <li>Tạo, duy trì và quản lý tài khoản người dùng trên <?= htmlspecialchars($policy['site_name']) ?>.</li>
        <li>Xác thực phiên đăng nhập hợp lệ, chống giả mạo request (CSRF) và ngăn truy cập trái phép.</li>
        <li>Lưu trữ và đồng bộ tiến độ luyện nghe chép, lịch sử thử thách và biểu đồ thống kê theo đúng tài khoản.</li>
        <li>Quản lý chính xác số dư điểm thưởng, quyền sở hữu khung avatar và vật phẩm tài khoản (khi có).</li>
        <li>Cá nhân hóa hiển thị giao diện học tập và khung avatar của bạn trên thanh điều hướng và trang hồ sơ.</li>
        <li>Phát hiện, ngăn chặn hành vi spam, gửi yêu cầu bất thường hoặc gian lận điểm.</li>
    </ul>
</section>

<section id="dang-nhap-google" class="policy-section">
    <h2>3. Đăng nhập bằng Google (Google Sign-In)</h2>
    <p>Website sử dụng dịch vụ <strong>Google Identity Services</strong> để hỗ trợ đăng nhập thuận tiện và an toàn:</p>
    <ul>
        <li><strong>Phạm vi thông tin tối thiểu:</strong> Chỉ sử dụng thông tin định danh cơ bản gồm <code>openid</code>, <code>email</code>, <code>profile</code> (tên hiển thị, email đã xác minh, ảnh đại diện công khai và mã <code>sub</code>).</li>
        <li><strong>Không xin quyền thừa:</strong> Website <strong>không</strong> yêu cầu quyền truy cập hộp thư Gmail, Google Drive, Danh bạ, Lịch hay bất kỳ dữ liệu riêng tư nào khác trong tài khoản Google của bạn.</li>
        <li><strong>Không lưu mật khẩu Google:</strong> Website hoàn toàn không nhìn thấy và không bao giờ lưu trữ mật khẩu tài khoản Google của bạn.</li>
        <li><strong>Xác minh tại máy chủ:</strong> ID token từ Google được gửi lên backend để kiểm tra chữ ký RSA, nhà phát hành (<code>iss</code>), mã ứng dụng (<code>aud</code>) và thời hạn token; không lưu Google ID token hoặc Client Secret trong <code>localStorage</code>.</li>
        <li><strong>Không chia sẻ tùy tiện:</strong> Dữ liệu nhận từ Google chỉ dùng để tạo/liên kết và đăng nhập tài khoản của chính bạn trên <?= htmlspecialchars($policy['site_name']) ?>.</li>
    </ul>
</section>

<section id="bao-ve-du-lieu" class="policy-section">
    <h2>4. Bảo vệ dữ liệu &amp; bảo mật</h2>
    <ul>
        <li><strong>Bảo mật phiên đăng nhập:</strong> Phiên xác thực sử dụng JWT ký HMAC-SHA256 đặt trong cookie <code>HttpOnly</code>, thuộc tính <code>SameSite=Lax</code> và bật <code>Secure</code> khi chạy qua HTTPS.</li>
        <li><strong>Chống CSRF và kiểm soát truy cập:</strong> Các thao tác thay đổi mật khẩu, đăng nhập Google, đổi khung và trang bị khung đều yêu cầu xác thực người dùng và kiểm tra mã CSRF theo phiên làm việc.</li>
        <li><strong>Không bán hoặc công khai dữ liệu:</strong> Chúng tôi không bán, cho thuê hoặc công khai email, tiến độ học tập hay lịch sử trò chuyện cá nhân của bạn cho bên thứ ba phục vụ quảng cáo.</li>
        <li><strong>Giới hạn phân quyền:</strong> Chỉ quản trị viên được ủy quyền mới có quyền tiếp nhận và phản hồi tin nhắn hỗ trợ trong phạm vi vận hành hệ thống.</li>
    </ul>
</section>

<section id="quyen-nguoi-dung" class="policy-section">
    <h2>5. Quyền của người dùng</h2>
    <p>Bạn có các quyền sau đối với dữ liệu tài khoản của mình:</p>
    <ul>
        <li><strong>Xem thông tin &amp; lịch sử:</strong> Xem tên tài khoản, khung avatar, số điểm hiện có tại Frame Shop và xem tiến độ/lịch sử luyện nghe tại mục <a href="/thong-ke">Tiến độ &amp; Thống kê</a> hoặc <a href="/tai-khoan">Hồ sơ cá nhân</a>.</li>
        <li><strong>Chỉnh sửa / Đổi mật khẩu:</strong> Cập nhật mật khẩu trực tiếp qua mục <em>Đổi Mật Khẩu</em> trong menu tài khoản, hoặc gửi yêu cầu điều chỉnh thông tin hiển thị.</li>
        <li><strong>Đăng xuất hoặc yêu cầu xóa dữ liệu:</strong> Đăng xuất bất kỳ lúc nào để hủy cookie và phiên làm việc hiện tại, hoặc gửi yêu cầu xóa tài khoản và dữ liệu cá nhân kèm tên tài khoản/email đăng ký thông qua kênh hỗ trợ tại trang <a href="<?= htmlspecialchars($policy['urls']['contact']) ?>">Liên hệ</a>.</li>
    </ul>
</section>

<section id="lien-he-rieng-tu" class="policy-section">
    <h2>6. Thông tin liên hệ về quyền riêng tư</h2>
    <p>Mọi câu hỏi về quyền riêng tư hoặc yêu cầu truy xuất/chỉnh sửa/xóa dữ liệu cá nhân, vui lòng liên hệ:</p>
    <div class="policy-contact-box">
        <div><strong>Đơn vị vận hành:</strong> <?= htmlspecialchars($policy['operator_name']) ?></div>
        <div><strong>Email liên hệ:</strong> <?= htmlspecialchars($policy['contact_email']) ?></div>
        <div><strong>Địa chỉ:</strong> <?= htmlspecialchars($policy['operator_address']) ?></div>
        <div><strong>Kênh hỗ trợ trực tiếp trên web:</strong> Mở menu tài khoản → <em>Tin Nhắn Hỗ Trợ</em> (sau khi đăng nhập) hoặc xem trang <a href="<?= htmlspecialchars($policy['urls']['contact']) ?>">Liên hệ</a>.</div>
    </div>
</section>
<?php
$policyBodyHtml = ob_get_clean();
require __DIR__ . '/_layout.php';
