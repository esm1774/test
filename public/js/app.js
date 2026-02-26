/**
 * نظام الاختبارات الذكي - Smart Quiz System
 * Student Portal JavaScript
 * 
 * كل طالب يحصل على أسئلة عشوائية مختلفة
 * QR Code واحد لجميع الطلاب
 * الإجابة مرة واحدة فقط
 */

const API_URL = 'api/api.php';

// Application State
let state = {
    subjects: [],
    classes: [],
    settings: null,
    currentSession: null,
    questions: [],
    currentQuestionIndex: 0,
    answers: {},
    selectedAnswer: null,
    timeLimit: null,
    timerInterval: null,
    remainingTime: 0
};

// ========================================
// Initialization
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    loadInitialData();
    updateQRCode();
});

async function loadInitialData() {
    showLoading();
    try {
        const [subjectsRes, classesRes, settingsRes] = await Promise.all([
            fetch(`${API_URL}?action=get_subjects`),
            fetch(`${API_URL}?action=get_classes`),
            fetch(`${API_URL}?action=get_settings`)
        ]);
        
        const subjectsData = await subjectsRes.json();
        const classesData = await classesRes.json();
        const settingsData = await settingsRes.json();
        
        if (subjectsData.success) {
            state.subjects = subjectsData.data;
            populateSelect('subject-select', state.subjects, 'name');
        }
        
        if (classesData.success) {
            state.classes = classesData.data;
            populateSelect('class-select', state.classes, 'name');
        }
        
        if (settingsData.success) {
            state.settings = settingsData.data;
        }
    } catch (error) {
        console.error('Error loading data:', error);
        showMessage('حدث خطأ في تحميل البيانات. تأكد من تثبيت قاعدة البيانات.', 'error');
    }
    hideLoading();
}

function populateSelect(selectId, items, labelField) {
    const select = document.getElementById(selectId);
    if (!select) return;
    
    // Keep first option
    const firstOption = select.options[0];
    select.innerHTML = '';
    select.appendChild(firstOption);
    
    items.forEach(item => {
        const option = document.createElement('option');
        option.value = item.id;
        option.textContent = item[labelField];
        select.appendChild(option);
    });
}

// ========================================
// Screen Navigation
// ========================================

function showScreen(screenId) {
    document.querySelectorAll('.screen').forEach(screen => {
        screen.classList.remove('active');
    });
    document.getElementById(screenId).classList.add('active');
}

// ========================================
// QR Code
// ========================================

function showQRModal() {
    document.getElementById('qr-modal').classList.add('show');
}

function closeQRModal() {
    document.getElementById('qr-modal').classList.remove('show');
}

function updateQRCode() {
    const qrImage = document.getElementById('qr-image');
    if (qrImage) {
        const url = encodeURIComponent(window.location.href.split('?')[0]);
        qrImage.src = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${url}`;
    }
}

// ========================================
// Quiz Functions
// ========================================

async function startQuiz(event) {
    event.preventDefault();
    
    const studentName = document.getElementById('student-name').value.trim();
    const subjectId = document.getElementById('subject-select').value;
    const classId = document.getElementById('class-select').value;
    
    if (!studentName || !subjectId || !classId) {
        showMessage('يرجى تعبئة جميع الحقول', 'error');
        return;
    }
    
    showLoading();
    
    try {
        // التحقق أولاً: هل الطالب أجاب مسبقاً؟
        const checkResponse = await fetch(`${API_URL}?action=check_student`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                student_name: studentName,
                subject_id: parseInt(subjectId),
                class_id: parseInt(classId)
            })
        });
        
        const checkData = await checkResponse.json();
        
        if (checkData.success && !checkData.data.can_take_exam) {
            // الطالب أجاب مسبقاً
            hideLoading();
            showPreviousResult(checkData.data.previous_result);
            return;
        }
        
        // بدء الاختبار
        const response = await fetch(`${API_URL}?action=start_session`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                student_name: studentName,
                subject_id: parseInt(subjectId),
                class_id: parseInt(classId)
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            state.currentSession = {
                sessionId: data.data.session_id,
                sessionDbId: data.data.session_db_id,
                maxScore: data.data.max_score
            };
            state.questions = data.data.questions;
            state.currentQuestionIndex = 0;
            state.answers = {};
            state.selectedAnswer = null;
            state.timeLimit = data.data.time_limit;
            
            showScreen('quiz-screen');
            displayQuestion();
            
            // بدء المؤقت إذا كان هناك حد زمني
            if (state.timeLimit) {
                startTimer(state.timeLimit * 60);
            }
            
            showMessage('أسئلتك فريدة وعشوائية! بالتوفيق 🎯', 'success');
        } else {
            showMessage(data.message || 'حدث خطأ في بدء الاختبار', 'error');
        }
    } catch (error) {
        console.error('Error starting quiz:', error);
        showMessage('حدث خطأ في الاتصال بالخادم', 'error');
    }
    
    hideLoading();
}

function showPreviousResult(result) {
    showScreen('result-screen');
    
    const percentage = parseFloat(result.percentage);
    const passed = percentage >= (state.settings?.pass_percentage || 60);
    
    // Update result icon
    document.getElementById('result-icon').textContent = '📋';
    
    // Update message
    const message = document.getElementById('result-message');
    message.textContent = 'لقد أجبت على هذا الاختبار مسبقاً';
    message.className = 'result-message';
    message.style.color = '#6b7280';
    
    // Update stats
    document.getElementById('stat-score').textContent = `${result.total_score}/${result.max_score}`;
    document.getElementById('stat-percent').textContent = `${percentage}%`;
    document.getElementById('stat-correct').textContent = '-';
    
    // Update grade
    const gradeEl = document.getElementById('result-grade');
    gradeEl.textContent = getGradeFromPercentage(percentage);
    gradeEl.className = 'result-grade' + (passed ? '' : ' fail');
    
    // Hide answers review
    document.getElementById('answers-review').style.display = 'none';
    
    // Update button text
    const resetBtn = document.querySelector('#result-screen .btn-primary');
    if (resetBtn) {
        resetBtn.textContent = 'العودة للرئيسية';
    }
}

function displayQuestion() {
    const question = state.questions[state.currentQuestionIndex];
    if (!question) return;
    
    // Update progress
    const progress = ((state.currentQuestionIndex + 1) / state.questions.length) * 100;
    document.getElementById('question-counter').textContent = 
        `السؤال ${state.currentQuestionIndex + 1} من ${state.questions.length}`;
    document.getElementById('progress-percent').textContent = `${Math.round(progress)}%`;
    document.getElementById('progress-fill').style.width = `${progress}%`;
    
    // Update difficulty badge
    const difficultyBadge = document.getElementById('difficulty-badge');
    difficultyBadge.className = 'difficulty-badge ' + question.difficulty;
    difficultyBadge.textContent = getDifficultyText(question.difficulty);
    
    // Update points
    document.getElementById('points-badge').textContent = 
        `${question.points} ${question.points === 1 ? 'نقطة' : 'نقاط'}`;
    
    // Update question text
    document.getElementById('question-text').textContent = question.question_text;
    
    // Update options
    const optionsList = document.getElementById('options-list');
    optionsList.innerHTML = '';
    
    const options = [
        { key: 'A', value: question.option_a },
        { key: 'B', value: question.option_b },
        { key: 'C', value: question.option_c },
        { key: 'D', value: question.option_d }
    ];
    
    options.forEach(option => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'option-btn';
        btn.onclick = () => selectAnswer(option.key);
        
        // Check if this option was previously selected
        if (state.answers[question.id] === option.key || state.selectedAnswer === option.key) {
            btn.classList.add('selected');
        }
        
        btn.innerHTML = `
            <span class="option-letter">${getArabicLetter(option.key)}</span>
            <span class="option-text">${option.value}</span>
            <span class="option-check">✓</span>
        `;
        
        optionsList.appendChild(btn);
    });
    
    // Restore selected answer if exists
    state.selectedAnswer = state.answers[question.id] || null;
    
    // Update navigation buttons
    updateNavButtons();
}

function selectAnswer(answer) {
    state.selectedAnswer = answer;
    
    // Update UI
    document.querySelectorAll('.option-btn').forEach(btn => {
        btn.classList.remove('selected');
    });
    
    const buttons = document.querySelectorAll('.option-btn');
    const index = ['A', 'B', 'C', 'D'].indexOf(answer);
    if (buttons[index]) {
        buttons[index].classList.add('selected');
    }
    
    updateNavButtons();
}

function updateNavButtons() {
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    
    prevBtn.disabled = state.currentQuestionIndex === 0;
    nextBtn.disabled = !state.selectedAnswer;
    
    if (state.currentQuestionIndex === state.questions.length - 1) {
        nextBtn.innerHTML = '← إنهاء الاختبار';
    } else {
        nextBtn.innerHTML = '← التالي';
    }
}

function prevQuestion() {
    if (state.currentQuestionIndex > 0) {
        // Save current answer
        const question = state.questions[state.currentQuestionIndex];
        if (state.selectedAnswer) {
            state.answers[question.id] = state.selectedAnswer;
        }
        
        state.currentQuestionIndex--;
        displayQuestion();
    }
}

async function nextQuestion() {
    if (!state.selectedAnswer) return;
    
    const question = state.questions[state.currentQuestionIndex];
    state.answers[question.id] = state.selectedAnswer;
    
    // Submit answer to server
    try {
        await fetch(`${API_URL}?action=submit_answer`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                session_id: state.currentSession.sessionId,
                question_id: question.id,
                student_answer: state.selectedAnswer
            })
        });
    } catch (error) {
        console.error('Error submitting answer:', error);
    }
    
    if (state.currentQuestionIndex < state.questions.length - 1) {
        state.currentQuestionIndex++;
        state.selectedAnswer = state.answers[state.questions[state.currentQuestionIndex].id] || null;
        displayQuestion();
    } else {
        // End quiz
        await endQuiz();
    }
}

async function endQuiz() {
    showLoading();
    
    // Stop timer
    if (state.timerInterval) {
        clearInterval(state.timerInterval);
        state.timerInterval = null;
    }
    
    try {
        const response = await fetch(`${API_URL}?action=end_session`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                session_id: state.currentSession.sessionId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            displayResults(data.data);
        } else {
            showMessage('حدث خطأ في إنهاء الاختبار', 'error');
        }
    } catch (error) {
        console.error('Error ending quiz:', error);
        showMessage('حدث خطأ في الاتصال بالخادم', 'error');
    }
    
    hideLoading();
}

function displayResults(result) {
    showScreen('result-screen');
    
    const percentage = result.percentage;
    const passed = result.passed;
    
    // Update result icon
    document.getElementById('result-icon').textContent = passed ? '🎉' : '😔';
    
    // Update message
    const message = document.getElementById('result-message');
    message.textContent = getResultMessage(percentage);
    message.className = 'result-message ' + (passed ? 'pass' : 'fail');
    
    // Update stats
    document.getElementById('stat-score').textContent = `${result.total_score}/${result.max_score}`;
    document.getElementById('stat-percent').textContent = `${percentage}%`;
    
    // Count correct answers
    let correctCount = 0;
    state.questions.forEach(q => {
        // This is an estimate based on score
    });
    
    const totalQuestions = state.questions.length;
    const estimatedCorrect = Math.round((percentage / 100) * totalQuestions);
    document.getElementById('stat-correct').textContent = `${estimatedCorrect}/${totalQuestions}`;
    
    // Update grade
    const gradeEl = document.getElementById('result-grade');
    gradeEl.textContent = result.grade;
    gradeEl.className = 'result-grade' + (passed ? '' : ' fail');
    
    // Display answers review
    document.getElementById('answers-review').style.display = 'block';
    displayAnswersReview();
    
    // Reset button text
    const resetBtn = document.querySelector('#result-screen .btn-primary');
    if (resetBtn) {
        resetBtn.textContent = 'بدء اختبار جديد';
    }
}

function displayAnswersReview() {
    const answersList = document.getElementById('answers-list');
    answersList.innerHTML = '';
    
    state.questions.forEach((question, index) => {
        const studentAnswer = state.answers[question.id] || '';
        
        const item = document.createElement('div');
        item.className = 'answer-item';
        
        item.innerHTML = `
            <span class="answer-number">${index + 1}</span>
            <div class="answer-content">
                <p class="answer-question">${question.question_text}</p>
                <p class="answer-details">
                    إجابتك: <span>${studentAnswer ? getArabicLetter(studentAnswer) : 'لم تجب'}</span>
                </p>
            </div>
        `;
        
        answersList.appendChild(item);
    });
}

function resetQuiz() {
    // Stop timer
    if (state.timerInterval) {
        clearInterval(state.timerInterval);
        state.timerInterval = null;
    }
    
    state.currentSession = null;
    state.questions = [];
    state.currentQuestionIndex = 0;
    state.answers = {};
    state.selectedAnswer = null;
    
    // Clear form
    document.getElementById('student-name').value = '';
    document.getElementById('subject-select').value = '';
    document.getElementById('class-select').value = '';
    
    showScreen('welcome-screen');
}

// ========================================
// Timer Functions
// ========================================

function startTimer(seconds) {
    state.remainingTime = seconds;
    updateTimerDisplay();
    
    // Create timer element if not exists
    let timerEl = document.getElementById('timer-display');
    if (!timerEl) {
        timerEl = document.createElement('div');
        timerEl.id = 'timer-display';
        timerEl.className = 'timer-display';
        document.querySelector('.progress-card').appendChild(timerEl);
    }
    
    state.timerInterval = setInterval(() => {
        state.remainingTime--;
        updateTimerDisplay();
        
        if (state.remainingTime <= 0) {
            clearInterval(state.timerInterval);
            showMessage('انتهى الوقت!', 'error');
            endQuiz();
        }
    }, 1000);
}

function updateTimerDisplay() {
    const timerEl = document.getElementById('timer-display');
    if (!timerEl) return;
    
    const minutes = Math.floor(state.remainingTime / 60);
    const seconds = state.remainingTime % 60;
    
    timerEl.textContent = `⏱️ ${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    
    if (state.remainingTime <= 60) {
        timerEl.style.color = '#ef4444';
    } else if (state.remainingTime <= 180) {
        timerEl.style.color = '#f59e0b';
    } else {
        timerEl.style.color = '#6b7280';
    }
}

// ========================================
// Utility Functions
// ========================================

function getArabicLetter(letter) {
    const map = { 'A': 'أ', 'B': 'ب', 'C': 'ج', 'D': 'د' };
    return map[letter] || letter;
}

function getDifficultyText(difficulty) {
    const map = { 'easy': 'سهل', 'medium': 'متوسط', 'hard': 'صعب' };
    return map[difficulty] || difficulty;
}

function getResultMessage(percentage) {
    if (percentage >= 90) return 'ممتاز! أداء رائع 🎉';
    if (percentage >= 80) return 'جيد جداً! استمر 👏';
    if (percentage >= 70) return 'جيد! يمكنك التحسن 💪';
    if (percentage >= 60) return 'مقبول! حاول أكثر 📚';
    return 'تحتاج للمراجعة! لا تستسلم 🔄';
}

function getGradeFromPercentage(percentage) {
    if (percentage >= 90) return 'A+';
    if (percentage >= 80) return 'A';
    if (percentage >= 70) return 'B';
    if (percentage >= 60) return 'C';
    return 'F';
}

function showLoading() {
    document.getElementById('loading-overlay').classList.add('show');
}

function hideLoading() {
    document.getElementById('loading-overlay').classList.remove('show');
}

function showMessage(text, type = 'info') {
    // Create or update toast
    let toast = document.getElementById('toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toast';
        toast.className = 'toast';
        toast.innerHTML = '<span class="toast-icon">✓</span><span class="toast-message"></span>';
        document.body.appendChild(toast);
    }
    
    const icon = toast.querySelector('.toast-icon');
    const message = toast.querySelector('.toast-message');
    
    icon.textContent = type === 'success' ? '✓' : type === 'error' ? '✗' : 'ℹ️';
    message.textContent = text;
    toast.className = 'toast ' + type + ' show';
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}
