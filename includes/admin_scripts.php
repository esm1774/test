<script>
/**
 * Admin Scripts - JavaScript للوحة التحكم
 */

// ============ Modal Functions ============
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// إغلاق Modal عند الضغط خارجه
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// إغلاق Modal بـ Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal.active').forEach(modal => {
            modal.classList.remove('active');
        });
        document.body.style.overflow = '';
    }
});

// ============ Tabs Functions ============
function openTab(tabName) {
    // إخفاء جميع التبويبات
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
        tab.style.display = 'none';
    });
    
    // إزالة active من جميع الأزرار
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // محاولة إيجاد التبويب بعدة طرق
    let content = document.getElementById(tabName + '-tab') || 
                  document.getElementById(tabName + '-content') || 
                  document.getElementById(tabName);
    
    if (content) {
        content.classList.add('active');
        content.style.display = 'block';
    }
    
    // تحديث الزر النشط
    document.querySelectorAll('.tab-btn').forEach(btn => {
        const onclick = btn.getAttribute('onclick');
        if (onclick && onclick.includes(`'${tabName}'`)) {
            btn.classList.add('active');
        }
    });
}

function showTab(tabName) {
    openTab(tabName);
}

// ============ Subject Functions ============
function openEditSubjectModal(subject) {
    document.getElementById('edit_subject_id').value = subject.id;
    document.getElementById('edit_subject_name').value = subject.name || '';
    document.getElementById('edit_subject_code').value = subject.code || '';
    document.getElementById('edit_subject_description').value = subject.description || '';
    document.getElementById('edit_subject_active').checked = subject.is_active == 1;
    
    const teacherSelect = document.getElementById('edit_subject_teacher');
    if (teacherSelect) {
        teacherSelect.value = subject.teacher_id || '';
    }
    
    openModal('editSubjectModal');
}

function deleteSubject(id, name) {
    if (confirm('هل أنت متأكد من حذف مادة "' + name + '"؟\nسيتم حذف جميع الاختبارات والأسئلة المرتبطة بها!')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_subject">
            <input type="hidden" name="subject_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// ============ Exam Functions ============
function openEditExamModal(exam) {
    document.getElementById('edit_exam_id').value = exam.id;
    document.getElementById('edit_exam_name').value = exam.name || '';
    document.getElementById('edit_exam_subject').value = exam.subject_id || '';
    document.getElementById('edit_exam_num_questions').value = exam.num_questions || 10;
    document.getElementById('edit_exam_total_score').value = exam.total_score || 100;
    document.getElementById('edit_exam_time_limit').value = exam.time_limit || '';
    document.getElementById('edit_exam_active').checked = exam.is_active == 1;
    
    // إعدادات الاختبار
    const showResult = document.getElementById('edit_show_result');
    if (showResult) showResult.checked = exam.show_result_to_student == 1;
    
    const showAnswers = document.getElementById('edit_show_answers');
    if (showAnswers) showAnswers.checked = exam.show_correct_answers == 1;
    
    const shuffleQ = document.getElementById('edit_shuffle_q');
    if (shuffleQ) shuffleQ.checked = exam.shuffle_questions == 1;
    
    const shuffleO = document.getElementById('edit_shuffle_o');
    if (shuffleO) shuffleO.checked = exam.shuffle_options == 1;
    
    // إعادة الاختبار
    const allowRetake = document.getElementById('edit_allow_retake');
    if (allowRetake) {
        allowRetake.checked = exam.allow_multiple_attempts == 1;
        document.getElementById('edit_exam_max_attempts').value = exam.max_attempts || 3;
        toggleMaxAttempts('edit');
    }
    
    // الجدولة
    const isScheduled = document.getElementById('edit_is_scheduled');
    if (isScheduled) {
        isScheduled.checked = exam.is_scheduled == 1;
        if (exam.start_datetime) {
            document.getElementById('edit_exam_start').value = exam.start_datetime.replace(' ', 'T');
        }
        if (exam.end_datetime) {
            document.getElementById('edit_exam_end').value = exam.end_datetime.replace(' ', 'T');
        }
        toggleSchedule('edit');
    }
    
    openModal('editExamModal');
}

function deleteExam(id, name) {
    if (confirm('هل أنت متأكد من حذف اختبار "' + name + '"؟\nسيتم حذف جميع الأسئلة والنتائج المرتبطة به!')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_exam">
            <input type="hidden" name="exam_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function toggleMaxAttempts(prefix) {
    const checkbox = document.getElementById(prefix + '_allow_retake');
    const div = document.getElementById(prefix + '_max_attempts_div');
    if (div && checkbox) {
        div.style.display = checkbox.checked ? 'block' : 'none';
    }
}

function toggleSchedule(prefix) {
    const checkbox = document.getElementById(prefix + '_is_scheduled');
    const div = document.getElementById(prefix + '_schedule_div');
    if (div && checkbox) {
        div.style.display = checkbox.checked ? 'block' : 'none';
    }
}

// ============ Question Functions ============
let fillParagraphCount = 1;
let matchingPairCount = 3;

function selectQuestionType(type, btn) {
    // تحديث الزر النشط
    document.querySelectorAll('.question-type-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    // تحديث القيمة المخفية
    const hiddenInput = document.getElementById('selected_question_type');
    if (hiddenInput) hiddenInput.value = type;
    
    // إخفاء جميع الخيارات
    const allOptions = ['multipleChoiceOptions', 'trueFalseOptions', 'fillBlankOptions', 'matchingOptions', 'textAnswerOptions', 'fileUploadOptions'];
    allOptions.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
    
    // إظهار الخيارات المناسبة
    let optionId = '';
    switch(type) {
        case 'multiple_choice': optionId = 'multipleChoiceOptions'; break;
        case 'true_false': optionId = 'trueFalseOptions'; break;
        case 'fill_blank': optionId = 'fillBlankOptions'; break;
        case 'matching': optionId = 'matchingOptions'; break;
        case 'short_answer':
        case 'essay': optionId = 'textAnswerOptions'; break;
        case 'file_upload': optionId = 'fileUploadOptions'; break;
    }
    
    const optionEl = document.getElementById(optionId);
    if (optionEl) optionEl.style.display = 'block';
}

function updateOptionsCount(count) {
    const options = ['A', 'B', 'C', 'D', 'E', 'F'];
    const container = document.getElementById('optionsContainer');
    if (!container) return;
    
    options.forEach((opt, index) => {
        const row = container.querySelector(`[data-option="${opt}"]`);
        if (row) {
            row.style.display = index < count ? 'flex' : 'none';
        }
    });
}

function addFillParagraph() {
    fillParagraphCount++;
    const container = document.getElementById('fillParagraphs');
    if (!container) return;
    
    const section = document.createElement('div');
    section.className = 'fill-blank-section';
    section.innerHTML = `
        <div class="form-group">
            <label>الفقرة ${fillParagraphCount}</label>
            <input type="text" name="fill_paragraph_${fillParagraphCount}" class="form-control" placeholder="مثال: عاصمة السعودية هي _____">
        </div>
        <div class="form-group">
            <label>الإجابة الصحيحة</label>
            <input type="text" name="fill_answer_${fillParagraphCount}" class="form-control" placeholder="مثال: الرياض">
        </div>
        <button type="button" class="btn btn-sm btn-danger" onclick="this.parentElement.remove()">🗑️ حذف</button>
    `;
    container.appendChild(section);
}

function addMatchingPair() {
    matchingPairCount++;
    const container = document.getElementById('matchingPairs');
    if (!container) return;
    
    const pair = document.createElement('div');
    pair.className = 'matching-pair';
    pair.innerHTML = `
        <input type="text" name="match_left_${matchingPairCount}" class="form-control" placeholder="العنصر ${matchingPairCount}">
        <span class="arrow">↔</span>
        <input type="text" name="match_right_${matchingPairCount}" class="form-control" placeholder="المقابل ${matchingPairCount}">
        <button type="button" class="btn btn-sm btn-danger" onclick="this.parentElement.remove()">🗑️</button>
    `;
    container.appendChild(pair);
}

function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (!preview) return;
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <img src="${e.target.result}" style="max-width: 200px; max-height: 150px; border-radius: 8px;">
                <button type="button" class="btn btn-sm btn-danger" onclick="clearImage('${input.id}', '${previewId}')" style="margin-right: 10px;">🗑️ حذف</button>
            `;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function clearImage(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    if (input) input.value = '';
    if (preview) preview.innerHTML = '';
}

function openEditQuestionModal(question) {
    document.getElementById('edit_question_id').value = question.id;
    document.getElementById('edit_question_exam').value = question.exam_id || '';
    document.getElementById('edit_question_text').value = question.question_text || '';
    document.getElementById('edit_question_points').value = question.points || 1;
    document.getElementById('edit_question_type').value = question.question_type || 'multiple_choice';
    
    // بناء خيارات التعديل حسب نوع السؤال
    const container = document.getElementById('edit_options_container');
    if (!container) return;
    
    const type = question.question_type || 'multiple_choice';
    
    if (type === 'multiple_choice') {
        container.innerHTML = `
            <div class="options-container">
                <h4>📋 الخيارات</h4>
                <div class="option-row">
                    <span class="option-label">أ</span>
                    <input type="text" name="option_a" class="form-control" value="${question.option_a || ''}">
                    <label><input type="radio" name="correct_answer" value="A" ${question.correct_answer === 'A' ? 'checked' : ''}> صحيح</label>
                </div>
                <div class="option-row">
                    <span class="option-label">ب</span>
                    <input type="text" name="option_b" class="form-control" value="${question.option_b || ''}">
                    <label><input type="radio" name="correct_answer" value="B" ${question.correct_answer === 'B' ? 'checked' : ''}> صحيح</label>
                </div>
                <div class="option-row">
                    <span class="option-label">ج</span>
                    <input type="text" name="option_c" class="form-control" value="${question.option_c || ''}">
                    <label><input type="radio" name="correct_answer" value="C" ${question.correct_answer === 'C' ? 'checked' : ''}> صحيح</label>
                </div>
                <div class="option-row">
                    <span class="option-label">د</span>
                    <input type="text" name="option_d" class="form-control" value="${question.option_d || ''}">
                    <label><input type="radio" name="correct_answer" value="D" ${question.correct_answer === 'D' ? 'checked' : ''}> صحيح</label>
                </div>
            </div>
        `;
    } else if (type === 'true_false') {
        container.innerHTML = `
            <div class="options-container">
                <h4>✓✗ الإجابة الصحيحة</h4>
                <div class="radio-group">
                    <label class="radio-item">
                        <input type="radio" name="correct_answer" value="true" ${question.correct_answer === 'true' ? 'checked' : ''}>
                        <span>✓ صح</span>
                    </label>
                    <label class="radio-item">
                        <input type="radio" name="correct_answer" value="false" ${question.correct_answer === 'false' ? 'checked' : ''}>
                        <span>✗ خطأ</span>
                    </label>
                </div>
            </div>
        `;
    } else {
        container.innerHTML = `
            <div class="alert alert-info">
                لتعديل تفاصيل هذا النوع من الأسئلة، يرجى حذف السؤال وإعادة إضافته.
            </div>
        `;
    }
    
    openModal('editQuestionModal');
}

function deleteQuestion(id) {
    if (confirm('هل أنت متأكد من حذف هذا السؤال؟')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_question">
            <input type="hidden" name="question_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// ============ Class Functions ============
function openEditClassModal(classObj) {
    document.getElementById('edit_class_id').value = classObj.id;
    document.getElementById('edit_class_name').value = classObj.name || '';
    document.getElementById('edit_class_grade').value = classObj.grade_level || '';
    document.getElementById('edit_class_description').value = classObj.description || '';
    document.getElementById('edit_class_active').checked = classObj.is_active == 1;
    
    openModal('editClassModal');
}

function deleteClass(id, name) {
    if (confirm('هل أنت متأكد من حذف فصل "' + name + '"؟')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_class">
            <input type="hidden" name="class_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// ============ Initialize ============
document.addEventListener('DOMContentLoaded', function() {
    // التأكد من إظهار التبويب الأول
    const firstTabContent = document.querySelector('.tab-content');
    if (firstTabContent) {
        firstTabContent.classList.add('active');
        firstTabContent.style.display = 'block';
    }
    
    const firstTabBtn = document.querySelector('.tab-btn');
    if (firstTabBtn) {
        firstTabBtn.classList.add('active');
    }
    
    // إخفاء باقي التبويبات
    document.querySelectorAll('.tab-content:not(:first-child)').forEach(tab => {
        tab.classList.remove('active');
        tab.style.display = 'none';
    });
});
</script>
