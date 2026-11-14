/**
 * DictaFlow - Granular Word-by-Word Dictation Engine
 * Handles Word Input Boxes, Progressive Hint, Real Audio MP3 Trimming, and Instant Scoring
 */

class DictationEngine {
    constructor(config) {
        this.lessonId = config.lessonId;
        this.sentences = config.sentences || [];
        this.currentIndex = 0;
        this.totalSentences = this.sentences.length;
        this.rate = 1.0;
        this.startTime = Date.now();
        this.results = [];
        this.wordUnits = [];
        this.isChecked = false;
        this.savedSentenceState = {};

        // TTS Voice fallback
        this.voice = null;
        this.synth = window.speechSynthesis;
        this.initVoice();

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

        // DOM elements
        this.dom = {
            currentSentenceIndex: document.getElementById('currentSentenceIndex'),
            totalSentencesCount: document.getElementById('totalSentencesCount'),
            sentenceLabel: document.getElementById('sentenceLabel'),
            progressBar: document.getElementById('progressBar'),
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
        this.loadSentence(0);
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
        // Play / Pause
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

        // Repeat sentence
        this.dom.btnRepeat.addEventListener('click', () => this.speakCurrentSentence());

        // Speed change
        this.dom.speedSelect.addEventListener('change', (e) => {
            this.rate = parseFloat(e.target.value);
            if (this.audioPlayer) {
                this.audioPlayer.playbackRate = this.rate;
            }
            this.speakCurrentSentence();
        });

        // Progressive Hint (Gợi ý từng ô chưa đúng hoặc chưa nhập)
        this.dom.btnHint.addEventListener('click', () => this.triggerProgressiveHint());

        // Previous sentence (Quay lại câu trước)
        if (this.dom.btnPrev) {
            this.dom.btnPrev.addEventListener('click', () => this.prevSentence());
        }

        // Check sentence
        this.dom.btnCheck.addEventListener('click', () => this.checkCurrentSentence());

        // Next sentence
        this.dom.btnNext.addEventListener('click', () => this.nextSentence());

        // Hotkeys
        document.addEventListener('keydown', (e) => this.handleHotkeys(e));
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

        // Cập nhật tiến độ
        this.dom.currentSentenceIndex.textContent = this.currentIndex + 1;
        this.dom.totalSentencesCount.textContent = this.totalSentences;
        const progressPct = ((this.currentIndex) / this.totalSentences) * 100;
        this.dom.progressBar.style.width = progressPct + '%';

        // Cập nhật nhãn phân loại (Câu hỏi / Đáp án A / B / C)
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

        // Kiểm tra xem câu này đã từng được làm và lưu chưa
        const saved = this.savedSentenceState[this.currentIndex];
        if (saved && saved.isChecked) {
            this.isChecked = true;
            this.dom.btnCheck.style.display = 'none';
            this.dom.btnNext.style.display = 'inline-flex';
            this.dom.comparisonArea.classList.add('show');

            // Phục hồi giá trị các ô
            saved.userValues.forEach((val, i) => {
                if (this.wordUnits[i]) {
                    this.wordUnits[i].inputEl.value = val;
                    this.wordUnits[i].inputEl.disabled = true;
                    if (saved.correctFlags && saved.correctFlags[i]) {
                        this.wordUnits[i].inputEl.className = 'word-input-box state-correct';
                    } else {
                        this.wordUnits[i].inputEl.className = 'word-input-box state-incorrect';
                        this.wordUnits[i].unitEl.classList.add('has-error');
                    }
                }
            });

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
                this.dom.btnNext.textContent = 'Sang Câu Tiếp Theo ➔ (Enter)';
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

        // Tự động phát âm thanh câu
        setTimeout(() => {
            this.speakCurrentSentence();
        }, 300);
    }

    /**
     * Tách câu thành từng từ và tạo ô input tương ứng
     */
    renderWordBoxes(sentenceText) {
        this.dom.wordBoxesContainer.innerHTML = '';
        this.wordUnits = [];

        // Tách câu thành danh sách từ
        const rawTokens = sentenceText.trim().split(/\s+/).filter(Boolean);

        rawTokens.forEach((tok, idx) => {
            // Tách dấu câu cuối (như ? . , !)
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

            // Tính toán độ rộng ô theo độ dài từ để giao diện cân đối
            const approxWidth = Math.max(54, Math.min(220, word.length * 15 + 24));
            input.style.width = `${approxWidth}px`;

            // Gắn sự kiện gõ phím cho từng ô
            input.addEventListener('keydown', (e) => this.handleBoxKeydown(e, idx));
            input.addEventListener('input', (e) => {
                const clean = (str) => str.toLowerCase().replace(/[^a-z0-9]/g, '');
                const userVal = clean(input.value);
                const targetVal = clean(word);

                // Gõ đúng ô nào -> ô đó đổi ngay sang màu xanh lá
                if (userVal === targetVal) {
                    input.classList.remove('state-incorrect', 'state-hinted');
                    input.classList.add('state-correct');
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

        // Focus vào ô đầu tiên
        if (this.wordUnits.length > 0) {
            setTimeout(() => this.wordUnits[0].inputEl.focus(), 150);
        }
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
            // Đặt con trỏ vào cuối ô trước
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
        // Nếu người dùng vô tình dán hoặc gõ khoảng trắng vào ô
        if (input.value.includes(' ')) {
            input.value = input.value.replace(/\s+/g, '');
            if (idx < this.wordUnits.length - 1) {
                this.wordUnits[idx + 1].inputEl.focus();
            }
        }
    }

    /**
     * Chức năng Gợi Ý Từng Ô:
     * Quét tìm ô đầu tiên chưa nhập hoặc gõ sai -> Điền từ đúng và chuyển sang ô kế tiếp
     */
    triggerProgressiveHint() {
        if (this.isChecked) return;

        const clean = (str) => str.toLowerCase().replace(/[^a-z0-9]/g, '');

        for (let i = 0; i < this.wordUnits.length; i++) {
            const unit = this.wordUnits[i];
            const currentVal = unit.inputEl.value.trim();
            const target = unit.targetWord;

            // Nếu ô này rỗng hoặc sai so với từ gốc
            if (clean(currentVal) !== clean(target)) {
                unit.inputEl.value = target;
                unit.inputEl.classList.remove('state-incorrect');
                unit.inputEl.classList.add('state-hinted');

                // Chuyển focus sang ô chưa đúng tiếp theo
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

        // Lưu trạng thái câu để khi quay lại vẫn giữ nguyên
        this.savedSentenceState[this.currentIndex] = {
            isChecked: true,
            userValues: userTypedWords,
            correctFlags: correctFlags
        };

        const totalWords = this.wordUnits.length;
        const accuracy = totalWords > 0 ? Math.round((correctCount / totalWords) * 100) : 0;

        // Cập nhật badge độ chính xác
        this.dom.accuracyBadge.textContent = `${accuracy}% ĐỘ CHÍNH XÁC`;
        this.dom.accuracyBadge.className = 'badge';

        // Render bảng đối chiếu
        this.dom.userDiff.textContent = userTypedWords.join(' ');
        this.dom.targetDiff.textContent = this.sentences[this.currentIndex].text;
        this.dom.comparisonArea.classList.add('show');

        // Hiển thị Bản dịch tiếng Việt nếu có
        const currentSentence = this.sentences[this.currentIndex];
        if (this.dom.translationBox && this.dom.translationText) {
            const trans = currentSentence.vi_translation || currentSentence.translation || '';
            if (trans) {
                this.dom.translationText.textContent = trans;
                this.dom.translationBox.classList.add('show');
            }
        }

        // Lưu kết quả của câu
        this.results.push({
            index: this.currentIndex,
            target: this.sentences[this.currentIndex].text,
            userInput: userTypedWords.join(' '),
            accuracy: accuracy,
            correctWords: correctCount,
            totalWords: totalWords
        });

        // Nút điều khiển
        this.dom.btnCheck.style.display = 'none';
        this.dom.btnNext.style.display = 'inline-flex';

        if (this.currentIndex === this.totalSentences - 1) {
            this.dom.btnNext.textContent = 'Hoàn Thành & Xem Kết Quả ➔';
        } else {
            this.dom.btnNext.textContent = 'Sang Câu Tiếp Theo ➔ (Enter)';
        }
        this.dom.btnNext.focus();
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
        this.dom.resultScreen.classList.add('show');

        this.dom.finalAccuracy.textContent = overallAccuracy + '%';
        this.dom.finalAccuracy.style.color = overallAccuracy >= 80 ? 'var(--correct-color)' : (overallAccuracy >= 60 ? 'var(--missing-color)' : 'var(--incorrect-color)');
        this.dom.totalTime.textContent = timeSpent + 's';
        this.dom.totalWordsCount.textContent = totalWords;
        this.dom.errorWordsCount.textContent = totalErrors;

        // Lưu kết quả lên server PHP
        this.saveRecordToServer({
            lesson_id: this.lessonId,
            mode: 'word_boxes',
            accuracy_rate: overallAccuracy,
            correct_words: totalCorrect,
            incorrect_words: totalErrors,
            missing_words: 0,
            time_spent_seconds: timeSpent,
            user_transcript: JSON.stringify(this.results)
        });
    }

    async saveRecordToServer(data) {
        try {
            const res = await fetch('index.php?route=api/save-record', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            await res.json();
        } catch (err) {
            console.error('Failed to save practice record:', err);
        }
    }
}
