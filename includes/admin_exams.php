<?php
/**
 * Admin Exams - إدارة الاختبارات
 */

// جلب الاختبارات
if ($is_admin) {
    $exams = $pdo->query("
        SELECT e.*, s.name as subject_name, t.full_name as teacher_name,
               (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) as questions_count
        FROM exams e 
        LEFT JOIN subjects s ON e.subject_id = s.id 
        LEFT JOIN teachers t ON s.teacher_id = t.id
        ORDER BY e.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("
        SELECT e.*, s.name as subject_name, t.full_name as teacher_name,
               (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) as questions_count
        FROM exams e 
        LEFT JOIN subjects s ON e.subject_id = s.id 
        LEFT JOIN teachers t ON s.teacher_id = t.id
        WHERE s.teacher_id = ?
        ORDER BY e.created_at DESC
    ");
    $stmt->execute([$teacher_id]);
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!-- قسم الاختبارات -->
<div class="section-header">
        <h2 class="section-title">📝 إدارة الاختبارات</h2>
        <button class="btn btn-primary" onclick="openModal('addExamModal')">
            ➕ إضافة اختبار جديد
        </button>
    </div>
    
    <?php if (empty($exams)): ?>
    <div class="empty-state">
        <div class="icon">📝</div>
        <h3>لا توجد اختبارات</h3>
        <p>قم بإضافة اختبار جديد للبدء</p>
    </div>
    <?php else: ?>
    <div class="cards-grid">
        <?php foreach ($exams as $exam): ?>
        <div class="card">
            <div class="card-title">
                📝 <?php echo htmlspecialchars($exam['name']); ?>
            </div>
            <div class="card-info">
                <p>📚 المادة: <?php echo htmlspecialchars($exam['subject_name'] ?? 'غير محدد'); ?></p>
                <p>❓ عدد الأسئلة: <?php echo $exam['questions_count'] ?? 0; ?> / <?php echo $exam['num_questions'] ?? 10; ?></p>
                <p>📊 الدرجة الكلية: <?php echo $exam['total_score'] ?? 100; ?></p>
                
                <div style="margin-top: 10px; display: flex; gap: 5px; flex-wrap: wrap;">
                    <?php if ($exam['show_result_to_student'] ?? 0): ?>
                    <span class="badge badge-info">👁️ يرى النتيجة</span>
                    <?php endif; ?>
                    
                    <?php if ($exam['allow_multiple_attempts'] ?? 0): ?>
                    <span class="badge badge-warning">🔄 <?php echo $exam['max_attempts'] ?? 1; ?> محاولات</span>
                    <?php endif; ?>
                    
                    <?php if ($exam['is_scheduled'] ?? 0): ?>
                    <span class="badge badge-primary">⏰ مجدول</span>
                    <?php endif; ?>
                    
                    <span class="badge <?php echo ($exam['is_active'] ?? 1) ? 'badge-success' : 'badge-danger'; ?>">
                        <?php echo ($exam['is_active'] ?? 1) ? 'نشط' : 'غير نشط'; ?>
                    </span>
                </div>
            </div>
            <div class="card-actions">
                <button class="btn btn-sm btn-primary" onclick='openEditExamModal(<?php echo json_encode($exam, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                    ✏️ تعديل
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteExam(<?php echo $exam['id']; ?>, '<?php echo htmlspecialchars($exam['name']); ?>')">
                    🗑️ حذف
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

<!-- Modal إضافة اختبار -->
<div id="addExamModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3>➕ إضافة اختبار جديد</h3>
            <button class="modal-close" onclick="closeModal('addExamModal')">×</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <input type="hidden" name="action" value="add_exam">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>اسم الاختبار *</label>
                        <input type="text" name="name" class="form-control" required placeholder="مثال: اختبار الفترة الأولى">
                    </div>
                    
                    <div class="form-group">
                        <label>المادة *</label>
                        <select name="subject_id" class="form-control" required>
                            <option value="">-- اختر المادة --</option>
                            <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>">
                                <?php echo htmlspecialchars($subject['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>عدد الأسئلة</label>
                        <input type="number" name="num_questions" class="form-control" value="10" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label>الدرجة الكلية</label>
                        <input type="number" name="total_score" class="form-control" value="100" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label>مدة الاختبار (بالدقائق)</label>
                        <input type="number" name="time_limit" class="form-control" placeholder="اتركه فارغاً لعدم التحديد">
                    </div>
                </div>
                
                <!-- إعدادات الاختبار -->
                <h4 style="margin: 20px 0 15px; color: #333;">⚙️ إعدادات الاختبار</h4>
                
                <div class="exam-settings-grid">
                    <div class="setting-item">
                        <input type="checkbox" name="show_result_to_student" id="add_show_result" value="1">
                        <label for="add_show_result">👁️ إظهار النتيجة للطالب</label>
                    </div>
                    
                    <div class="setting-item">
                        <input type="checkbox" name="show_correct_answers" id="add_show_answers" value="1">
                        <label for="add_show_answers">✅ إظهار الإجابات الصحيحة</label>
                    </div>
                    
                    <div class="setting-item">
                        <input type="checkbox" name="shuffle_questions" id="add_shuffle_q" value="1" checked>
                        <label for="add_shuffle_q">🔀 خلط ترتيب الأسئلة</label>
                    </div>
                    
                    <div class="setting-item">
                        <input type="checkbox" name="shuffle_options" id="add_shuffle_o" value="1" checked>
                        <label for="add_shuffle_o">🔀 خلط ترتيب الخيارات</label>
                    </div>
                </div>
                
                <!-- إعادة الاختبار -->
                <div class="setting-item" style="margin-top: 15px;">
                    <input type="checkbox" name="allow_multiple_attempts" id="add_allow_retake" value="1" onchange="toggleMaxAttempts('add')">
                    <label for="add_allow_retake">🔄 السماح بإعادة الاختبار</label>
                </div>
                
                <div id="add_max_attempts_div" style="display: none; margin-top: 10px;">
                    <label>عدد المحاولات المسموحة</label>
                    <input type="number" name="max_attempts" class="form-control" value="3" min="1" max="10" style="width: 150px;">
                </div>
                
                <!-- جدولة الاختبار -->
                <div class="setting-item" style="margin-top: 15px;">
                    <input type="checkbox" name="is_scheduled" id="add_is_scheduled" value="1" onchange="toggleSchedule('add')">
                    <label for="add_is_scheduled">⏰ تحديد وقت محدد للاختبار</label>
                </div>
                
                <div id="add_schedule_div" class="schedule-section" style="display: none;">
                    <h4>📅 جدولة الاختبار</h4>
                    <div class="datetime-row">
                        <div class="form-group">
                            <label>تاريخ ووقت البدء</label>
                            <input type="datetime-local" name="start_datetime" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>تاريخ ووقت الانتهاء</label>
                            <input type="datetime-local" name="end_datetime" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addExamModal')">إلغاء</button>
                <button type="submit" class="btn btn-primary">💾 حفظ الاختبار</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal تعديل اختبار -->
<div id="editExamModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3>✏️ تعديل الاختبار</h3>
            <button class="modal-close" onclick="closeModal('editExamModal')">×</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit_exam">
                <input type="hidden" name="exam_id" id="edit_exam_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>اسم الاختبار *</label>
                        <input type="text" name="name" id="edit_exam_name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>المادة *</label>
                        <select name="subject_id" id="edit_exam_subject" class="form-control" required>
                            <option value="">-- اختر المادة --</option>
                            <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>">
                                <?php echo htmlspecialchars($subject['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>عدد الأسئلة</label>
                        <input type="number" name="num_questions" id="edit_exam_num_questions" class="form-control" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label>الدرجة الكلية</label>
                        <input type="number" name="total_score" id="edit_exam_total_score" class="form-control" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label>مدة الاختبار (بالدقائق)</label>
                        <input type="number" name="time_limit" id="edit_exam_time_limit" class="form-control">
                    </div>
                </div>
                
                <!-- إعدادات الاختبار -->
                <h4 style="margin: 20px 0 15px; color: #333;">⚙️ إعدادات الاختبار</h4>
                
                <div class="exam-settings-grid">
                    <div class="setting-item">
                        <input type="checkbox" name="show_result_to_student" id="edit_show_result" value="1">
                        <label for="edit_show_result">👁️ إظهار النتيجة للطالب</label>
                    </div>
                    
                    <div class="setting-item">
                        <input type="checkbox" name="show_correct_answers" id="edit_show_answers" value="1">
                        <label for="edit_show_answers">✅ إظهار الإجابات الصحيحة</label>
                    </div>
                    
                    <div class="setting-item">
                        <input type="checkbox" name="shuffle_questions" id="edit_shuffle_q" value="1">
                        <label for="edit_shuffle_q">🔀 خلط ترتيب الأسئلة</label>
                    </div>
                    
                    <div class="setting-item">
                        <input type="checkbox" name="shuffle_options" id="edit_shuffle_o" value="1">
                        <label for="edit_shuffle_o">🔀 خلط ترتيب الخيارات</label>
                    </div>
                </div>
                
                <!-- إعادة الاختبار -->
                <div class="setting-item" style="margin-top: 15px;">
                    <input type="checkbox" name="allow_multiple_attempts" id="edit_allow_retake" value="1" onchange="toggleMaxAttempts('edit')">
                    <label for="edit_allow_retake">🔄 السماح بإعادة الاختبار</label>
                </div>
                
                <div id="edit_max_attempts_div" style="display: none; margin-top: 10px;">
                    <label>عدد المحاولات المسموحة</label>
                    <input type="number" name="max_attempts" id="edit_exam_max_attempts" class="form-control" min="1" max="10" style="width: 150px;">
                </div>
                
                <!-- جدولة الاختبار -->
                <div class="setting-item" style="margin-top: 15px;">
                    <input type="checkbox" name="is_scheduled" id="edit_is_scheduled" value="1" onchange="toggleSchedule('edit')">
                    <label for="edit_is_scheduled">⏰ تحديد وقت محدد للاختبار</label>
                </div>
                
                <div id="edit_schedule_div" class="schedule-section" style="display: none;">
                    <h4>📅 جدولة الاختبار</h4>
                    <div class="datetime-row">
                        <div class="form-group">
                            <label>تاريخ ووقت البدء</label>
                            <input type="datetime-local" name="start_datetime" id="edit_exam_start" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>تاريخ ووقت الانتهاء</label>
                            <input type="datetime-local" name="end_datetime" id="edit_exam_end" class="form-control">
                        </div>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 15px;">
                    <label class="checkbox-item">
                        <input type="checkbox" name="is_active" id="edit_exam_active" value="1">
                        <span>الاختبار نشط</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('editExamModal')">إلغاء</button>
                <button type="submit" class="btn btn-primary">💾 حفظ التعديلات</button>
            </div>
        </form>
    </div>
</div>
