<?php
$policyHeading = 'Chính Sách Điểm Thưởng';
$policySubtitle = 'Giải thích minh bạch cách kiếm điểm, quy đổi khung avatar trong Frame Shop, quy tắc cho các tính năng mở rộng và xử lý gian lận.';
$policyToc = [
    ['id' => 'cach-kiem-diem', 'label' => '1. Cách kiếm điểm thực tế'],
    ['id' => 'su-dung-diem', 'label' => '2. Sử dụng điểm & Frame Shop'],
    ['id' => 'lucky-pet-rules', 'label' => '3. Quy tắc Lucky Listening & Pet English'],
    ['id' => 'khong-duoc-cong', 'label' => '4. Trường hợp không được cộng điểm'],
    ['id' => 'xu-ly-loi-gian-lan', 'label' => '5. Xử lý lỗi hệ thống & gian lận'],
];

ob_start();
?>
<section id="cach-kiem-diem" class="policy-section">
    <h2>1. Cách kiếm điểm thực tế trên hệ thống</h2>
    <p>Điểm thưởng trên <strong><?= htmlspecialchars($policy['site_name']) ?></strong> được tính và lưu hoàn toàn tại backend MySQL (<code>user_point_logs</code>) từ các hoạt động học tập và trò chơi hợp lệ khi bạn đã đăng nhập:</p>
    <ul>
        <li><strong>Luyện nghe chép câu TOEIC:</strong> Khi kiểm tra từng câu trong bài luyện nghe, bạn được cộng <strong>+10 điểm</strong> nếu độ chính xác câu đạt từ <strong>80% trở lên</strong>, hoặc <strong>+5 điểm</strong> nếu đạt từ <strong>60% đến 79%</strong>. Mỗi câu trong cùng một bài học chỉ được ghi nhận điểm thưởng tối đa <strong>1 lần</strong>.</li>
        <li><strong>Hoàn thành bài luyện nghe:</strong> Khi kết thúc toàn bộ bài nghe (<code>/api/save-record</code>), hệ thống ghi nhận điểm thưởng bổ sung tương ứng số từ bạn gõ chính xác trong lần hoàn thành đó.</li>
        <li><strong>Thử thách tương tác:</strong> Khi hoàn thành các màn chơi <strong>Sound Quiz</strong> và <strong>Sentence Puzzle</strong>, số điểm đạt được (<code>game_records.score</code>) được đồng bộ trực tiếp vào tổng điểm khả dụng của tài khoản.</li>
    </ul>
</section>

<section id="su-dung-diem" class="policy-section">
    <h2>2. Cách sử dụng điểm &amp; Quy tắc Cửa Hàng Khung Avatar</h2>
    <ul>
        <li><strong>Số dư khả dụng:</strong> Số điểm hiện tại bằng tổng điểm hợp lệ đã tích lũy trừ đi tổng điểm đã dùng để đổi khung/vật phẩm.</li>
        <li><strong>Đổi khung avatar (Frame Shop):</strong> Bạn chỉ có thể đổi khung khi số dư khả dụng lớn hơn hoặc bằng giá niêm yết của khung (hiện gồm 8 khung với mức giá từ <code>100</code> đến <code>1.500</code> điểm).</li>
        <li><strong>Không mua trùng &amp; không âm điểm:</strong> Hệ thống kiểm tra giao dịch trên MySQL bằng khóa giao dịch; mỗi khung chỉ đổi 1 lần, không bị trừ điểm trùng và không cho phép số dư xuống dưới <code>0</code>.</li>
        <li><strong>Trang bị &amp; tháo khung tự do:</strong> Khung đã sở hữu thuộc về tài khoản của bạn vĩnh viễn cho đến khi bạn xóa tài khoản; bạn có thể trang bị hoặc tháo khung bất kỳ lúc nào mà không tốn thêm điểm.</li>
        <li><strong>Không hoàn đổi / Không tiền mặt:</strong> Điểm đã dùng để đổi khung thành công sẽ không hoàn lại và không quy đổi thành tiền mặt hay quà tặng ngoài website.</li>
    </ul>
</section>

<section id="lucky-pet-rules" class="policy-section">
    <h2>3. Quy tắc Lucky Listening &amp; Pet English</h2>
    <p class="policy-inline-note">
        <strong>Lưu ý hiện trạng triển khai:</strong> Các tính năng <em>Lucky Listening</em> và <em>Pet English</em> nằm trong lộ trình tính năng mở rộng của website. Khi từng tính năng được mở chính thức, các quy tắc nền tảng dưới đây sẽ được áp dụng đồng thời với bảng thông số chi tiết cập nhật tại trang này:
    </p>
    <ul>
        <li><strong>Phần thưởng Lucky Listening:</strong> Lượt tham gia, tỷ lệ nhận thưởng và giới hạn điểm mỗi ngày (nếu có) được kiểm soát hoàn toàn tại máy chủ; chỉ các lượt hoàn thành bài nghe hợp lệ mới được tính điều kiện tham gia.</li>
        <li><strong>Vật phẩm Pet English:</strong> Các vật phẩm chăm sóc hoặc trang trí thú cưng (khi tính năng được kích hoạt) đổi bằng điểm hoặc nhận từ sự kiện học tập chỉ sử dụng nội bộ trong tài khoản của bạn, không có giá trị quy đổi tiền mặt và không chuyển nhượng giữa các tài khoản.</li>
    </ul>
</section>

<section id="khong-duoc-cong" class="policy-section">
    <h2>4. Các trường hợp không được cộng điểm</h2>
    <ul>
        <li>Người dùng chưa đăng nhập hoặc phiên đăng nhập đã hết hạn.</li>
        <li>Câu luyện nghe có độ chính xác dưới <strong>60%</strong> hoặc không có từ nào gõ đúng.</li>
        <li>Gửi lại hoặc làm lại cùng một câu trong bài học đã được cộng điểm trước đó (hệ thống chống cộng trùng theo <code>lesson_id</code> và chỉ số câu).</li>
        <li>Request thiếu hoặc sai mã xác thực JWT / CSRF hoặc gửi dữ liệu thiếu trường bắt buộc.</li>
        <li>Phát hiện thao tác gửi request hàng loạt bất thường, sử dụng script tự động hoặc công cụ can thiệp kết quả.</li>
    </ul>
</section>

<section id="xu-ly-loi-gian-lan" class="policy-section">
    <h2>5. Xử lý điểm nhận được do lỗi hệ thống hoặc gian lận</h2>
    <ul>
        <li><strong>Điểm phát sinh do lỗi kỹ thuật:</strong> Nếu lỗi phần mềm dẫn đến cộng sai hoặc nhân đôi điểm, quản trị viên có quyền điều chỉnh lại đúng số dư thực tế và thu hồi khung/vật phẩm được đổi bằng phần điểm sai lệch đó.</li>
        <li><strong>Hành vi gian lận cố ý:</strong> Toàn bộ điểm thưởng và vật phẩm phát sinh từ gian lận sẽ bị hủy bỏ; tài khoản vi phạm có thể bị đặt lại điểm về <code>0</code>, hạn chế quyền truy cập Frame Shop / Thử thách hoặc khóa tài khoản theo <a href="<?= htmlspecialchars($policy['urls']['terms']) ?>">Điều khoản sử dụng</a>.</li>
    </ul>
</section>
<?php
$policyBodyHtml = ob_get_clean();
require __DIR__ . '/_layout.php';
