/**
 * نظام الاختبارات الذكي - صفحة الاختبار
 */

// حالة التطبيق
const state = {
    sessionId: null,
    studentName: '',
    subjectId: null,
    subjectName: '',
    classId: null,
    className: '',
    questions: [],
    currentQuestionIndex: 0,
    answers: [],
    selectedOption: null
};

// عناصر DOM
const screens = {
    studentForm: document.getElementById('student-form-screen'),
    exam: document.getElementById('exam-screen'),
    result: document.getElementById('result-screen'),
    warning: document.getElementById('warning-screen'),
    loading: document.getElementById('loading-screen')
};

// إظهار شاشة معينة
function showScreen(screenName) {
    Object.values(screens).forEach(screen => {
        if (screen) screen.classList.remove('active');
    });
    if (screens[screenName]) {
        screens[screenName].classList.add('active');
    }
}

// تحميل المواد والفصول
async function loadSubjectsAndClasses() {
    try {
        // تحميل المواد
        const subjectsResponse = await fetch('api/api.php?action=get_subjects');
        const subjectsData = await subjectsResponse.json();
        
        const subjectSelect = document.getElementById('subject');
        if (subjectsData.success && subjectsData.data) {
            subjectsData.data.forEach(subject => {
                const option = document.createElement('option');
                option.value = subject.id;
                option.textContent = subject.name;
                subjectSelect.appendChild(option);
            });
        }
        
        // تحميل الفصول
        const classesResponse = await fetch('api/api.php?action=get_classes');
        const classesData = await classesResponse.json();
        
        const classSelect = document.getElementById('class');
        if (classesData.success && classesData.data) {
            classesData.data.forEach(cls => {
                const option = document.createElement('option');
                option.value = cls.id;
                option.textContent = cls.name;
                classSelect.appendChild(option);
            });
        }
    } catch (error) {
        console.error('خطأ في تحميل البيانات:', error);
    }
}

// بدء جلسة الاختبار
async function startExam(formData) {
    showScreen('loading');
    
    try {
        const response = await fetch('api/api.php?action=start_session', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                student_name: formData.studentName,
                subject_id: formData.subjectId,
                class_id: formData.classId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            state.sessionId = data.session_id;
            state.studentName = formData.studentName;
            state.subjectId = formData.subjectId;
            state.subjectName = formData.subjectName;
            state.classId = formData.classId;
            state.className = formData.className;
            state.questions = data.data.questions;
            state.currentQuestionIndex = 0;
            state.answers = [];
            
            // حفظ في localStorage لمنع إعادة الاختبار
            const examKey = `exam_${formData.subjectId}_${formData.studentName}`;
            localStorage.setItem(examKey, 'started');
            
            showScreen('exam');
            displayQuestion();
        } else {
            if (data.message && data.message.includes('مسبقاً')) {
                showScreen('warning');
            } else {
                alert(data.message || 'حدث خطأ في بدء الاختبار');
                showScreen('studentForm');
            }
        }
    } catch (error) {
        console.error('خطأ:', error);
        alert('حدث خطأ في الاتصال بالخادم');
        showScreen('studentForm');
    }
}

// عرض السؤال الحالي
function displayQuestion() {
    const question = state.questions[state.currentQuestionIndex];
    const totalQuestions = state.questions.length;
    const currentNum = state.currentQuestionIndex + 1;
    
    // تحديث شريط التقدم
    const progressFill = document.getElementById('progress-fill');
    const progressText = document.getElementById('progress-text');
    const progress = (currentNum / totalQuestions) * 100;
    progressFill.style.width = `${progress}%`;
    progressText.textContent = `السؤال ${currentNum} من ${totalQuestions}`;
    
    // عرض السؤال
    document.getElementById('question-number').textContent = `السؤال ${currentNum}`;
    document.getElementById('question-text').textContent = question.question_text || question.text;
    
    // عرض الخيارات
    const optionsContainer = document.getElementById('options-container');
    optionsContainer.innerHTML = '';
    
    const options = [
        { key: 'A', text: question.option_a },
        { key: 'B', text: question.option_b },
        { key: 'C', text: question.option_c },
        { key: 'D', text: question.option_d }
    ];
    
    options.forEach(option => {
        if (option.text) {
            const optionDiv = document.createElement('div');
            optionDiv.className = 'option-item';
            optionDiv.dataset.value = option.key;
            optionDiv.innerHTML = `
                <span class="option-letter">${option.key}</span>
                <span class="option-text">${option.text}</span>
            `;
            optionDiv.addEventListener('click', () => selectOption(option.key));
            optionsContainer.appendChild(optionDiv);
        }
    });
    
    // تحديث زر التالي
    state.selectedOption = null;
    document.getElementById('next-btn').disabled = true;
    
    const nextBtnText = document.getElementById('next-btn-text');
    if (currentNum === totalQuestions) {
        nextBtnText.textContent = 'إنهاء الاختبار';
    } else {
        nextBtnText.textContent = 'التالي';
    }
}

// اختيار إجابة
function selectOption(value) {
    state.selectedOption = value;
    
    // إزالة التحديد من جميع الخيارات
    document.querySelectorAll('.option-item').forEach(opt => {
        opt.classList.remove('selected');
    });
    
    // تحديد الخيار المختار
    const selectedOption = document.querySelector(`.option-item[data-value="${value}"]`);
    if (selectedOption) {
        selectedOption.classList.add('selected');
    }
    
    // تفعيل زر التالي
    document.getElementById('next-btn').disabled = false;
}

// الانتقال للسؤال التالي
async function nextQuestion() {
    if (!state.selectedOption) return;
    
    const question = state.questions[state.currentQuestionIndex];
    
    // إرسال الإجابة
    try {
        await fetch('api/api.php?action=submit_answer', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                session_id: state.sessionId,
                question_id: question.id,
                student_answer: state.selectedOption
            })
        });
    } catch (error) {
        console.error('خطأ في إرسال الإجابة:', error);
    }
    
    // حفظ الإجابة محلياً
    state.answers.push({
        questionId: question.id,
        answer: state.selectedOption
    });
    
    // الانتقال للسؤال التالي أو إنهاء الاختبار
    if (state.currentQuestionIndex < state.questions.length - 1) {
        state.currentQuestionIndex++;
        displayQuestion();
    } else {
        endExam();
    }
}

// إنهاء الاختبار
async function endExam() {
    showScreen('loading');
    
    try {
        await fetch('api/api.php?action=end_session', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                session_id: state.sessionId
            })
        });
        
        // حفظ أن الطالب أنهى الاختبار
        const examKey = `exam_${state.subjectId}_${state.studentName}`;
        localStorage.setItem(examKey, 'completed');
        
        // عرض رسالة النجاح
        showResult();
    } catch (error) {
        console.error('خطأ:', error);
        showResult();
    }
}

// عرض النتيجة
function showResult() {
    const summaryDiv = document.getElementById('student-summary');
    summaryDiv.innerHTML = `
        <div class="info-item">
            <span class="info-label">اسم الطالب:</span>
            <span class="info-value">${state.studentName}</span>
        </div>
        <div class="info-item">
            <span class="info-label">المادة:</span>
            <span class="info-value">${state.subjectName}</span>
        </div>
        <div class="info-item">
            <span class="info-label">الفصل:</span>
            <span class="info-value">${state.className}</span>
        </div>
    `;
    
    showScreen('result');
}

// تهيئة التطبيق
document.addEventListener('DOMContentLoaded', function() {
    // تحميل المواد والفصول
    loadSubjectsAndClasses();
    
    // معالجة نموذج الطالب
    const studentForm = document.getElementById('student-form');
    studentForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const studentName = document.getElementById('student-name').value.trim();
        const subjectSelect = document.getElementById('subject');
        const classSelect = document.getElementById('class');
        
        const subjectId = subjectSelect.value;
        const subjectName = subjectSelect.options[subjectSelect.selectedIndex].text;
        const classId = classSelect.value;
        const className = classSelect.options[classSelect.selectedIndex].text;
        
        if (!studentName || !subjectId || !classId) {
            alert('يرجى ملء جميع الحقول');
            return;
        }
        
        // التحقق من عدم إجابة الطالب مسبقاً
        const examKey = `exam_${subjectId}_${studentName}`;
        if (localStorage.getItem(examKey) === 'completed') {
            showScreen('warning');
            return;
        }
        
        startExam({
            studentName,
            subjectId,
            subjectName,
            classId,
            className
        });
    });
    
    // معالجة زر التالي
    document.getElementById('next-btn').addEventListener('click', nextQuestion);
});
