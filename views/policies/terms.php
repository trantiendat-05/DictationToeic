<?php
$policyHeading = 'Điều Khoản Sử Dụng';
$policySubtitle = 'Quy định về tạo tài khoản, hành vi sử dụng hợp lệ, điểm thưởng, khung avatar và xử lý vi phạm trên website TOEIC Dictation.';
$policyToc = [
    ['id' => 'gioi-thieu', 'label' => '1. Phạm vi áp dụng'],
    ['id' => 'quy-dinh-tai-khoan', 'label' => '2. Quy định tài khoản'],
    ['id' => 'quy-dinh-su-dung', 'label' => '3. Quy định sử dụng hợp lệ'],
    ['id' => 'diem-thuong-vat-pham', 'label' => '4. Điểm thưởng & vật phẩm'],
    ['id' => 'xu-ly-vi-pham', 'label' => '5. Xử lý vi phạm & chấm dứt'],
    ['id' => 'mien-tru-lien-he', 'label' => '6. Thay đổi điều khoản & liên hệ'],
];

ob_start();
?>
<section id="gioi-thieu" class="policy-section">
    <h2>1. Phạm vi áp dụng</h2>
    <p>
        Chào mừng bạn đến với <strong><?= htmlspecialchars($policy['site_name']) ?></strong> — nền tảng luyện nghe chép chính tả tiếng Anh trực tuyến.
        Khi đăng ký tài khoản hoặc sử dụng các tính năng trên website (bao gồm luyện nghe TOEIC, từ vựng, trò chơi thử thách,
        Frame Shop, thống kê học tập và hỗ trợ trực tuyến), bạn xác nhận đã đọc, hiểu và đồng ý tuân thủ các điều khoản dưới đây.
    </p>
    <p>
        Thông tin đơn vị vận hành: <strong><?= htmlspecialchars($policy['operator_name']) ?></strong>.
    </p>
</section>

<section id="quy-dinh-tai-khoan" class="policy-section">
    <h2>2. Quy định tài khoản</h2>
    <ul>
        <li><strong>Thông tin hợp lệ:</strong> Người dùng phải cung cấp thông tin đăng ký trung thực và hợp lệ (tên tài khoản theo quy chuẩn hệ thống hoặc tài khoản Google đã xác minh email).</li>
        <li><strong>Không sử dụng trái phép:</strong> Nghiêm cấm hành vi mạo danh, truy cập hoặc sử dụng tài khoản của người dùng khác khi chưa được sự cho phép.</li>
        <li><strong>Trách nhiệm bảo mật:</strong> Bạn chịu trách nhiệm bảo mật mật khẩu, phiên đăng nhập trên thiết bị cá nhân và mọi hoạt động phát sinh từ tài khoản của mình.</li>
        <li><strong>Quyền quản lý tài khoản:</strong> Bạn có thể chủ động đăng xuất khỏi phiên làm việc bất kỳ lúc nào hoặc gửi yêu cầu xóa tài khoản theo hướng dẫn tại trang <a href="<?= htmlspecialchars($policy['urls']['contact']) ?>">Liên hệ</a>.</li>
        <li><strong>Giới hạn quyền hạn:</strong> Website có quyền từ chối, tạm khóa hoặc hạn chế một phần hoặc toàn bộ tính năng của tài khoản có dấu hiệu vi phạm quy định.</li>
    </ul>
</section>

<section id="quy-dinh-su-dung" class="policy-section">
    <h2>3. Quy định sử dụng hợp lệ</h2>
    <p>Trong quá trình sử dụng <?= htmlspecialchars($policy['site_name']) ?>, người dùng cam kết <strong>không</strong> thực hiện các hành vi sau:</p>
    <ul>
        <li>Phá hoại, gây quá tải hạ tầng máy chủ hoặc làm gián đoạn khả năng truy cập bình thường của người dùng khác.</li>
        <li>Spam nội dung tin nhắn, tạo tài khoản hàng loạt hoặc gửi request tự động bất thường bằng bot/script.</li>
        <li>Sử dụng công cụ bên ngoài, giả mạo request hoặc can thiệp dữ liệu để tự cộng điểm, mở khóa khung avatar hoặc thay đổi kết quả học tập.</li>
        <li>Dò quét, khai thác lỗ hổng bảo mật, vượt qua cơ chế xác thực JWT/CSRF hoặc truy cập trái phép dữ liệu của tài khoản khác.</li>
        <li>Sử dụng website hoặc hệ thống tin nhắn hỗ trợ cho bất kỳ mục đích vi phạm pháp luật hoặc quấy rối nào.</li>
    </ul>
</section>

<section id="diem-thuong-vat-pham" class="policy-section">
    <h2>4. Quy định điểm thưởng và vật phẩm</h2>
    <ul>
        <li><strong>Nguồn điểm hợp lệ:</strong> Điểm thưởng được ghi nhận tại máy chủ thông qua các hoạt động học tập thực tế (như luyện nghe chép câu TOEIC, hoàn thành bài nghe, tham gia thử thách Sound Quiz / Sentence Puzzle và các tính năng tương tác hợp lệ khác khi được kích hoạt).</li>
        <li><strong>Mục đích sử dụng:</strong> Điểm thưởng được dùng để đổi khung avatar trong Cửa Hàng Khung Avatar (Frame Shop) và các vật phẩm nội bộ thuộc hệ sinh thái website (nếu được mở trên hệ thống).</li>
        <li><strong>Không có giá trị tiền mặt:</strong> Điểm thưởng, khung avatar và vật phẩm ảo không phải tiền tệ, không có giá trị quy đổi thành tiền mặt, hiện vật hay tài sản tài chính dưới bất kỳ hình thức nào.</li>
        <li><strong>Cấm giao dịch trái phép:</strong> Nghiêm cấm mua bán, trao đổi, tặng cho hoặc chuyển nhượng điểm thưởng, khung avatar hay tài khoản giữa các cá nhân.</li>
        <li><strong>Lưu trữ và điều chỉnh:</strong> Các khung avatar đã đổi được lưu trực tiếp theo tài khoản trong cơ sở dữ liệu MySQL. Website có quyền cân chỉnh công thức điểm hoặc giá đổi khung khi cần thiết để đảm bảo tính công bằng và vận hành ổn định.</li>
    </ul>
    <p class="policy-inline-note">
        Xem chi tiết cách tính điểm và xử lý điểm bất thường tại <a href="<?= htmlspecialchars($policy['urls']['rewards']) ?>">Chính sách điểm thưởng</a>.
    </p>
</section>

<section id="xu-ly-vi-pham" class="policy-section">
    <h2>5. Xử lý vi phạm và tạm khóa tài khoản</h2>
    <p>Khi phát hiện dấu hiệu gian lận điểm, spam hoặc phá hoại hệ thống, ban quản trị có thể áp dụng từng bước hoặc ngay lập tức các biện pháp sau tùy mức độ:</p>
    <ol>
        <li><strong>Nhắc nhở / Thu hồi dữ liệu sai lệch:</strong> Xóa hoặc trừ lại phần điểm thưởng, khung avatar hay bản ghi học tập phát sinh từ hành vi gian lận hoặc lỗi kỹ thuật.</li>
        <li><strong>Hạn chế tính năng:</strong> Tạm ngưng quyền tham gia thử thách, đổi thưởng hoặc gửi tin nhắn hỗ trợ.</li>
        <li><strong>Tạm khóa hoặc chấm dứt tài khoản:</strong> Khóa quyền đăng nhập vĩnh viễn đối với các trường hợp cố tình khai thác lỗ hổng, tái phạm hoặc gây ảnh hưởng nghiêm trọng tới hệ thống.</li>
    </ol>
</section>

<section id="mien-tru-lien-he" class="policy-section">
    <h2>6. Tuyên bố miễn trừ, cập nhật điều khoản &amp; liên hệ</h2>
    <p>
        Website được cung cấp theo hiện trạng phục vụ học tập cá nhân; mọi dữ liệu bài nghe và học liệu tiếng Anh thuộc quyền sở hữu của các chủ thể tương ứng.
        Website có thể cập nhật nội dung Điều khoản sử dụng theo sự phát triển của các tính năng thực tế; phiên bản và ngày cập nhật mới nhất luôn được công bố ở đầu trang này.
    </p>
    <p>
        Nếu có thắc mắc hoặc khiếu nại liên quan đến điều khoản, vui lòng xem hướng dẫn tại trang <a href="<?= htmlspecialchars($policy['urls']['contact']) ?>">Liên hệ</a>.
    </p>
</section>
<?php
$policyBodyHtml = ob_get_clean();
require __DIR__ . '/_layout.php';
