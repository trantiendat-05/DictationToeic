<?php
$pageTitle = 'Đăng Ký Tài Khoản';
require __DIR__ . '/../layouts/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <span class="auth-badge">THÀNH VIÊN MỚI</span>
            <h1 class="auth-title">Đăng Ký Tài Khoản</h1>
            <p class="auth-subtitle">Tạo tài khoản chỉ với 2 thông tin đơn giản để vào làm bài và lưu tiến độ vĩnh viễn.</p>
        </div>

        <?php if (!empty($notice)): ?>
            <div class="alert alert-warning" role="alert">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?= htmlspecialchars($notice) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="/dang-ky" method="POST" class="auth-form" id="formRegister">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthService::getCsrfToken()) ?>">
            <?php if (!empty($redirect)): ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="username" class="form-label">Tên Tài Khoản</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Nhập tên tài khoản" required autocomplete="username" autofocus>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Mật Khẩu</label>
                <div class="password-input-wrapper">
                    <input type="password" id="password" name="password" class="form-control" placeholder="•••••••• (từ 6 ký tự)" required autocomplete="new-password">
                    <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('password', this)" aria-label="Hiện/Ẩn mật khẩu">
                        <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="password_confirm" class="form-label">Xác Nhận Mật Khẩu</label>
                <div class="password-input-wrapper">
                    <input type="password" id="password_confirm" name="password_confirm" class="form-control" placeholder="••••••••" required autocomplete="new-password">
                    <button type="button" class="btn-toggle-password" onclick="togglePasswordVisibility('password_confirm', this)" aria-label="Hiện/Ẩn mật khẩu">
                        <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </button>
                </div>
            </div>

            <div class="auth-terms-group">
                <label class="auth-terms-label" for="agree_terms">
                    <input type="checkbox" id="agree_terms" name="agree_terms" value="1" required>
                    <span>
                        Tôi đã đọc và đồng ý với
                        <a href="/dieu-khoan-su-dung" target="_blank" rel="noopener noreferrer" class="auth-link">Điều khoản sử dụng</a>
                        và
                        <a href="/chinh-sach-quyen-rieng-tu" target="_blank" rel="noopener noreferrer" class="auth-link">Chính sách quyền riêng tư</a>.
                    </span>
                </label>
                <div id="registerTermsError" class="auth-terms-error" style="display:none;">
                    Vui lòng đánh dấu đồng ý với Điều khoản sử dụng và Chính sách quyền riêng tư trước khi đăng ký.
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-auth-submit">TẠO TÀI KHOẢN & VÀO HỌC NGAY</button>
        </form>

        <?php
        $googleAuthContext = 'register';
        require __DIR__ . '/_google_signin.php';
        ?>

        <div class="auth-footer">
            <p>Đã có tài khoản? <a href="/dang-nhap<?= !empty($redirect) ? '?redirect=' . urlencode($redirect) : '' ?>" class="auth-link">Đăng nhập ngay</a></p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const formReg = document.getElementById('formRegister');
    const agreeCb = document.getElementById('agree_terms');
    const termsErr = document.getElementById('registerTermsError');
    if (formReg && agreeCb) {
        formReg.addEventListener('submit', function(e) {
            if (!agreeCb.checked) {
                e.preventDefault();
                if (termsErr) termsErr.style.display = 'block';
                agreeCb.focus();
            }
        });
        agreeCb.addEventListener('change', function() {
            if (agreeCb.checked && termsErr) {
                termsErr.style.display = 'none';
            }
        });
    }
});

function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;
    } else {
        input.type = 'password';
        btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
    }
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
