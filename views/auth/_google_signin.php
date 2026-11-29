<?php
/**
 * Shared Google Identity Services Sign-In Component
 * Used by both login.php and register.php without duplicating logic.
 * Enforces explicit Terms & Privacy consent rather than silently assuming acceptance.
 */
require_once __DIR__ . '/../../services/GoogleAuthService.php';
require_once __DIR__ . '/../../services/AuthService.php';

$googleClientId = GoogleAuthService::getClientId();
$googleCsrfToken = AuthService::getCsrfToken();
$googleRedirect = $redirect ?? '';
$googleContext = $googleAuthContext ?? 'login';
$googleContextLabel = $googleContext === 'register' ? 'signup_with' : 'signin_with';
?>

<div class="auth-divider"><span>hoặc</span></div>

<div class="google-signin-section">
    <div id="googleAuthError" class="alert alert-danger google-auth-alert" role="alert" style="display:none;"></div>

    <?php if ($googleClientId !== ''): ?>
        <div id="googleSignInHost" class="google-btn-host">
            <div class="google-btn-skeleton">Đang tải nút Đăng nhập bằng Google...</div>
        </div>
        <div id="googleAuthStatus" class="google-auth-status" style="display:none;">
            Đang xác thực tài khoản Google...
        </div>

        <!-- Khung xác nhận Điều khoản & Chính sách khi tài khoản Google mới chưa xác nhận trước -->
        <div id="googleConsentBox" class="google-consent-box" style="display:none;">
            <div class="google-consent-title">Xác nhận Điều khoản cho tài khoản Google</div>
            <p class="google-consent-desc">
                Tài khoản <strong id="googleConsentEmail"></strong> cần xác nhận đồng ý các chính sách trước khi tạo hoặc liên kết tài khoản học tập:
            </p>
            <label class="auth-terms-label" for="googleConsentCheckbox">
                <input type="checkbox" id="googleConsentCheckbox">
                <span>
                    Tôi đã đọc và đồng ý với
                    <a href="/dieu-khoan-su-dung" target="_blank" rel="noopener noreferrer" class="auth-link">Điều khoản sử dụng</a>
                    và
                    <a href="/chinh-sach-quyen-rieng-tu" target="_blank" rel="noopener noreferrer" class="auth-link">Chính sách quyền riêng tư</a>.
                </span>
            </label>
            <button type="button" class="btn btn-primary btn-auth-submit" id="btnConfirmGoogleConsent" style="margin-top:10px;">
                ĐỒNG Ý &amp; HOÀN TẤT ĐĂNG NHẬP
            </button>
        </div>

        <script src="https://accounts.google.com/gsi/client" async defer></script>
        <script>
        (function() {
            const clientId = <?= json_encode($googleClientId) ?>;
            const csrfToken = <?= json_encode($googleCsrfToken) ?>;
            const redirectTarget = <?= json_encode($googleRedirect) ?>;
            const authContext = <?= json_encode($googleContext) ?>;
            const buttonTextMode = <?= json_encode($googleContextLabel) ?>;
            const hostEl = document.getElementById('googleSignInHost');
            const errorEl = document.getElementById('googleAuthError');
            const statusEl = document.getElementById('googleAuthStatus');
            const consentBox = document.getElementById('googleConsentBox');
            const consentEmailEl = document.getElementById('googleConsentEmail');
            const consentCheckbox = document.getElementById('googleConsentCheckbox');
            const btnConfirmConsent = document.getElementById('btnConfirmGoogleConsent');
            const registerAgreeCheckbox = document.getElementById('agree_terms');
            const registerTermsErr = document.getElementById('registerTermsError');
            let isSubmitting = false;

            function getActiveCsrf() {
                const metaCsrf = document.querySelector('meta[name="csrf-token"]');
                return (metaCsrf && metaCsrf.content) ? metaCsrf.content : csrfToken;
            }

            function showGoogleError(msg) {
                if (statusEl) statusEl.style.display = 'none';
                if (!errorEl) return;
                errorEl.textContent = msg || 'Đăng nhập bằng Google thất bại. Vui lòng thử lại.';
                errorEl.style.display = 'flex';
            }

            async function handleGoogleCredentialResponse(response) {
                if (isSubmitting) return;
                if (!response || !response.credential) {
                    showGoogleError('Không nhận được mã xác thực từ Google.');
                    return;
                }

                // Nếu đang ở trang Đăng ký, bắt buộc người dùng phải đánh dấu checkbox đồng ý điều khoản trước
                const preAccepted = Boolean(registerAgreeCheckbox && registerAgreeCheckbox.checked);
                if (authContext === 'register' && registerAgreeCheckbox && !preAccepted) {
                    if (registerTermsErr) registerTermsErr.style.display = 'block';
                    showGoogleError('Vui lòng đánh dấu đồng ý với Điều khoản sử dụng và Chính sách quyền riêng tư trước khi đăng ký bằng Google.');
                    registerAgreeCheckbox.focus();
                    return;
                }

                isSubmitting = true;
                if (errorEl) errorEl.style.display = 'none';
                if (consentBox) consentBox.style.display = 'none';
                if (statusEl) statusEl.style.display = 'block';

                try {
                    const res = await fetch('/api/auth/google', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': getActiveCsrf()
                        },
                        body: JSON.stringify({
                            credential: response.credential,
                            redirect: redirectTarget,
                            terms_accepted: preAccepted
                        })
                    });
                    const data = await res.json();
                    if (data && data.success) {
                        window.location.href = data.redirect || '/luyen-nghe';
                        return;
                    }
                    if (data && data.requires_terms_consent) {
                        if (statusEl) statusEl.style.display = 'none';
                        if (consentEmailEl) consentEmailEl.textContent = data.email || '';
                        if (consentCheckbox) consentCheckbox.checked = false;
                        if (consentBox) consentBox.style.display = 'block';
                        return;
                    }
                    showGoogleError((data && data.message) ? data.message : 'Xác thực Google thất bại.');
                } catch (err) {
                    showGoogleError('Không thể kết nối máy chủ để xác thực tài khoản Google.');
                } finally {
                    isSubmitting = false;
                }
            }

            if (btnConfirmConsent && consentCheckbox) {
                btnConfirmConsent.addEventListener('click', async () => {
                    if (!consentCheckbox.checked) {
                        showGoogleError('Bạn phải đánh dấu đồng ý với Điều khoản sử dụng và Chính sách quyền riêng tư để tiếp tục.');
                        consentCheckbox.focus();
                        return;
                    }
                    if (isSubmitting) return;
                    isSubmitting = true;
                    btnConfirmConsent.disabled = true;
                    if (errorEl) errorEl.style.display = 'none';
                    if (statusEl) statusEl.style.display = 'block';

                    try {
                        const res = await fetch('/api/auth/google-confirm-consent', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': getActiveCsrf()
                            },
                            body: JSON.stringify({ terms_accepted: true })
                        });
                        const data = await res.json();
                        if (data && data.success) {
                            window.location.href = data.redirect || '/luyen-nghe';
                            return;
                        }
                        showGoogleError((data && data.message) ? data.message : 'Không thể xác nhận điều khoản.');
                    } catch (err) {
                        showGoogleError('Mất kết nối máy chủ khi xác nhận điều khoản.');
                    } finally {
                        isSubmitting = false;
                        btnConfirmConsent.disabled = false;
                    }
                });
            }

            function initGoogleButton() {
                if (!window.google || !window.google.accounts || !window.google.accounts.id || !hostEl) {
                    return false;
                }
                hostEl.innerHTML = '';
                window.google.accounts.id.initialize({
                    client_id: clientId,
                    callback: handleGoogleCredentialResponse,
                    auto_select: false,
                    cancel_on_tap_outside: true
                });
                const btnWidth = Math.min(Math.max(hostEl.clientWidth || 340, 240), 380);
                window.google.accounts.id.renderButton(hostEl, {
                    type: 'standard',
                    theme: 'outline',
                    size: 'large',
                    text: buttonTextMode,
                    shape: 'rectangular',
                    logo_alignment: 'left',
                    width: btnWidth,
                    locale: 'vi'
                });
                return true;
            }

            let attempts = 0;
            const timer = setInterval(() => {
                attempts++;
                if (initGoogleButton()) {
                    clearInterval(timer);
                } else if (attempts >= 50) {
                    clearInterval(timer);
                    if (hostEl) {
                        hostEl.innerHTML = '<div class="google-btn-disabled">Không tải được Google Identity Services. Vui lòng kiểm tra kết nối mạng.</div>';
                    }
                }
            }, 100);
        })();
        </script>
    <?php else: ?>
        <button type="button" class="google-btn-disabled" disabled title="Khai báo biến môi trường GOOGLE_CLIENT_ID để kích hoạt">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.11-2.96l-3.88-3.05c-1.08.72-2.45 1.16-4.23 1.16-3.25 0-6-2.19-6.98-5.15H1.01v3.14C3.03 21.14 7.21 24 12 24z"/>
                <path fill="#FBBC05" d="M5.02 14c-.25-.72-.39-1.49-.39-2.29s.14-1.57.39-2.29V6.28H1.01C.37 7.55 0 8.98 0 10.71s.37 3.16 1.01 4.43L5.02 14z"/>
                <path fill="#EA4335" d="M12 4.75c1.79 0 3.4.62 4.67 1.82l3.5-3.5C18.07 1.19 15.29 0 12 0 7.21 0 3.03 2.86 1.01 6.86l4.01 3.14C6 6.94 8.75 4.75 12 4.75z"/>
            </svg>
            <span>Đăng nhập bằng Google (chưa cấu hình GOOGLE_CLIENT_ID)</span>
        </button>
    <?php endif; ?>

    <p class="google-policy-note">
        Xem <a href="/dieu-khoan-su-dung" target="_blank" rel="noopener noreferrer" class="auth-link">Điều khoản sử dụng</a>,
        <a href="/chinh-sach-quyen-rieng-tu" target="_blank" rel="noopener noreferrer" class="auth-link">Chính sách quyền riêng tư</a> và
        <a href="/chinh-sach-diem-thuong" target="_blank" rel="noopener noreferrer" class="auth-link">Chính sách điểm thưởng</a>.
    </p>
</div>
