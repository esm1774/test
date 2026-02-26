<?php
/**
 * Admin Questions - إدارة الأسئلة
 */

// جلب الأسئلة
if ($is_admin) {
    $questions = $pdo->query("
        SELECT q.*, e.name as exam_name, s.name as subject_name 
        FROM questions q 
        LEFT JOIN exams e ON q.exam_id = e.id 
        LEFT JOIN subjects s ON e.subject_id = s.id OR q.subject_id = s.id
        ORDER BY q.id DESC
        LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("
        SELECT q.*, e.name as exam_name, s.name as subject_name 
        FROM questions q 
        LEFT JOIN exams e ON q.exam_id = e.id 
        LEFT JOIN subjects s ON e.subject_id = s.id OR q.subject_id = s.id
        WHERE s.teacher_id = ?
        ORDER BY q.id DESC
        LIMIT 100
    ");
    $stmt->execute([$teacher_id]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// أنواع الأسئلة
$questionTypes = [
    'multiple_choice' => ['icon' => '🔘', 'label' => 'اختيار من متعدد'],
    'true_false' => ['icon' => '✓✗', 'label' => 'صح وخطأ'],
    'fill_blank' => ['icon' => '📝', 'label' => 'أكمل الفراغ'],
    'matching' => ['icon' => '🔗', 'label' => 'توصيل'],
    'short_answer' => ['icon' => '✍️', 'label' => 'إجابة قصيرة'],
    'essay' => ['icon' => '📄', 'label' => 'مقالي'],
    'file_upload' => ['icon' => '📎', 'label' => 'رفع ملف']
];
?>

<!-- قسم الأسئلة -->
    <div class="section-header">
        <h2 class="section-title">❓ إدارة الأسئلة</h2>
        <button class="btn btn-primary" onclick="openModal('addQuestionModal')">
            ➕ إضافة سؤال جديد
        </button>
    </div>
    
    <?php if (empty($questions)): ?>
    <div class="empty-state">
        <div class="icon">❓</div>
        <h3>لا توجد أسئلة</h3>
        <p>قم بإضافة سؤال جديد للبدء</p>
    </div>
    <?php else: ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>السؤال</th>
                    <th>النوع</th>
                    <th>المادة</th>
                    <th>الاختبار</th>
                    <th>الدرجة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questions as $index => $question): ?>
                <tr>
                    <td><?php echo $index + 1; ?></td>
                    <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?php 
                        if (!empty($question['question_image'])) {
                            echo '🖼️ ';
                        }
                        echo htmlspecialchars(mb_substr($question['question_text'] ?? '', 0, 50)); 
                        if (mb_strlen($question['question_text'] ?? '') > 50) echo '...';
                        ?>
                    </td>
                    <td>
                        <?php 
                        $type = $question['question_type'] ?? 'multiple_choice';
                        echo ($questionTypes[$type]['icon'] ?? '❓') . ' ' . ($questionTypes[$type]['label'] ?? $type);
                        ?>
                    </td>
                    <td><?php echo htmlspecialchars($question['subject_name'] ?? 'غير محدد'); ?></td>
                    <td><?php echo htmlspecialchars($question['exam_name'] ?? 'غير محدد'); ?></td>
                    <td><?php echo $question['points'] ?? 1; ?></td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick='openEditQuestionModal(<?php echo json_encode($question, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                            ✏️
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteQuestion(<?php echo $question['id']; ?>)">
                            🗑️
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

<!-- Modal إضافة سؤال -->
<div id="addQuestionModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>➕ إضافة سؤال جديد</h3>
            <button class="modal-close" onclick="closeModal('addQuestionModal')">×</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="action" value="add_question">
                <input type="hidden" name="question_type" id="selected_question_type" value="multiple_choice">
                
                <!-- اختيار الاختبار -->
                <div class="form-group">
                    <label>الاختبار *</label>
                    <select name="exam_id" class="form-control" required>
                        <option value="">-- اختر الاختبار --</option>
                        <?php foreach ($exams as $exam): ?>
                        <option value="<?php echo $exam['id']; ?>">
                            <?php echo htmlspecialchars($exam['name'] . ' - ' . ($exam['subject_name'] ?? '')); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- نوع السؤال -->
                <div class="form-group">
                    <label>نوع السؤال</label>
                    <div class="question-types">
                        <button type="button" class="question-type-btn active" onclick="selectQuestionType('multiple_choice', this)">
                            <span class="icon">🔘</span>
                            <span class="label">اختيار من متعدد</span>
                        </button>
                        <button type="button" class="question-type-btn" onclick="selectQuestionType('true_false', this)">
                            <span class="icon">✓✗</span>
                            <span class="label">صح وخطأ</span>
                        </button>
                        <button type="button" class="question-type-btn" onclick="selectQuestionType('fill_blank', this)">
                            <span class="icon">📝</span>
                            <span class="label">أكمل الفراغ</span>
                        </button>
                        <button type="button" class="question-type-btn" onclick="selectQuestionType('matching', this)">
                            <span class="icon">🔗</span>
                            <span class="label">توصيل</span>
                        </button>
                        <button type="button" class="question-type-btn" onclick="selectQuestionType('short_answer', this)">
                            <span class="icon">✍️</span>
                            <span class="label">إجابة قصيرة</span>
                        </button>
                        <button type="button" class="question-type-btn" onclick="selectQuestionType('essay', this)">
                            <span class="icon">📄</span>
                            <span class="label">مقالي</span>
                        </button>
                        <button type="button" class="question-type-btn" onclick="selectQuestionType('file_upload', this)">
                            <span class="icon">📎</span>
                            <span class="label">رفع ملف</span>
                        </button>
                    </div>
                </div>
                
                <!-- صورة السؤال -->
                <div class="form-group">
                    <label>صورة السؤال (اختياري)</label>
                    <div class="file-upload-area" onclick="document.getElementById('question_image').click()">
                        <div class="icon">🖼️</div>
                        <p>اضغط لرفع صورة السؤال</p>
                        <small>PNG, JPG, GIF - حد أقصى 5MB</small>
                    </div>
                    <input type="file" name="question_image" id="question_image" accept="image/*" style="display: none;" onchange="previewImage(this, 'image_preview')">
                    <div id="image_preview" style="margin-top: 10px;"></div>
                </div>
                
                <!-- نص السؤال -->
                <div class="form-group">
                    <label>نص السؤال</label>
                    <textarea name="question_text" class="form-control" rows="3" placeholder="اكتب نص السؤال هنا..."></textarea>
                </div>
                
                <!-- درجة السؤال -->
                <div class="form-group">
                    <label>درجة السؤال</label>
                    <input type="number" name="points" class="form-control" value="1" min="0.5" step="0.5" style="width: 150px;">
                </div>
                
                <!-- خيارات الاختيار من متعدد -->
                <div id="multipleChoiceOptions" class="options-container">
                    <h4 style="margin-bottom: 15px;">📋 الخيارات</h4>
                    
                    <div class="form-group">
                        <label>عدد الخيارات</label>
                        <select name="num_options" class="form-control" style="width: 150px;" onchange="updateOptionsCount(this.value)">
                            <option value="2">2 خيارات</option>
                            <option value="3">3 خيارات</option>
                            <option value="4" selected>4 خيارات</option>
                            <option value="5">5 خيارات</option>
                            <option value="6">6 خيارات</option>
                        </select>
                    </div>
                    
                    <div id="optionsContainer">
                        <div class="option-row" data-option="A">
                            <span class="option-label">أ</span>
                            <input type="text" name="option_a" class="form-control" placeholder="الخيار الأول">
                            <label><input type="radio" name="correct_answer" value="A"> صحيح</label>
                        </div>
                        <div class="option-row" data-option="B">
                            <span class="option-label">ب</span>
                            <input type="text" name="option_b" class="form-control" placeholder="الخيار الثاني">
                            <label><input type="radio" name="correct_answer" value="B"> صحيح</label>
                        </div>
                        <div class="option-row" data-option="C">
                            <span class="option-label">ج</span>
                            <input type="text" name="option_c" class="form-control" placeholder="الخيار الثالث">
                            <label><input type="radio" name="correct_answer" value="C"> صحيح</label>
                        </div>
                        <div class="option-row" data-option="D">
                            <span class="option-label">د</span>
                            <input type="text" name="option_d" class="form-control" placeholder="الخيار الرابع">
                            <label><input type="radio" name="correct_answer" value="D"> صحيح</label>
                        </div>
                        <div class="option-row" data-option="E" style="display: none;">
                            <span class="option-label">هـ</span>
                            <input type="text" name="option_e" class="form-control" placeholder="الخيار الخامس">
                            <label><input type="radio" name="correct_answer" value="E"> صحيح</label>
                        </div>
                        <div class="option-row" data-option="F" style="display: none;">
                            <span class="option-label">و</span>
                            <input type="text" name="option_f" class="form-control" placeholder="الخيار السادس">
                            <label><input type="radio" name="correct_answer" value="F"> صحيح</label>
                        </div>
                    </div>
                </div>
                
                <!-- خيارات صح وخطأ -->
                <div id="trueFalseOptions" class="options-container" style="display: none;">
                    <h4 style="margin-bottom: 15px;">✓✗ الإجابة الصحيحة</h4>
                    <div class="radio-group">
                        <label class="radio-item">
                            <input type="radio" name="correct_answer_tf" value="true">
                            <span>✓ صح</span>
                        </label>
                        <label class="radio-item">
                            <input type="radio" name="correct_answer_tf" value="false">
                            <span>✗ خطأ</span>
                        </label>
                    </div>
                </div>
                
                <!-- خيارات أكمل الفراغ -->
                <div id="fillBlankOptions" class="options-container" style="display: none;">
                    <h4 style="margin-bottom: 15px;">📝 أكمل الفراغ (سحب وإفلات)</h4>
                    <div class="alert alert-info">
                        <strong>💡 تعليمات:</strong>
                        <ul style="margin: 10px 0 0 20px;">
                            <li>أدخل الكلمات المتاحة مفصولة بفاصلة</li>
                            <li>أضف الفقرات مع استخدام _____ (5 شرطات) لتحديد مكان الفراغ</li>
                            <li>حدد الإجابة الصحيحة لكل فراغ</li>
                        </ul>
                    </div>
                    
                    <div class="form-group">
                        <label>الكلمات المتاحة (مفصولة بفاصلة)</label>
                        <input type="text" name="fill_words" class="form-control" placeholder="مثال: القاهرة، مكة، الرياض، دمشق">
                    </div>
                    
                    <div id="fillParagraphs">
                        <div class="fill-blank-section">
                            <div class="form-group">
                                <label>الفقرة 1</label>
                                <input type="text" name="fill_paragraph_1" class="form-control" placeholder="مثال: عاصمة مصر هي _____">
                            </div>
                            <div class="form-group">
                                <label>الإجابة الصحيحة</label>
                                <input type="text" name="fill_answer_1" class="form-control" placeholder="مثال: القاهرة">
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-sm btn-primary" onclick="addFillParagraph()">
                        ➕ إضافة فقرة أخرى
                    </button>
                </div>
                
                <!-- خيارات التوصيل -->
                <div id="matchingOptions" class="options-container" style="display: none;">
                    <h4 style="margin-bottom: 15px;">🔗 التوصيل بين العمودين</h4>
                    <div class="alert alert-info">
                        <strong>💡 تعليمات:</strong> أدخل العناصر ومقابلاتها الصحيحة. سيتم خلط العمود الثاني عشوائياً عند عرض السؤال للطالب.
                    </div>
                    
                    <div class="matching-pairs" id="matchingPairs">
                        <div class="matching-pair">
                            <input type="text" name="match_left_1" class="form-control" placeholder="العنصر 1">
                            <span class="arrow">↔</span>
                            <input type="text" name="match_right_1" class="form-control" placeholder="المقابل 1">
                        </div>
                        <div class="matching-pair">
                            <input type="text" name="match_left_2" class="form-control" placeholder="العنصر 2">
                            <span class="arrow">↔</span>
                            <input type="text" name="match_right_2" class="form-control" placeholder="المقابل 2">
                        </div>
                        <div class="matching-pair">
                            <input type="text" name="match_left_3" class="form-control" placeholder="العنصر 3">
                            <span class="arrow">↔</span>
                            <input type="text" name="match_right_3" class="form-control" placeholder="المقابل 3">
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-sm btn-primary" onclick="addMatchingPair()" style="margin-top: 15px;">
                        ➕ إضافة زوج آخر
                    </button>
                </div>
                
                <!-- خيارات الإجابة القصيرة والمقالية -->
                <div id="textAnswerOptions" class="options-container" style="display: none;">
                    <h4 style="margin-bottom: 15px;">✍️ الإجابة النموذجية (للتصحيح اليدوي)</h4>
                    <div class="alert alert-warning">
                        <strong>⚠️ ملاحظة:</strong> هذا النوع من الأسئلة يحتاج تصحيحاً يدوياً من المعلم.
                    </div>
                    <div class="form-group">
                        <label>الإجابة النموذجية (مرجع للمعلم)</label>
                        <textarea name="model_answer" class="form-control" rows="4" placeholder="اكتب الإجابة النموذجية هنا..."></textarea>
                    </div>
                </div>
                
                <!-- خيارات رفع الملف -->
                <div id="fileUploadOptions" class="options-container" style="display: none;">
                    <h4 style="margin-bottom: 15px;">📎 إعدادات رفع الملف</h4>
                    <div class="alert alert-info">
                        <strong>💡 تعليمات:</strong> حدد أنواع الملفات المسموحة والحد الأقصى للحجم وعدد الملفات.
                    </div>
                    
                    <div class="form-group">
                        <label>تعليمات للطالب</label>
                        <textarea name="file_instructions" class="form-control" rows="3" placeholder="مثال: قم بحل المسألة على ورقة ثم ارفع صورة واضحة للحل"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>أنواع الملفات المسموحة</label>
                            <select name="allowed_file_types" class="form-control">
                                <option value="images">صور فقط (JPG, PNG, GIF)</option>
                                <option value="images_pdf">صور + PDF</option>
                                <option value="images_pdf_doc">صور + PDF + Word</option>
                                <option value="all">جميع الأنواع</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>الحد الأقصى لحجم الملف</label>
                            <select name="max_file_size" class="form-control">
                                <option value="2">2 ميجابايت</option>
                                <option value="5" selected>5 ميجابايت</option>
                                <option value="10">10 ميجابايت</option>
                                <option value="20">20 ميجابايت</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>عدد الملفات المسموح</label>
                            <select name="max_files" class="form-control">
                                <option value="1">ملف واحد</option>
                                <option value="2">2 ملفات</option>
                                <option value="3" selected>3 ملفات</option>
                                <option value="5">5 ملفات</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- شرح الإجابة -->
                <div class="form-group">
                    <label>شرح الإجابة (اختياري)</label>
                    <textarea name="explanation" class="form-control" rows="2" placeholder="شرح يظهر للطالب بعد الإجابة (اختياري)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('addQuestionModal')">إلغاء</button>
                <button type="submit" class="btn btn-primary">💾 حفظ السؤال</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal تعديل سؤال -->
<div id="editQuestionModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ تعديل السؤال</h3>
            <button class="modal-close" onclick="closeModal('editQuestionModal')">×</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit_question">
                <input type="hidden" name="question_id" id="edit_question_id">
                <input type="hidden" name="question_type" id="edit_question_type">
                
                <div class="form-group">
                    <label>الاختبار *</label>
                    <select name="exam_id" id="edit_question_exam" class="form-control" required>
                        <option value="">-- اختر الاختبار --</option>
                        <?php foreach ($exams as $exam): ?>
                        <option value="<?php echo $exam['id']; ?>">
                            <?php echo htmlspecialchars($exam['name'] . ' - ' . ($exam['subject_name'] ?? '')); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>نص السؤال</label>
                    <textarea name="question_text" id="edit_question_text" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label>درجة السؤال</label>
                    <input type="number" name="points" id="edit_question_points" class="form-control" min="0.5" step="0.5" style="width: 150px;">
                </div>
                
                <!-- خيارات التعديل -->
                <div id="edit_options_container">
                    <!-- سيتم ملؤها بـ JavaScript -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('editQuestionModal')">إلغاء</button>
                <button type="submit" class="btn btn-primary">💾 حفظ التعديلات</button>
            </div>
        </form>
    </div>
</div>
