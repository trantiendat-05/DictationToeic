<?php
/**
 * Shared Google Identity Services Sign-In Component
 * Used by both login.php and register.php without duplicating logic.
 */
require_once __DIR__ . '/../../services/GoogleAuthService.php';
require_once __DIR__ . '/../../services/AuthService.php';

$googleClientId = GoogleAuthService::getClientId();
$googleCsrfToken = AuthService::getCsrfToken();
$googleRedirect = $redirect ?? '';
$googleContextLabel = ($googleAuthContext ?? 'login') === 'register' ? 'signup_with' : 'signin_with';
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

        <script src="https://accounts.google.com/gsi/client" async defer></script>
        <script>
        (function() {
            const clientId = <?= json_encode($googleClientId) ?>;
            const csrfToken = <?= json_encode($googleCsrfToken) ?>;
            const redirectTarget = <?= json_encode($googleRedirect) ?>;
            const buttonTextMode = <?= json_encode($googleContextLabel) ?>;
            const hostEl = document.getElementById('googleSignInHost');
            const errorEl = document.getElementById('googleAuthError');
            const statusEl = document.getElementById('googleAuthStatus');
            let isSubmitting = false;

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

                isSubmitting = true;
                if (errorEl) errorEl.style.display = 'none';
                if (statusEl) statusEl.style.display = 'block';

                try {
                    const metaCsrf = document.querySelector('meta[name="csrf-token"]');
                    const activeCsrf = (metaCsrf && metaCsrf.content) ? metaCsrf.content : csrfToken;

                    const res = await fetch('/api/auth/google', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': activeCsrf
                        },
                        body: JSON.stringify({
                            credential: response.credential,
                            redirect: redirectTarget
                        })
                    });
                    const data = await res.json();
                    if (data && data.success) {
                        window.location.href = data.redirect || '/luyen-nghe';
                        return;
                    }
                    showGoogleError((data && data.message) ? data.message : 'Xác thực Google thất bại.');
                } catch (err) {
                    showGoogleError('Không thể kết nối máy chủ để xác thực tài khoản Google.');
                } finally {
                    isSubmitting = false;
                }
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
</div>
