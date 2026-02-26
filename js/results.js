/**
 * نظام الاختبارات الذكي - Smart Quiz System
 * Results Page JavaScript
 */

const API_URL = 'api/api.php';

// Application State
let state = {
    subjects: [],
    classes: [],
    sessions: [],
    filteredSessions: [],
    statistics: null
};

// ========================================
// Initialization
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    loadAllData();
});

async function loadAllData() {
    showLoading();
    
    try {
        const [subjectsRes, classesRes, statsRes, sessionsRes] = await Promise.all([
            fetch(`${API_URL}?action=get_subjects`),
            fetch(`${API_URL}?action=get_classes`),
            fetch(`${API_URL}?action=get_statistics`),
            fetch(`${API_URL}?action=get_sessions&limit=100`)
        ]);
        
        const subjectsData = await subjectsRes.json();
        const classesData = await classesRes.json();
        const statsData = await statsRes.json();
        const sessionsData = await sessionsRes.json();
        
        if (subjectsData.success) state.subjects = subjectsData.data;
        if (classesData.success) state.classes = classesData.data;
        if (statsData.success) state.statistics = statsData.data;
        if (sessionsData.success) {
            state.sessions = sessionsData.data;
            state.filteredSessions = [...state.sessions];
        }
        
        renderAll();
        populateFilters();
        
    } catch (error) {
        console.error('Error loading data:', error);
    }
    
    hideLoading();
}

// ========================================
// Render Functions
// ========================================

function renderAll() {
    renderStatistics();
    renderSubjectBars();
    renderGradeDistribution();
    renderSessionsTable();
}

function renderStatistics() {
    if (!state.statistics) return;
    
    document.getElementById('total-sessions').textContent = state.statistics.total_sessions || 0;
    document.getElementById('avg-score').textContent = Math.round(state.statistics.average_score || 0) + '%';
    document.getElementById('pass-rate').textContent = Math.round(state.statistics.pass_rate || 0) + '%';
    document.getElementById('highest-score').textContent = Math.round(state.statistics.highest_score || 0) + '%';
}

function renderSubjectBars() {
    const container = document.getElementById('subject-bars');
    if (!container || !state.statistics) return;
    
    const subjectStats = state.statistics.subject_stats || [];
    
    if (subjectStats.length === 0) {
        container.innerHTML = '<p style="text-align: center; color: #9ca3af; padding: 40px;">لا توجد بيانات</p>';
        return;
    }
    
    container.innerHTML = subjectStats.map(s => {
        const avg = Math.round(s.avg || 0);
        return `
            <div class="subject-bar">
                <span class="subject-name">${s.name}</span>
                <div class="bar-container">
                    <div class="bar-fill" style="width: ${avg}%"></div>
                </div>
                <span class="bar-value">${avg}%</span>
                <span class="bar-count">(${s.count} جلسة)</span>
            </div>
        `;
    }).join('');
}

function renderGradeDistribution() {
    const container = document.getElementById('grade-distribution');
    if (!container) return;
    
    const total = state.sessions.length;
    
    const grades = [
        { grade: 'A+', range: '90% - 100%', class: 'a-plus', color: '#10b981', filter: s => s.percentage >= 90 },
        { grade: 'A', range: '80% - 89%', class: 'a', color: '#22c55e', filter: s => s.percentage >= 80 && s.percentage < 90 },
        { grade: 'B', range: '70% - 79%', class: 'b', color: '#3b82f6', filter: s => s.percentage >= 70 && s.percentage < 80 },
        { grade: 'C', range: '60% - 69%', class: 'c', color: '#f59e0b', filter: s => s.percentage >= 60 && s.percentage < 70 },
        { grade: 'F', range: '0% - 59%', class: 'f', color: '#ef4444', filter: s => s.percentage < 60 }
    ];
    
    container.innerHTML = grades.map(g => {
        const count = state.sessions.filter(g.filter).length;
        const percent = total > 0 ? Math.round((count / total) * 100) : 0;
        
        return `
            <div class="grade-item">
                <div class="grade-badge ${g.class}">${g.grade}</div>
                <div class="grade-info">
                    <span class="grade-range">${g.range}</span>
                    <div class="grade-bar-container">
                        <div class="grade-bar-fill" style="width: ${percent}%; background: ${g.color}"></div>
                    </div>
                </div>
                <span class="grade-count">${count}</span>
            </div>
        `;
    }).join('');
}

function renderSessionsTable() {
    const tbody = document.getElementById('results-table-body');
    if (!tbody) return;
    
    if (state.filteredSessions.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" style="text-align: center; padding: 40px; color: #9ca3af;">
                    <div style="font-size: 48px; margin-bottom: 12px;">📊</div>
                    <p>لا توجد نتائج</p>
                </td>
            </tr>
        `;
        document.getElementById('showing-count').textContent = '0';
        document.getElementById('total-count').textContent = state.sessions.length;
        return;
    }
    
    tbody.innerHTML = state.filteredSessions.map((s, index) => {
        const grade = getGrade(s.percentage);
        return `
            <tr>
                <td>${index + 1}</td>
                <td>${s.student_name}</td>
                <td><span class="badge badge-purple">${s.subject_name || getSubjectName(s.subject_id)}</span></td>
                <td>${s.class_name || getClassName(s.class_id)}</td>
                <td>${s.total_score}/${s.max_score}</td>
                <td><span class="${s.percentage >= 60 ? 'badge badge-green' : 'badge badge-red'}">${s.percentage}%</span></td>
                <td><span class="badge" style="background: ${grade.color}; color: white;">${grade.grade}</span></td>
                <td>${formatDate(s.end_time || s.start_time)}</td>
            </tr>
        `;
    }).join('');
    
    document.getElementById('showing-count').textContent = state.filteredSessions.length;
    document.getElementById('total-count').textContent = state.sessions.length;
}

function populateFilters() {
    const subjectFilter = document.getElementById('filter-subject');
    const classFilter = document.getElementById('filter-class');
    
    if (subjectFilter) {
        subjectFilter.innerHTML = '<option value="">جميع المواد</option>';
        state.subjects.forEach(s => {
            subjectFilter.innerHTML += `<option value="${s.id}">${s.name}</option>`;
        });
    }
    
    if (classFilter) {
        classFilter.innerHTML = '<option value="">جميع الفصول</option>';
        state.classes.forEach(c => {
            classFilter.innerHTML += `<option value="${c.id}">${c.name}</option>`;
        });
    }
}

// ========================================
// Filter Functions
// ========================================

function filterSessions() {
    const searchTerm = document.getElementById('search-input').value.toLowerCase();
    const subjectId = document.getElementById('filter-subject').value;
    const classId = document.getElementById('filter-class').value;
    
    state.filteredSessions = state.sessions.filter(session => {
        const matchesSearch = session.student_name.toLowerCase().includes(searchTerm);
        const matchesSubject = !subjectId || session.subject_id == subjectId;
        const matchesClass = !classId || session.class_id == classId;
        
        return matchesSearch && matchesSubject && matchesClass;
    });
    
    renderSessionsTable();
}

// ========================================
// Export Functions
// ========================================

function exportCSV() {
    if (state.filteredSessions.length === 0) {
        alert('لا توجد بيانات للتصدير');
        return;
    }
    
    const headers = ['اسم الطالب', 'المادة', 'الفصل', 'الدرجة', 'النسبة', 'التاريخ'];
    const rows = state.filteredSessions.map(s => [
        s.student_name,
        s.subject_name || getSubjectName(s.subject_id),
        s.class_name || getClassName(s.class_id),
        `${s.total_score}/${s.max_score}`,
        `${s.percentage}%`,
        formatDate(s.end_time || s.start_time)
    ]);
    
    const csv = '\ufeff' + [headers, ...rows].map(row => row.join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    
    const link = document.createElement('a');
    link.href = url;
    link.download = 'results_' + new Date().toISOString().split('T')[0] + '.csv';
    link.click();
    
    URL.revokeObjectURL(url);
}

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

function getGrade(percentage) {
    if (percentage >= 90) return { grade: 'A+', color: '#10b981' };
    if (percentage >= 80) return { grade: 'A', color: '#22c55e' };
    if (percentage >= 70) return { grade: 'B', color: '#3b82f6' };
    if (percentage >= 60) return { grade: 'C', color: '#f59e0b' };
    return { grade: 'F', color: '#ef4444' };
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('ar-SA', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function showLoading() {
    document.getElementById('loading-overlay').classList.add('show');
}

function hideLoading() {
    document.getElementById('loading-overlay').classList.remove('show');
}
