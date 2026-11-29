<?php
$policyHeading = 'Chính Sách Quyền Riêng Tư';
$policySubtitle = 'Giải thích rõ những thông tin cá nhân nào được lưu lại khi bạn sử dụng TOEIC Dictation, cách bảo vệ thông tin và quyền của bạn đối với dữ liệu tài khoản.';
$policyToc = [
    ['id' => 'du-lieu-thu-thap', 'label' => '1. Dữ liệu được thu thập'],
    ['id' => 'muc-dich-su-dung', 'label' => '2. Mục đích sử dụng'],
    ['id' => 'dang-nhap-google', 'label' => '3. Đăng nhập bằng Google'],
    ['id' => 'bao-ve-du-lieu', 'label' => '4. Bảo vệ dữ liệu'],
    ['id' => 'quyen-nguoi-dung', 'label' => '5. Quyền của người dùng'],
    ['id' => 'lien-he-rieng-tu', 'label' => '6. Liên hệ'],
];

ob_start();
?>
<section id="du-lieu-thu-thap" class="policy-section">
    <h2>1. Dữ liệu chúng tôi thu thập</h2>
    <p>Website <strong><?= htmlspecialchars($policy['site_name']) ?></strong> chỉ lưu trữ những thông tin thực sự cần thiết để vận hành các tính năng học tập cho tài khoản của bạn:</p>
    <ul>
        <li><strong>Thông tin tài khoản:</strong> Tên đăng nhập, tên hiển thị, địa chỉ email (nếu bạn cung cấp hoặc đăng nhập bằng Google), ảnh đại diện (nếu có) và mật khẩu đã được mã hóa một chiều đối với tài khoản tạo bằng mật khẩu.</li>
        <li><strong>Thông tin liên kết Google:</strong> Mã nhận diện tài khoản Google khi bạn chọn đăng nhập bằng Google để nhận biết đúng tài khoản của bạn ở những lần đăng nhập sau.</li>
        <li><strong>Xác nhận điều khoản:</strong> Thời điểm và phiên bản điều khoản mà bạn đã bấm đồng ý khi đăng ký hoặc xác nhận tài khoản.</li>
        <li><strong>Tiến độ và kết quả học tập:</strong> Số câu nghe đã hoàn thành, bài đã luyện tập, độ chính xác, số từ gõ đúng/sai và thời gian học.</li>
        <li><strong>Điểm thưởng và khung ảnh đại diện:</strong> Tổng điểm thưởng, lịch sử cộng/trừ điểm, các khung ảnh đại diện bạn đã đổi và khung đang trang bị.</li>
        <li><strong>Thú cưng và vật phẩm học tập:</strong> Dữ liệu thú cưng hoặc vật phẩm (nếu tính năng này được bật trên hệ thống và bạn tham gia sử dụng).</li>
        <li><strong>Tin nhắn hỗ trợ:</strong> Nội dung bạn gửi cho quản trị viên qua mục <em>Tin Nhắn Hỗ Trợ</em> trên website.</li>
    </ul>
</section>

<section id="muc-dich-su-dung" class="policy-section">
    <h2>2. Mục đích sử dụng dữ liệu</h2>
    <ul>
        <li>Tạo, nhận diện và duy trì tài khoản học tập của bạn trên <?= htmlspecialchars($policy['site_name']) ?>.</li>
        <li>Kiểm tra quyền đăng nhập hợp lệ và giữ trạng thái đăng nhập thuận tiện khi chuyển trang.</li>
        <li>Lưu tiến độ nghe chép từng câu để bạn có thể quay lại học tiếp bất kỳ lúc nào.</li>
        <li>Tính điểm thưởng, lưu trữ khung ảnh đại diện đã đổi và thống kê quá trình rèn luyện của bạn.</li>
        <li>Cá nhân hóa hiển thị ảnh đại diện và hỗ trợ giải đáp thắc mắc khi bạn cần giúp đỡ.</li>
        <li>Phát hiện và ngăn chặn hành vi gian lận điểm hoặc sử dụng tài khoản trái phép.</li>
    </ul>
</section>

<section id="dang-nhap-google" class="policy-section">
    <h2>3. Quy định khi đăng nhập bằng Google</h2>
    <p>Khi bạn chọn nút <strong>Đăng nhập bằng Google</strong>, website thực hiện theo nguyên tắc tối thiểu thông tin:</p>
    <ul>
        <li><strong>Chỉ xin quyền cơ bản:</strong> Hệ thống chỉ nhận thông tin hồ sơ công khai cơ bản từ Google gồm tên hiển thị, địa chỉ email đã xác minh, ảnh đại diện (nếu có) và mã định danh tài khoản Google.</li>
        <li><strong>Không đọc dữ liệu cá nhân khác:</strong> Website <strong>không</strong> yêu cầu quyền xem hộp thư Gmail, tệp tin trên Google Drive, danh bạ hay lịch cá nhân của bạn.</li>
        <li><strong>Không lưu mật khẩu Google:</strong> Website không nhìn thấy và không bao giờ lưu giữ mật khẩu tài khoản Google của bạn.</li>
        <li><strong>Xác thực an toàn:</strong> Thẻ xác nhận từ Google được kiểm tra trực tiếp tại máy chủ của website và không lưu lộ trên bộ nhớ tạm của trình duyệt.</li>
        <li><strong>Không chia sẻ tùy tiện:</strong> Thông tin nhận từ Google chỉ dùng để tạo hoặc liên kết vào đúng tài khoản học tập của bạn trên <?= htmlspecialchars($policy['site_name']) ?>.</li>
    </ul>
</section>

<section id="bao-ve-du-lieu" class="policy-section">
    <h2>4. Cách bảo vệ dữ liệu</h2>
    <ul>
        <li><strong>Mã hóa mật khẩu và phiên đăng nhập:</strong> Mật khẩu được mã hóa an toàn trước khi lưu; phiên đăng nhập của bạn được bảo vệ bằng khóa riêng tư và giới hạn quyền truy cập theo đúng tài khoản.</li>
        <li><strong>Không bán hay công khai dữ liệu:</strong> Website không bán, cho thuê hay công khai email, lịch sử học tập hoặc nội dung tin nhắn hỗ trợ của bạn ra bên ngoài.</li>
        <li><strong>Phân quyền quản lý rõ ràng:</strong> Chỉ bạn mới xem được lịch sử học và khung ảnh đại diện của mình; quản trị viên chỉ tiếp cận nội dung tin nhắn hỗ trợ khi cần giải quyết yêu cầu của bạn.</li>
    </ul>
</section>

<section id="quyen-nguoi-dung" class="policy-section">
    <h2>5. Quyền của người dùng</h2>
    <p>Đối với dữ liệu cá nhân trên website, bạn luôn có các quyền sau:</p>
    <ul>
        <li><strong>Xem thông tin cá nhân:</strong> Xem tên tài khoản, điểm thưởng, khung ảnh đại diện và lịch sử luyện nghe trong trang tài khoản và mục Tiến độ &amp; Thống kê.</li>
        <li><strong>Yêu cầu chỉnh sửa thông tin:</strong> Tự đổi mật khẩu trong menu tài khoản hoặc liên hệ ban quản trị nếu cần điều chỉnh thông tin hiển thị.</li>
        <li><strong>Đăng xuất và yêu cầu xóa dữ liệu:</strong> Bạn có thể đăng xuất bất cứ lúc nào hoặc gửi yêu cầu xóa tài khoản và toàn bộ dữ liệu cá nhân liên quan qua trang <a href="<?= htmlspecialchars($policy['urls']['contact']) ?>">Liên hệ</a>.</li>
    </ul>
</section>

<section id="lien-he-rieng-tu" class="policy-section">
    <h2>6. Liên hệ về quyền riêng tư</h2>
    <p>Nếu có thắc mắc về cách xử lý thông tin cá nhân hoặc muốn gửi yêu cầu chỉnh sửa/xóa tài khoản, bạn có thể liên hệ theo thông tin sau:</p>
    <div class="policy-contact-box">
        <div><strong>Đơn vị vận hành:</strong> <?= htmlspecialchars($policy['operator_name']) ?></div>
        <div><strong>Email liên hệ:</strong> <?= htmlspecialchars($policy['contact_email']) ?></div>
        <div><strong>Địa chỉ:</strong> <?= htmlspecialchars($policy['operator_address']) ?></div>
        <div><strong>Hỗ trợ trực tiếp:</strong> Đăng nhập website → mở menu tài khoản góc trên bên phải → chọn <em>Tin Nhắn Hỗ Trợ</em>, hoặc xem tại trang <a href="<?= htmlspecialchars($policy['urls']['contact']) ?>">Liên hệ</a>.</div>
    </div>
</section>
<?php
$policyBodyHtml = ob_get_clean();
require __DIR__ . '/_layout.php';
