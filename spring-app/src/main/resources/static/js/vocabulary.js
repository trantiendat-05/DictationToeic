/**
 * DictaFlow Vocabulary Learning Engine
 * Interactive Flashcard 3D Flip, Text-to-Speech Pronunciation, Search & Quick Quiz
 */
document.addEventListener('DOMContentLoaded', () => {
    const rawData = window.VOCAB_DATA || { groups: [], topics: [], words: [] };
    const allGroups = rawData.groups || [];
    const allTopics = rawData.topics || [];
    const allWords = rawData.words || [];

    const topicMap = new Map(allTopics.map(t => [t.id, t]));
    const groupMap = new Map(allGroups.map(g => [g.id, g]));

    // State
    let currentGroup = 'all';
    let currentTopic = 'all';
    let currentStatus = 'all';
    let currentMode = 'flashcard';
    let scopedWords = [...allWords];
    let filteredWords = [...allWords];
    let currentIndex = 0;
    let isFlipped = false;

    // Mastered words isolated per user account from MySQL (never shared via localStorage)
    const initialMastered = Array.isArray(window.VOCAB_MASTERED_IDS) ? window.VOCAB_MASTERED_IDS : [];
    let masteredWordIds = new Set(initialMastered.map(id => parseInt(id, 10)).filter(id => !isNaN(id)));

    try {
        // Xóa dữ liệu cache trình duyệt cũ dùng chung giữa các tài khoản
        localStorage.removeItem('dictaflow_mastered_words');
    } catch (e) {}

    async function persistMasteredWord(wordId, isMastered) {
        updateMasteredCounter();
        try {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const res = await fetch('/api/vocabulary/toggle-mastered', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfMeta ? csrfMeta.content : ''
                },
                body: JSON.stringify({ word_id: wordId, mastered: Boolean(isMastered) })
            });
            const data = await res.json();
            if (data && data.success && Array.isArray(data.mastered_ids)) {
                masteredWordIds = new Set(data.mastered_ids.map(id => parseInt(id, 10)));
                updateMasteredCounter();
            }
        } catch (e) {
            console.warn('Không thể đồng bộ từ đã thuộc lên máy chủ:', e);
        }
    }

    function updateMasteredCounter() {
        const badge = document.getElementById('learnedCounterBadge');
        if (badge) {
            const count = scopedWords.filter(w => masteredWordIds.has(w.id)).length;
            badge.textContent = `${count} / ${scopedWords.length}`;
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
    // GROUP, TOPIC & STATUS FILTERING
    // ==========================================
    const groupPills = document.querySelectorAll('#groupPillsWrap .group-pill');
    const statusPills = document.querySelectorAll('#vocabStatusTabs .status-pill');
    const topicSelect = document.getElementById('vocabTopicSelect');
    const topicPillsWrap = document.getElementById('topicPillsWrap');
    const vocabActiveDesc = document.getElementById('vocabActiveDesc');

    function updateActiveDescription() {
        if (!vocabActiveDesc) return;
        if (currentTopic !== 'all') {
            const top = topicMap.get(currentTopic);
            if (top) {
                vocabActiveDesc.textContent = `${top.name} (${top.name_vi}) — ${top.description}`;
                return;
            }
        }
        if (currentGroup !== 'all') {
            const grp = groupMap.get(currentGroup);
            if (grp) {
                vocabActiveDesc.textContent = `${String(grp.number).padStart(2, '0')}. ${grp.name} (${grp.name_vi}): ${grp.description}`;
                return;
            }
        }
        vocabActiveDesc.textContent = `Hiển thị toàn bộ ${allWords.length} từ thuộc ${allTopics.length} chủ đề (${allGroups.length} nhóm lớn).`;
    }

    function syncGroupPillsUI() {
        groupPills.forEach(p => {
            p.classList.toggle('active', p.dataset.group === currentGroup);
        });
    }

    function renderSubTopicPills() {
        if (!topicPillsWrap) return;
        if (currentGroup === 'all') {
            topicPillsWrap.style.display = 'none';
            topicPillsWrap.innerHTML = '';
            return;
        }

        const groupTopics = allTopics.filter(t => t.group_id === currentGroup);
        const groupTotal = allWords.filter(w => w.group_id === currentGroup).length;

        topicPillsWrap.style.display = 'flex';
        topicPillsWrap.innerHTML = '';

        const allInGroupBtn = document.createElement('button');
        allInGroupBtn.type = 'button';
        allInGroupBtn.className = `topic-pill ${currentTopic === 'all' ? 'active' : ''}`;
        allInGroupBtn.dataset.topic = 'all';
        allInGroupBtn.textContent = `Cả nhóm (${groupTotal})`;
        allInGroupBtn.addEventListener('click', () => {
            currentTopic = 'all';
            if (topicSelect) topicSelect.value = 'all';
            renderSubTopicPills();
            updateActiveDescription();
            filterWords();
        });
        topicPillsWrap.appendChild(allInGroupBtn);

        groupTopics.forEach(t => {
            const count = allWords.filter(w => w.topic_id === t.id).length;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `topic-pill ${currentTopic === t.id ? 'active' : ''}`;
            btn.dataset.topic = t.id;
            btn.innerHTML = `${escapeHtml(t.name)} <span class="topic-pill-vi">• ${escapeHtml(t.name_vi || '')}</span> (${count})`;
            btn.addEventListener('click', () => {
                currentTopic = t.id;
                if (topicSelect) topicSelect.value = t.id;
                renderSubTopicPills();
                updateActiveDescription();
                filterWords();
            });
            topicPillsWrap.appendChild(btn);
        });
    }

    function filterWords() {
        if (currentTopic !== 'all') {
            scopedWords = allWords.filter(w => w.topic_id === currentTopic);
        } else if (currentGroup !== 'all') {
            scopedWords = allWords.filter(w => w.group_id === currentGroup);
        } else {
            scopedWords = [...allWords];
        }

        if (currentStatus === 'unlearned') {
            filteredWords = scopedWords.filter(w => !masteredWordIds.has(w.id));
        } else if (currentStatus === 'mastered') {
            filteredWords = scopedWords.filter(w => masteredWordIds.has(w.id));
        } else {
            filteredWords = [...scopedWords];
        }

        currentIndex = 0;
        updateMasteredCounter();
        renderActiveMode();
    }

    groupPills.forEach(pill => {
        pill.addEventListener('click', () => {
            currentGroup = pill.dataset.group;
            currentTopic = 'all';
            if (topicSelect) topicSelect.value = 'all';
            syncGroupPillsUI();
            renderSubTopicPills();
            updateActiveDescription();
            filterWords();
        });
    });

    if (topicSelect) {
        topicSelect.addEventListener('change', () => {
            const val = topicSelect.value;
            if (val === 'all') {
                currentTopic = 'all';
            } else {
                const top = topicMap.get(val);
                currentTopic = val;
                if (top && top.group_id) {
                    currentGroup = top.group_id;
                    syncGroupPillsUI();
                }
            }
            renderSubTopicPills();
            updateActiveDescription();
            filterWords();
        });
    }

    statusPills.forEach(pill => {
        pill.addEventListener('click', () => {
            statusPills.forEach(p => p.classList.remove('active'));
            pill.classList.add('active');
            currentStatus = pill.dataset.status;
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
            isFlipped = false;
            flashcardEl.classList.remove('is-flipped');
            fcFrontTopic.textContent = 'TRỐNG';
            fcFrontLevel.textContent = '--';
            fcFrontWord.textContent = currentStatus === 'mastered'
                ? 'Chưa có từ đã thuộc'
                : (currentStatus === 'unlearned' ? 'Đã thuộc hết nhóm này!' : 'Chưa có từ vựng');
            fcFrontPhonetic.textContent = 'Hãy chọn nhóm khác hoặc chuyển bộ lọc trạng thái';
            fcFrontPos.textContent = '';
            fcBackTopic.textContent = 'THÔNG BÁO';
            fcBackMeaning.textContent = 'Không có thẻ nào phù hợp bộ lọc hiện tại.';
            fcBackExampleEn.textContent = '';
            fcBackExampleVi.textContent = '';
            fcCurrentIndex.textContent = '0';
            fcTotalCount.textContent = '0';
            fcProgressFill.style.width = '0%';
            return;
        }

        if (currentIndex < 0) currentIndex = 0;
        if (currentIndex >= filteredWords.length) currentIndex = filteredWords.length - 1;

        const w = filteredWords[currentIndex];
        const topicObj = topicMap.get(w.topic_id);
        const topicName = topicObj
            ? (topicObj.name_vi ? `${topicObj.name} (${topicObj.name_vi})` : topicObj.name)
            : 'Từ vựng tiếng Anh';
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
        if (filteredWords.length === 0) return;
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
        persistMasteredWord(w.id, true);

        // Audio feedback
        if (typeof SoundFX !== 'undefined') SoundFX.playCorrect();

        if (currentStatus === 'unlearned') {
            filteredWords = scopedWords.filter(item => !masteredWordIds.has(item.id));
            if (currentIndex >= filteredWords.length) currentIndex = 0;
            renderFlashcard();
        } else {
            nextCard();
        }
    }

    function markNeedReview() {
        if (filteredWords.length === 0) return;
        const w = filteredWords[currentIndex];
        masteredWordIds.delete(w.id);
        persistMasteredWord(w.id, false);

        if (currentStatus === 'mastered') {
            filteredWords = scopedWords.filter(item => masteredWordIds.has(item.id));
            if (currentIndex >= filteredWords.length) currentIndex = 0;
            renderFlashcard();
        } else {
            nextCard();
        }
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
            const topicObj = topicMap.get(w.topic_id);
            const topicLabel = topicObj ? topicObj.name : '';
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
                <div class="wlc-meta-sub">
                    <span class="wlc-phonetic font-mono">${escapeHtml(w.phonetic)}</span>
                    ${topicLabel ? `<span class="wlc-topic-tag">${escapeHtml(topicLabel)}</span>` : ''}
                </div>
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
                let nextState = false;
                if (masteredWordIds.has(wid)) {
                    masteredWordIds.delete(wid);
                    nextState = false;
                } else {
                    masteredWordIds.add(wid);
                    nextState = true;
                    if (typeof SoundFX !== 'undefined') SoundFX.playCorrect();
                }
                persistMasteredWord(wid, nextState);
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
        const pool = filteredWords.length > 0 ? filteredWords : (scopedWords.length > 0 ? scopedWords : allWords);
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
