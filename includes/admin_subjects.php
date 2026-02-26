<?php
/**
 * Admin Subjects - إدارة المواد
 */
?>

<!-- قسم المواد -->
<div class="section-header">
        <h2 class="section-title">📚 إدارة المواد</h2>
        <button class="btn btn-primary" onclick="openModal('addSubjectModal')">
            ➕ إضافة مادة جديدة
        </button>
    </div>
    
    <?php if (empty($subjects)): ?>
    <div class="empty-state">
        <div class="icon">📚</div>
        <h3>لا توجد مواد</h3>
        <p>قم بإضافة مادة جديدة للبدء</p>
    </div>
    <?php else: ?>
    <div class="cards-grid">
        <?php foreach ($subjects as $subject): ?>
        <div class="card">
            <div class="card-title">
                📖 <?php echo htmlspecialchars($subject['name']); ?>
            </div>
            <div class="card-info">
                <?php if (!empty($subject['teacher_name'])): ?>
                <p>👨‍🏫 المعلم: <?php echo htmlspecialchars($subject['teacher_name']); ?></p>
                <?php endif; ?>
                <?php if (!empty($subject['code'])): ?>
                <p>🔢 الرمز: <?php echo htmlspecialchars($subject['code']); ?></p>
                <?php endif; ?>
                <p>
                    <span class="badge <?php echo ($subject['is_active'] ?? 1) ? 'badge-success' : 'badge-danger'; ?>">
                        <?php echo ($subject['is_active'] ?? 1) ? 'نشط' : 'غير نشط'; ?>
                    </span>
                </p>
            </div>
            <div class="card-actions">
                <button class="btn btn-sm btn-primary" onclick="openEditSubjectModal(<?php echo htmlspecialchars(json_encode($subject, JSON_UNESCAPED_UNICODE)); ?>)">
                    ✏️ تعديل
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteSubject(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['name']); ?>')">
                    🗑️ حذف
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

<!-- Modal إضافة مادة -->
<div id="addSubjectModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3>➕ إضافة مادة جديدة</h3>
            <button class="modal-close" onclick="closeModal('addSubjectModal')">×</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <input type="hidden" name="action" value="add_subject">
                
                <div class="form-group">
                    <label>اسم المادة *</label>
                    <input type="text" name="name" class="form-control" required placeholder="مثال: الرياضيات">
                </div>
                
                <div class="form-group">
                    <label>رمز المادة (اختياري)</label>
                    <input type="text" name="code" class="form-control" placeholder="مثال: MATH101">
                </div>
                
                <div class="form-group">
                    <label>الوصف (اختياري)</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="وصف مختصر للمادة"></textarea>
                </div>
                
                <?php if ($is_admin && !empty($teachers)): ?>
                <div class="form-group">
                    <label>المعلم المسؤول</label>
                    <select name="teacher_id" class="form-control">
                        <option value="">-- اختر المعلم --</option>
                        <?php foreach ($teachers as $teacher): ?>
                        <option value="<?php echo $teacher['id']; ?>">
                            <?php echo htmlspecialchars($teacher['full_name'] ?? $teacher['name'] ?? 'بدون اسم'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addSubjectModal')">إلغاء</button>
                <button type="submit" class="btn btn-primary">💾 حفظ المادة</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal تعديل مادة -->
<div id="editSubjectModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3>✏️ تعديل المادة</h3>
            <button class="modal-close" onclick="closeModal('editSubjectModal')">×</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit_subject">
                <input type="hidden" name="subject_id" id="edit_subject_id">
                
                <div class="form-group">
                    <label>اسم المادة *</label>
                    <input type="text" name="name" id="edit_subject_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>رمز المادة</label>
                    <input type="text" name="code" id="edit_subject_code" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>الوصف</label>
                    <textarea name="description" id="edit_subject_description" class="form-control" rows="3"></textarea>
                </div>
                
                <?php if ($is_admin && !empty($teachers)): ?>
                <div class="form-group">
                    <label>المعلم المسؤول</label>
                    <select name="teacher_id" id="edit_subject_teacher" class="form-control">
                        <option value="">-- اختر المعلم --</option>
                        <?php foreach ($teachers as $teacher): ?>
                        <option value="<?php echo $teacher['id']; ?>">
                            <?php echo htmlspecialchars($teacher['full_name'] ?? $teacher['name'] ?? 'بدون اسم'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label class="checkbox-item">
                        <input type="checkbox" name="is_active" id="edit_subject_active" value="1">
                        <span>المادة نشطة</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('editSubjectModal')">إلغاء</button>
                <button type="submit" class="btn btn-primary">💾 حفظ التعديلات</button>
            </div>
        </form>
    </div>
</div>
