/**
 * نظام الاختبارات الذكي - Smart Quiz System
 * Admin Panel JavaScript
 * 
 * إدارة الأسئلة والإعدادات
 */

const API_URL = 'api/api.php';

// Application State
let state = {
    subjects: [],
    classes: [],
    questions: [],
    sessions: [],
    settings: null,
    statistics: null,
    activeTab: 'questions'
};

// ========================================
// Initialization
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    initTabs();
    loadAllData();
});

function initTabs() {
    document.querySelectorAll('.sidebar-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const tab = this.getAttribute('data-tab');
            switchTab(tab);
        });
    });
}

function switchTab(tabId) {
    // Update sidebar
    document.querySelectorAll('.sidebar-link').forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('data-tab') === tabId) {
            link.classList.add('active');
        }
    });
    
    // Update content
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    document.getElementById(tabId + '-tab').classList.add('active');
    
    state.activeTab = tabId;
    
    // Load tab-specific data
    if (tabId === 'reports') {
        loadStatistics();
    } else if (tabId === 'qrcodes') {
        updateQRPreview();
    } else if (tabId === 'settings') {
        loadSettings();
    }
}

async function loadAllData() {
    showLoading();
    
    try {
        const [subjectsRes, classesRes, questionsRes, sessionsRes, settingsRes] = await Promise.all([
            fetch(`${API_URL}?action=get_subjects`),
            fetch(`${API_URL}?action=get_classes`),
            fetch(`${API_URL}?action=get_questions`),
            fetch(`${API_URL}?action=get_sessions&limit=20`),
            fetch(`${API_URL}?action=get_settings`)
        ]);
        
        const subjectsData = await subjectsRes.json();
        const classesData = await classesRes.json();
        const questionsData = await questionsRes.json();
        const sessionsData = await sessionsRes.json();
        const settingsData = await settingsRes.json();
        
        if (subjectsData.success) state.subjects = subjectsData.data;
        if (classesData.success) state.classes = classesData.data;
        if (questionsData.success) state.questions = questionsData.data;
        if (sessionsData.success) state.sessions = sessionsData.data;
        if (settingsData.success) state.settings = settingsData.data;
        
        renderAllTables();
        populateSelects();
        
    } catch (error) {
        console.error('Error loading data:', error);
        showToast('حدث خطأ في تحميل البيانات', 'error');
    }
    
    hideLoading();
}

// ========================================
// Render Functions
// ========================================

function renderAllTables() {
    renderQuestionsTable();
    renderSubjectsTable();
    renderClassesTable();
    renderSessionsTable();
    renderQRSubjects();
}

function renderQuestionsTable() {
    const tbody = document.getElementById('questions-table-body');
    const empty = document.getElementById('questions-empty');
    
    if (state.questions.length === 0) {
        tbody.innerHTML = '';
        empty.style.display = 'block';
        return;
    }
    
    empty.style.display = 'none';
    tbody.innerHTML = state.questions.map((q, index) => `
        <tr>
            <td>${index + 1}</td>
            <td>
                <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                    ${q.question_text}
                </div>
            </td>
            <td><span class="badge badge-purple">${getSubjectName(q.subject_id)}</span></td>
            <td><span class="badge ${getDifficultyBadge(q.difficulty)}">${getDifficultyText(q.difficulty)}</span></td>
            <td>${q.points}</td>
            <td>
                <div class="table-actions">
                    <button class="btn-edit" onclick="editQuestion(${q.id})">✏️</button>
                    <button class="btn-delete" onclick="deleteQuestion(${q.id})">🗑️</button>
                </div>
            </td>
        </tr>
    `).join('');
    
    // Update question count info
    const countInfo = document.getElementById('questions-count-info');
    if (countInfo) {
        countInfo.textContent = `إجمالي الأسئلة: ${state.questions.length} سؤال`;
    }
}

function renderSubjectsTable() {
    const tbody = document.getElementById('subjects-table-body');
    
    tbody.innerHTML = state.subjects.map((s, index) => {
        const questionCount = state.questions.filter(q => q.subject_id == s.id).length;
        return `
            <tr>
                <td>${index + 1}</td>
                <td>${s.name}</td>
                <td>${s.code || '-'}</td>
                <td>${questionCount}</td>
                <td>
                    <div class="table-actions">
                        <button class="btn-delete" onclick="deleteSubject(${s.id})" ${questionCount > 0 ? 'title="لا يمكن الحذف لوجود أسئلة"' : ''}>🗑️</button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function renderClassesTable() {
    const tbody = document.getElementById('classes-table-body');
    
    tbody.innerHTML = state.classes.map((c, index) => `
        <tr>
            <td>${index + 1}</td>
            <td>${c.name}</td>
            <td>${c.grade_level || '-'}</td>
            <td>
                <div class="table-actions">
                    <button class="btn-delete" onclick="deleteClass(${c.id})">🗑️</button>
                </div>
            </td>
        </tr>
    `).join('');
}

function renderSessionsTable() {
    const tbody = document.getElementById('sessions-table-body');
    
    if (!tbody) return;
    
    if (state.sessions.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" style="text-align: center; padding: 40px; color: #9ca3af;">
                    لا توجد جلسات مسجلة بعد
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = state.sessions.map(s => `
        <tr>
            <td>${s.student_name}</td>
            <td><span class="badge badge-purple">${s.subject_name || getSubjectName(s.subject_id)}</span></td>
            <td>${s.class_name || getClassName(s.class_id)}</td>
            <td>${s.total_score}/${s.max_score}</td>
            <td><span class="${s.percentage >= 60 ? 'badge badge-green' : 'badge badge-red'}">${s.percentage}%</span></td>
            <td>${formatDate(s.end_time || s.start_time)}</td>
        </tr>
    `).join('');
}

function renderQRSubjects() {
    const grid = document.getElementById('qr-subjects-grid');
    const select = document.getElementById('qr-subject-select');
    
    if (!grid || !select) return;
    
    // Update select
    select.innerHTML = '<option value="0">جميع المواد (QR عام)</option>';
    state.subjects.forEach(s => {
        select.innerHTML += `<option value="${s.id}">${s.name}</option>`;
    });
    
    // Update grid
    const baseUrl = window.location.origin + window.location.pathname.replace('admin.php', 'index.php');
    
    grid.innerHTML = state.subjects.map(s => {
        const url = encodeURIComponent(`${baseUrl}?subject=${s.id}`);
        const questionCount = state.questions.filter(q => q.subject_id == s.id).length;
        return `
            <div class="qr-subject-item">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=${url}" alt="QR">
                <p>${s.name}</p>
                <small style="color: #888;">${questionCount} سؤال</small>
            </div>
        `;
    }).join('');
    
    updateQRPreview();
}

function populateSelects() {
    // Question subject select
    const questionSubject = document.getElementById('question-subject');
    if (questionSubject) {
        questionSubject.innerHTML = '<option value="">اختر المادة</option>';
        state.subjects.forEach(s => {
            questionSubject.innerHTML += `<option value="${s.id}">${s.name}</option>`;
        });
    }
}

// ========================================
// Settings Functions
// ========================================

async function loadSettings() {
    try {
        const response = await fetch(`${API_URL}?action=get_settings`);
        const data = await response.json();
        
        if (data.success && data.data) {
            state.settings = data.data;
            
            // Fill form
            document.getElementById('default-questions').value = data.data.num_questions || 5;
            document.getElementById('time-limit').value = data.data.time_limit || 15;
            document.getElementById('pass-percentage').value = data.data.pass_percentage || 60;
            document.getElementById('shuffle-questions').checked = data.data.shuffle_questions == 1;
            document.getElementById('allow-retake').checked = data.data.allow_retake == 1;
        }
    } catch (error) {
        console.error('Error loading settings:', error);
    }
}

async function saveSettings() {
    const settingsData = {
        num_questions: parseInt(document.getElementById('default-questions').value),
        time_limit: parseInt(document.getElementById('time-limit').value),
        pass_percentage: parseInt(document.getElementById('pass-percentage').value),
        shuffle_questions: document.getElementById('shuffle-questions').checked ? 1 : 0,
        allow_retake: document.getElementById('allow-retake').checked ? 1 : 0
    };
    
    showLoading();
    
    try {
        const response = await fetch(`${API_URL}?action=save_settings`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(settingsData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('تم حفظ الإعدادات بنجاح', 'success');
            state.settings = settingsData;
        } else {
            showToast(data.message || 'حدث خطأ', 'error');
        }
    } catch (error) {
        showToast('حدث خطأ في الاتصال', 'error');
    }
    
    hideLoading();
}

// ========================================
// Subject Functions
// ========================================

async function addSubject(event) {
    event.preventDefault();
    
    const name = document.getElementById('new-subject-name').value.trim();
    const code = document.getElementById('new-subject-code').value.trim();
    
    if (!name) {
        showToast('يرجى إدخال اسم المادة', 'error');
        return;
    }
    
    showLoading();
    
    try {
        const response = await fetch(`${API_URL}?action=add_subject`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, code })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('تم إضافة المادة بنجاح', 'success');
            document.getElementById('new-subject-name').value = '';
            document.getElementById('new-subject-code').value = '';
            await loadAllData();
        } else {
            showToast(data.message || 'حدث خطأ', 'error');
        }
    } catch (error) {
        showToast('حدث خطأ في الاتصال', 'error');
    }
    
    hideLoading();
}

async function deleteSubject(id) {
    const questionCount = state.questions.filter(q => q.subject_id == id).length;
    
    if (questionCount > 0) {
        showToast('لا يمكن حذف المادة لوجود أسئلة مرتبطة بها', 'error');
        return;
    }
    
    if (!confirm('هل أنت متأكد من حذف هذه المادة؟')) return;
    
    showLoading();
    
    try {
        const response = await fetch(`${API_URL}?action=delete_subject`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('تم حذف المادة بنجاح', 'success');
            await loadAllData();
        } else {
            showToast(data.message || 'حدث خطأ', 'error');
        }
    } catch (error) {
        showToast('حدث خطأ في الاتصال', 'error');
    }
    
    hideLoading();
}

// ========================================
// Class Functions
// ========================================

async function addClass(event) {
    event.preventDefault();
    
    const name = document.getElementById('new-class-name').value.trim();
    const gradeLevel = document.getElementById('new-class-level').value;
    
    if (!name) {
        showToast('يرجى إدخال اسم الفصل', 'error');
        return;
    }
    
    showLoading();
    
    try {
        const response = await fetch(`${API_URL}?action=add_class`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, grade_level: parseInt(gradeLevel) })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('تم إضافة الفصل بنجاح', 'success');
            document.getElementById('new-class-name').value = '';
            document.getElementById('new-class-level').value = '1';
            await loadAllData();
        } else {
            showToast(data.message || 'حدث خطأ', 'error');
        }
    } catch (error) {
        showToast('حدث خطأ في الاتصال', 'error');
    }
    
    hideLoading();
}

async function deleteClass(id) {
    if (!confirm('هل أنت متأكد من حذف هذا الفصل؟')) return;
    
    showLoading();
    
    try {
        const response = await fetch(`${API_URL}?action=delete_class`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('تم حذف الفصل بنجاح', 'success');
            await loadAllData();
        } else {
            showToast(data.message || 'حدث خطأ', 'error');
        }
    } catch (error) {
        showToast('حدث خطأ في الاتصال', 'error');
    }
    
    hideLoading();
}

// ========================================
// Question Functions
// ========================================

function showAddQuestionModal() {
    document.getElementById('question-modal-title').textContent = 'إضافة سؤال جديد';
    document.getElementById('question-id').value = '';
    document.getElementById('question-form').reset();
    document.getElementById('question-modal').classList.add('show');
}

function editQuestion(id) {
    const question = state.questions.find(q => q.id == id);
    if (!question) return;
    
    document.getElementById('question-modal-title').textContent = 'تعديل السؤال';
    document.getElementById('question-id').value = question.id;
    document.getElementById('question-subject').value = question.subject_id;
    document.getElementById('question-difficulty').value = question.difficulty;
    document.getElementById('question-text').value = question.question_text;
    document.getElementById('option-a').value = question.option_a;
    document.getElementById('option-b').value = question.option_b;
    document.getElementById('option-c').value = question.option_c;
    document.getElementById('option-d').value = question.option_d;
    document.getElementById('correct-answer').value = question.correct_answer;
    document.getElementById('question-points').value = question.points;
    
    document.getElementById('question-modal').classList.add('show');
}

function closeQuestionModal() {
    document.getElementById('question-modal').classList.remove('show');
}

async function saveQuestion(event) {
    event.preventDefault();
    
    const id = document.getElementById('question-id').value;
    const questionData = {
        subject_id: parseInt(document.getElementById('question-subject').value),
        question_text: document.getElementById('question-text').value.trim(),
        question_type: 'multiple_choice',
        option_a: document.getElementById('option-a').value.trim(),
        option_b: document.getElementById('option-b').value.trim(),
        option_c: document.getElementById('option-c').value.trim(),
        option_d: document.getElementById('option-d').value.trim(),
        correct_answer: document.getElementById('correct-answer').value,
        difficulty: document.getElementById('question-difficulty').value,
        points: parseInt(document.getElementById('question-points').value)
    };
    
    if (!questionData.subject_id || !questionData.question_text) {
        showToast('يرجى تعبئة جميع الحقول المطلوبة', 'error');
        return;
    }
    
    showLoading();
    
    try {
        const action = id ? 'update_question' : 'add_question';
        if (id) questionData.id = parseInt(id);
        
        const response = await fetch(`${API_URL}?action=${action}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(questionData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(id ? 'تم تحديث السؤال بنجاح' : 'تم إضافة السؤال بنجاح', 'success');
            closeQuestionModal();
            await loadAllData();
        } else {
            showToast(data.message || 'حدث خطأ', 'error');
        }
    } catch (error) {
        showToast('حدث خطأ في الاتصال', 'error');
    }
    
    hideLoading();
}

async function deleteQuestion(id) {
    if (!confirm('هل أنت متأكد من حذف هذا السؤال؟')) return;
    
    showLoading();
    
    try {
        const response = await fetch(`${API_URL}?action=delete_question`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('تم حذف السؤال بنجاح', 'success');
            await loadAllData();
        } else {
            showToast(data.message || 'حدث خطأ', 'error');
        }
    } catch (error) {
        showToast('حدث خطأ في الاتصال', 'error');
    }
    
    hideLoading();
}

// ========================================
// Statistics Functions
// ========================================

async function loadStatistics() {
    try {
        const response = await fetch(`${API_URL}?action=get_statistics`);
        const data = await response.json();
        
        if (data.success) {
            state.statistics = data.data;
            renderStatistics();
        }
    } catch (error) {
        console.error('Error loading statistics:', error);
    }
}

function renderStatistics() {
    if (!state.statistics) return;
    
    document.getElementById('stat-total-sessions').textContent = state.statistics.total_sessions || 0;
    document.getElementById('stat-avg-score').textContent = Math.round(state.statistics.average_score || 0) + '%';
    document.getElementById('stat-pass-rate').textContent = Math.round(state.statistics.pass_rate || 0) + '%';
    document.getElementById('stat-total-questions').textContent = state.statistics.total_questions || 0;
}

// ========================================
// QR Code Functions
// ========================================

function updateQRPreview() {
    const select = document.getElementById('qr-subject-select');
    const image = document.getElementById('qr-preview-image');
    
    if (!select || !image) return;
    
    const subjectId = select.value;
    const baseUrl = window.location.origin + window.location.pathname.replace('admin.php', 'index.php');
    const url = subjectId === '0' ? baseUrl : `${baseUrl}?subject=${subjectId}`;
    
    image.src = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(url)}`;
    
    // Update info text
    const infoText = document.getElementById('qr-info-text');
    if (infoText) {
        if (subjectId === '0') {
            infoText.textContent = 'هذا الرمز يسمح للطلاب باختيار أي مادة';
        } else {
            const subject = state.subjects.find(s => s.id == subjectId);
            infoText.textContent = `هذا الرمز مخصص لمادة: ${subject?.name || ''}`;
        }
    }
}

function downloadQR() {
    const image = document.getElementById('qr-preview-image');
    if (!image) return;
    
    const link = document.createElement('a');
    link.href = image.src;
    link.download = 'qr-code.png';
    link.click();
}

// Add event listener for QR subject select
document.addEventListener('DOMContentLoaded', function() {
    const qrSelect = document.getElementById('qr-subject-select');
    if (qrSelect) {
        qrSelect.addEventListener('change', updateQRPreview);
    }
});

// ========================================
// Utility Functions
// ========================================

function getSubjectName(id) {
    const subject = state.subjects.find(s => s.id == id);
    return subject ? subject.name : 'غير معروف';
}

function getClassName(id) {
    const cls = state.classes.find(c => c.id == id);
    return cls ? cls.name : 'غير معروف';
}

function getDifficultyText(difficulty) {
    const map = { 'easy': 'سهل', 'medium': 'متوسط', 'hard': 'صعب' };
    return map[difficulty] || difficulty;
}

function getDifficultyBadge(difficulty) {
    const map = { 'easy': 'badge-green', 'medium': 'badge-yellow', 'hard': 'badge-red' };
    return map[difficulty] || 'badge-yellow';
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('ar-SA', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function showLoading() {
    document.getElementById('loading-overlay').classList.add('show');
}

function hideLoading() {
    document.getElementById('loading-overlay').classList.remove('show');
}

function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toast-message');
    const toastIcon = document.querySelector('.toast-icon');
    
    toastMessage.textContent = message;
    toast.className = 'toast ' + type;
    toastIcon.textContent = type === 'success' ? '✓' : '✗';
    
    toast.classList.add('show');
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}
