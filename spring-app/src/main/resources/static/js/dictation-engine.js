/**
 * DictaFlow - Granular Word-by-Word Dictation Engine
 * Features:
 * - Word Input Boxes with adaptive mobile responsive sizing
 * - Automatic Per-Sentence Progress Persistence (LocalStorage + Cloud Sync)
 * - Seamless Resume & Restart Functionality
 * - Multi-user Identity Isolation
 * - Progressive Hint & Instant Realtime Scoring
 */

class DictationEngine {
    constructor(config) {
        this.lessonId = config.lessonId;
        const sanitizeSentence = (text) => {
            if (!text) return '';
            let s = String(text).trim();
            // 1. Remove bracketed option letters: (A), (B), (C), (D), [A], [B], etc.
            s = s.replace(/^[\(\[\{]\s*[A-D]\s*[\)\]\}][\.\:\,\-\s]*/i, '');
            // 2. Remove option letters with punctuation: A., B., C., D., A:, B:, C:, D:, A-, B-, etc.
            s = s.replace(/^[A-D]\s*[\.\:\,\-\)][\s\u00A0]*/i, '');
            // 3. Remove standalone B, C, D (not A, because 'A' is an article: 'A woman', 'A book')
            s = s.replace(/^[B-D]\b[\s\u00A0\-\:]*/i, '');
            // 4. Remove leading punctuation remnants
            s = s.replace(/^[.\-:\s]+/i, '');
            return s.trim();
        };
        this.sanitizeSentence = sanitizeSentence;
        this.sentences = (config.sentences || []).map(s => {
            if (s && s.text) {
                s.text = sanitizeSentence(s.text);
            }
            return s;
        });
        this.currentIndex = 0;
        this.totalSentences = this.sentences.length;
        this.rate = 1.0;
        this.startTime = Date.now();
        this.results = [];
        this.wordUnits = [];
        this.isChecked = false;
        this.savedSentenceState = {};
        this.initialSavedProgress = config.savedProgress || null;

        // User Identity Sync
        this.userId = this.initUserIdentity();

        // Native Audio Player for Real MP3 Files
        this.audioPlayer = new Audio();
        this.timeUpdateHandler = null;
        this.audioPlayer.addEventListener('ended', () => {
            this.dom.btnPlay.textContent = '▶ Nghe câu';
        });
        this.audioPlayer.addEventListener('pause', () => {
            if (this.dom.btnPlay.textContent.includes('Đang phát')) {
                this.dom.btnPlay.textContent = '▶ Nghe câu';
            }
        });

        // TTS Voice fallback
        this.voice = null;
        this.synth = window.speechSynthesis;
        this.initVoice();

        // DOM elements
        this.dom = {
            currentSentenceIndex: document.getElementById('currentSentenceIndex'),
            totalSentencesCount: document.getElementById('totalSentencesCount'),
            sentenceLabel: document.getElementById('sentenceLabel'),
            progressBar: document.getElementById('progressBar'),
            resumeBanner: document.getElementById('resumeBanner'),
            resumeSentenceNum: document.getElementById('resumeSentenceNum'),
            btnRestartLesson: document.getElementById('btnRestartLesson'),
            sentenceSidebar: document.getElementById('sentenceSidebar'),
            sidebarBackdrop: document.getElementById('sidebarBackdrop'),
            sentenceNavList: document.getElementById('sentenceNavList'),
            sidebarProgressCount: document.getElementById('sidebarProgressCount'),
            btnToggleSidebar: document.getElementById('btnToggleSidebar'),
            btnCloseSidebarMobile: document.getElementById('btnCloseSidebarMobile'),
            mobileSentenceIndicator: document.getElementById('mobileSentenceIndicator'),
            btnPlay: document.getElementById('btnPlay'),
            btnRepeat: document.getElementById('btnRepeat'),
            speedSelect: document.getElementById('speedSelect'),
            btnHint: document.getElementById('btnHint'),
            wordBoxesContainer: document.getElementById('wordBoxesContainer'),
            translationBox: document.getElementById('translationBox'),
            translationText: document.getElementById('translationText'),
            btnPrev: document.getElementById('btnPrev'),
            btnCheck: document.getElementById('btnCheck'),
            btnNext: document.getElementById('btnNext'),
            comparisonArea: document.getElementById('comparisonArea'),
            userDiff: document.getElementById('userDiff'),
            targetDiff: document.getElementById('targetDiff'),
            accuracyBadge: document.getElementById('sentenceAccuracy'),
            practiceWorkspace: document.getElementById('practiceWorkspace'),
            resultScreen: document.getElementById('resultScreen'),
            finalAccuracy: document.getElementById('finalAccuracy'),
            totalTime: document.getElementById('totalTime'),
            totalWordsCount: document.getElementById('totalWordsCount'),
            errorWordsCount: document.getElementById('errorWordsCount')
        };

        this.bindEvents();
        this.renderSentenceNavList();

        // Khôi phục tiến độ nếu có (hoặc bắt đầu từ câu 0)
        this.initProgressAndStart();
    }

    /**
     * Đồng bộ User ID qua Cookie và LocalStorage để nhận diện độc lập từng thiết bị
     */
    initUserIdentity() {
        const getCookie = (name) => {
            const v = document.cookie.match('(^|;) ?' + name + '=([^;]*)(;|$)');
            return v ? v[2] : null;
        };

        let uid = getCookie('dictaflow_uid');
        if (!uid) {
            uid = localStorage.getItem('dictaflow_uid');
            if (uid) {
                document.cookie = `dictaflow_uid=${uid};path=/;max-age=31536000;SameSite=Lax`;
            }
        } else {
            localStorage.setItem('dictaflow_uid', uid);
        }
        return uid || '';
    }

    getUserId() {
        return this.userId || localStorage.getItem('dictaflow_uid') || '';
    }

    /**
     * Khôi phục tiến độ đã lưu từ Cơ sở dữ liệu MySQL
     */
    initProgressAndStart() {
        let savedState = null;
        let savedResults = null;
        let targetIndex = 0;

        // Xóa sạch các key rác cũ trong LocalStorage để tiến độ MySQL là nguồn duy nhất
        try {
            localStorage.removeItem(`dictaflow_progress_${this.lessonId}`);
        } catch (e) {}

        // Lấy tiến độ chính thức từ MySQL Server
        if (this.initialSavedProgress && !this.initialSavedProgress.is_finished) {
            try {
                if (this.initialSavedProgress.saved_state) {
                    savedState = typeof this.initialSavedProgress.saved_state === 'string'
                        ? JSON.parse(this.initialSavedProgress.saved_state)
                        : this.initialSavedProgress.saved_state;
                }
                if (this.initialSavedProgress.results_json) {
                    savedResults = typeof this.initialSavedProgress.results_json === 'string'
                        ? JSON.parse(this.initialSavedProgress.results_json)
                        : this.initialSavedProgress.results_json;
                }
            } catch (e) {
                console.warn('Lỗi đọc tiến độ từ MySQL:', e);
            }
        }

        // Nếu có trạng thái đã làm từ MySQL
        if (savedState && Object.keys(savedState).length > 0) {
            this.savedSentenceState = savedState;
            this.results = savedResults || [];

            // Tìm câu đầu tiên chưa làm (hoặc câu tiếp theo sau câu đã làm gần nhất)
            for (let i = 0; i < this.totalSentences; i++) {
                if (this.savedSentenceState[i] && this.savedSentenceState[i].isChecked) {
                    targetIndex = i + 1;
                } else {
                    targetIndex = i;
                    break;
                }
            }

            if (targetIndex >= this.totalSentences) {
                targetIndex = this.totalSentences - 1;
            }

            // Hiển thị banner khôi phục nếu đang ở câu > 0
            if (targetIndex > 0 && this.dom.resumeBanner) {
                if (this.dom.resumeSentenceNum) {
                    this.dom.resumeSentenceNum.textContent = targetIndex + 1;
                }
                this.dom.resumeBanner.style.display = 'flex';
            }
        }

        this.loadSentence(targetIndex);
    }

    /**
     * Bắt đầu lại bài học từ câu 1
     */
    restartLesson() {
        if (!confirm('Bạn có chắc chắn muốn làm lại bài học này từ đầu không?')) {
            return;
        }

        this.savedSentenceState = {};
        this.results = [];
        this.startTime = Date.now();

        try {
            localStorage.removeItem(`dictaflow_progress_${this.lessonId}`);
        } catch (e) {}

        // Báo server xóa tiến độ
        fetch(`/api/clear-progress?lesson_id=${this.lessonId}`, {
            method: 'POST',
            headers: { 'X-User-Id': this.getUserId() }
        }).catch(() => {});

        if (this.dom.resumeBanner) {
            this.dom.resumeBanner.style.display = 'none';
        }

        this.loadSentence(0);
        this.updateSentenceNavList();
    }

    initVoice() {
        if (!this.synth) return;
        const setVoice = () => {
            const voices = this.synth.getVoices();
            this.voice = voices.find(v => v.lang.startsWith('en') && (v.name.includes('Natural') || v.name.includes('Google') || v.name.includes('Samantha') || v.name.includes('Daniel') || v.name.includes('US') || v.name.includes('UK'))) 
                         || voices.find(v => v.lang.startsWith('en')) 
                         || voices[0];
        };
        setVoice();
        if (speechSynthesis.onvoiceschanged !== undefined) {
            speechSynthesis.onvoiceschanged = setVoice;
        }
    }

    bindEvents() {
        // Nút phát/nghe audio
        this.dom.btnPlay.addEventListener('click', () => {
            const currentSentence = this.sentences[this.currentIndex];
            const audioUrl = currentSentence.audio_url || currentSentence.audioUrl;
            if (audioUrl && !this.audioPlayer.paused) {
                this.audioPlayer.pause();
                this.dom.btnPlay.textContent = '▶ Tiếp tục nghe';
            } else {
                this.speakCurrentSentence();
            }
        });

        // Nghe lại từ đầu
        this.dom.btnRepeat.addEventListener('click', () => this.speakCurrentSentence());

        // Thay đổi tốc độ
        this.dom.speedSelect.addEventListener('change', (e) => {
            this.rate = parseFloat(e.target.value);
            if (this.audioPlayer) {
                this.audioPlayer.playbackRate = this.rate;
            }
            this.speakCurrentSentence();
        });

        // Gợi ý từng ô
        this.dom.btnHint.addEventListener('click', () => this.triggerProgressiveHint());

        // Nút quay lại câu trước
        if (this.dom.btnPrev) {
            this.dom.btnPrev.addEventListener('click', () => this.prevSentence());
        }

        // Nút làm lại từ đầu trên Resume Banner
        if (this.dom.btnRestartLesson) {
            this.dom.btnRestartLesson.addEventListener('click', () => this.restartLesson());
        }

        // Kiểm tra câu
        this.dom.btnCheck.addEventListener('click', () => this.checkCurrentSentence());

        // Sang câu tiếp theo
        this.dom.btnNext.addEventListener('click', () => this.nextSentence());

        // Mở / Đóng menu danh sách câu trên điện thoại
        if (this.dom.btnToggleSidebar) {
            this.dom.btnToggleSidebar.addEventListener('click', () => this.toggleMobileSidebar());
        }
        if (this.dom.btnCloseSidebarMobile) {
            this.dom.btnCloseSidebarMobile.addEventListener('click', () => this.closeMobileSidebar());
        }
        if (this.dom.sidebarBackdrop) {
            this.dom.sidebarBackdrop.addEventListener('click', () => this.closeMobileSidebar());
        }

        // Phím tắt (chủ yếu cho máy tính, trên điện thoại hỗ trợ chạm mượt mà)
        document.addEventListener('keydown', (e) => this.handleHotkeys(e));

        // Tự động điều chỉnh kích thước ô khi xoay màn hình điện thoại
        window.addEventListener('resize', () => {
            clearTimeout(this.resizeTimer);
            this.resizeTimer = setTimeout(() => {
                this.adjustWordBoxWidths();
            }, 200);
        });
    }

    toggleMobileSidebar() {
        if (!this.dom.sentenceSidebar) return;
        if (this.dom.sentenceSidebar.classList.contains('sidebar-open')) {
            this.closeMobileSidebar();
        } else {
            this.openMobileSidebar();
        }
    }

    openMobileSidebar() {
        if (this.dom.sentenceSidebar) this.dom.sentenceSidebar.classList.add('sidebar-open');
        if (this.dom.sidebarBackdrop) this.dom.sidebarBackdrop.classList.add('backdrop-active');
        document.body.style.overflow = 'hidden';
    }

    closeMobileSidebar() {
        if (this.dom.sentenceSidebar) this.dom.sentenceSidebar.classList.remove('sidebar-open');
        if (this.dom.sidebarBackdrop) this.dom.sidebarBackdrop.classList.remove('backdrop-active');
        document.body.style.overflow = '';
    }

    renderSentenceNavList() {
        if (!this.dom.sentenceNavList) return;
        this.dom.sentenceNavList.innerHTML = '';

        this.sentences.forEach((s, idx) => {
            const item = document.createElement('div');
            item.className = 'sentence-nav-item';
            item.id = `nav_item_${idx}`;
            item.dataset.index = idx;

            const left = document.createElement('div');
            left.className = 'sentence-nav-item-left';

            const label = document.createElement('div');
            label.className = 'sentence-nav-label';
            const labelText = s.label || `Câu ${idx + 1}`;
            label.textContent = labelText;
            label.title = labelText;

            const snippet = document.createElement('div');
            snippet.className = 'sentence-nav-snippet';
            const wordCount = s.word_count || (s.text ? s.text.trim().split(/\s+/).length : 0);
            snippet.textContent = `${wordCount} từ`;

            left.appendChild(label);
            left.appendChild(snippet);

            const badge = document.createElement('span');
            badge.className = 'nav-acc-badge state-pending';
            badge.id = `nav_badge_${idx}`;
            badge.textContent = '○';

            item.appendChild(left);
            item.appendChild(badge);

            item.addEventListener('click', () => {
                this.loadSentence(idx);
                this.closeMobileSidebar();
            });

            this.dom.sentenceNavList.appendChild(item);
        });
    }

    updateSentenceNavList() {
        if (!this.dom.sentenceNavList) return;

        let completedCount = 0;

        this.sentences.forEach((s, idx) => {
            const item = document.getElementById(`nav_item_${idx}`);
            const badge = document.getElementById(`nav_badge_${idx}`);
            if (!item || !badge) return;

            // Đánh dấu câu đang làm
            if (idx === this.currentIndex) {
                item.classList.add('active');
                try {
                    item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                } catch (e) {}
            } else {
                item.classList.remove('active');
            }

            // Đánh dấu câu đã hoàn thành và điểm số
            const saved = this.savedSentenceState[idx];
            if (saved && saved.isChecked) {
                completedCount++;
                const acc = saved.accuracy !== undefined ? saved.accuracy : 100;
                badge.textContent = `${acc}%`;
                badge.className = `nav-acc-badge ${acc >= 80 ? 'state-correct' : (acc >= 60 ? 'state-warning' : 'state-error')}`;
            } else {
                badge.textContent = '○';
                badge.className = 'nav-acc-badge state-pending';
            }
        });

        // Cập nhật số đếm tiến độ
        if (this.dom.sidebarProgressCount) {
            this.dom.sidebarProgressCount.textContent = `${completedCount}/${this.totalSentences}`;
        }
        if (this.dom.mobileSentenceIndicator) {
            this.dom.mobileSentenceIndicator.textContent = `${this.currentIndex + 1}/${this.totalSentences}`;
        }
    }

    handleHotkeys(e) {
        // Ctrl+Space hoặc Alt+P: Phát lại âm thanh
        if ((e.ctrlKey && e.code === 'Space') || (e.altKey && e.key.toLowerCase() === 'p')) {
            e.preventDefault();
            this.speakCurrentSentence();
            return;
        }

        // Alt+H: Kích hoạt gợi ý từng ô
        if (e.altKey && e.key.toLowerCase() === 'h') {
            e.preventDefault();
            this.triggerProgressiveHint();
            return;
        }

        // Alt+B: Quay lại câu trước
        if (e.altKey && e.key.toLowerCase() === 'b') {
            e.preventDefault();
            this.prevSentence();
            return;
        }

        // Phím Enter
        if (e.key === 'Enter') {
            e.preventDefault();
            if (!this.isChecked) {
                this.checkCurrentSentence();
            } else {
                this.nextSentence();
            }
        }
    }

    prevSentence() {
        if (this.currentIndex > 0) {
            this.loadSentence(this.currentIndex - 1);
        }
    }

    loadSentence(index) {
        if (index < 0 || index >= this.totalSentences) return;
        this.currentIndex = index;

        // Cập nhật trạng thái nút Quay lại câu trước
        if (this.dom.btnPrev) {
            if (this.currentIndex > 0) {
                this.dom.btnPrev.disabled = false;
                this.dom.btnPrev.style.opacity = '1';
                this.dom.btnPrev.style.cursor = 'pointer';
            } else {
                this.dom.btnPrev.disabled = true;
                this.dom.btnPrev.style.opacity = '0.35';
                this.dom.btnPrev.style.cursor = 'not-allowed';
            }
        }

        // Cập nhật thanh tiến độ
        this.dom.currentSentenceIndex.textContent = this.currentIndex + 1;
        this.dom.totalSentencesCount.textContent = this.totalSentences;
        const progressPct = ((this.currentIndex) / this.totalSentences) * 100;
        this.dom.progressBar.style.width = progressPct + '%';

        // Nhãn phân loại câu
        const currentSentence = this.sentences[this.currentIndex];
        if (this.dom.sentenceLabel) {
            if (currentSentence.label) {
                this.dom.sentenceLabel.textContent = currentSentence.label;
                this.dom.sentenceLabel.style.display = 'inline-block';
            } else {
                this.dom.sentenceLabel.style.display = 'none';
            }
        }

        // Render Word-by-Word Input Boxes
        this.renderWordBoxes(currentSentence.text);

        // Cập nhật trạng thái câu đang chọn trên thanh menu bên trái
        this.updateSentenceNavList();

        // Kiểm tra xem câu này đã từng làm trước đó chưa
        const saved = this.savedSentenceState[this.currentIndex];
        if (saved && saved.isChecked) {
            this.isChecked = true;
            this.dom.btnCheck.style.display = 'none';
            this.dom.btnNext.style.display = 'inline-flex';
            this.dom.comparisonArea.classList.add('show');

            // Phục hồi giá trị các ô
            saved.userValues.forEach((val, i) => {
                if (this.wordUnits[i]) {
                    this.wordUnits[i].inputEl.value = val === '___' ? '' : val;
                    this.wordUnits[i].inputEl.disabled = true;
                    if (saved.correctFlags && saved.correctFlags[i]) {
                        this.wordUnits[i].inputEl.className = 'word-input-box state-correct';
                    } else {
                        this.wordUnits[i].inputEl.className = 'word-input-box state-incorrect';
                        this.wordUnits[i].unitEl.classList.add('has-error');
                    }
                }
            });

            // Hiển thị bảng đối chiếu
            this.dom.userDiff.textContent = saved.userValues.join(' ');
            this.dom.targetDiff.textContent = currentSentence.text;
            if (saved.accuracy !== undefined) {
                this.dom.accuracyBadge.textContent = `${saved.accuracy}% ĐỘ CHÍNH XÁC`;
            }

            // Hiện bản dịch tiếng Việt
            if (this.dom.translationBox && this.dom.translationText) {
                const trans = currentSentence.vi_translation || currentSentence.translation || '';
                if (trans) {
                    this.dom.translationText.textContent = trans;
                    this.dom.translationBox.classList.add('show');
                }
            }

            if (this.currentIndex === this.totalSentences - 1) {
                this.dom.btnNext.textContent = 'Hoàn Thành & Xem Kết Quả ➔';
            } else {
                this.dom.btnNext.textContent = 'Sang Câu Tiếp Theo ➔';
            }
        } else {
            this.isChecked = false;
            this.dom.btnCheck.style.display = 'inline-flex';
            this.dom.btnNext.style.display = 'none';
            this.dom.comparisonArea.classList.remove('show');
            if (this.dom.translationBox) {
                this.dom.translationBox.classList.remove('show');
            }
        }

        // Tự động phát âm thanh sau 300ms
        setTimeout(() => {
            this.speakCurrentSentence();
        }, 300);
    }

    /**
     * Tách câu thành từng từ và tạo ô nhập liệu vuông vắn
     * Tính toán chiều rộng ô thích ứng hoàn hảo với màn hình điện thoại
     */
    renderWordBoxes(sentenceText) {
        this.dom.wordBoxesContainer.innerHTML = '';
        this.wordUnits = [];

        // Triệt để loại bỏ tiền tố A., B., C., D. hoặc B, C, D (giữ nguyên mạo từ 'A ')
        let cleanSentenceText = this.sanitizeSentence ? this.sanitizeSentence(sentenceText) : String(sentenceText || '').trim();
        const rawTokens = cleanSentenceText.split(/\s+/).filter(Boolean);

        // Bảo vệ 2 lớp: nếu token đầu tiên còn sót chữ cái lựa chọn (A., B., C., D., (A), (B), B, C, D...)
        if (rawTokens.length > 1) {
            const firstTok = rawTokens[0];
            const isOptionMarker = /^(?:[\(\[\{]?[B-D][\)\]\}]?[.,?!;:\-)]*|[\(\[\{]?[A][\)\]\}][.,?!;:\-)]*|[A][.,?!;:\-]+)$/i.test(firstTok);
            if (isOptionMarker) {
                rawTokens.shift();
            }
        }

        const isMobile = window.innerWidth <= 600;

        rawTokens.forEach((tok, idx) => {
            const match = tok.match(/^(.*?)([.,?!;:]*)$/);
            const word = match ? match[1] : tok;
            const punct = match ? match[2] : '';

            const unit = document.createElement('div');
            unit.className = 'word-unit';
            unit.id = `unit_${idx}`;

            const input = document.createElement('input');
            input.type = 'text';
            input.className = 'word-input-box';
            input.dataset.index = idx;
            input.dataset.target = word;
            input.autocomplete = 'off';
            input.autocapitalize = 'off';
            input.spellcheck = false;
            input.setAttribute('inputmode', 'text');
            input.setAttribute('enterkeyhint', idx === rawTokens.length - 1 ? 'done' : 'next');

            // Tính toán độ rộng ô thích ứng màn hình
            const minW = isMobile ? 42 : 52;
            const maxW = isMobile ? Math.min(160, window.innerWidth - 70) : 220;
            const charW = isMobile ? 12 : 15;
            const pad = isMobile ? 14 : 22;
            const approxWidth = Math.max(minW, Math.min(maxW, word.length * charW + pad));

            input.style.width = `${approxWidth}px`;
            input.style.maxWidth = '100%';

            // Bắt sự kiện bàn phím
            input.addEventListener('keydown', (e) => this.handleBoxKeydown(e, idx));
            input.addEventListener('input', (e) => {
                const clean = (str) => str.toLowerCase().replace(/[^a-z0-9]/g, '');
                const userVal = clean(input.value);
                const targetVal = clean(word);

                // Gõ đúng ô nào đổi màu xanh ô đó ngay lập tức và phát âm thanh nhận biết
                if (userVal === targetVal) {
                    const wasCorrect = input.classList.contains('state-correct');
                    input.classList.remove('state-incorrect', 'state-hinted');
                    input.classList.add('state-correct');
                    if (!wasCorrect && typeof SoundFX !== 'undefined') {
                        SoundFX.playCorrect();
                    }
                } else {
                    input.classList.remove('state-correct');
                }

                this.handleBoxInput(e, idx);
            });

            unit.appendChild(input);

            if (punct) {
                const punctSpan = document.createElement('span');
                punctSpan.className = 'word-punctuation';
                punctSpan.textContent = punct;
                unit.appendChild(punctSpan);
            }

            const correction = document.createElement('div');
            correction.className = 'word-correction-label';
            correction.textContent = word;
            unit.appendChild(correction);

            this.dom.wordBoxesContainer.appendChild(unit);

            this.wordUnits.push({
                index: idx,
                targetWord: word,
                punct: punct,
                inputEl: input,
                unitEl: unit
            });
        });

        // Tự động focus vào ô đầu tiên nếu không phải thiết bị cảm ứng nhỏ (tránh bàn phím ảo bật che màn hình khi mới load)
        if (this.wordUnits.length > 0 && !isMobile) {
            setTimeout(() => this.wordUnits[0].inputEl.focus(), 150);
        }
    }

    adjustWordBoxWidths() {
        const isMobile = window.innerWidth <= 600;
        this.wordUnits.forEach(u => {
            const minW = isMobile ? 42 : 52;
            const maxW = isMobile ? Math.min(160, window.innerWidth - 70) : 220;
            const charW = isMobile ? 12 : 15;
            const pad = isMobile ? 14 : 22;
            const approxWidth = Math.max(minW, Math.min(maxW, u.targetWord.length * charW + pad));
            u.inputEl.style.width = `${approxWidth}px`;
        });
    }

    handleBoxKeydown(e, idx) {
        const input = e.target;

        // Phím Space (Dấu cách): Chuyển sang ô kế tiếp
        if (e.code === 'Space' || e.key === ' ') {
            e.preventDefault();
            if (idx < this.wordUnits.length - 1) {
                this.wordUnits[idx + 1].inputEl.focus();
            }
            return;
        }

        // Phím Backspace: Nếu ô hiện tại rỗng -> lùi về ô trước
        if (e.key === 'Backspace' && input.value === '' && idx > 0) {
            e.preventDefault();
            const prevInput = this.wordUnits[idx - 1].inputEl;
            prevInput.focus();
            prevInput.selectionStart = prevInput.selectionEnd = prevInput.value.length;
            return;
        }

        // Phím Mũi Tên Trái (ArrowLeft)
        if (e.key === 'ArrowLeft' && input.selectionStart === 0 && idx > 0) {
            e.preventDefault();
            this.wordUnits[idx - 1].inputEl.focus();
            return;
        }

        // Phím Mũi Tên Phải (ArrowRight)
        if (e.key === 'ArrowRight' && input.selectionEnd === input.value.length && idx < this.wordUnits.length - 1) {
            e.preventDefault();
            this.wordUnits[idx + 1].inputEl.focus();
            return;
        }
    }

    handleBoxInput(e, idx) {
        const input = e.target;
        // Nếu người dùng vô tình dán hoặc gõ khoảng trắng
        if (input.value.includes(' ')) {
            input.value = input.value.replace(/\s+/g, '');
            if (idx < this.wordUnits.length - 1) {
                this.wordUnits[idx + 1].inputEl.focus();
            }
        }
    }

    triggerProgressiveHint() {
        if (this.isChecked) return;

        const clean = (str) => str.toLowerCase().replace(/[^a-z0-9]/g, '');

        for (let i = 0; i < this.wordUnits.length; i++) {
            const unit = this.wordUnits[i];
            const currentVal = unit.inputEl.value.trim();
            const target = unit.targetWord;

            if (clean(currentVal) !== clean(target)) {
                unit.inputEl.value = target;
                unit.inputEl.classList.remove('state-incorrect');
                unit.inputEl.classList.add('state-hinted');

                let nextToFocus = null;
                for (let j = i + 1; j < this.wordUnits.length; j++) {
                    const nextVal = this.wordUnits[j].inputEl.value.trim();
                    if (clean(nextVal) !== clean(this.wordUnits[j].targetWord)) {
                        nextToFocus = this.wordUnits[j].inputEl;
                        break;
                    }
                }

                if (nextToFocus) {
                    nextToFocus.focus();
                } else if (i < this.wordUnits.length - 1) {
                    this.wordUnits[i + 1].inputEl.focus();
                } else {
                    unit.inputEl.focus();
                }
                return;
            }
        }
    }

    speakCurrentSentence() {
        const currentSentence = this.sentences[this.currentIndex];
        const audioUrl = currentSentence.audio_url || currentSentence.audioUrl;

        // Nếu có audio MP3 thật từ Test 1-10
        if (audioUrl) {
            if (this.synth) this.synth.cancel();

            if (this.timeUpdateHandler) {
                this.audioPlayer.removeEventListener('timeupdate', this.timeUpdateHandler);
                this.timeUpdateHandler = null;
            }

            this.audioPlayer.pause();

            if (this.audioPlayer.src !== new URL(audioUrl, window.location.href).href) {
                this.audioPlayer.src = audioUrl;
            }

            this.audioPlayer.playbackRate = this.rate;

            const startPlayback = () => {
                this.audioPlayer.currentTime = 0;
                this.dom.btnPlay.textContent = '🔊 Đang phát MP3...';

                this.audioPlayer.play().then(() => {
                    this.dom.btnPlay.textContent = '⏸ Tạm dừng';
                }).catch(err => {
                    console.warn('Playback error or blocked by autoplay:', err);
                    this.dom.btnPlay.textContent = '▶ Nghe câu';
                });
            };

            if (this.audioPlayer.readyState >= 1) {
                startPlayback();
            } else {
                this.audioPlayer.onloadedmetadata = () => {
                    this.audioPlayer.onloadedmetadata = null;
                    startPlayback();
                };
                this.audioPlayer.load();
            }
            return;
        }

        // Fallback sang Web Speech Synthesis (TTS)
        if (!this.synth) return;
        this.synth.cancel();

        const currentText = currentSentence.text;
        const utterance = new SpeechSynthesisUtterance(currentText);
        if (this.voice) utterance.voice = this.voice;
        utterance.rate = this.rate;
        utterance.pitch = 1.0;

        this.dom.btnPlay.textContent = '🔊 Đang đọc...';
        utterance.onend = () => {
            this.dom.btnPlay.textContent = '▶ Nghe câu';
        };
        utterance.onerror = () => {
            this.dom.btnPlay.textContent = '▶ Nghe câu';
        };

        this.synth.speak(utterance);
    }

    checkCurrentSentence() {
        if (this.isChecked) return;
        this.isChecked = true;

        const clean = (str) => str.toLowerCase().replace(/[^a-z0-9]/g, '');

        let correctCount = 0;
        let incorrectCount = 0;
        const userTypedWords = [];
        const correctFlags = [];

        this.wordUnits.forEach(unit => {
            const val = unit.inputEl.value.trim();
            userTypedWords.push(val || '___');
            unit.inputEl.disabled = true;

            const isMatch = clean(val) === clean(unit.targetWord);
            correctFlags.push(isMatch);

            if (isMatch) {
                correctCount++;
                unit.inputEl.classList.remove('state-incorrect', 'state-hinted');
                unit.inputEl.classList.add('state-correct');
            } else {
                incorrectCount++;
                unit.inputEl.classList.remove('state-correct');
                unit.inputEl.classList.add('state-incorrect');
                unit.unitEl.classList.add('has-error');
            }
        });

        const totalWords = this.wordUnits.length;
        const accuracy = totalWords > 0 ? Math.round((correctCount / totalWords) * 100) : 0;

        // Phát âm thanh nhận biết khi kiểm tra câu
        if (typeof SoundFX !== 'undefined') {
            if (accuracy === 100) {
                SoundFX.playComplete();
            } else if (correctCount > 0) {
                SoundFX.playCorrect();
            }
        }

        // Lưu trạng thái câu hiện tại
        this.savedSentenceState[this.currentIndex] = {
            isChecked: true,
            userValues: userTypedWords,
            correctFlags: correctFlags,
            accuracy: accuracy
        };

        // Cập nhật kết quả câu
        const existingResultIdx = this.results.findIndex(r => r.index === this.currentIndex);
        const resultItem = {
            index: this.currentIndex,
            target: this.sentences[this.currentIndex].text,
            userInput: userTypedWords.join(' '),
            accuracy: accuracy,
            correctWords: correctCount,
            totalWords: totalWords
        };

        if (existingResultIdx >= 0) {
            this.results[existingResultIdx] = resultItem;
        } else {
            this.results.push(resultItem);
        }

        // TỰ ĐỘNG LƯU TIẾN ĐỘ NGAY LẬP TỨC VÀO LOCALSTORAGE VÀ SERVER
        this.persistProgress();

        // Cập nhật trạng thái điểm số câu vừa kiểm tra lên thanh menu bên trái
        this.updateSentenceNavList();

        // Cập nhật giao diện đối chiếu
        this.dom.accuracyBadge.textContent = `${accuracy}% ĐỘ CHÍNH XÁC`;
        this.dom.accuracyBadge.className = 'badge';

        this.dom.userDiff.textContent = userTypedWords.join(' ');
        this.dom.targetDiff.textContent = this.sentences[this.currentIndex].text;
        this.dom.comparisonArea.classList.add('show');

        // Bản dịch nghĩa tiếng Việt
        const currentSentence = this.sentences[this.currentIndex];
        if (this.dom.translationBox && this.dom.translationText) {
            const trans = currentSentence.vi_translation || currentSentence.translation || '';
            if (trans) {
                this.dom.translationText.textContent = trans;
                this.dom.translationBox.classList.add('show');
            }
        }

        // Nút điều khiển
        this.dom.btnCheck.style.display = 'none';
        this.dom.btnNext.style.display = 'inline-flex';

        if (this.currentIndex === this.totalSentences - 1) {
            this.dom.btnNext.textContent = 'Hoàn Thành & Xem Kết Quả ➔';
        } else {
            this.dom.btnNext.textContent = 'Sang Câu Tiếp Theo ➔';
        }
        this.dom.btnNext.focus();
    }

    /**
     * Tự động lưu tiến độ vào Cơ sở dữ liệu MySQL trên Server
     */
    persistProgress() {
        // Đồng bộ trực tiếp lên Server MySQL
        fetch('/api/save-progress', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-User-Id': this.getUserId()
            },
            body: JSON.stringify({
                lesson_id: this.lessonId,
                current_index: this.currentIndex,
                total_sentences: this.totalSentences,
                completed_count: Object.keys(this.savedSentenceState).length,
                saved_state: this.savedSentenceState,
                results_json: this.results
            })
        }).then(res => {
            if (res.status === 401) {
                window.location.href = `/dang-nhap?redirect=${encodeURIComponent(window.location.href)}`;
            }
            return res.json();
        }).then(data => {
            // Đã lưu thành công vào MySQL & đồng bộ điểm luyện nghe nếu có
            if (data && data.points_awarded > 0) {
                window.dispatchEvent(new CustomEvent('dictaflow:pointsUpdated', { detail: data }));
            }
        }).catch(err => {
            console.warn('Lỗi lưu tiến độ lên MySQL:', err);
        });
    }

    nextSentence() {
        if (this.currentIndex < this.totalSentences - 1) {
            this.loadSentence(this.currentIndex + 1);
        } else {
            this.finishLesson();
        }
    }

    finishLesson() {
        const timeSpent = Math.round((Date.now() - this.startTime) / 1000);
        let totalCorrect = 0;
        let totalWords = 0;

        this.results.forEach(r => {
            totalCorrect += r.correctWords;
            totalWords += r.totalWords;
        });

        const overallAccuracy = totalWords > 0 ? Math.round((totalCorrect / totalWords) * 100) : 0;
        const totalErrors = totalWords - totalCorrect;

        this.dom.practiceWorkspace.style.display = 'none';
        if (this.dom.resumeBanner) {
            this.dom.resumeBanner.style.display = 'none';
        }
        this.dom.resultScreen.classList.add('show');

        this.dom.finalAccuracy.textContent = overallAccuracy + '%';
        this.dom.finalAccuracy.style.color = overallAccuracy >= 80 ? 'var(--correct-color)' : (overallAccuracy >= 60 ? 'var(--missing-color)' : 'var(--incorrect-color)');
        this.dom.totalTime.textContent = timeSpent + 's';
        this.dom.totalWordsCount.textContent = totalWords;
        this.dom.errorWordsCount.textContent = totalErrors;

        // Xóa bản nháp trong LocalStorage vì bài đã hoàn thành
        try {
            localStorage.removeItem(`dictaflow_progress_${this.lessonId}`);
        } catch (e) {}

        // Lưu kết quả chính thức lên Server
        this.saveRecordToServer({
            lesson_id: this.lessonId,
            mode: 'word_boxes',
            accuracy_rate: overallAccuracy,
            correct_words: totalCorrect,
            incorrect_words: totalErrors,
            missing_words: 0,
            time_spent_seconds: timeSpent,
            total_sentences: this.totalSentences,
            user_transcript: JSON.stringify(this.results)
        });
    }

    async saveRecordToServer(data) {
        try {
            const res = await fetch('/api/save-record', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-User-Id': this.getUserId()
                },
                body: JSON.stringify(data)
            });
            if (res.status === 401) {
                alert('Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại để lưu điểm thi.');
                window.location.href = `/dang-nhap?redirect=${encodeURIComponent(window.location.href)}`;
                return;
            }
            const json = await res.json();
            if (json && json.points_awarded > 0) {
                window.dispatchEvent(new CustomEvent('dictaflow:pointsUpdated', { detail: json }));
            }
        } catch (err) {
            console.error('Failed to save practice record:', err);
        }
    }
}
