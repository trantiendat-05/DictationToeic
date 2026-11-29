<?php
$policyHeading = 'Điều Khoản Sử Dụng';
$policySubtitle = 'Quy định dành cho người học khi tạo tài khoản, luyện tập, tích lũy điểm thưởng, đổi khung ảnh đại diện và sử dụng website TOEIC Dictation.';
$policyToc = [
    ['id' => 'gioi-thieu', 'label' => '1. Phạm vi áp dụng'],
    ['id' => 'quy-dinh-tai-khoan', 'label' => '2. Quy định tài khoản'],
    ['id' => 'quy-dinh-su-dung', 'label' => '3. Quy định sử dụng'],
    ['id' => 'diem-thuong-vat-pham', 'label' => '4. Điểm thưởng & vật phẩm'],
    ['id' => 'xu-ly-vi-pham', 'label' => '5. Xử lý vi phạm'],
    ['id' => 'mien-tru-lien-he', 'label' => '6. Cập nhật & liên hệ'],
];

ob_start();
?>
<section id="gioi-thieu" class="policy-section">
    <h2>1. Phạm vi áp dụng</h2>
    <p>
        Chào mừng bạn đến với <strong><?= htmlspecialchars($policy['site_name']) ?></strong> — nền tảng luyện nghe chép chính tả tiếng Anh trực tuyến.
        Khi đăng ký tài khoản hoặc sử dụng các tính năng học tập trên website (luyện nghe, từ vựng, trò chơi luyện tập, cửa hàng khung ảnh đại diện, thống kê tiến độ và tin nhắn hỗ trợ),
        bạn xác nhận đã đọc và đồng ý tuân thủ các quy định dưới đây.
    </p>
    <p>
        Đơn vị quản lý website: <strong><?= htmlspecialchars($policy['operator_name']) ?></strong>.
    </p>
</section>

<section id="quy-dinh-tai-khoan" class="policy-section">
    <h2>2. Quy định về tài khoản</h2>
    <ul>
        <li><strong>Thông tin hợp lệ:</strong> Người dùng cần cung cấp thông tin đăng ký trung thực và hợp lệ (tên tài khoản hợp lệ hoặc tài khoản Google chính chủ).</li>
        <li><strong>Không dùng tài khoản người khác:</strong> Không được phép sử dụng, mạo danh hoặc truy cập trái phép vào tài khoản của người dùng khác.</li>
        <li><strong>Tự bảo vệ tài khoản:</strong> Bạn có trách nhiệm giữ bí mật mật khẩu, đăng xuất khi dùng thiết bị công cộng và tự chịu trách nhiệm với các hoạt động phát sinh từ tài khoản của mình.</li>
        <li><strong>Quyền đăng xuất và xóa tài khoản:</strong> Bạn có thể đăng xuất khỏi website bất kỳ lúc nào hoặc gửi yêu cầu xóa tài khoản theo hướng dẫn tại trang <a href="<?= htmlspecialchars($policy['urls']['contact']) ?>">Liên hệ</a>.</li>
        <li><strong>Quyền hạn chế của website:</strong> Website có quyền hạn chế tính năng hoặc tạm khóa tài khoản nếu phát hiện dấu hiệu vi phạm quy định.</li>
    </ul>
</section>

<section id="quy-dinh-su-dung" class="policy-section">
    <h2>3. Quy định sử dụng hợp lệ</h2>
    <p>Khi sử dụng <?= htmlspecialchars($policy['site_name']) ?>, người dùng cam kết <strong>không</strong> thực hiện các hành vi sau:</p>
    <ul>
        <li>Phá hoại, gây nghẽn hoặc làm ảnh hưởng đến hoạt động ổn định của website.</li>
        <li>Gửi tin nhắn rác hoặc gửi lượt truy cập tự động hàng loạt làm quá tải hệ thống.</li>
        <li>Sử dụng phần mềm, công cụ bên ngoài hoặc thủ thuật gian lận để tự cộng điểm hay thay đổi kết quả học tập.</li>
        <li>Tìm cách can thiệp, lợi dụng lỗi kỹ thuật để truy cập dữ liệu hoặc quyền hạn không thuộc về mình.</li>
        <li>Sử dụng website hoặc mục tin nhắn hỗ trợ cho các hành vi vi phạm pháp luật hoặc quấy rối người khác.</li>
    </ul>
</section>

<section id="diem-thuong-vat-pham" class="policy-section">
    <h2>4. Quy định điểm thưởng và vật phẩm</h2>
    <ul>
        <li><strong>Cách tích lũy hợp lệ:</strong> Điểm thưởng được hệ thống cộng khi bạn hoàn thành câu luyện nghe, hoàn thành bài nghe hoặc tham gia các trò chơi học tập trên website.</li>
        <li><strong>Phạm vi sử dụng:</strong> Điểm thưởng chỉ dùng để đổi khung ảnh đại diện trong cửa hàng của website và các vật phẩm học tập nội bộ (khi được mở trên hệ thống).</li>
        <li><strong>Không có giá trị tiền mặt:</strong> Điểm thưởng, khung ảnh đại diện và vật phẩm trên website không phải tiền thật và không thể quy đổi thành tiền mặt hay quà tặng bên ngoài.</li>
        <li><strong>Không mua bán, chuyển nhượng:</strong> Không được phép mua bán, trao đổi hoặc chuyển điểm, khung ảnh đại diện hay tài khoản cho người khác dưới mọi hình thức.</li>
        <li><strong>Lưu trữ và điều chỉnh:</strong> Các khung ảnh đại diện bạn đã đổi sẽ được lưu gắn liền với tài khoản của bạn. Website có quyền điều chỉnh mức điểm thưởng hoặc giá đổi vật phẩm khi cần thiết để đảm bảo công bằng.</li>
    </ul>
    <p class="policy-inline-note">
        Bạn có thể xem hướng dẫn chi tiết cách tính điểm tại <a href="<?= htmlspecialchars($policy['urls']['rewards']) ?>">Chính sách điểm thưởng</a>.
    </p>
</section>

<section id="xu-ly-vi-pham" class="policy-section">
    <h2>5. Quy định xử lý vi phạm</h2>
    <p>Nếu phát hiện tài khoản có hành vi gian lận điểm, gửi tin nhắn rác hoặc gây hại cho website, ban quản trị có thể áp dụng các biện pháp sau tùy theo mức độ:</p>
    <ol>
        <li><strong>Nhắc nhở và thu hồi:</strong> Thu hồi phần điểm thưởng hoặc khung ảnh đại diện có được từ gian lận hay lỗi kỹ thuật.</li>
        <li><strong>Hạn chế quyền sử dụng:</strong> Tạm ngưng quyền tham gia trò chơi tính điểm, đổi khung ảnh đại diện hoặc gửi tin nhắn hỗ trợ.</li>
        <li><strong>Tạm khóa hoặc khóa vĩnh viễn:</strong> Khóa quyền đăng nhập đối với các trường hợp cố tình tái phạm hoặc vi phạm nghiêm trọng.</li>
    </ol>
</section>

<section id="mien-tru-lien-he" class="policy-section">
    <h2>6. Cập nhật điều khoản &amp; liên hệ</h2>
    <p>
        Website được xây dựng nhằm mục đích hỗ trợ tự học tiếng Anh; nội dung bài nghe và ngữ liệu thuộc bản quyền của các đơn vị sở hữu tương ứng.
        Nội dung Điều khoản sử dụng có thể được cập nhật theo các tính năng mới của website, kèm ngày cập nhật hiển thị rõ ở đầu trang.
    </p>
    <p>
        Mọi thắc mắc hoặc góp ý, vui lòng xem tại trang <a href="<?= htmlspecialchars($policy['urls']['contact']) ?>">Liên hệ</a>.
    </p>
</section>
<?php
$policyBodyHtml = ob_get_clean();
require __DIR__ . '/_layout.php';
