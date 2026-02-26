<?php
/**
 * Admin Classes - إدارة الفصول (للأدمن فقط)
 */

// هذا التبويب للأدمن فقط
if (!$is_admin) return;
?>

<!-- قسم الفصول -->
<div class="section-header">
        <h2 class="section-title">🏫 إدارة الفصول</h2>
        <button class="btn btn-primary" onclick="openModal('addClassModal')">
            ➕ إضافة فصل جديد
        </button>
    </div>
    
    <?php if (empty($classes)): ?>
    <div class="empty-state">
        <div class="icon">🏫</div>
        <h3>لا توجد فصول</h3>
        <p>قم بإضافة فصل جديد للبدء</p>
    </div>
    <?php else: ?>
    <div class="cards-grid">
        <?php foreach ($classes as $class): ?>
        <div class="card">
            <div class="card-title">
                🏫 <?php echo htmlspecialchars($class['name']); ?>
            </div>
            <div class="card-info">
                <?php if (!empty($class['grade_level'])): ?>
                <p>📊 المستوى: <?php echo htmlspecialchars($class['grade_level']); ?></p>
                <?php endif; ?>
                <?php if (!empty($class['description'])): ?>
                <p>📝 <?php echo htmlspecialchars($class['description']); ?></p>
                <?php endif; ?>
                <p>
                    <span class="badge <?php echo ($class['is_active'] ?? 1) ? 'badge-success' : 'badge-danger'; ?>">
                        <?php echo ($class['is_active'] ?? 1) ? 'نشط' : 'غير نشط'; ?>
                    </span>
                </p>
            </div>
            <div class="card-actions">
                <button class="btn btn-sm btn-primary" onclick="openEditClassModal(<?php echo htmlspecialchars(json_encode($class, JSON_UNESCAPED_UNICODE)); ?>)">
                    ✏️ تعديل
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteClass(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars($class['name']); ?>')">
                    🗑️ حذف
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

<!-- Modal إضافة فصل -->
<div id="addClassModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3>➕ إضافة فصل جديد</h3>
            <button class="modal-close" onclick="closeModal('addClassModal')">×</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <input type="hidden" name="action" value="add_class">
                
                <div class="form-group">
                    <label>اسم الفصل *</label>
                    <input type="text" name="name" class="form-control" required placeholder="مثال: الصف الأول - أ">
                </div>
                
                <div class="form-group">
                    <label>المستوى الدراسي</label>
                    <select name="grade_level" class="form-control">
                        <option value="">-- اختر المستوى --</option>
                        <option value="1">الصف الأول</option>
                        <option value="2">الصف الثاني</option>
                        <option value="3">الصف الثالث</option>
                        <option value="4">الصف الرابع</option>
                        <option value="5">الصف الخامس</option>
                        <option value="6">الصف السادس</option>
                        <option value="7">الصف الأول متوسط</option>
                        <option value="8">الصف الثاني متوسط</option>
                        <option value="9">الصف الثالث متوسط</option>
                        <option value="10">الصف الأول ثانوي</option>
                        <option value="11">الصف الثاني ثانوي</option>
                        <option value="12">الصف الثالث ثانوي</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>الوصف (اختياري)</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="وصف مختصر للفصل"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addClassModal')">إلغاء</button>
                <button type="submit" class="btn btn-primary">💾 حفظ الفصل</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal تعديل فصل -->
<div id="editClassModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3>✏️ تعديل الفصل</h3>
            <button class="modal-close" onclick="closeModal('editClassModal')">×</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit_class">
                <input type="hidden" name="class_id" id="edit_class_id">
                
                <div class="form-group">
                    <label>اسم الفصل *</label>
                    <input type="text" name="name" id="edit_class_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>المستوى الدراسي</label>
                    <select name="grade_level" id="edit_class_grade" class="form-control">
                        <option value="">-- اختر المستوى --</option>
                        <option value="1">الصف الأول</option>
                        <option value="2">الصف الثاني</option>
                        <option value="3">الصف الثالث</option>
                        <option value="4">الصف الرابع</option>
                        <option value="5">الصف الخامس</option>
                        <option value="6">الصف السادس</option>
                        <option value="7">الصف الأول متوسط</option>
                        <option value="8">الصف الثاني متوسط</option>
                        <option value="9">الصف الثالث متوسط</option>
                        <option value="10">الصف الأول ثانوي</option>
                        <option value="11">الصف الثاني ثانوي</option>
                        <option value="12">الصف الثالث ثانوي</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>الوصف</label>
                    <textarea name="description" id="edit_class_description" class="form-control" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-item">
                        <input type="checkbox" name="is_active" id="edit_class_active" value="1">
                        <span>الفصل نشط</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('editClassModal')">إلغاء</button>
                <button type="submit" class="btn btn-primary">💾 حفظ التعديلات</button>
            </div>
        </form>
    </div>
</div>
