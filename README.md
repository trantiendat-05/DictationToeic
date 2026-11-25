# DictaFlow - Nền Tảng Luyện Nghe Chép Chính Tả Đề Thi Thật 2026

> **Giao diện:** Nền trắng tối giản (#FFFFFF), **tuyệt đối không bo viền (`border-radius: 0px`)**, chia ô tương ứng từng từ (Word-by-word Boxes), hỗ trợ gợi ý từng ô thông minh, tập trung 100% vào các đề thi thật 2026 (Test 1 đến Test 8).

---

## 1. CÁCH CHẠY DỰ ÁN

### Cách 1: Chạy bằng 1-Click (Khuyên Dùng từ Windows)
1. Mở thư mục dự án `E:\ai` trên **File Explorer** của Windows (trong trình soạn thảo có thể click chuột phải vào khoảng trống thư mục $\rightarrow$ chọn **Reveal in File Explorer** hoặc phím tắt `Shift + Alt + R`).
2. **Nhấp đúp chuột (Double-click)** vào file **`run.bat`**.
3. Cửa sổ dòng lệnh sẽ khởi động server và **tự động mở trình duyệt web** tại địa chỉ:
   👉 **http://localhost:8000**

> [!NOTE]
> Nếu bạn đang ở trong VS Code / Antigravity, việc nhấp đúp vào `run.bat` ở thanh thư mục bên trái chỉ mở file để xem code. Hãy dùng **Cách 2** bên dưới nếu muốn chạy trực tiếp trong trình soạn thảo.

---

### Cách 2: Chạy trực tiếp từ Terminal / PowerShell
Mở Terminal trong trình soạn thảo (`Ctrl + ` `) hoặc PowerShell tại thư mục `E:\ai`:

```powershell
# Chạy file run.bat (lưu ý phải có dấu .\ ở đầu trên PowerShell)
.\run.bat
```

Hoặc chạy trực tiếp bằng lệnh PHP XAMPP:
```powershell
& "E:\Xampp\php\php.exe" -S localhost:8000 -t public
```

Sau đó mở trình duyệt web truy cập:
👉 **http://localhost:8000**

---

### Cách 3: Chạy bằng Docker
Nếu bạn muốn chạy bằng Docker:
```bash
docker build -t dictaflow .
docker run -p 8000:80 dictaflow
```
Truy cập: 👉 **http://localhost:8000**

---

## 2. CÁC TÍNH NĂNG VÀ CÁCH SỬ DỤNG

1. **Kho bài luyện nghe Series 2026 & 2023**:
   - Trên trang chủ, bạn có thể lọc nhanh theo đề: **Test 1, Test 2, Test 3, ..., Test 8**.
   - Bấm nút **`Bắt Đầu Luyện Chép ➔`** ở bài Part 1 (Mô tả tranh) hoặc Part 2 (Hỏi & Đáp).

2. **Tự Tạo Bài Luyện Chép Từ Văn Bản Bất Kỳ (`/create`)**:
   - Dán bất kỳ đoạn văn bản tiếng Anh nào từ báo chí (BBC, CNN), truyện hoặc tài liệu học.
   - Hệ thống tự động phân tách câu, hỗ trợ cấu hình cấp độ (A1 đến C2) và tạo thành bài tập chép chính tả ngay lập tức.

3. **Giao diện gõ chính tả chia ô từng từ (Word-by-word Boxes)**:
   - Mỗi từ trong câu có 1 ô nhập liệu vuông vắn riêng.
   - Bấm **`▶ Nghe câu`** (hoặc phím tắt **`Ctrl + Space`**) để nghe đoạn audio tương ứng.
   - Khi gõ xong 1 từ, nhấn phím **`Space` (Dấu cách)** để **tự động nhảy sang ô tiếp theo**.
   - Khi ô hiện tại rỗng, bấm **`Backspace`** để **tự động lùi về ô trước**.
   - Nhấn **`Enter`** để kiểm tra câu.

4. **Chức năng Gợi Ý Từng Ô (Progressive Hint)**:
   - Khi gặp từ khó, bấm nút **`💡 Gợi ý`** (hoặc phím tắt **`Alt + H`**).
   - Hệ thống tự động tìm ô đầu tiên bạn chưa nhập hoặc nhập sai, điền từ chuẩn và tự động focus sang ô kế tiếp.

5. **Theo dõi Tiến Độ & Thống Kê (`/stats`)**:
   - Lưu trữ lịch sử luyện tập, tỷ lệ chính xác (Accuracy %), số từ đã gõ và thời gian hoàn thành theo từng bài.

6. **Đã loại bỏ chữ cái A, B, C**:
   - Cả âm thanh và văn bản chép đều đã được cắt chính xác sau các tiền tố `A.`, `B.`, `C.`, `D.`.
   - Bạn chỉ cần tập trung nghe và gõ nội dung câu thực tế.

---

## 3. CẤU TRÚC DỰ ÁN

```text
E:\ai\
├── AUDIO/                    # Kho audio đề thi thật từ Test 1 đến Test 10
├── AUDIO_CLIPS/              # Các đoạn audio cắt nhỏ theo từng câu
├── config/
│   └── database.php          # Cấu hình kết nối cơ sở dữ liệu MySQL (Engine chính thức)
├── data/
│   ├── mysql_schema.sql      # Schema và dữ liệu seed đầy đủ cho MySQL
│   └── ets_2023.sql          # Seed bài luyện Series 2023 cho MySQL
├── controllers/
│   ├── AudioStreamer.php     # Endpoint stream audio hỗ trợ tua/lùi nhanh (Range HTTP)
│   ├── LessonController.php   # Quản lý danh sách, chi tiết & tạo bài học mới
│   ├── PracticeController.php # Xử lý luyện tập & lưu kết quả
│   └── StatsController.php    # Quản lý lịch sử và thống kê tiến độ
├── models/
│   ├── Lesson.php
│   └── PracticeRecord.php
├── public/
│   ├── index.php             # Router chính điều hướng các trang
│   ├── css/style.css         # Giao diện nền trắng, góc vuông sắc nét
│   └── js/dictation-engine.js# Engine chia ô từng từ, âm thanh mốc thời gian, gợi ý từng ô
├── views/
│   ├── layouts/
│   │   ├── header.php        # Header giao diện dùng chung
│   │   └── footer.php        # Footer giao diện dùng chung
│   ├── home.php              # Trang chủ lọc đề Test 1 - 8
│   ├── practice.php          # Giao diện chép chính tả theo ô từ
│   ├── create.php            # Giao diện tự tạo bài học từ văn bản bất kỳ
│   └── stats.php             # Lịch sử tiến độ & bảng thống kê
├── Dockerfile                # File cấu hình container Docker
├── bin/rebuild_2023_perfect.py # Script AI Whisper tách & đồng bộ audio 2023
├── run.bat                   # File khởi chạy 1-click (tự mở trình duyệt)
└── README.md
```
