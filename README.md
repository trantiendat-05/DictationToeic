# DictaFlow - Nền Tảng Luyện Nghe Chép Chính Tả Đề Thi Thật 2026

> **Giao diện:** Nền trắng tối giản (#FFFFFF), **tuyệt đối không bo viền (`border-radius: 0px`)**, chia ô tương ứng từng từ (Word-by-word Boxes), hỗ trợ gợi ý từng ô thông minh, tập trung 100% vào các đề thi thật 2026 (Test 1 đến Test 8).

---

## 1. CÁCH CHẠY DỰ ÁN (RẤT ĐƠN GIẢN)

### Cách 1: Chạy bằng 1-Click (Khuyên Dùng)
1. Mở thư mục dự án `E:\ai`.
2. **Nhấp đúp chuột (Double-click)** vào file **`run.bat`**.
3. Cửa sổ màu đen sẽ khởi động server và **tự động mở trình duyệt web** tại địa chỉ:
   👉 **http://localhost:8000**

---

### Cách 2: Chạy bằng PowerShell / Terminal
Mở PowerShell tại thư mục `E:\ai` và dán lệnh sau:

```powershell
& "E:\Xampp\php\php.exe" -S localhost:8000 -t public
```

Sau đó mở trình duyệt web truy cập:
👉 **http://localhost:8000**

---

## 2. CÁC TÍNH NĂNG VÀ CÁCH SỬ DỤNG

1. **Chọn bài luyện tập**:
   - Trên trang chủ, bạn có thể lọc nhanh theo đề: **Test 1, Test 2, Test 3, ..., Test 8**.
   - Bấm nút **`Bắt Đầu Luyện Chép ➔`** ở bài Part 1 (Mô tả tranh) hoặc Part 2 (Hỏi & Đáp).

2. **Giao diện gõ chính tả chia ô từng từ (Word-by-word Boxes)**:
   - Mỗi từ trong câu có 1 ô nhập liệu vuông vắn riêng.
   - Bấm **`▶ Nghe câu`** (hoặc phím **`Ctrl + Space`**) để nghe đoạn audio tương ứng.
   - Khi gõ xong 1 từ, nhấn phím **`Space` (Dấu cách)** để **tự động nhảy sang ô tiếp theo**.
   - Khi ô hiện tại rỗng, bấm **`Backspace`** để **tự động lùi về ô trước**.
   - Nhấn **`Enter`** để kiểm tra câu.

3. **Chức năng Gợi Ý Từng Ô (Progressive Hint)**:
   - Khi gặp từ khó, bấm nút **`💡 Gợi ý`** (hoặc phím tắt **`Alt + H`**).
   - Hệ thống tự động tìm ô đầu tiên bạn chưa nhập hoặc nhập sai, điền từ chuẩn và tự động focus sang ô kế tiếp.

4. **Đã loại bỏ chữ cái A, B, C**:
   - Cả âm thanh và văn bản chép đều đã được cắt chính xác sau các tiền tố `A.`, `B.`, `C.`, `D.`.
   - Bạn chỉ cần nghe và gõ nội dung câu thực tế.

---

## 3. CẤU TRÚC DỰ ÁN

```text
E:\ai\
├── AUDIO/                    # Kho audio đề thi thật từ Test 1 đến Test 10
│   ├── Test 1/ (E26-T01-01.mp3 ...)
│   └── ...
├── data/
│   └── dictation.sqlite      # Cơ sở dữ liệu SQLite lưu trữ bài học & lịch sử
├── controllers/
│   ├── AudioStreamer.php     # Endpoint stream audio hỗ trợ tua/lùi nhanh (Range HTTP)
│   ├── LessonController.php   # Quản lý danh sách bài học & chi tiết
│   ├── PracticeController.php # Xử lý luyện tập & lưu kết quả
│   └── StatsController.php    # Quản lý lịch sử và thống kê
├── models/
│   ├── Lesson.php
│   └── PracticeRecord.php
├── public/
│   ├── index.php             # Router chính
│   ├── css/style.css         # Giao diện nền trắng, góc vuông sắc nét
│   └── js/dictation-engine.js# Engine chia ô từng từ, âm thanh mốc thời gian, gợi ý từng ô
├── views/
│   ├── home.php              # Trang chủ lọc đề Test 1 - 8
│   ├── practice.php          # Giao diện chép chính tả theo ô từ
│   └── stats.php             # Lịch sử tiến độ
├── import_toeic_audio.py     # Script AI Whisper trích xuất & làm sạch audio
├── run.bat                   # File khởi chạy 1-click
└── README.md
```
