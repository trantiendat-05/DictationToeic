/**
 * Sentence Puzzle - Trò Chơi Sắp Xếp Câu
 * Pure White / Sharp Edges Interactive Drag-and-Drop & Click Engine
 */

(function () {
    'use strict';

    // Game State
    let currentLevel = 'easy';
    let puzzles = [];
    let currentIndex = 0;
    let score = 0;
    let correctCount = 0;
    let retryCount = 0;
    let totalTimeSpent = 0;
    let puzzleLogs = [];
    let isSolved = false;
    let hintsUsedInCurrent = 0;

    // Timer State
    const TIME_LIMIT = 45; // 45s per puzzle
    let timerInterval = null;
    let timeLeft = TIME_LIMIT;

    // Arranged words tracking: array of { id, text }
    let currentArranged = [];
    let availableBankWords = [];

    // DOM Elements
    const levelSelector = document.getElementById('levelSelector');
    const questionCounter = document.getElementById('questionCounter');
    const timerDisplay = document.getElementById('timerDisplay');
    const timerBarFill = document.getElementById('timerBarFill');
    const scoreDisplay = document.getElementById('scoreDisplay');
    const gameLoadingState = document.getElementById('gameLoadingState');
    const puzzleContainer = document.getElementById('puzzleContainer');

    // Puzzle Elements
    const btnToggleMeaningHint = document.getElementById('btnToggleMeaningHint');
    const meaningHintBox = document.getElementById('meaningHintBox');
    const meaningHintText = document.getElementById('meaningHintText');

    const dropZone = document.getElementById('dropZone');
    const dropPlaceholder = document.getElementById('dropPlaceholder');
    const arrangedWordsList = document.getElementById('arrangedWordsList');
    const puzzlePunctuation = document.getElementById('puzzlePunctuation');
    const scrambledBank = document.getElementById('scrambledBank');

    // Control Buttons
    const btnCheckPuzzle = document.getElementById('btnCheckPuzzle');
    const btnResetPuzzle = document.getElementById('btnResetPuzzle');
    const btnHintWord = document.getElementById('btnHintWord');
    const btnNextPuzzle = document.getElementById('btnNextPuzzle');

    // Feedback & Audio
    const puzzleFeedback = document.getElementById('puzzleFeedback');
    const feedbackBadge = document.getElementById('feedbackBadge');
    const feedbackSentence = document.getElementById('feedbackSentence');
    const feedbackTranslation = document.getElementById('feedbackTranslation');
    const btnPlaySentenceAudio = document.getElementById('btnPlaySentenceAudio');
    const puzzleAudioElement = document.getElementById('puzzleAudioElement');

    // Summary Elements
    const gameSummaryCard = document.getElementById('gameSummaryCard');
    const btnPlayAgain = document.getElementById('btnPlayAgain');
    const btnToggleReview = document.getElementById('btnToggleReview');
    const reviewQuestionsList = document.getElementById('reviewQuestionsList');

    // History Drawer
    const btnToggleHistory = document.getElementById('btnToggleHistory');
    const historyDrawer = document.getElementById('historyDrawer');
    const historyDrawerBackdrop = document.getElementById('historyDrawerBackdrop');
    const btnCloseHistoryDrawer = document.getElementById('btnCloseHistoryDrawer');
    const historyDrawerBody = document.getElementById('historyDrawerBody');

    // Drag-and-Drop Variables
    let draggedItem = null;

    // Level Selector Events
    levelSelector.querySelectorAll('.level-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (btn.classList.contains('active')) return;
            levelSelector.querySelectorAll('.level-tab-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentLevel = btn.dataset.level;
            startNewGame(currentLevel);
        });
    });

    // Control Button Events
    btnCheckPuzzle.addEventListener('click', checkAnswer);
    btnResetPuzzle.addEventListener('click', resetCurrentPuzzle);
    btnHintWord.addEventListener('click', provideHint);
    btnNextPuzzle.addEventListener('click', () => {
        currentIndex++;
        if (currentIndex < puzzles.length) {
            renderPuzzle();
        } else {
            endGame();
        }
    });

    btnToggleMeaningHint.addEventListener('click', () => {
        const isHidden = meaningHintBox.style.display === 'none';
        meaningHintBox.style.display = isHidden ? 'block' : 'none';
        btnToggleMeaningHint.textContent = isHidden ? '✕ Ẩn Gợi Ý Nghĩa' : '💡 Xem Gợi Ý Nghĩa';
    });

    btnPlaySentenceAudio.addEventListener('click', () => {
        if (!puzzleAudioElement.src) return;
        puzzleAudioElement.currentTime = 0;
        puzzleAudioElement.play().catch(() => {});
    });

    btnPlayAgain.addEventListener('click', () => {
        startNewGame(currentLevel);
    });

    btnToggleReview.addEventListener('click', () => {
        const isHidden = reviewQuestionsList.style.display === 'none';
        reviewQuestionsList.style.display = isHidden ? 'block' : 'none';
        btnToggleReview.textContent = isHidden ? '✕ Thu Gọn Xem Lại' : '🔍 Xem Lại Toàn Bộ 10 Câu Đố';
    });

    // History Drawer Events
    btnToggleHistory.addEventListener('click', openHistoryDrawer);
    btnCloseHistoryDrawer.addEventListener('click', closeHistoryDrawer);
    historyDrawerBackdrop.addEventListener('click', closeHistoryDrawer);

    // Initialize Game
    startNewGame(currentLevel);

    // ========================================================
    // GAME ENGINE FUNCTIONS
    // ========================================================

    function startNewGame(level) {
        clearInterval(timerInterval);
        puzzleAudioElement.pause();

        currentIndex = 0;
        score = 0;
        correctCount = 0;
        retryCount = 0;
        totalTimeSpent = 0;
        puzzleLogs = [];
        isSolved = false;

        scoreDisplay.textContent = '0';
        gameSummaryCard.style.display = 'none';
        puzzleContainer.style.display = 'none';
        gameLoadingState.style.display = 'block';

        fetch(`/api/game/sentence-puzzle-data?level=${encodeURIComponent(level)}`)
            .then(res => res.json())
            .then(data => {
                gameLoadingState.style.display = 'none';
                if (!data.success || !data.puzzles || data.puzzles.length === 0) {
                    alert(data.message || 'Không thể tải câu đố, vui lòng thử lại!');
                    return;
                }
                puzzles = data.puzzles;
                puzzleContainer.style.display = 'block';
                renderPuzzle();
            })
            .catch(err => {
                gameLoadingState.style.display = 'none';
                alert('Lỗi kết nối khi tải dữ liệu Sentence Puzzle.');
                console.error(err);
            });
    }

    function renderPuzzle() {
        clearInterval(timerInterval);
        isSolved = false;
        hintsUsedInCurrent = 0;
        currentArranged = [];
        const p = puzzles[currentIndex];

        // Question Counter
        questionCounter.textContent = `${currentIndex + 1} / ${puzzles.length}`;

        // Reset UI Elements
        meaningHintBox.style.display = 'none';
        btnToggleMeaningHint.textContent = '💡 Xem Gợi Ý Nghĩa';
        meaningHintText.textContent = p.vi_translation || 'Sắp xếp các từ thành câu đúng';

        puzzleFeedback.style.display = 'none';
        btnNextPuzzle.style.display = 'none';
        btnCheckPuzzle.style.display = 'inline-flex';
        btnResetPuzzle.disabled = false;
        btnHintWord.disabled = false;
        dropZone.classList.remove('drop-zone-success', 'drop-zone-error');

        // Punctuation
        puzzlePunctuation.textContent = p.punctuation || '.';

        // Audio Source
        puzzleAudioElement.src = p.audio_url || '';

        // Reset Timer
        timeLeft = TIME_LIMIT;
        timerDisplay.textContent = `${timeLeft}s`;
        timerBarFill.style.width = '100%';
        timerBarFill.style.backgroundColor = '#111827';

        timerInterval = setInterval(() => {
            timeLeft--;
            totalTimeSpent++;
            timerDisplay.textContent = `${timeLeft}s`;
            const pct = (timeLeft / TIME_LIMIT) * 100;
            timerBarFill.style.width = `${Math.max(0, pct)}%`;

            if (timeLeft <= 10) {
                timerBarFill.style.backgroundColor = '#DC2626';
            }

            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                handleTimeOut();
            }
        }, 1000);

        // Prepare Bank Words
        availableBankWords = p.scrambled_words.map((word, idx) => ({
            id: `word_${currentIndex}_${idx}`,
            text: word,
            placed: false
        }));

        renderSlotsAndBank();
    }

    function renderSlotsAndBank() {
        // 1. Render Arranged Words List in Drop Zone
        arrangedWordsList.innerHTML = '';
        if (currentArranged.length === 0) {
            dropPlaceholder.style.display = 'block';
        } else {
            dropPlaceholder.style.display = 'none';
            currentArranged.forEach((item, arrIdx) => {
                const chip = document.createElement('div');
                chip.className = 'word-tile word-tile-arranged';
                chip.draggable = !isSolved;
                chip.dataset.id = item.id;
                chip.dataset.index = arrIdx;
                chip.innerHTML = `
                    <span class="word-tile-text">${escapeHtml(item.text)}</span>
                    ${!isSolved ? '<span class="word-tile-remove" title="Bỏ từ này">✕</span>' : ''}
                `;

                if (!isSolved) {
                    // Click to remove back to bank
                    chip.addEventListener('click', (e) => {
                        e.stopPropagation();
                        removeWordFromSlot(arrIdx);
                    });

                    // Drag and Drop to Reorder
                    chip.addEventListener('dragstart', handleDragStart);
                    chip.addEventListener('dragover', handleDragOver);
                    chip.addEventListener('drop', handleDrop);
                    chip.addEventListener('dragend', handleDragEnd);
                }

                arrangedWordsList.appendChild(chip);
            });
        }

        // 2. Render Bank Words
        scrambledBank.innerHTML = '';
        availableBankWords.forEach(item => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = `word-tile word-tile-bank ${item.placed ? 'placed' : ''}`;
            chip.dataset.id = item.id;
            chip.disabled = item.placed || isSolved;
            chip.innerHTML = `<span class="word-tile-text">${escapeHtml(item.text)}</span>`;

            if (!item.placed && !isSolved) {
                chip.addEventListener('click', () => {
                    addWordToSlot(item);
                });
            }

            scrambledBank.appendChild(chip);
        });
    }

    function addWordToSlot(bankItem) {
        if (isSolved || bankItem.placed) return;
        bankItem.placed = true;
        currentArranged.push({ id: bankItem.id, text: bankItem.text });
        dropZone.classList.remove('drop-zone-error');
        renderSlotsAndBank();
    }

    function removeWordFromSlot(arrIdx) {
        if (isSolved || arrIdx < 0 || arrIdx >= currentArranged.length) return;
        const removed = currentArranged.splice(arrIdx, 1)[0];
        const bankItem = availableBankWords.find(w => w.id === removed.id);
        if (bankItem) {
            bankItem.placed = false;
        }
        dropZone.classList.remove('drop-zone-error');
        renderSlotsAndBank();
    }

    function resetCurrentPuzzle() {
        if (isSolved) return;
        currentArranged = [];
        availableBankWords.forEach(w => w.placed = false);
        dropZone.classList.remove('drop-zone-error');
        renderSlotsAndBank();
    }

    function checkAnswer() {
        if (isSolved) return;
        const p = puzzles[currentIndex];

        if (currentArranged.length < p.target_words.length) {
            showTemporaryError('Hãy sắp xếp đủ tất cả các từ trước khi bấm Kiểm tra!');
            return;
        }

        const userWords = currentArranged.map(w => w.text);
        const isMatch = checkArrayMatch(userWords, p.target_words);

        if (isMatch) {
            // SOLVED SUCCESSFULLY!
            isSolved = true;
            clearInterval(timerInterval);
            correctCount++;

            // Âm thanh nhận biết hoàn thành câu chính xác
            if (typeof SoundFX !== 'undefined') SoundFX.playComplete();

            // Calculate Score: 100 base + speed bonus - hints penalty
            let earnedPoints = Math.max(20, 100 + (timeLeft * 2) - (hintsUsedInCurrent * 20));
            score += earnedPoints;
            scoreDisplay.textContent = score;

            dropZone.classList.add('drop-zone-success');
            btnCheckPuzzle.style.display = 'none';
            btnNextPuzzle.style.display = 'inline-flex';
            btnResetPuzzle.disabled = true;
            btnHintWord.disabled = true;

            // Play Sentence Audio
            if (puzzleAudioElement.src) {
                puzzleAudioElement.currentTime = 0;
                puzzleAudioElement.play().catch(() => {});
            }

            // Show Feedback Banner
            feedbackBadge.className = 'feedback-badge badge-success';
            feedbackBadge.textContent = `✓ CHÍNH XÁC (+${earnedPoints} ĐIỂM)`;
            feedbackSentence.textContent = p.target_text;
            feedbackTranslation.textContent = p.vi_translation ? `Dịch: ${p.vi_translation}` : '';
            puzzleFeedback.style.display = 'flex';

            puzzleLogs.push({
                puzzle_num: currentIndex + 1,
                target_text: p.target_text,
                user_sentence: userWords.join(' ') + (p.punctuation || ''),
                is_correct: true,
                retries: 0,
                hints_used: hintsUsedInCurrent,
                time_taken: TIME_LIMIT - timeLeft,
                earned_points: earnedPoints
            });

            renderSlotsAndBank();
        } else {
            // INCORRECT
            retryCount++;
            dropZone.classList.add('drop-zone-error');
            showTemporaryError('Thứ tự các từ chưa đúng! Hãy kiểm tra lại hoặc đổi vị trí từ.');
        }
    }

    function provideHint() {
        if (isSolved) return;
        const p = puzzles[currentIndex];
        hintsUsedInCurrent++;

        // Tìm vị trí đầu tiên chưa đúng hoặc còn trống
        let targetIdx = 0;
        for (let i = 0; i < p.target_words.length; i++) {
            if (!currentArranged[i] || currentArranged[i].text !== p.target_words[i]) {
                targetIdx = i;
                break;
            }
        }

        const correctWordText = p.target_words[targetIdx];

        // Nếu vị trí targetIdx đang có từ sai, đưa từ sai về bank
        if (currentArranged[targetIdx]) {
            const wrongItem = currentArranged.splice(targetIdx, 1)[0];
            const bankWrong = availableBankWords.find(w => w.id === wrongItem.id);
            if (bankWrong) bankWrong.placed = false;
        }

        // Tìm từ đúng trong bank (hoặc trong các vị trí phía sau của arranged)
        let foundBankWord = availableBankWords.find(w => !w.placed && w.text === correctWordText);

        if (!foundBankWord) {
            // Từ đúng đang nằm ở một vị trí sau trong currentArranged
            const misplacedArrIdx = currentArranged.findIndex((w, idx) => idx >= targetIdx && w.text === correctWordText);
            if (misplacedArrIdx !== -1) {
                const misplaced = currentArranged.splice(misplacedArrIdx, 1)[0];
                foundBankWord = availableBankWords.find(w => w.id === misplaced.id);
            }
        }

        if (foundBankWord) {
            foundBankWord.placed = true;
            currentArranged.splice(targetIdx, 0, { id: foundBankWord.id, text: foundBankWord.text });
            dropZone.classList.remove('drop-zone-error');
            if (typeof SoundFX !== 'undefined') SoundFX.playCorrect();
            renderSlotsAndBank();
        }
    }

    function handleTimeOut() {
        if (isSolved) return;
        isSolved = true;
        const p = puzzles[currentIndex];

        dropZone.classList.add('drop-zone-error');
        btnCheckPuzzle.style.display = 'none';
        btnNextPuzzle.style.display = 'inline-flex';
        btnResetPuzzle.disabled = true;
        btnHintWord.disabled = true;

        feedbackBadge.className = 'feedback-badge badge-wrong';
        feedbackBadge.textContent = '⏱ HẾT THỜI GIAN (0 ĐIỂM)';
        feedbackSentence.textContent = `Câu chuẩn: ${p.target_text}`;
        feedbackTranslation.textContent = p.vi_translation ? `Dịch: ${p.vi_translation}` : '';
        puzzleFeedback.style.display = 'flex';

        puzzleLogs.push({
            puzzle_num: currentIndex + 1,
            target_text: p.target_text,
            user_sentence: currentArranged.map(w => w.text).join(' '),
            is_correct: false,
            retries: retryCount,
            hints_used: hintsUsedInCurrent,
            time_taken: TIME_LIMIT,
            earned_points: 0
        });

        renderSlotsAndBank();
    }

    function endGame() {
        clearInterval(timerInterval);
        puzzleAudioElement.pause();

        puzzleContainer.style.display = 'none';
        gameSummaryCard.style.display = 'block';

        const total = puzzles.length;
        const accuracyRate = total > 0 ? Math.round((correctCount / total) * 100) : 0;

        // Âm thanh hoàn thành trò chơi
        if (typeof SoundFX !== 'undefined' && accuracyRate >= 50) {
            SoundFX.playComplete();
        }

        document.getElementById('summaryFinalScore').textContent = score.toLocaleString();
        document.getElementById('summaryCorrect').textContent = correctCount;
        document.getElementById('summaryRetries').textContent = retryCount;
        document.getElementById('summaryAccuracy').textContent = `${accuracyRate}%`;
        document.getElementById('summaryTime').textContent = `${totalTimeSpent}s`;

        const summaryTitle = document.getElementById('summaryTitle');
        if (accuracyRate >= 90) {
            summaryTitle.textContent = '🌟 Bậc Thầy Ngữ Pháp & Cú Pháp!';
        } else if (accuracyRate >= 70) {
            summaryTitle.textContent = '👏 Kỹ Năng Ghép Câu Rất Tốt!';
        } else if (accuracyRate >= 50) {
            summaryTitle.textContent = '👍 Hoàn Thành Khá Tốt!';
        } else {
            summaryTitle.textContent = '💪 Cần Luyện Tập Thêm Cú Pháp!';
        }

        renderReviewList();

        // Save Record to DB
        fetch('/api/game/save-record', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                game_type: 'sentence_puzzle',
                level: currentLevel,
                score: score,
                total_questions: total,
                correct_answers: correctCount,
                wrong_answers: total - correctCount,
                accuracy_rate: accuracyRate,
                time_spent_seconds: totalTimeSpent,
                details: puzzleLogs
            })
        }).catch(err => console.error('Save puzzle record error:', err));
    }

    function renderReviewList() {
        reviewQuestionsList.innerHTML = '';
        puzzleLogs.forEach((item, idx) => {
            const card = document.createElement('div');
            card.className = `review-item card ${item.is_correct ? 'review-correct' : 'review-wrong'}`;
            card.innerHTML = `
                <div class="review-item-header">
                    <span class="badge ${item.is_correct ? '' : 'badge-subtle'}">CÂU ${idx + 1}</span>
                    <span class="review-status-tag ${item.is_correct ? 'text-correct' : 'text-wrong'}">
                        ${item.is_correct ? '✓ Đúng (+ ' + item.earned_points + ' đ)' : '✕ Sai'}
                    </span>
                </div>
                <div class="review-content">
                    <div class="review-line"><strong>Câu chính xác:</strong> ${escapeHtml(item.target_text)}</div>
                    ${!item.is_correct ? `<div class="review-line text-wrong"><strong>Bạn đã ghép:</strong> ${escapeHtml(item.user_sentence)}</div>` : ''}
                </div>
            `;
            reviewQuestionsList.appendChild(card);
        });
    }

    function showTemporaryError(message) {
        let errBox = document.getElementById('puzzleTempError');
        if (!errBox) {
            errBox = document.createElement('div');
            errBox.id = 'puzzleTempError';
            errBox.className = 'puzzle-temp-error';
            dropZone.parentNode.insertBefore(errBox, dropZone.nextSibling);
        }
        errBox.textContent = message;
        errBox.style.display = 'block';

        setTimeout(() => {
            errBox.style.display = 'none';
        }, 3000);
    }

    function checkArrayMatch(arr1, arr2) {
        if (arr1.length !== arr2.length) return false;
        for (let i = 0; i < arr1.length; i++) {
            if (arr1[i] !== arr2[i]) return false;
        }
        return true;
    }

    // Drag-and-drop Handlers
    function handleDragStart(e) {
        draggedItem = this;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', this.dataset.index);
        this.classList.add('dragging');
    }

    function handleDragOver(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        this.classList.add('drag-over');
    }

    function handleDrop(e) {
        e.preventDefault();
        this.classList.remove('drag-over');
        if (draggedItem && draggedItem !== this) {
            const fromIndex = parseInt(draggedItem.dataset.index, 10);
            const toIndex = parseInt(this.dataset.index, 10);
            const moved = currentArranged.splice(fromIndex, 1)[0];
            currentArranged.splice(toIndex, 0, moved);
            renderSlotsAndBank();
        }
    }

    function handleDragEnd() {
        this.classList.remove('dragging');
        arrangedWordsList.querySelectorAll('.word-tile').forEach(c => c.classList.remove('drag-over'));
        draggedItem = null;
    }

    // History Drawer
    function openHistoryDrawer() {
        historyDrawer.style.display = 'flex';
        historyDrawerBackdrop.style.display = 'block';
        historyDrawerBody.innerHTML = '<div class="loading-spinner"></div>';

        fetch('/api/game/history?game_type=sentence_puzzle')
            .then(res => res.json())
            .then(data => {
                if (!data.success || !data.history || data.history.length === 0) {
                    historyDrawerBody.innerHTML = '<div class="empty-drawer-state">Chưa có lịch sử chơi Sentence Puzzle. Hãy thử sức ngay!</div>';
                    return;
                }

                let html = '<div class="history-list">';
                data.history.forEach(h => {
                    const dt = new Date(h.created_at).toLocaleString('vi-VN');
                    html += `
                        <div class="card history-drawer-card">
                            <div class="drawer-card-top">
                                <span class="level-pill level-${h.level}">${h.level.toUpperCase()}</span>
                                <span class="font-mono history-score">${Number(h.score).toLocaleString()} điểm</span>
                            </div>
                            <div class="drawer-card-meta">
                                <span>${h.correct_answers} đúng / ${h.wrong_answers} sai</span>
                                <span>Độ chính xác: <strong>${h.accuracy_rate}%</strong></span>
                                <span>Thời gian: ${h.time_spent_seconds}s</span>
                            </div>
                            <div class="drawer-card-time text-muted">${dt}</div>
                        </div>
                    `;
                });
                html += '</div>';
                historyDrawerBody.innerHTML = html;
            })
            .catch(() => {
                historyDrawerBody.innerHTML = '<div class="empty-drawer-state">Không thể tải lịch sử chơi.</div>';
            });
    }

    function closeHistoryDrawer() {
        historyDrawer.style.display = 'none';
        historyDrawerBackdrop.style.display = 'none';
    }

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }
})();
