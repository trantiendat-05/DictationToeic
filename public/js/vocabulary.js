/**
 * DictaFlow Vocabulary Learning Engine
 * Interactive Flashcard 3D Flip, Text-to-Speech Pronunciation, Search & Quick Quiz
 */
document.addEventListener('DOMContentLoaded', () => {
    const rawData = window.VOCAB_DATA || { topics: [], words: [] };
    const allWords = rawData.words || [];
    const allTopics = rawData.topics || [];

    // State
    let currentTopic = 'all';
    let currentMode = 'flashcard';
    let filteredWords = [...allWords];
    let currentIndex = 0;
    let isFlipped = false;

    // Mastered words tracked in LocalStorage
    let masteredWordIds = new Set();
    try {
        const stored = localStorage.getItem('dictaflow_mastered_words');
        if (stored) {
            masteredWordIds = new Set(JSON.parse(stored));
        }
    } catch (e) {}

    function saveMasteredWords() {
        try {
            localStorage.setItem('dictaflow_mastered_words', JSON.stringify([...masteredWordIds]));
        } catch (e) {}
        updateMasteredCounter();
    }

    function updateMasteredCounter() {
        const badge = document.getElementById('learnedCounterBadge');
        if (badge) {
            const count = filteredWords.filter(w => masteredWordIds.has(w.id)).length;
            badge.textContent = `${count} / ${filteredWords.length}`;
        }
    }

    // Pronunciation engine via Web Speech API
    function speakWord(text) {
        if (!('speechSynthesis' in window)) return;
        window.speechSynthesis.cancel(); // Stop any pending speech
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'en-US';
        utterance.rate = 0.88; // Slightly slower for crisp clarity
        utterance.pitch = 1.0;

        // Try to pick an en-US natural voice if available
        const voices = window.speechSynthesis.getVoices();
        const usVoice = voices.find(v => v.lang.startsWith('en-US') || v.lang.startsWith('en_US'));
        if (usVoice) utterance.voice = usVoice;

        window.speechSynthesis.speak(utterance);
    }

    // ==========================================
    // TOPIC FILTERING
    // ==========================================
    function filterWords() {
        if (currentTopic === 'all') {
            filteredWords = [...allWords];
        } else {
            filteredWords = allWords.filter(w => w.topic_id === currentTopic);
        }
        currentIndex = 0;
        updateMasteredCounter();
        renderActiveMode();
    }

    // Topic Pill Click Event
    const topicPills = document.querySelectorAll('.topic-pill');
    topicPills.forEach(pill => {
        pill.addEventListener('click', () => {
            topicPills.forEach(p => p.classList.remove('active'));
            pill.classList.add('active');
            currentTopic = pill.dataset.topic;
            filterWords();
        });
    });

    // ==========================================
    // MODE SWITCHING
    // ==========================================
    const modeTabs = document.querySelectorAll('.mode-tab-btn');
    const viewFlashcard = document.getElementById('viewFlashcard');
    const viewList = document.getElementById('viewList');
    const viewQuiz = document.getElementById('viewQuiz');

    modeTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            modeTabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            currentMode = tab.dataset.mode;

            viewFlashcard.style.display = currentMode === 'flashcard' ? 'block' : 'none';
            viewList.style.display = currentMode === 'list' ? 'block' : 'none';
            viewQuiz.style.display = currentMode === 'quiz' ? 'block' : 'none';

            renderActiveMode();
        });
    });

    function renderActiveMode() {
        if (currentMode === 'flashcard') {
            renderFlashcard();
        } else if (currentMode === 'list') {
            renderListView();
        } else if (currentMode === 'quiz') {
            startQuizSession();
        }
    }

    // ==========================================
    // 1. FLASHCARD ENGINE
    // ==========================================
    const flashcardEl = document.getElementById('flashcardElement');
    const fcFrontWord = document.getElementById('fcFrontWord');
    const fcFrontPhonetic = document.getElementById('fcFrontPhonetic');
    const fcFrontPos = document.getElementById('fcFrontPos');
    const fcFrontTopic = document.getElementById('fcFrontTopic');
    const fcFrontLevel = document.getElementById('fcFrontLevel');
    const fcBackTopic = document.getElementById('fcBackTopic');
    const fcBackMeaning = document.getElementById('fcBackMeaning');
    const fcBackExampleEn = document.getElementById('fcBackExampleEn');
    const fcBackExampleVi = document.getElementById('fcBackExampleVi');
    const fcBackMasteredStatus = document.getElementById('fcBackMasteredStatus');
    const fcCurrentIndex = document.getElementById('fcCurrentIndex');
    const fcTotalCount = document.getElementById('fcTotalCount');
    const fcProgressFill = document.getElementById('fcProgressFill');
    const btnPronounceWord = document.getElementById('btnPronounceWord');

    function renderFlashcard() {
        if (filteredWords.length === 0) {
            fcFrontWord.textContent = 'Chưa có từ vựng';
            fcFrontPhonetic.textContent = '';
            fcFrontPos.textContent = '';
            return;
        }

        if (currentIndex < 0) currentIndex = 0;
        if (currentIndex >= filteredWords.length) currentIndex = filteredWords.length - 1;

        const w = filteredWords[currentIndex];
        const topicObj = allTopics.find(t => t.id === w.topic_id);
        const topicName = topicObj ? topicObj.name : 'Từ vựng tiếng Anh';
        const isMastered = masteredWordIds.has(w.id);

        // Reset flip state
        isFlipped = false;
        flashcardEl.classList.remove('is-flipped');

        // Front
        fcFrontWord.textContent = w.word;
        fcFrontPhonetic.textContent = w.phonetic;
        fcFrontPos.textContent = w.pos;
        fcFrontTopic.textContent = topicName;
        fcFrontLevel.textContent = w.level || 'B1';

        // Back
        fcBackTopic.textContent = `${topicName} • CÂU VÍ DỤ`;
        fcBackMeaning.textContent = w.meaning_vi;
        fcBackExampleEn.textContent = `"${w.example_en}"`;
        fcBackExampleVi.textContent = w.example_vi;

        if (isMastered) {
            fcBackMasteredStatus.textContent = '✓ ĐÃ THUỘC';
            fcBackMasteredStatus.className = 'badge badge-success';
        } else {
            fcBackMasteredStatus.textContent = 'CHƯA THUỘC';
            fcBackMasteredStatus.className = 'badge badge-subtle';
        }

        // Progress bar
        fcCurrentIndex.textContent = currentIndex + 1;
        fcTotalCount.textContent = filteredWords.length;
        const pct = ((currentIndex + 1) / filteredWords.length) * 100;
        fcProgressFill.style.width = `${pct}%`;
    }

    function flipCard() {
        isFlipped = !isFlipped;
        flashcardEl.classList.toggle('is-flipped', isFlipped);
    }

    function nextCard() {
        if (currentIndex < filteredWords.length - 1) {
            currentIndex++;
            renderFlashcard();
        } else {
            // Loop back to start
            currentIndex = 0;
            renderFlashcard();
        }
    }

    function prevCard() {
        if (currentIndex > 0) {
            currentIndex--;
            renderFlashcard();
        }
    }

    function markMastered() {
        if (filteredWords.length === 0) return;
        const w = filteredWords[currentIndex];
        masteredWordIds.add(w.id);
        saveMasteredWords();

        // Audio feedback
        if (typeof SoundFX !== 'undefined') SoundFX.playCorrect();

        nextCard();
    }

    function markNeedReview() {
        if (filteredWords.length === 0) return;
        const w = filteredWords[currentIndex];
        masteredWordIds.delete(w.id);
        saveMasteredWords();

        nextCard();
    }

    function shuffleCards() {
        for (let i = filteredWords.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [filteredWords[i], filteredWords[j]] = [filteredWords[j], filteredWords[i]];
        }
        currentIndex = 0;
        renderFlashcard();
    }

    // Flashcard listeners
    flashcardEl.addEventListener('click', flipCard);
    document.getElementById('btnFcFlip').addEventListener('click', flipCard);
    document.getElementById('btnFcNext').addEventListener('click', nextCard);
    document.getElementById('btnFcPrev').addEventListener('click', prevCard);
    document.getElementById('btnFcMastered').addEventListener('click', markMastered);
    document.getElementById('btnFcNeedReview').addEventListener('click', markNeedReview);
    document.getElementById('btnFcShuffle').addEventListener('click', shuffleCards);

    btnPronounceWord.addEventListener('click', (e) => {
        e.stopPropagation();
        if (filteredWords[currentIndex]) {
            speakWord(filteredWords[currentIndex].word);
        }
    });

    // Keyboard Shortcuts for Flashcards
    window.addEventListener('keydown', (e) => {
        if (currentMode !== 'flashcard') return;
        // Don't trigger if user is focusing an input
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;

        if (e.code === 'Space') {
            e.preventDefault();
            flipCard();
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            markMastered();
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            markNeedReview();
        }
    });

    // ==========================================
    // 2. LIST & SEARCH VIEW
    // ==========================================
    const vocabSearchInput = document.getElementById('vocabSearchInput');
    const vocabWordsGrid = document.getElementById('vocabWordsGrid');
    const vocabResultCount = document.getElementById('vocabResultCount');
    const btnClearSearch = document.getElementById('btnClearSearch');

    function renderListView() {
        const query = vocabSearchInput.value.trim().toLowerCase();
        let displayList = filteredWords;

        if (query) {
            displayList = filteredWords.filter(w => {
                return w.word.toLowerCase().includes(query) ||
                    w.meaning_vi.toLowerCase().includes(query) ||
                    w.phonetic.toLowerCase().includes(query) ||
                    w.example_en.toLowerCase().includes(query);
            });
            btnClearSearch.style.display = 'block';
        } else {
            btnClearSearch.style.display = 'none';
        }

        vocabResultCount.textContent = `${displayList.length} từ`;
        vocabWordsGrid.innerHTML = '';

        if (displayList.length === 0) {
            vocabWordsGrid.innerHTML = `
                <div class="empty-vocab-box">
                    <p>Không tìm thấy từ vựng nào khớp với từ khóa "<strong>${escapeHtml(query)}</strong>".</p>
                </div>
            `;
            return;
        }

        displayList.forEach(w => {
            const isMastered = masteredWordIds.has(w.id);
            const card = document.createElement('div');
            card.className = `card word-list-card ${isMastered ? 'is-mastered' : ''}`;
            card.innerHTML = `
                <div class="wlc-header">
                    <div class="wlc-word-wrap">
                        <span class="wlc-word">${escapeHtml(w.word)}</span>
                        <button type="button" class="btn-list-speak" data-word="${escapeHtml(w.word)}" title="Phát âm">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path></svg>
                        </button>
                    </div>
                    <div class="wlc-badges">
                        <span class="wlc-pos font-mono">${escapeHtml(w.pos)}</span>
                        <span class="wlc-level font-mono">${escapeHtml(w.level || 'B1')}</span>
                    </div>
                </div>
                <div class="wlc-phonetic font-mono">${escapeHtml(w.phonetic)}</div>
                <div class="wlc-meaning">${escapeHtml(w.meaning_vi)}</div>
                <div class="wlc-example">
                    <div class="wlc-example-en">"${escapeHtml(w.example_en)}"</div>
                    <div class="wlc-example-vi">${escapeHtml(w.example_vi)}</div>
                </div>
                <div class="wlc-footer">
                    <button type="button" class="btn-toggle-mastered ${isMastered ? 'active' : ''}" data-id="${w.id}">
                        ${isMastered ? '✓ Đã thuộc' : '◯ Đánh dấu đã thuộc'}
                    </button>
                </div>
            `;
            vocabWordsGrid.appendChild(card);
        });

        // Attach audio speaker click
        vocabWordsGrid.querySelectorAll('.btn-list-speak').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                speakWord(btn.dataset.word);
            });
        });

        // Attach mastered toggle click
        vocabWordsGrid.querySelectorAll('.btn-toggle-mastered').forEach(btn => {
            btn.addEventListener('click', () => {
                const wid = parseInt(btn.dataset.id, 10);
                if (masteredWordIds.has(wid)) {
                    masteredWordIds.delete(wid);
                } else {
                    masteredWordIds.add(wid);
                    if (typeof SoundFX !== 'undefined') SoundFX.playCorrect();
                }
                saveMasteredWords();
                renderListView();
            });
        });
    }

    vocabSearchInput.addEventListener('input', renderListView);
    btnClearSearch.addEventListener('click', () => {
        vocabSearchInput.value = '';
        renderListView();
        vocabSearchInput.focus();
    });

    // ==========================================
    // 3. QUICK QUIZ ENGINE
    // ==========================================
    const quizCurrentStep = document.getElementById('quizCurrentStep');
    const quizTotalStep = document.getElementById('quizTotalStep');
    const quizScoreVal = document.getElementById('quizScoreVal');
    const quizTargetWord = document.getElementById('quizTargetWord');
    const quizTargetPhonetic = document.getElementById('quizTargetPhonetic');
    const quizOptionsList = document.getElementById('quizOptionsList');
    const quizFeedbackBar = document.getElementById('quizFeedbackBar');
    const quizFeedbackMessage = document.getElementById('quizFeedbackMessage');
    const btnQuizNext = document.getElementById('btnQuizNext');
    const quizSummaryCard = document.getElementById('quizSummaryCard');
    const quizFinalScoreDetail = document.getElementById('quizFinalScoreDetail');
    const btnRestartQuiz = document.getElementById('btnRestartQuiz');
    const btnQuizPronounce = document.getElementById('btnQuizPronounce');

    let quizQuestions = [];
    let quizIndex = 0;
    let quizScore = 0;
    let quizAnswered = false;

    function startQuizSession() {
        const pool = filteredWords.length >= 4 ? filteredWords : allWords;
        // Shuffle pool and take up to 10
        const shuffled = [...pool].sort(() => 0.5 - Math.random());
        const selected = shuffled.slice(0, Math.min(10, shuffled.length));

        quizQuestions = selected.map(target => {
            // Pick 3 distractors
            const distractors = allWords.filter(w => w.id !== target.id)
                .sort(() => 0.5 - Math.random())
                .slice(0, 3);
            const options = [target, ...distractors].sort(() => 0.5 - Math.random());

            return {
                target: target,
                options: options,
                correctId: target.id
            };
        });

        quizIndex = 0;
        quizScore = 0;
        quizScoreVal.textContent = '0';
        quizTotalStep.textContent = quizQuestions.length;

        quizSummaryCard.style.display = 'none';
        document.querySelector('.quiz-prompt-box').style.display = 'block';
        quizOptionsList.style.display = 'grid';

        renderQuizQuestion();
    }

    function renderQuizQuestion() {
        quizAnswered = false;
        quizFeedbackBar.style.display = 'none';

        if (quizIndex >= quizQuestions.length) {
            endQuizSession();
            return;
        }

        quizCurrentStep.textContent = quizIndex + 1;
        const q = quizQuestions[quizIndex];

        quizTargetWord.textContent = q.target.word;
        quizTargetPhonetic.textContent = q.target.phonetic;

        // Auto pronounce in quiz
        speakWord(q.target.word);

        quizOptionsList.innerHTML = '';
        q.options.forEach((opt, idx) => {
            const letter = String.fromCharCode(65 + idx);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'quiz-opt-btn';
            btn.innerHTML = `<span class="opt-key font-mono">${letter}</span> <span class="opt-text">${escapeHtml(opt.meaning_vi)}</span>`;
            btn.addEventListener('click', () => handleQuizAnswer(opt.id, btn));
            quizOptionsList.appendChild(btn);
        });
    }

    function handleQuizAnswer(selectedId, clickedBtn) {
        if (quizAnswered) return;
        quizAnswered = true;

        const q = quizQuestions[quizIndex];
        const isCorrect = (selectedId === q.correctId);
        const allBtns = quizOptionsList.querySelectorAll('.quiz-opt-btn');

        allBtns.forEach(btn => btn.disabled = true);

        if (isCorrect) {
            clickedBtn.classList.add('correct');
            quizScore += 100;
            quizScoreVal.textContent = quizScore;
            quizFeedbackMessage.innerHTML = '✓ CHÍNH XÁC! (+100 điểm)';
            quizFeedbackBar.className = 'quiz-feedback-bar feedback-success';

            if (typeof SoundFX !== 'undefined') SoundFX.playCorrect();
        } else {
            clickedBtn.classList.add('wrong');
            // Highlight the right one
            q.options.forEach((opt, idx) => {
                if (opt.id === q.correctId) {
                    allBtns[idx].classList.add('correct');
                }
            });
            quizFeedbackMessage.innerHTML = `✕ CHƯA ĐÚNG. Đáp án đúng: "${escapeHtml(q.target.meaning_vi)}"`;
            quizFeedbackBar.className = 'quiz-feedback-bar feedback-wrong';
        }

        quizFeedbackBar.style.display = 'flex';
    }

    btnQuizNext.addEventListener('click', () => {
        quizIndex++;
        renderQuizQuestion();
    });

    btnQuizPronounce.addEventListener('click', () => {
        if (quizQuestions[quizIndex]) {
            speakWord(quizQuestions[quizIndex].target.word);
        }
    });

    function endQuizSession() {
        document.querySelector('.quiz-prompt-box').style.display = 'none';
        quizOptionsList.style.display = 'none';
        quizFeedbackBar.style.display = 'none';

        const total = quizQuestions.length;
        const correctCount = quizScore / 100;
        quizFinalScoreDetail.textContent = `${correctCount} / ${total} câu đúng (${quizScore} điểm)`;
        quizSummaryCard.style.display = 'block';

        if (typeof SoundFX !== 'undefined' && correctCount >= total * 0.7) {
            SoundFX.playComplete();
        }
    }

    btnRestartQuiz.addEventListener('click', startQuizSession);

    // Initial render
    updateMasteredCounter();
    renderFlashcard();

    // Helper
    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
});
