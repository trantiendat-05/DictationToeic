/**
 * Sound Quiz - Trò Chơi Đoán Âm Thanh
 * Pure White / Sharp Edges Minimalist Client Engine
 */

(function () {
    'use strict';

    // Game State
    let currentLevel = 'easy';
    let questions = [];
    let currentIndex = 0;
    let score = 0;
    let correctCount = 0;
    let wrongCount = 0;
    let totalTimeSpent = 0;
    let questionLogs = [];
    let hasAnswered = false;

    // Timer State
    const TIME_LIMIT = 20; // 20s per question
    let timerInterval = null;
    let timeLeft = TIME_LIMIT;

    // DOM Elements
    const levelSelector = document.getElementById('levelSelector');
    const questionCounter = document.getElementById('questionCounter');
    const timerDisplay = document.getElementById('timerDisplay');
    const timerBarFill = document.getElementById('timerBarFill');
    const scoreDisplay = document.getElementById('scoreDisplay');
    const gameLoadingState = document.getElementById('gameLoadingState');
    const questionContainer = document.getElementById('questionContainer');
    const optionsGrid = document.getElementById('optionsGrid');
    const feedbackBox = document.getElementById('feedbackBox');
    const feedbackStatus = document.getElementById('feedbackStatus');
    const feedbackCorrectText = document.getElementById('feedbackCorrectText');
    const feedbackViText = document.getElementById('feedbackViText');
    const btnNextQuestion = document.getElementById('btnNextQuestion');
    const gameSummaryCard = document.getElementById('gameSummaryCard');
    const btnPlayAgain = document.getElementById('btnPlayAgain');
    const btnToggleReview = document.getElementById('btnToggleReview');
    const reviewQuestionsList = document.getElementById('reviewQuestionsList');

    // Audio Elements
    const nativeAudio = document.getElementById('nativeAudioElement');
    const btnPlayAudio = document.getElementById('btnPlayAudio');
    const btnPlayAudioText = document.getElementById('btnPlayAudioText');
    const btnReplayAudio = document.getElementById('btnReplayAudio');
    const audioStatusPill = document.getElementById('audioStatusPill');
    const audioWaveform = document.getElementById('audioWaveform');

    // History Drawer
    const btnToggleHistory = document.getElementById('btnToggleHistory');
    const historyDrawer = document.getElementById('historyDrawer');
    const historyDrawerBackdrop = document.getElementById('historyDrawerBackdrop');
    const btnCloseHistoryDrawer = document.getElementById('btnCloseHistoryDrawer');
    const historyDrawerBody = document.getElementById('historyDrawerBody');

    // Audio Playback Events
    nativeAudio.addEventListener('play', () => {
        btnPlayAudioText.textContent = 'Tạm Dừng';
        btnPlayAudio.querySelector('.icon-play').style.display = 'none';
        btnPlayAudio.querySelector('.icon-pause').style.display = 'inline-block';
        audioStatusPill.innerHTML = '<span class="pulse-dot active"></span> ĐANG PHÁT AUDIO';
        audioWaveform.classList.add('playing');
    });

    nativeAudio.addEventListener('pause', () => {
        btnPlayAudioText.textContent = 'Phát Audio';
        btnPlayAudio.querySelector('.icon-play').style.display = 'inline-block';
        btnPlayAudio.querySelector('.icon-pause').style.display = 'none';
        audioStatusPill.innerHTML = '<span class="pulse-dot"></span> SẴN SÀNG PHÁT';
        audioWaveform.classList.remove('playing');
    });

    nativeAudio.addEventListener('ended', () => {
        btnPlayAudioText.textContent = 'Phát Lại';
        btnPlayAudio.querySelector('.icon-play').style.display = 'inline-block';
        btnPlayAudio.querySelector('.icon-pause').style.display = 'none';
        audioStatusPill.innerHTML = '<span class="pulse-dot"></span> ĐÃ KẾT THÚC';
        audioWaveform.classList.remove('playing');
    });

    btnPlayAudio.addEventListener('click', () => {
        if (!nativeAudio.src) return;
        if (nativeAudio.paused) {
            nativeAudio.play().catch(() => {});
        } else {
            nativeAudio.pause();
        }
    });

    btnReplayAudio.addEventListener('click', () => {
        if (!nativeAudio.src) return;
        nativeAudio.currentTime = 0;
        nativeAudio.play().catch(() => {});
    });

    // Keyboard Shortcuts (Space: Play/Pause, R: Replay, 1-4: Options)
    window.addEventListener('keydown', (e) => {
        if (['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) return;

        if (e.code === 'Space') {
            e.preventDefault();
            btnPlayAudio.click();
        } else if (e.code === 'KeyR') {
            e.preventDefault();
            btnReplayAudio.click();
        } else if (!hasAnswered && ['Digit1', 'Digit2', 'Digit3', 'Digit4'].includes(e.code)) {
            const optIndex = parseInt(e.code.replace('Digit', ''), 10) - 1;
            const buttons = optionsGrid.querySelectorAll('.quiz-option-btn');
            if (buttons[optIndex]) {
                buttons[optIndex].click();
            }
        }
    });

    // Level Selector Tabs
    levelSelector.querySelectorAll('.level-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (btn.classList.contains('active')) return;
            levelSelector.querySelectorAll('.level-tab-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentLevel = btn.dataset.level;
            startNewGame(currentLevel);
        });
    });

    // Next Question Button
    btnNextQuestion.addEventListener('click', () => {
        currentIndex++;
        if (currentIndex < questions.length) {
            renderQuestion();
        } else {
            endGame();
        }
    });

    // Play Again Button
    btnPlayAgain.addEventListener('click', () => {
        startNewGame(currentLevel);
    });

    // Toggle Review List
    btnToggleReview.addEventListener('click', () => {
        const isHidden = reviewQuestionsList.style.display === 'none';
        reviewQuestionsList.style.display = isHidden ? 'block' : 'none';
        btnToggleReview.textContent = isHidden ? '✕ Thu Gọn Xem Lại' : '🔍 Xem Lại Toàn Bộ 10 Câu Hỏi';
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
        nativeAudio.pause();
        nativeAudio.currentTime = 0;

        currentIndex = 0;
        score = 0;
        correctCount = 0;
        wrongCount = 0;
        totalTimeSpent = 0;
        questionLogs = [];
        hasAnswered = false;

        scoreDisplay.textContent = '0';
        gameSummaryCard.style.display = 'none';
        questionContainer.style.display = 'none';
        gameLoadingState.style.display = 'block';

        fetch(`/api/game/sound-quiz-data?level=${encodeURIComponent(level)}`)
            .then(res => res.json())
            .then(data => {
                gameLoadingState.style.display = 'none';
                if (!data.success || !data.questions || data.questions.length === 0) {
                    alert(data.message || 'Không thể tải câu hỏi, vui lòng thử lại!');
                    return;
                }
                questions = data.questions;
                questionContainer.style.display = 'block';
                renderQuestion();
            })
            .catch(err => {
                gameLoadingState.style.display = 'none';
                alert('Lỗi kết nối khi tải câu hỏi Sound Quiz.');
                console.error(err);
            });
    }

    function renderQuestion() {
        clearInterval(timerInterval);
        hasAnswered = false;
        const q = questions[currentIndex];

        // Update Question Counter
        questionCounter.textContent = `${currentIndex + 1} / ${questions.length}`;

        // Reset Feedback Box
        feedbackBox.style.display = 'none';
        feedbackStatus.textContent = '';
        feedbackCorrectText.textContent = '';
        feedbackViText.textContent = '';

        // Reset & Load Audio
        nativeAudio.src = q.audio_url;
        nativeAudio.load();
        btnPlayAudioText.textContent = 'Phát Audio';

        // Tự động phát audio sau 300ms
        setTimeout(() => {
            nativeAudio.play().catch(() => {
                // Trình duyệt chặn autoplay khi chưa tương tác
                btnPlayAudioText.textContent = 'Nhấn để Nghe';
            });
        }, 300);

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

            if (timeLeft <= 5) {
                timerBarFill.style.backgroundColor = '#DC2626';
            }

            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                handleTimeOut();
            }
        }, 1000);

        // Render 4 Options Cards (A, B, C, D)
        optionsGrid.innerHTML = '';
        const optionLetters = ['A', 'B', 'C', 'D'];

        q.options.forEach((optText, idx) => {
            const letter = optionLetters[idx];
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'quiz-option-btn';
            btn.dataset.index = idx;
            btn.innerHTML = `
                <span class="option-letter-badge font-mono">${letter}</span>
                <span class="option-text">${escapeHtml(optText)}</span>
            `;

            btn.addEventListener('click', () => {
                if (hasAnswered) return;
                chooseAnswer(idx);
            });

            optionsGrid.appendChild(btn);
        });
    }

    function chooseAnswer(chosenIndex) {
        if (hasAnswered) return;
        hasAnswered = true;
        clearInterval(timerInterval);

        const q = questions[currentIndex];
        const isCorrect = (chosenIndex === q.correct_index);
        const buttons = optionsGrid.querySelectorAll('.quiz-option-btn');

        // Disable all buttons immediately
        buttons.forEach(b => b.classList.add('disabled'));

        // Highlight chosen and correct answers
        buttons[chosenIndex].classList.add(isCorrect ? 'option-correct' : 'option-wrong');
        if (!isCorrect) {
            buttons[q.correct_index].classList.add('option-correct');
        }

        // Calculate Score
        let earnedPoints = 0;
        if (isCorrect) {
            correctCount++;
            earnedPoints = 100 + (timeLeft * 5); // Base 100 + speed bonus
            score += earnedPoints;
            scoreDisplay.textContent = score;

            // Âm thanh nhận biết trả lời chính xác
            if (typeof SoundFX !== 'undefined') SoundFX.playCorrect();

            feedbackStatus.className = 'feedback-status status-correct';
            feedbackStatus.innerHTML = `✓ CHÍNH XÁC! <span class="earned-points font-mono">+${earnedPoints} ĐIỂM</span>`;
        } else {
            wrongCount++;
            feedbackStatus.className = 'feedback-status status-wrong';
            feedbackStatus.innerHTML = `✕ CHƯA CHÍNH XÁC`;
        }

        feedbackCorrectText.innerHTML = `<strong>Câu đúng:</strong> "${escapeHtml(q.correct_answer)}"`;
        feedbackViText.innerHTML = `<strong>Dịch nghĩa:</strong> <em>${escapeHtml(q.vi_translation)}</em>`;
        feedbackBox.style.display = 'block';

        // Log question result
        questionLogs.push({
            question_num: currentIndex + 1,
            audio_url: q.audio_url,
            chosen_answer: q.options[chosenIndex] ?? 'Không trả lời',
            correct_answer: q.correct_answer,
            is_correct: isCorrect,
            time_taken: TIME_LIMIT - timeLeft,
            earned_points: earnedPoints
        });
    }

    function handleTimeOut() {
        if (hasAnswered) return;
        hasAnswered = true;

        const q = questions[currentIndex];
        const buttons = optionsGrid.querySelectorAll('.quiz-option-btn');
        buttons.forEach(b => b.classList.add('disabled'));
        buttons[q.correct_index].classList.add('option-correct');

        wrongCount++;
        feedbackStatus.className = 'feedback-status status-wrong';
        feedbackStatus.innerHTML = `⏱ HẾT THỜI GIAN TRẢ LỜI`;
        feedbackCorrectText.innerHTML = `<strong>Câu đúng:</strong> "${escapeHtml(q.correct_answer)}"`;
        feedbackViText.innerHTML = `<strong>Dịch nghĩa:</strong> <em>${escapeHtml(q.vi_translation)}</em>`;
        feedbackBox.style.display = 'block';

        questionLogs.push({
            question_num: currentIndex + 1,
            audio_url: q.audio_url,
            chosen_answer: 'Hết thời gian',
            correct_answer: q.correct_answer,
            is_correct: false,
            time_taken: TIME_LIMIT,
            earned_points: 0
        });
    }

    function endGame() {
        clearInterval(timerInterval);
        nativeAudio.pause();

        questionContainer.style.display = 'none';
        gameSummaryCard.style.display = 'block';

        const total = questions.length;
        const accuracyRate = total > 0 ? Math.round((correctCount / total) * 100) : 0;

        // Âm thanh hoàn thành trò chơi
        if (typeof SoundFX !== 'undefined' && accuracyRate >= 50) {
            SoundFX.playComplete();
        }

        // Render Summary
        document.getElementById('summaryFinalScore').textContent = score.toLocaleString();
        document.getElementById('summaryCorrect').textContent = correctCount;
        document.getElementById('summaryWrong').textContent = wrongCount;
        document.getElementById('summaryAccuracy').textContent = `${accuracyRate}%`;
        document.getElementById('summaryTime').textContent = `${totalTimeSpent}s`;

        const summaryTitle = document.getElementById('summaryTitle');
        if (accuracyRate >= 90) {
            summaryTitle.textContent = '🌟 Xuất Sắc Tuyệt Đối!';
        } else if (accuracyRate >= 70) {
            summaryTitle.textContent = '👏 Kết Quả Rất Tốt!';
        } else if (accuracyRate >= 50) {
            summaryTitle.textContent = '👍 Hoàn Thành Khá Tốt!';
        } else {
            summaryTitle.textContent = '💪 Cần Cố Gắng Hơn!';
        }

        // Render Review List
        renderReviewList();

        // Save Record to DB
        fetch('/api/game/save-record', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                game_type: 'sound_quiz',
                level: currentLevel,
                score: score,
                total_questions: total,
                correct_answers: correctCount,
                wrong_answers: wrongCount,
                accuracy_rate: accuracyRate,
                time_spent_seconds: totalTimeSpent,
                details: questionLogs
            })
        }).catch(err => console.error('Save score error:', err));
    }

    function renderReviewList() {
        reviewQuestionsList.innerHTML = '';
        questionLogs.forEach((item, idx) => {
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
                    <div class="review-line"><strong>Câu chính xác:</strong> ${escapeHtml(item.correct_answer)}</div>
                    ${!item.is_correct ? `<div class="review-line text-wrong"><strong>Bạn đã chọn:</strong> ${escapeHtml(item.chosen_answer)}</div>` : ''}
                </div>
            `;
            reviewQuestionsList.appendChild(card);
        });
    }

    function openHistoryDrawer() {
        historyDrawer.style.display = 'flex';
        historyDrawerBackdrop.style.display = 'block';
        historyDrawerBody.innerHTML = '<div class="loading-spinner"></div>';

        fetch('/api/game/history?game_type=sound_quiz')
            .then(res => res.json())
            .then(data => {
                if (!data.success || !data.history || data.history.length === 0) {
                    historyDrawerBody.innerHTML = '<div class="empty-drawer-state">Chưa có lịch sử chơi Sound Quiz. Hãy hoàn thành một ván chơi nhé!</div>';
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
