    document.addEventListener('DOMContentLoaded', () => {
        // Sticky header shadow khi cuộn trang
        const siteHeader = document.getElementById('siteHeader');
        if (siteHeader) {
            const syncStickyHeader = () => {
                siteHeader.classList.toggle('is-scrolled', window.scrollY > 8);
            };
            syncStickyHeader();
            window.addEventListener('scroll', syncStickyHeader, { passive: true });
        }

        // Xử lý bật tắt Mobile Menu Drawer
        const toggleBtn = document.getElementById('btnMobileMenuToggle');
        const drawer = document.getElementById('mobileNavDrawer');
        const backdrop = document.getElementById('mobileNavBackdrop');
        const closeBtn = document.getElementById('btnDrawerClose');

        const openMenu = () => {
            if (drawer && backdrop) {
                drawer.classList.add('open');
                backdrop.classList.add('open');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
                document.body.style.overflow = 'hidden';
            }
        };

        const closeMenu = () => {
            if (drawer && backdrop) {
                drawer.classList.remove('open');
                backdrop.classList.remove('open');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            }
        };

        if (toggleBtn) toggleBtn.addEventListener('click', openMenu);
        if (closeBtn) closeBtn.addEventListener('click', closeMenu);
        if (backdrop) backdrop.addEventListener('click', closeMenu);
        if (drawer) {
            drawer.querySelectorAll('.mobile-nav-item').forEach(item => {
                item.addEventListener('click', () => {
                    closeMenu();
                });
            });
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawer && drawer.classList.contains('open')) {
                closeMenu();
            }
        });

        // Xử lý bật tắt Dropdown Menu của User
        const userBtn = document.getElementById('btnUserDropdown');
        const userMenu = document.getElementById('userDropdownMenu');
        if (userBtn && userMenu) {
            userBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                userMenu.classList.toggle('show');
                const entMenu = document.querySelector('.entertainment-dropdown-menu');
                if (entMenu) entMenu.classList.remove('show');
            });
            document.addEventListener('click', (e) => {
                if (!userMenu.contains(e.target) && !userBtn.contains(e.target)) {
                    userMenu.classList.remove('show');
                }
            });
        }

        // Xử lý bật tắt Dropdown Menu Giải Trí (Entertainment)
        const entDropdown = document.getElementById('entertainmentDropdown');
        if (entDropdown) {
            const entTrigger = entDropdown.querySelector('.nav-dropdown-trigger');
            const entMenu = entDropdown.querySelector('.nav-dropdown-menu');
            if (entTrigger && entMenu) {
                entTrigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    entMenu.classList.toggle('show');
                    if (userMenu) userMenu.classList.remove('show');
                });
                document.addEventListener('click', (e) => {
                    if (!entMenu.contains(e.target) && !entTrigger.contains(e.target)) {
                        entMenu.classList.remove('show');
                    }
                });
            }
        }

        // Xử lý Modal Đổi Mật Khẩu
        const modalBackdrop = document.getElementById('modalChangePwBackdrop');
        const modalDialog = document.getElementById('modalChangePwDialog');
        const btnOpenModal = document.getElementById('btnOpenChangePassword');
        const btnOpenModalMobile = document.getElementById('btnMobileChangePassword');
        const btnCloseModal = document.getElementById('btnCloseChangePwModal');
        const btnCancelModal = document.getElementById('btnCancelChangePwModal');
        const formChangePw = document.getElementById('formChangePassword');
        const changePwAlert = document.getElementById('changePwAlert');

        const openChangePwModal = () => {
            if (userMenu) userMenu.classList.remove('show');
            closeMenu();
            if (modalBackdrop && modalDialog) {
                modalBackdrop.style.display = 'block';
                modalDialog.style.display = 'flex';
                if (changePwAlert) changePwAlert.style.display = 'none';
                if (formChangePw) formChangePw.reset();
            }
        };

        const closeChangePwModal = () => {
            if (modalBackdrop && modalDialog) {
                modalBackdrop.style.display = 'none';
                modalDialog.style.display = 'none';
            }
        };

        if (btnOpenModal) btnOpenModal.addEventListener('click', openChangePwModal);
        if (btnOpenModalMobile) btnOpenModalMobile.addEventListener('click', openChangePwModal);
        if (btnCloseModal) btnCloseModal.addEventListener('click', closeChangePwModal);
        if (btnCancelModal) btnCancelModal.addEventListener('click', closeChangePwModal);
        if (modalBackdrop) modalBackdrop.addEventListener('click', closeChangePwModal);

        if (formChangePw) {
            formChangePw.addEventListener('submit', async (e) => {
                e.preventDefault();
                const cur = document.getElementById('modal_current_password').value;
                const nxt = document.getElementById('modal_new_password').value;
                const cfm = document.getElementById('modal_confirm_password').value;

                if (!cur || !nxt || !cfm) {
                    showChangePwAlert('Vui lòng điền đầy đủ các thông tin.', 'danger');
                    return;
                }
                if (nxt.length < 6) {
                    showChangePwAlert('Mật khẩu mới phải từ 6 ký tự trở lên.', 'danger');
                    return;
                }
                if (nxt !== cfm) {
                    showChangePwAlert('Xác nhận mật khẩu mới không khớp.', 'danger');
                    return;
                }

                const submitBtn = document.getElementById('btnSubmitChangePw');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    const res = await fetch('/api/change-password', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': csrfMeta ? csrfMeta.content : ''
                        },
                        body: JSON.stringify({ current_password: cur, new_password: nxt, confirm_password: cfm })
                    });
                    const data = await res.json();
                    if (data.success) {
                        showChangePwAlert(data.message || 'Đổi mật khẩu thành công!', 'success');
                        setTimeout(() => {
                            closeChangePwModal();
                        }, 1200);
                    } else {
                        showChangePwAlert(data.message || 'Không thể đổi mật khẩu.', 'danger');
                    }
                } catch (err) {
                    showChangePwAlert('Có lỗi xảy ra, vui lòng thử lại.', 'danger');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }

        function showChangePwAlert(msg, type) {
            if (!changePwAlert) return;
            changePwAlert.className = `alert alert-${type}`;
            changePwAlert.innerHTML = `<span>${msg}</span>`;
            changePwAlert.style.display = 'flex';
        }

        if (window.APP_CONFIG && window.APP_CONFIG.isAuthenticated) {
        // ==============================================
        // XỬ LÝ CHAT MODAL (USER & ADMIN) TRÊN MENU XỔ XUỐNG
        // ==============================================
        const isCurrentAdmin = Boolean(window.APP_CONFIG && window.APP_CONFIG.isAdmin);
        const chatModalBackdrop = document.getElementById('modalSupportChatBackdrop');
        const chatModalDialog = document.getElementById('modalSupportChatDialog');
        const btnOpenChat = document.getElementById('btnOpenSupportChat');
        const btnMobileOpenChat = document.getElementById('btnMobileOpenSupportChat');
        const btnCloseChat = document.getElementById('btnCloseSupportChatModal');
        const btnUserDropdownEl = document.getElementById('btnUserDropdown');
        const headerUnreadDot = document.getElementById('headerUnreadDot');
        const mobileToggleUnreadDot = document.getElementById('mobileToggleUnreadDot');
        const dropdownChatUnread = document.getElementById('dropdownChatUnread');
        const mobileChatUnread = document.getElementById('mobileChatUnread');
        const modalChatStatusPill = document.getElementById('modalChatStatusPill');
        const chatToastBanner = document.getElementById('chatToastBanner');
        const chatToastTitle = document.getElementById('chatToastTitle');
        const chatToastText = document.getElementById('chatToastText');
        const chatToastBody = document.getElementById('chatToastBody');
        const btnChatToastOpen = document.getElementById('btnChatToastOpen');
        const btnChatToastClose = document.getElementById('btnChatToastClose');
        const btnUserNewMsgJump = document.getElementById('btnUserNewMsgJump');
        const btnAdminNewMsgJump = document.getElementById('btnAdminNewMsgJump');

        const baseDocumentTitle = document.title;
        let activeAdminUserId = null;
        let activeAdminUserName = '';
        let isChatModalOpen = false;
        let lastUserRenderSig = '';
        let lastAdminRenderSig = '';
        let seenUserMsgIds = new Set();
        let seenAdminMsgIds = new Set();
        let lastKnownUnreadCount = 0;
        let lastNotifiedMsgKey = '';
        let hasCompletedInitialPoll = false;
        let toastDismissTimer = null;
        let toastTargetUserId = null;
        let toastTargetUsername = '';

        function playChatNotificationChime() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;
                [587.33, 880].forEach((freq, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.11);
                    gain.gain.setValueAtTime(0.0001, now + idx * 0.11);
                    gain.gain.exponentialRampToValueAtTime(0.08, now + idx * 0.11 + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.24);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + idx * 0.11);
                    osc.stop(now + idx * 0.11 + 0.26);
                });
            } catch (e) {}
        }

        function hideChatToast() {
            if (chatToastBanner) chatToastBanner.style.display = 'none';
            if (toastDismissTimer) {
                clearTimeout(toastDismissTimer);
                toastDismissTimer = null;
            }
        }

        function showChatToast(title, snippet, targetUserId = null, targetUsername = '') {
            if (!chatToastBanner) return;
            toastTargetUserId = targetUserId;
            toastTargetUsername = targetUsername;
            if (chatToastTitle) chatToastTitle.textContent = title || 'Tin nhắn mới';
            if (chatToastText) chatToastText.textContent = snippet || 'Nhấn để xem chi tiết hội thoại.';
            chatToastBanner.style.display = 'flex';
            if (toastDismissTimer) clearTimeout(toastDismissTimer);
            toastDismissTimer = setTimeout(hideChatToast, 6500);
        }

        function openChatFromToast() {
            const uid = toastTargetUserId;
            const uname = toastTargetUsername;
            hideChatToast();
            openSupportChatModal();
            if (isCurrentAdmin && uid) {
                setTimeout(() => selectAdminUser(uid, uname || ('user_' + uid), true), 120);
            }
        }

        if (btnChatToastOpen) btnChatToastOpen.addEventListener('click', openChatFromToast);
        if (chatToastBody) chatToastBody.addEventListener('click', openChatFromToast);
        if (btnChatToastClose) btnChatToastClose.addEventListener('click', hideChatToast);

        function getMessagesSignature(messages) {
            if (!Array.isArray(messages)) return '';
            return messages.map(m => `${m.id}:${m.is_read}:${(m.message || '').length}`).join('|');
        }

        function isNearChatBottom(container) {
            if (!container) return true;
            return (container.scrollHeight - container.scrollTop - container.clientHeight) < 80;
        }

        function scrollChatToBottom(container) {
            if (!container) return;
            requestAnimationFrame(() => {
                container.scrollTop = container.scrollHeight;
            });
        }

        function parseChatDate(dateStr) {
            if (!dateStr) return new Date();
            const raw = String(dateStr).trim();
            if (/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}$/.test(raw)) {
                return new Date(raw.replace(' ', 'T') + '+07:00');
            }
            const parsed = new Date(raw.replace(/-/g, '/'));
            return isNaN(parsed.getTime()) ? new Date() : parsed;
        }

        function formatChatBubbleTime(dateStr) {
            return parseChatDate(dateStr).toLocaleTimeString('vi-VN', {
                hour: '2-digit',
                minute: '2-digit',
                timeZone: 'Asia/Ho_Chi_Minh'
            });
        }

        function formatChatListTime(dateStr) {
            if (!dateStr) return '';
            const d = parseChatDate(dateStr);
            if (isNaN(d.getTime())) return '';
            const fmt = (opt) => new Intl.DateTimeFormat('vi-VN', { ...opt, timeZone: 'Asia/Ho_Chi_Minh' }).format(d);
            const nowKey = new Intl.DateTimeFormat('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric', timeZone: 'Asia/Ho_Chi_Minh' }).format(new Date());
            const dateKey = fmt({ day: '2-digit', month: '2-digit', year: 'numeric' });
            return (dateKey === nowKey) ? fmt({ hour: '2-digit', minute: '2-digit' }) : fmt({ day: '2-digit', month: '2-digit' });
        }

        function autoResizeChatTextarea(el) {
            if (!el) return;
            el.style.overflowY = 'hidden';
            el.style.height = 'auto';
            if (el.offsetParent === null) {
                el.style.height = '44px';
                return;
            }
            const borderOffset = (el.offsetHeight - el.clientHeight) || 2;
            const maxH = 132;
            const nextH = Math.min(Math.max(el.scrollHeight + borderOffset, 44), maxH);
            el.style.height = nextH + 'px';
            el.style.overflowY = (el.scrollHeight + borderOffset > maxH) ? 'auto' : 'hidden';
        }

        function syncChatSubmitButton(inputEl, btnEl, isSubmitting = false) {
            if (!inputEl || !btnEl) return;
            const hasContent = inputEl.value.trim().length > 0;
            btnEl.disabled = isSubmitting || !hasContent;
            btnEl.classList.toggle('is-ready', !isSubmitting && hasContent);
        }

        function bindChatInputControls(inputEl, btnEl) {
            if (!inputEl || !btnEl) return;
            const handleSync = () => {
                autoResizeChatTextarea(inputEl);
                syncChatSubmitButton(inputEl, btnEl);
            };
            handleSync();
            ['input', 'keyup', 'change', 'compositionend'].forEach(evt => {
                inputEl.addEventListener(evt, handleSync);
            });
            inputEl.addEventListener('paste', () => setTimeout(handleSync, 0));
        }

        function updateUnreadBadges(count) {
            const num = parseInt(count) || 0;
            lastKnownUnreadCount = num;
            if (num > 0) {
                if (btnUserDropdownEl) btnUserDropdownEl.classList.add('has-unread-alert');
                if (headerUnreadDot) headerUnreadDot.style.display = 'inline-block';
                if (mobileToggleUnreadDot) mobileToggleUnreadDot.style.display = 'block';
                if (btnOpenChat) btnOpenChat.classList.add('has-unread-row');
                if (btnMobileOpenChat) btnMobileOpenChat.classList.add('has-unread-row');
                if (dropdownChatUnread) {
                    dropdownChatUnread.textContent = num;
                    dropdownChatUnread.style.display = 'inline-block';
                }
                if (mobileChatUnread) {
                    mobileChatUnread.textContent = num;
                    mobileChatUnread.style.display = 'inline-block';
                }
                if (modalChatStatusPill) {
                    modalChatStatusPill.className = 'chat-status-pill pill-unread';
                    modalChatStatusPill.textContent = isCurrentAdmin ? (num + ' tin chưa đọc') : (num + ' phản hồi mới');
                }
                document.title = `(${num}) Tin nhắn mới • ${baseDocumentTitle}`;
            } else {
                if (btnUserDropdownEl) btnUserDropdownEl.classList.remove('has-unread-alert');
                if (headerUnreadDot) headerUnreadDot.style.display = 'none';
                if (mobileToggleUnreadDot) mobileToggleUnreadDot.style.display = 'none';
                if (btnOpenChat) btnOpenChat.classList.remove('has-unread-row');
                if (btnMobileOpenChat) btnMobileOpenChat.classList.remove('has-unread-row');
                if (dropdownChatUnread) dropdownChatUnread.style.display = 'none';
                if (mobileChatUnread) mobileChatUnread.style.display = 'none';
                if (modalChatStatusPill) {
                    modalChatStatusPill.className = 'chat-status-pill pill-all-read';
                    modalChatStatusPill.textContent = isCurrentAdmin ? 'Tất cả đã đọc' : 'Hỗ trợ trực tiếp';
                }
                document.title = baseDocumentTitle;
            }
        }

        function escapeChatHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML.replace(/\n/g, '<br>');
        }

        const openSupportChatModal = () => {
            if (userMenu) userMenu.classList.remove('show');
            closeMenu();
            if (chatModalBackdrop && chatModalDialog) {
                chatModalBackdrop.style.display = 'block';
                chatModalDialog.style.display = 'flex';
                document.body.style.overflow = 'hidden';
                isChatModalOpen = true;

                if (isCurrentAdmin) {
                    const layoutEl = document.getElementById('adminModalChatLayout');
                    if (layoutEl && window.innerWidth <= 768) {
                        layoutEl.classList.remove('is-mobile-chat-open');
                    }
                    loadAdminConversations(true);
                    requestAnimationFrame(() => {
                        autoResizeChatTextarea(adminMsgInput);
                        syncChatSubmitButton(adminMsgInput, btnAdminSubmit);
                    });
                } else {
                    loadUserChatMessages(true);
                    requestAnimationFrame(() => {
                        autoResizeChatTextarea(userMsgInput);
                        syncChatSubmitButton(userMsgInput, btnUserSubmit);
                    });
                }
            }
        };

        const closeSupportChatModal = () => {
            if (chatModalBackdrop && chatModalDialog) {
                chatModalBackdrop.style.display = 'none';
                chatModalDialog.style.display = 'none';
                document.body.style.overflow = '';
                isChatModalOpen = false;
            }
        };

        if (btnOpenChat) btnOpenChat.addEventListener('click', openSupportChatModal);
        if (btnMobileOpenChat) btnMobileOpenChat.addEventListener('click', openSupportChatModal);
        if (btnCloseChat) btnCloseChat.addEventListener('click', closeSupportChatModal);
        if (chatModalBackdrop) chatModalBackdrop.addEventListener('click', closeSupportChatModal);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isChatModalOpen) closeSupportChatModal();
        });

        // --- Phía User ---
        const userChatBox = document.getElementById('userModalChatMessages');
        const formUserSend = document.getElementById('formUserModalSend');
        const userMsgInput = document.getElementById('userModalInputText');
        const btnUserSubmit = document.getElementById('btnUserModalSubmit');

        bindChatInputControls(userMsgInput, btnUserSubmit);

        async function loadUserChatMessages(forceScroll = true) {
            if (!userChatBox) return;
            try {
                const res = await fetch('/api/messages');
                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch(pe) {
                    throw new Error('Phản hồi không đúng định dạng');
                }
                if (data.success && Array.isArray(data.messages)) {
                    renderUserMessages(data.messages, forceScroll);
                    updateUnreadBadges(0);
                } else {
                    userChatBox.innerHTML = `
                        <div class="empty-chat-state">
                            <p>${escapeChatHtml(data.message || 'Chưa thể tải tin nhắn.')}</p>
                            <button type="button" class="btn btn-outline btn-xs btn-chat-retry" style="margin-top:10px;border-radius:8px;">Thử Lại</button>
                        </div>
                    `;
                    const retryBtn = userChatBox.querySelector('.btn-chat-retry');
                    if (retryBtn) retryBtn.addEventListener('click', () => loadUserChatMessages(true));
                }
            } catch (e) {
                console.error(e);
                userChatBox.innerHTML = `
                    <div class="empty-chat-state">
                        <p>Không thể kết nối đến máy chủ.</p>
                        <button type="button" class="btn btn-outline btn-xs btn-chat-retry" style="margin-top:10px;border-radius:8px;">Thử Lại</button>
                    </div>
                `;
                const retryBtn = userChatBox.querySelector('.btn-chat-retry');
                if (retryBtn) retryBtn.addEventListener('click', () => loadUserChatMessages(true));
            }
        }

        if (userChatBox && btnUserNewMsgJump) {
            btnUserNewMsgJump.addEventListener('click', () => {
                btnUserNewMsgJump.style.display = 'none';
                scrollChatToBottom(userChatBox);
            });
            userChatBox.addEventListener('scroll', () => {
                if (isNearChatBottom(userChatBox)) btnUserNewMsgJump.style.display = 'none';
            });
        }

        function renderUserMessages(messages, forceScroll = false) {
            if (!userChatBox) return;
            const sig = getMessagesSignature(messages);
            if (!forceScroll && sig === lastUserRenderSig && userChatBox.children.length > 0) {
                return;
            }
            const shouldScroll = forceScroll || isNearChatBottom(userChatBox);
            const hasPreviousRender = seenUserMsgIds.size > 0;
            let hasNewIncoming = false;
            lastUserRenderSig = sig;

            userChatBox.innerHTML = '';
            if (messages.length === 0) {
                if (btnUserNewMsgJump) btnUserNewMsgJump.style.display = 'none';
                userChatBox.innerHTML = `
                    <div class="empty-chat-state">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        <p style="margin-top:8px;">Chưa có tin nhắn nào. Đặt câu hỏi về bài nghe hoặc tính năng để được hỗ trợ.</p>
                    </div>
                `;
                return;
            }

            messages.forEach(msg => {
                const isUser = (msg.sender_role === 'user');
                const msgIdStr = String(msg.id);
                const isNewArrival = hasPreviousRender && !seenUserMsgIds.has(msgIdStr) && !isUser;
                if (isNewArrival) hasNewIncoming = true;
                seenUserMsgIds.add(msgIdStr);

                const row = document.createElement('div');
                row.className = `chat-message-row ${isUser ? 'row-sent' : 'row-received'}`;
                row.setAttribute('data-msg-id', msg.id);
                const timeStr = formatChatBubbleTime(msg.created_at);
                const statusHtml = isUser ? `<div class="bubble-status">${parseInt(msg.is_read) === 1 ? '<span class="status-read">✓ Admin đã đọc</span>' : '<span class="status-sent">Đã gửi</span>'}</div>` : '';

                row.innerHTML = `
                    <div class="chat-bubble ${isUser ? 'bubble-user-sent' : 'bubble-admin-received'} ${isNewArrival ? 'is-new-arrival' : ''}">
                        <div class="bubble-header">
                            <span class="bubble-sender">${isUser ? 'Bạn' : 'Quản Trị Viên'}</span>
                            <span class="bubble-time">${timeStr}</span>
                        </div>
                        <div class="bubble-body">${escapeChatHtml(msg.message)}</div>
                        ${statusHtml}
                    </div>
                `;
                userChatBox.appendChild(row);
            });
            if (hasNewIncoming) {
                playChatNotificationChime();
            }
            if (shouldScroll) {
                if (btnUserNewMsgJump) btnUserNewMsgJump.style.display = 'none';
                scrollChatToBottom(userChatBox);
            } else if (hasNewIncoming && btnUserNewMsgJump) {
                btnUserNewMsgJump.style.display = 'inline-flex';
            }
        }

        if (formUserSend) {
            formUserSend.addEventListener('submit', async (e) => {
                e.preventDefault();
                const msg = userMsgInput.value.trim();
                if (!msg) return;

                userMsgInput.disabled = true;
                syncChatSubmitButton(userMsgInput, btnUserSubmit, true);
                btnUserSubmit.innerHTML = '<span>Đang gửi...</span>';

                try {
                    const res = await fetch('/api/messages/send', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ message: msg })
                    });
                    const text = await res.text();
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch(pe) {
                        throw new Error('Lỗi từ máy chủ (HTTP ' + res.status + ')');
                    }
                    if (data.success && data.message) {
                        const emptyNotice = userChatBox.querySelector('.empty-chat-state');
                        if (emptyNotice) emptyNotice.remove();

                        const row = document.createElement('div');
                        row.className = 'chat-message-row row-sent';
                        row.setAttribute('data-msg-id', data.message.id);
                        row.innerHTML = `
                            <div class="chat-bubble bubble-user-sent">
                                <div class="bubble-header">
                                    <span class="bubble-sender">Bạn</span>
                                    <span class="bubble-time">${formatChatBubbleTime(data.message.created_at)}</span>
                                </div>
                                <div class="bubble-body">${escapeChatHtml(data.message.message)}</div>
                                <div class="bubble-status"><span class="status-sent">Đã gửi</span></div>
                            </div>
                        `;
                        userChatBox.appendChild(row);
                        userMsgInput.value = '';
                        autoResizeChatTextarea(userMsgInput);
                        lastUserRenderSig = '';
                        scrollChatToBottom(userChatBox);
                    } else {
                        alert(data.message || 'Không thể gửi tin nhắn.');
                    }
                } catch (err) {
                    console.error(err);
                    alert(err.message || 'Lỗi kết nối khi gửi tin nhắn.');
                } finally {
                    userMsgInput.disabled = false;
                    btnUserSubmit.innerHTML = '<span>Gửi Tin Nhắn</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>';
                    syncChatSubmitButton(userMsgInput, btnUserSubmit, false);
                    userMsgInput.focus();
                }
            });

            if (userMsgInput) {
                userMsgInput.addEventListener('keydown', (e) => {
                    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                        e.preventDefault();
                        if (!btnUserSubmit.disabled) {
                            formUserSend.dispatchEvent(new Event('submit', { cancelable: true }));
                        }
                    }
                });
            }
        }

        // --- Phía Admin ---
        const adminChatLayout = document.getElementById('adminModalChatLayout');
        const btnAdminMobileBack = document.getElementById('btnAdminMobileBack');
        const adminUserListEl = document.getElementById('adminModalUserList');
        const adminChatBox = document.getElementById('adminModalChatMessages');
        const adminSelectedHeader = document.getElementById('adminSelectedUserHeader');
        const adminSelectedName = document.getElementById('adminSelectedUserName');
        const adminSelectedInfo = document.getElementById('adminSelectedUserInfo');
        const adminSelectedAvatar = document.getElementById('adminSelectedAvatar');
        const formAdminSend = document.getElementById('formAdminModalSend');
        const adminMsgInput = document.getElementById('adminModalInputText');
        const btnAdminSubmit = document.getElementById('btnAdminModalSubmit');

        if (btnAdminMobileBack && adminChatLayout) {
            btnAdminMobileBack.addEventListener('click', () => {
                adminChatLayout.classList.remove('is-mobile-chat-open');
            });
        }

        bindChatInputControls(adminMsgInput, btnAdminSubmit);

        async function loadAdminConversations(isInitialOpen = false) {
            if (!adminUserListEl) return;
            try {
                const res = await fetch('/api/messages/conversations');
                const data = await res.json();
                if (data.success && Array.isArray(data.conversations)) {
                    updateUnreadBadges(data.total_unread);
                    renderAdminConversations(data.conversations, isInitialOpen);
                }
            } catch (e) {
                console.error(e);
            }
        }

        function renderAdminConversations(conversations, isInitialOpen = false) {
            if (!adminUserListEl) return;
            adminUserListEl.innerHTML = '';
            if (conversations.length === 0) {
                adminUserListEl.innerHTML = '<div class="empty-conversations-notice"><p>Chưa có học viên nào gửi tin nhắn.</p></div>';
                return;
            }

            conversations.forEach(c => {
                const item = document.createElement('div');
                const isSelected = (activeAdminUserId === parseInt(c.user_id));
                const unread = parseInt(c.unread_count) || 0;
                item.className = `admin-user-item ${isSelected ? 'active' : ''} ${unread > 0 ? 'has-unread' : ''}`.trim();
                item.setAttribute('data-user-id', c.user_id);
                item.innerHTML = `
                    <div class="user-item-avatar">${(c.username || 'U').charAt(0).toUpperCase()}</div>
                    <div class="user-item-content">
                        <div class="user-item-top">
                            <span class="user-item-name">@${escapeChatHtml(c.username)}</span>
                            <span class="user-item-time">${formatChatListTime(c.last_message_at)}</span>
                        </div>
                        <div class="user-item-bottom">
                            <span class="user-item-snippet">${c.last_sender_role === 'admin' ? '<strong>Bạn:</strong> ' : ''}${escapeChatHtml((c.last_message || '').slice(0, 60))}</span>
                            ${unread > 0 ? `<span class="user-item-unread-badge">${unread}</span>` : ''}
                        </div>
                    </div>
                `;
                item.addEventListener('click', () => {
                    selectAdminUser(parseInt(c.user_id), c.username, true);
                });
                adminUserListEl.appendChild(item);
            });

            // Trên desktop tự chọn hội thoại đầu tiên; trên mobile giữ ở màn hình danh sách để người dùng chủ động chọn
            if (!activeAdminUserId && conversations.length > 0 && window.innerWidth > 768) {
                selectAdminUser(parseInt(conversations[0].user_id), conversations[0].username, false);
            }
        }

        async function selectAdminUser(userId, username, openMobilePanel = true) {
            const isSwitchingUser = activeAdminUserId !== userId;
            activeAdminUserId = userId;
            activeAdminUserName = username;
            if (isSwitchingUser) lastAdminRenderSig = '';

            if (openMobilePanel && adminChatLayout && window.innerWidth <= 768) {
                adminChatLayout.classList.add('is-mobile-chat-open');
            }

            // Highlight trong danh sách
            if (adminUserListEl) {
                adminUserListEl.querySelectorAll('.admin-user-item').forEach(el => {
                    if (parseInt(el.getAttribute('data-user-id')) === userId) {
                        el.classList.add('active');
                        el.classList.remove('has-unread');
                        const badge = el.querySelector('.user-item-unread-badge');
                        if (badge) badge.remove();
                    } else {
                        el.classList.remove('active');
                    }
                });
            }

            // Hiển thị header và form
            if (adminSelectedHeader) {
                adminSelectedHeader.style.display = 'flex';
                adminSelectedName.textContent = '@' + username;
                adminSelectedAvatar.textContent = username.charAt(0).toUpperCase();
                adminSelectedInfo.textContent = `Học viên #${userId}`;
            }
            if (formAdminSend) {
                formAdminSend.style.display = 'block';
                autoResizeChatTextarea(adminMsgInput);
                syncChatSubmitButton(adminMsgInput, btnAdminSubmit);
            }

            // Tải tin nhắn của user này và cuộn xuống cuối hội thoại
            try {
                const res = await fetch(`/api/messages?user_id=${userId}`);
                const data = await res.json();
                if (data.success && Array.isArray(data.messages)) {
                    renderAdminMessages(data.messages, username, true);
                    updateUnreadBadges(data.total_unread);
                }
            } catch (e) {
                console.error(e);
            }
        }

        if (adminChatBox && btnAdminNewMsgJump) {
            btnAdminNewMsgJump.addEventListener('click', () => {
                btnAdminNewMsgJump.style.display = 'none';
                scrollChatToBottom(adminChatBox);
            });
            adminChatBox.addEventListener('scroll', () => {
                if (isNearChatBottom(adminChatBox)) btnAdminNewMsgJump.style.display = 'none';
            });
        }

        function renderAdminMessages(messages, username, forceScroll = false) {
            if (!adminChatBox) return;
            const sig = getMessagesSignature(messages);
            if (!forceScroll && sig === lastAdminRenderSig && adminChatBox.children.length > 0) {
                return;
            }
            const shouldScroll = forceScroll || isNearChatBottom(adminChatBox);
            const hasPreviousRender = !forceScroll && seenAdminMsgIds.size > 0;
            let hasNewIncoming = false;
            lastAdminRenderSig = sig;

            adminChatBox.innerHTML = '';
            if (messages.length === 0) {
                if (btnAdminNewMsgJump) btnAdminNewMsgJump.style.display = 'none';
                adminChatBox.innerHTML = '<div class="empty-chat-state"><p>Chưa có tin nhắn nào trong hội thoại này.</p></div>';
                return;
            }

            messages.forEach(msg => {
                const isAdmin = (msg.sender_role === 'admin');
                const msgKey = `${activeAdminUserId}:${msg.id}`;
                const isNewArrival = hasPreviousRender && !seenAdminMsgIds.has(msgKey) && !isAdmin;
                if (isNewArrival) hasNewIncoming = true;
                seenAdminMsgIds.add(msgKey);

                const row = document.createElement('div');
                row.className = `chat-message-row ${isAdmin ? 'row-sent' : 'row-received'}`;
                row.setAttribute('data-msg-id', msg.id);
                const timeStr = formatChatBubbleTime(msg.created_at);
                const statusHtml = isAdmin ? `<div class="bubble-status">${parseInt(msg.is_read) === 1 ? '<span class="status-read">✓ Học viên đã đọc</span>' : '<span class="status-sent">Đã gửi</span>'}</div>` : '';

                row.innerHTML = `
                    <div class="chat-bubble ${isAdmin ? 'bubble-admin-sent' : 'bubble-user-received'} ${isNewArrival ? 'is-new-arrival' : ''}">
                        <div class="bubble-header">
                            <span class="bubble-sender">${isAdmin ? 'Bạn (Admin)' : ('@' + escapeChatHtml(username))}</span>
                            <span class="bubble-time">${timeStr}</span>
                        </div>
                        <div class="bubble-body">${escapeChatHtml(msg.message)}</div>
                        ${statusHtml}
                    </div>
                `;
                adminChatBox.appendChild(row);
            });
            if (hasNewIncoming) {
                playChatNotificationChime();
            }
            if (shouldScroll) {
                if (btnAdminNewMsgJump) btnAdminNewMsgJump.style.display = 'none';
                scrollChatToBottom(adminChatBox);
            } else if (hasNewIncoming && btnAdminNewMsgJump) {
                btnAdminNewMsgJump.style.display = 'inline-flex';
            }
        }

        if (formAdminSend) {
            formAdminSend.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!activeAdminUserId) return;
                const msg = adminMsgInput.value.trim();
                if (!msg) return;

                adminMsgInput.disabled = true;
                syncChatSubmitButton(adminMsgInput, btnAdminSubmit, true);
                btnAdminSubmit.innerHTML = '<span>Đang gửi...</span>';

                try {
                    const res = await fetch('/api/messages/send', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ user_id: activeAdminUserId, message: msg })
                    });
                    const text = await res.text();
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch(pe) {
                        throw new Error('Lỗi từ máy chủ (HTTP ' + res.status + ')');
                    }
                    if (data.success && data.message) {
                        const emptyNotice = adminChatBox.querySelector('.empty-chat-state');
                        if (emptyNotice) emptyNotice.remove();

                        const row = document.createElement('div');
                        row.className = 'chat-message-row row-sent';
                        row.setAttribute('data-msg-id', data.message.id);
                        row.innerHTML = `
                            <div class="chat-bubble bubble-admin-sent">
                                <div class="bubble-header">
                                    <span class="bubble-sender">Bạn (Admin)</span>
                                    <span class="bubble-time">${formatChatBubbleTime(data.message.created_at)}</span>
                                </div>
                                <div class="bubble-body">${escapeChatHtml(data.message.message)}</div>
                                <div class="bubble-status"><span class="status-sent">Đã gửi</span></div>
                            </div>
                        `;
                        adminChatBox.appendChild(row);
                        adminMsgInput.value = '';
                        autoResizeChatTextarea(adminMsgInput);
                        lastAdminRenderSig = '';
                        scrollChatToBottom(adminChatBox);
                    } else {
                        alert(data.message || 'Không thể gửi phản hồi.');
                    }
                } catch (err) {
                    console.error(err);
                    alert(err.message || 'Lỗi kết nối khi gửi phản hồi.');
                } finally {
                    adminMsgInput.disabled = false;
                    btnAdminSubmit.innerHTML = '<span>Gửi Phản Hồi</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>';
                    syncChatSubmitButton(adminMsgInput, btnAdminSubmit, false);
                    adminMsgInput.focus();
                }
            });

            if (adminMsgInput) {
                adminMsgInput.addEventListener('keydown', (e) => {
                    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                        e.preventDefault();
                        if (!btnAdminSubmit.disabled) {
                            formAdminSend.dispatchEvent(new Event('submit', { cancelable: true }));
                        }
                    }
                });
            }
        }

        // --- Polling chu kỳ 4 giây kiểm tra tin nhắn mới & tạo hiệu ứng nhận biết ---
        async function checkUnreadAndSync() {
            try {
                if (isCurrentAdmin) {
                    const res = await fetch('/api/messages/conversations');
                    const data = await res.json();
                    if (data.success) {
                        const convs = Array.isArray(data.conversations) ? data.conversations : [];
                        const totalUnread = parseInt(data.total_unread) || 0;
                        const unreadConv = convs.find(c => parseInt(c.unread_count) > 0);
                        const latestKey = unreadConv ? `${unreadConv.user_id}:${unreadConv.last_message_at}:${unreadConv.unread_count}` : '';

                        if (hasCompletedInitialPoll && totalUnread > 0 && latestKey && latestKey !== lastNotifiedMsgKey) {
                            const isOtherConv = !isChatModalOpen || (unreadConv && parseInt(unreadConv.user_id) !== activeAdminUserId);
                            if (isOtherConv) {
                                lastNotifiedMsgKey = latestKey;
                                playChatNotificationChime();
                                showChatToast(
                                    `Tin nhắn mới từ @${unreadConv.username}`,
                                    unreadConv.last_message || 'Vừa gửi một tin nhắn mới.',
                                    parseInt(unreadConv.user_id),
                                    unreadConv.username
                                );
                            }
                        } else if (unreadConv && !hasCompletedInitialPoll) {
                            lastNotifiedMsgKey = latestKey;
                        }

                        updateUnreadBadges(totalUnread);
                        if (isChatModalOpen) {
                            renderAdminConversations(convs, false);
                            if (activeAdminUserId) {
                                const res2 = await fetch(`/api/messages?user_id=${activeAdminUserId}`);
                                const data2 = await res2.json();
                                if (data2.success && Array.isArray(data2.messages)) {
                                    renderAdminMessages(data2.messages, activeAdminUserName, false);
                                    updateUnreadBadges(data2.total_unread);
                                }
                            }
                        }
                        hasCompletedInitialPoll = true;
                    }
                } else {
                    const url = isChatModalOpen ? '/api/messages' : '/api/messages?poll=1';
                    const res = await fetch(url);
                    const data = await res.json();
                    if (data.success) {
                        const msgs = data.messages || [];
                        if (!isChatModalOpen) {
                            const unreadMsgs = msgs.filter(m => m.sender_role === 'admin' && parseInt(m.is_read) === 0);
                            const unread = unreadMsgs.length;
                            const latestUnread = unread > 0 ? unreadMsgs[unreadMsgs.length - 1] : null;
                            const latestKey = latestUnread ? `u:${latestUnread.id}:${unread}` : '';

                            if (hasCompletedInitialPoll && unread > 0 && latestKey && latestKey !== lastNotifiedMsgKey) {
                                lastNotifiedMsgKey = latestKey;
                                playChatNotificationChime();
                                showChatToast(
                                    'Phản hồi mới từ Quản Trị Viên',
                                    latestUnread.message || 'Admin vừa trả lời tin nhắn của bạn.'
                                );
                            } else if (latestUnread && !hasCompletedInitialPoll) {
                                lastNotifiedMsgKey = latestKey;
                            }
                            updateUnreadBadges(unread);
                        } else {
                            renderUserMessages(msgs, false);
                            updateUnreadBadges(0);
                            hideChatToast();
                        }
                        hasCompletedInitialPoll = true;
                    }
                }
            } catch (e) {
                // bỏ qua lỗi gián đoạn mạng ngầm
            }
        }

        // Khởi động kiểm tra badge ngay khi tải trang và lặp lại mỗi 4 giây
        checkUnreadAndSync();
        setInterval(checkUnreadAndSync, 4000);

        // ==============================================
        // CỬA HÀNG KHUNG AVATAR GAMING (DROPDOWN POPUP)
        // ==============================================
        const frameShopBackdrop = document.getElementById('modalAvatarFrameShopBackdrop');
        const frameShopDialog = document.getElementById('modalAvatarFrameShopDialog');
        const frameShopShowcaseCard = document.getElementById('frameShopShowcaseCard');
        const btnOpenFrameShop = document.getElementById('btnOpenAvatarFrameShop');
        const btnMobileFrameShop = document.getElementById('btnMobileAvatarFrameShop');
        const btnCloseFrameShop = document.getElementById('btnCloseFrameShopModal');
        const frameShopPointsValue = document.getElementById('frameShopPointsValue');
        const frameShopPointsBreakdown = document.getElementById('frameShopPointsBreakdown');
        const frameShopEquippedBadge = document.getElementById('frameShopEquippedBadge');
        const frameShopPreviewAvatar = document.getElementById('frameShopPreviewAvatar');
        const frameShopPreviewStatus = document.getElementById('frameShopPreviewStatus');
        const frameShopPreviewRarity = document.getElementById('frameShopPreviewRarity');
        const frameShopPreviewName = document.getElementById('frameShopPreviewName');
        const frameShopPreviewDesc = document.getElementById('frameShopPreviewDesc');
        const frameShopPreviewActions = document.getElementById('frameShopPreviewActions');
        const frameShopTabs = document.getElementById('frameShopTabs');
        const tabCountAll = document.getElementById('tabCountAll');
        const tabCountOwned = document.getElementById('tabCountOwned');
        const tabCountUnowned = document.getElementById('tabCountUnowned');
        const frameShopAlert = document.getElementById('frameShopAlert');
        const frameShopGrid = document.getElementById('frameShopGrid');

        let frameShopState = null;
        let selectedPreviewFrameKey = (window.APP_CONFIG && window.APP_CONFIG.selectedPreviewFrameKey) || 'silver_music';
        let hoveredFrameKey = null;
        let activeShopTab = 'all';
        let isFrameActionBusy = false;
        const AVATAR_FRAME_SVGS = (window.APP_CONFIG && window.APP_CONFIG.avatarFrameSvgs) || {};

        function buildAvatarFrameFxHtml(frameKey) {
            if (!frameKey) return '';
            const svgMarkup = AVATAR_FRAME_SVGS[frameKey] || '';
            if (!svgMarkup) return '';
            return `<span class="avatar-frame-outer" aria-hidden="true">`
                 + `<span class="af-glow-layer"></span>`
                 + `<span class="af-plasma-ring"></span>`
                 + `<span class="af-holo-scan"></span>`
                 + `<span class="af-energy-orbit"><i></i><i></i><i></i><i></i><i></i><i></i></span>`
                 + `<span class="af-surge-ring"></span>`
                 + `${svgMarkup}</span>`;
        }

        function applyFrameToElement(el, frameKey, isEquipped = false) {
            if (!el) return;
            const cleanKey = frameKey ? String(frameKey) : '';
            el.setAttribute('data-avatar-frame', cleanKey);
            el.classList.toggle('has-avatar-frame', Boolean(cleanKey));
            el.classList.toggle('is-frame-equipped', Boolean(cleanKey && isEquipped));
            const oldOuter = el.querySelector('.avatar-frame-outer');
            if (oldOuter) oldOuter.remove();
            if (cleanKey) {
                el.insertAdjacentHTML('beforeend', buildAvatarFrameFxHtml(cleanKey));
            }
        }

        function syncUserAvatarFramesInDom(equippedKey) {
            document.querySelectorAll('[data-user-avatar-target="1"]').forEach((el) => {
                applyFrameToElement(el, equippedKey, Boolean(equippedKey));
            });
        }

        function triggerAvatarFrameActivation() {
            const targets = [frameShopPreviewAvatar, ...document.querySelectorAll('[data-user-avatar-target="1"]')];
            targets.forEach(el => {
                if (!el) return;
                el.classList.remove('is-just-equipped');
                void el.offsetWidth;
                el.classList.add('is-just-equipped');
                setTimeout(() => el.classList.remove('is-just-equipped'), 900);
            });
        }

        function showFrameShopAlert(message, type = 'success') {
            if (!frameShopAlert) return;
            if (!message) {
                frameShopAlert.style.display = 'none';
                frameShopAlert.textContent = '';
                return;
            }
            frameShopAlert.className = `frame-shop-alert is-${type}`;
            frameShopAlert.textContent = message;
            frameShopAlert.style.display = 'block';
        }

        function renderPreviewStage() {
            if (!frameShopState) return;
            const frames = Array.isArray(frameShopState.frames) ? frameShopState.frames : [];
            const activeKey = hoveredFrameKey || selectedPreviewFrameKey;
            const target = frames.find(f => f.key === activeKey) || frames[0];
            if (!target) return;

            applyFrameToElement(frameShopPreviewAvatar, target.key, Boolean(target.equipped));
            if (frameShopPreviewName) frameShopPreviewName.textContent = target.name;
            if (frameShopPreviewDesc) frameShopPreviewDesc.textContent = target.description;
            if (frameShopPreviewRarity) {
                frameShopPreviewRarity.textContent = target.rarity || 'Hiếm';
                frameShopPreviewRarity.className = `frame-rarity-badge is-${target.rarity_key || 'rare'}`;
            }

            if (frameShopPreviewStatus) {
                if (target.equipped) {
                    frameShopPreviewStatus.textContent = 'Đang trang bị';
                    frameShopPreviewStatus.className = 'frame-preview-kicker is-equipped';
                } else if (target.owned) {
                    frameShopPreviewStatus.textContent = hoveredFrameKey ? 'Xem trước nhanh • Đã sở hữu' : 'Đã sở hữu';
                    frameShopPreviewStatus.className = 'frame-preview-kicker is-owned';
                } else {
                    frameShopPreviewStatus.textContent = hoveredFrameKey
                        ? `Xem trước nhanh • ${Number(target.cost).toLocaleString('vi-VN')} điểm`
                        : `Xem trước • ${Number(target.cost).toLocaleString('vi-VN')} điểm`;
                    frameShopPreviewStatus.className = 'frame-preview-kicker';
                }
            }

            const selectedFrame = frames.find(f => f.key === selectedPreviewFrameKey) || target;
            if (frameShopPreviewActions && selectedFrame) {
                const points = Number(frameShopState.points || 0);
                if (selectedFrame.equipped) {
                    frameShopPreviewActions.innerHTML = `<button type="button" class="btn-frame-action is-unequip" data-action="unequip" data-key="${selectedFrame.key}" ${isFrameActionBusy ? 'disabled' : ''}>Tháo khung</button>`;
                } else if (selectedFrame.owned) {
                    frameShopPreviewActions.innerHTML = `<button type="button" class="btn-frame-action is-equip" data-action="equip" data-key="${selectedFrame.key}" ${isFrameActionBusy ? 'disabled' : ''}>Trang bị ngay</button>`;
                } else {
                    const canAfford = points >= Number(selectedFrame.cost || 0);
                    frameShopPreviewActions.innerHTML = `<button type="button" class="btn-frame-action is-buy" data-action="buy" data-key="${selectedFrame.key}" ${(!canAfford || isFrameActionBusy) ? 'disabled' : ''}>${canAfford ? `Đổi ngay (${Number(selectedFrame.cost).toLocaleString('vi-VN')} điểm)` : `Thiếu ${(Number(selectedFrame.cost || 0) - points).toLocaleString('vi-VN')} điểm`}</button>`;
                }
            }
        }

        function renderFrameShopUi() {
            if (!frameShopState) return;
            const points = Number(frameShopState.points || 0);
            const allFrames = Array.isArray(frameShopState.frames) ? frameShopState.frames : [];
            const ownedFrames = allFrames.filter(f => f.owned);
            const unownedFrames = allFrames.filter(f => !f.owned);

            if (tabCountAll) tabCountAll.textContent = allFrames.length;
            if (tabCountOwned) tabCountOwned.textContent = ownedFrames.length;
            if (tabCountUnowned) tabCountUnowned.textContent = unownedFrames.length;

            if (frameShopPointsValue) frameShopPointsValue.textContent = points.toLocaleString('vi-VN');
            if (frameShopPointsBreakdown) {
                const gPts = Number(frameShopState.game_points || 0).toLocaleString('vi-VN');
                const lPts = Number(frameShopState.listening_points || frameShopState.practice_points || 0).toLocaleString('vi-VN');
                frameShopPointsBreakdown.textContent = `Luyện nghe: ${lPts}đ • Thử thách: ${gPts}đ`;
            }

            if (frameShopEquippedBadge) {
                const equippedObj = allFrames.find(f => f.key === frameShopState.equipped_frame);
                frameShopEquippedBadge.textContent = equippedObj
                    ? `Đang dùng: ${equippedObj.name}`
                    : 'Đang dùng: Chưa trang bị khung';
                frameShopEquippedBadge.classList.toggle('has-frame', Boolean(equippedObj));
            }

            if (!allFrames.some(f => f.key === selectedPreviewFrameKey)) {
                selectedPreviewFrameKey = frameShopState.equipped_frame || (allFrames[0] ? allFrames[0].key : '');
            }

            renderPreviewStage();

            if (frameShopGrid) {
                let filtered = allFrames;
                if (activeShopTab === 'owned') filtered = ownedFrames;
                else if (activeShopTab === 'unowned') filtered = unownedFrames;

                if (filtered.length === 0) {
                    frameShopGrid.innerHTML = `<div class="frame-shop-empty">${activeShopTab === 'owned' ? 'Bạn chưa sở hữu khung avatar nào. Hãy tích điểm từ bài Luyện nghe và Thử thách để đổi ngay!' : 'Chúc mừng! Bạn đã sở hữu toàn bộ khung avatar trong cửa hàng.'}</div>`;
                } else {
                    const initialChar = (window.APP_CONFIG && window.APP_CONFIG.userAvatarInitial) || 'U';
                    frameShopGrid.innerHTML = filtered.map(frame => {
                        const isSelected = frame.key === selectedPreviewFrameKey;
                        const canAfford = points >= Number(frame.cost || 0);
                        let actionBtnHtml = '';
                        let statusText = '';
                        let statusClass = '';

                        if (frame.equipped) {
                            statusText = 'Đang trang bị';
                            statusClass = 'is-equipped';
                            actionBtnHtml = `<button type="button" class="btn-frame-action is-unequip" data-action="unequip" data-key="${frame.key}" ${isFrameActionBusy ? 'disabled' : ''}>Tháo khung</button>`;
                        } else if (frame.owned) {
                            statusText = 'Đã sở hữu';
                            statusClass = 'is-owned';
                            actionBtnHtml = `<button type="button" class="btn-frame-action is-equip" data-action="equip" data-key="${frame.key}" ${isFrameActionBusy ? 'disabled' : ''}>Trang bị</button>`;
                        } else {
                            statusText = 'Chưa sở hữu';
                            statusClass = 'is-unowned';
                            actionBtnHtml = `<button type="button" class="btn-frame-action is-buy" data-action="buy" data-key="${frame.key}" ${(!canAfford || isFrameActionBusy) ? 'disabled' : ''}>Đổi ngay</button>`;
                        }

                        return `
                            <div class="frame-shop-card rarity-${frame.rarity_key || 'rare'} ${isSelected ? 'is-previewing' : ''} ${frame.equipped ? 'is-equipped' : ''}" data-frame-card="${frame.key}">
                                <div class="frame-card-top">
                                    <span class="frame-rarity-badge is-${frame.rarity_key || 'rare'}">${escapeChatHtml(frame.rarity || 'Hiếm')}</span>
                                    <span class="frame-status-chip ${statusClass}">${statusText}</span>
                                </div>
                                <div class="frame-card-stage" data-action="preview" data-key="${frame.key}" title="Nhấn hoặc di chuột để xem trước">
                                    <div class="frame-card-avatar avatar-frame-host has-avatar-frame ${frame.equipped ? 'is-frame-equipped' : ''}" data-avatar-frame="${frame.key}">
                                        <span class="avatar-initial-char">${escapeChatHtml(initialChar)}</span>
                                        ${buildAvatarFrameFxHtml(frame.key)}
                                    </div>
                                </div>
                                <div class="frame-card-info">
                                    <div class="frame-card-title">${escapeChatHtml(frame.name)}</div>
                                    <div class="frame-card-price">${frame.owned ? 'Đã mở khóa' : `${Number(frame.cost).toLocaleString('vi-VN')} điểm`}</div>
                                </div>
                                <div class="frame-card-actions">
                                    <button type="button" class="btn-frame-preview" data-action="preview" data-key="${frame.key}">Xem trước</button>
                                    ${actionBtnHtml}
                                </div>
                            </div>
                        `;
                    }).join('');
                }
            }

            syncUserAvatarFramesInDom(frameShopState.equipped_frame || null);
        }

        async function loadFrameShopState() {
            if (frameShopGrid && !frameShopState) {
                frameShopGrid.innerHTML = '<div class="frame-shop-loading">Đang tải cửa hàng khung avatar...</div>';
            }
            try {
                const res = await fetch('/api/avatar-frames', { cache: 'no-store' });
                const data = await res.json();
                if (!data.success) {
                    showFrameShopAlert(data.message || 'Không thể tải Cửa Hàng Khung Avatar.', 'error');
                    return;
                }
                frameShopState = data;
                if (data.equipped_frame) {
                    selectedPreviewFrameKey = data.equipped_frame;
                }
                renderFrameShopUi();
            } catch (e) {
                showFrameShopAlert('Mất kết nối máy chủ khi tải khung avatar.', 'error');
            }
        }

        async function postFrameAction(endpoint, payload) {
            if (isFrameActionBusy) return;
            isFrameActionBusy = true;
            renderFrameShopUi();
            showFrameShopAlert('');
            let shouldActivateBurst = false;
            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfMeta ? csrfMeta.content : ''
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.state) {
                    frameShopState = data.state;
                }
                showFrameShopAlert(data.message || (data.success ? 'Thành công!' : 'Không thể thực hiện.'), data.success ? 'success' : 'error');
                if (data.success && payload.frame_key) {
                    selectedPreviewFrameKey = payload.frame_key;
                    shouldActivateBurst = true;
                }
            } catch (e) {
                showFrameShopAlert('Có lỗi kết nối, vui lòng thử lại.', 'error');
            } finally {
                isFrameActionBusy = false;
                renderFrameShopUi();
                if (shouldActivateBurst) {
                    triggerAvatarFrameActivation();
                }
            }
        }

        const openFrameShopModal = () => {
            if (userMenu) userMenu.classList.remove('show');
            closeMenu();
            if (frameShopBackdrop && frameShopDialog) {
                showFrameShopAlert('');
                hoveredFrameKey = null;
                frameShopBackdrop.style.display = 'block';
                frameShopDialog.style.display = 'flex';
                loadFrameShopState();
            }
        };

        const closeFrameShopModal = () => {
            if (frameShopBackdrop && frameShopDialog) {
                hoveredFrameKey = null;
                frameShopBackdrop.style.display = 'none';
                frameShopDialog.style.display = 'none';
            }
        };

        if (btnOpenFrameShop) btnOpenFrameShop.addEventListener('click', openFrameShopModal);
        if (btnMobileFrameShop) btnMobileFrameShop.addEventListener('click', openFrameShopModal);
        if (btnCloseFrameShop) btnCloseFrameShop.addEventListener('click', closeFrameShopModal);
        if (frameShopBackdrop) frameShopBackdrop.addEventListener('click', closeFrameShopModal);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && frameShopDialog && frameShopDialog.style.display === 'flex') {
                closeFrameShopModal();
            }
        });

        if (frameShopTabs) {
            frameShopTabs.addEventListener('click', (e) => {
                const tabBtn = e.target.closest('[data-tab]');
                if (!tabBtn) return;
                activeShopTab = tabBtn.getAttribute('data-tab') || 'all';
                frameShopTabs.querySelectorAll('.frame-tab-btn').forEach(btn => {
                    const isActive = btn === tabBtn;
                    btn.classList.toggle('is-active', isActive);
                    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
                renderFrameShopUi();
            });
        }

        if (frameShopGrid) {
            frameShopGrid.addEventListener('mouseover', (e) => {
                const card = e.target.closest('[data-frame-card]');
                if (!card) return;
                const key = card.getAttribute('data-frame-card');
                if (key && key !== hoveredFrameKey) {
                    hoveredFrameKey = key;
                    renderPreviewStage();
                }
            });
            frameShopGrid.addEventListener('mouseleave', () => {
                if (hoveredFrameKey !== null) {
                    hoveredFrameKey = null;
                    renderPreviewStage();
                }
            });
        }

        function handleFrameShopClick(e) {
            const btn = e.target.closest('[data-action]');
            if (!btn) return;
            const action = btn.getAttribute('data-action');
            const key = btn.getAttribute('data-key');
            if (!action) return;

            if (action === 'preview' && key) {
                selectedPreviewFrameKey = key;
                hoveredFrameKey = null;
                renderFrameShopUi();
            } else if (action === 'buy' && key) {
                selectedPreviewFrameKey = key;
                postFrameAction('/api/avatar-frames/buy', { frame_key: key });
            } else if (action === 'equip' && key) {
                selectedPreviewFrameKey = key;
                postFrameAction('/api/avatar-frames/equip', { frame_key: key });
            } else if (action === 'unequip') {
                postFrameAction('/api/avatar-frames/equip', { frame_key: null });
            }
        }

        if (frameShopGrid) frameShopGrid.addEventListener('click', handleFrameShopClick);
        if (frameShopPreviewActions) frameShopPreviewActions.addEventListener('click', handleFrameShopClick);

        window.addEventListener('dictaflow:pointsUpdated', () => {
            if (frameShopDialog && frameShopDialog.style.display === 'flex') {
                loadFrameShopState();
            } else {
                frameShopState = null;
            }
        });
        }
    });

    window.togglePasswordVisibility = function(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;
        } else {
            input.type = 'password';
            btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
        }
    };

    // Đồng bộ gạch dưới theo sát chức năng khi chuyển trang hoặc điều hướng
    (function() {
        function syncNavUnderline() {
            const rawPath = window.location.pathname.replace(/^\/+|\/+$/g, '');
            let activeKey = '';

            if (rawPath === '' || rawPath === 'landing' || rawPath === 'home') {
                activeKey = (window.APP_CONFIG && window.APP_CONFIG.isAuthenticated) ? 'listening' : 'landing';
            } else if (rawPath.startsWith('luyen-nghe') || rawPath.startsWith('practice') || rawPath.startsWith('luyen-chep')) {
                activeKey = 'listening';
            } else if (rawPath.startsWith('tu-vung') || rawPath.startsWith('vocabulary')) {
                activeKey = 'vocabulary';
            } else if (rawPath.startsWith('thu-thach') || rawPath.startsWith('challenges') || rawPath.startsWith('giai-tri') || rawPath.startsWith('sound-quiz') || rawPath.startsWith('sentence-puzzle')) {
                activeKey = 'challenge';
            } else if (rawPath.startsWith('thong-ke') || rawPath.startsWith('stats')) {
                activeKey = 'stats';
            }

            document.querySelectorAll('.desktop-nav .nav-link').forEach(link => {
                if (link.dataset.nav === activeKey) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });

            document.querySelectorAll('.mobile-nav-list .mobile-nav-item').forEach(link => {
                if (link.dataset.nav === activeKey) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', syncNavUnderline);
        } else {
            syncNavUnderline();
        }
        window.addEventListener('popstate', syncNavUnderline);
    })();