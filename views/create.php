<?php
$pageTitle = 'Tự Tạo Bài Luyện Chép Chính Tả';
require __DIR__ . '/layouts/header.php';
?>

<div class="container">
    <div style="max-width:760px;margin:40px auto 80px;">
        <div style="margin-bottom:24px;border-bottom:2px solid var(--border-dark);padding-bottom:16px;">
            <a href="index.php" style="font-size:0.8rem;text-transform:uppercase;color:var(--text-muted);letter-spacing:0.5px;">
                ← Quay lại danh sách bài học
            </a>
            <h1 style="font-size:1.8rem;font-weight:900;text-transform:uppercase;margin-top:6px;">
                Tự Tạo Bài Luyện Chép Chính Tả
            </h1>
            <p style="color:var(--text-secondary);font-size:0.95rem;">
                Dán bất kỳ đoạn văn tiếng Anh nào vào khung bên dưới (từ bài báo BBC, CNN, sách truyện hoặc tài liệu luyện thi). Hệ thống sẽ tự động phân tách câu, tạo giọng đọc chuẩn bản xứ và chuyển thành bài luyện nghe chép ngay lập tức.
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background:var(--incorrect-bg);border:1px solid var(--incorrect-color);padding:12px 16px;color:var(--incorrect-color);margin-bottom:20px;font-weight:600;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="index.php?route=store" method="POST" class="card card-solid" style="padding:32px;">
            <div style="margin-bottom:20px;">
                <label style="display:block;font-size:0.85rem;font-weight:700;text-transform:uppercase;margin-bottom:6px;">
                    Tiêu đề bài học *
                </label>
                <input type="text" name="title" required placeholder="Ví dụ: Tin Tức Công Nghệ: Sự Phát Triển Của Trí Tuệ Nhân Tạo" autofocus>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
                <div>
                    <label style="display:block;font-size:0.85rem;font-weight:700;text-transform:uppercase;margin-bottom:6px;">
                        Cấp độ khó
                    </label>
                    <select name="level">
                        <option value="A1">A1 - Mới bắt đầu</option>
                        <option value="A2">A2 - Sơ cấp</option>
                        <option value="B1" selected>B1 - Trung cấp</option>
                        <option value="B2">B2 - Trung cấp trên</option>
                        <option value="C1">C1 - Nâng cao</option>
                        <option value="C2">C2 - Thành thạo</option>
                    </select>
                </div>

                <div>
                    <label style="display:block;font-size:0.85rem;font-weight:700;text-transform:uppercase;margin-bottom:6px;">
                        Chủ đề / Danh mục
                    </label>
                    <select name="category_id">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block;font-size:0.85rem;font-weight:700;text-transform:uppercase;margin-bottom:6px;">
                    Mô tả tóm tắt
                </label>
                <input type="text" name="description" placeholder="Vài dòng tóm tắt ngắn về ngữ cảnh hoặc chủ đề bài nghe...">
            </div>

            <div style="margin-bottom:24px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <label style="font-size:0.85rem;font-weight:700;text-transform:uppercase;">
                        Đoạn văn tiếng Anh cần luyện nghe *
                    </label>
                    <span id="contentCounter" style="font-size:0.75rem;font-family:var(--font-mono);color:var(--text-muted);">
                        0 từ
                    </span>
                </div>
                <textarea id="lessonContent" name="content" required rows="7" placeholder="Dán đoạn văn tiếng Anh vào đây. Hệ thống sẽ tự động tách từng câu theo dấu câu (. ? !)..."></textarea>
            </div>

            <div style="display:flex;gap:12px;align-items:center;">
                <button type="submit" class="btn btn-primary btn-lg" style="flex:1;">
                    Tạo Bài Luyện Nghe Ngay ➔
                </button>
                <a href="index.php" class="btn btn-lg">
                    Hủy bỏ
                </a>
            </div>
        </form>
    </div>
</div>

<script>
    const textarea = document.getElementById('lessonContent');
    const counter = document.getElementById('contentCounter');
    textarea.addEventListener('input', () => {
        const words = textarea.value.trim().split(/\s+/).filter(Boolean);
        counter.textContent = words.length + ' từ';
    });
</script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
