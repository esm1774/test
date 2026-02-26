import { useState } from 'react';
import { QRCodeSVG } from 'qrcode.react';
import {
  BookOpen,
  School,
  FileQuestion,
  Settings,
  QrCode,
  BarChart3,
  Plus,
  Trash2,
  Edit3,
  Save,
  X,
  Download,
  ChevronDown,
} from 'lucide-react';
import { Subject, Class, Question, Session, AdminTab } from '@/types';
import { cn } from '@/utils/cn';

interface AdminPanelProps {
  subjects: Subject[];
  classes: Class[];
  questions: Question[];
  sessions: Session[];
  onAddSubject: (subject: Omit<Subject, 'id'>) => void;
  onDeleteSubject: (id: number) => void;
  onAddClass: (cls: Omit<Class, 'id'>) => void;
  onDeleteClass: (id: number) => void;
  onAddQuestion: (question: Omit<Question, 'id'>) => void;
  onUpdateQuestion: (question: Question) => void;
  onDeleteQuestion: (id: number) => void;
}

export function AdminPanel({
  subjects,
  classes,
  questions,
  sessions,
  onAddSubject,
  onDeleteSubject,
  onAddClass,
  onDeleteClass,
  onAddQuestion,
  onUpdateQuestion,
  onDeleteQuestion,
}: AdminPanelProps) {
  const [activeTab, setActiveTab] = useState<AdminTab>('questions');
  const [showAddModal, setShowAddModal] = useState(false);
  const [editingQuestion, setEditingQuestion] = useState<Question | null>(null);
  
  // Form states
  const [newSubjectName, setNewSubjectName] = useState('');
  const [newSubjectCode, setNewSubjectCode] = useState('');
  const [newClassName, setNewClassName] = useState('');
  const [newClassLevel, setNewClassLevel] = useState(1);
  
  // Question form
  const [questionForm, setQuestionForm] = useState<Omit<Question, 'id'>>({
    subjectId: 0,
    questionText: '',
    questionType: 'multiple_choice',
    optionA: '',
    optionB: '',
    optionC: '',
    optionD: '',
    correctAnswer: 'A',
    difficulty: 'medium',
    points: 1,
  });

  // QR Code state
  const [selectedSubjectForQR, setSelectedSubjectForQR] = useState<number>(0);

  const tabs: { id: AdminTab; label: string; icon: React.ElementType }[] = [
    { id: 'questions', label: 'الأسئلة', icon: FileQuestion },
    { id: 'subjects', label: 'المواد', icon: BookOpen },
    { id: 'classes', label: 'الفصول', icon: School },
    { id: 'qrcodes', label: 'رموز QR', icon: QrCode },
    { id: 'reports', label: 'التقارير', icon: BarChart3 },
    { id: 'settings', label: 'الإعدادات', icon: Settings },
  ];

  const handleAddSubject = () => {
    if (newSubjectName.trim()) {
      onAddSubject({ name: newSubjectName.trim(), code: newSubjectCode.trim() || undefined });
      setNewSubjectName('');
      setNewSubjectCode('');
    }
  };

  const handleAddClass = () => {
    if (newClassName.trim()) {
      onAddClass({ name: newClassName.trim(), gradeLevel: newClassLevel });
      setNewClassName('');
      setNewClassLevel(1);
    }
  };

  const handleAddQuestion = () => {
    if (questionForm.subjectId && questionForm.questionText.trim()) {
      onAddQuestion(questionForm);
      setQuestionForm({
        subjectId: 0,
        questionText: '',
        questionType: 'multiple_choice',
        optionA: '',
        optionB: '',
        optionC: '',
        optionD: '',
        correctAnswer: 'A',
        difficulty: 'medium',
        points: 1,
      });
      setShowAddModal(false);
    }
  };

  const handleUpdateQuestion = () => {
    if (editingQuestion) {
      onUpdateQuestion(editingQuestion);
      setEditingQuestion(null);
    }
  };

  const downloadQRCode = () => {
    const canvas = document.querySelector('#qr-code-svg') as HTMLElement;
    if (canvas) {
      const svg = canvas.outerHTML;
      const blob = new Blob([svg], { type: 'image/svg+xml' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `qr-code-${selectedSubjectForQR}.svg`;
      a.click();
      URL.revokeObjectURL(url);
    }
  };

  const getSubjectName = (id: number) => subjects.find(s => s.id === id)?.name || 'غير معروف';
  const getClassName = (id: number) => classes.find(c => c.id === id)?.name || 'غير معروف';

  return (
    <div className="min-h-[calc(100vh-80px)] bg-gray-50">
      <div className="container mx-auto px-4 py-6">
        <div className="flex flex-col lg:flex-row gap-6">
          {/* Sidebar */}
          <aside className="lg:w-64 shrink-0">
            <div className="bg-white rounded-2xl shadow-lg p-4 sticky top-6">
              <h2 className="text-lg font-bold text-gray-800 mb-4 px-2">لوحة التحكم</h2>
              <nav className="space-y-1">
                {tabs.map(tab => (
                  <button
                    key={tab.id}
                    onClick={() => setActiveTab(tab.id)}
                    className={cn(
                      'w-full flex items-center gap-3 px-4 py-3 rounded-xl text-right transition-all duration-200',
                      activeTab === tab.id
                        ? 'bg-purple-100 text-purple-700 font-medium'
                        : 'text-gray-600 hover:bg-gray-100'
                    )}
                  >
                    <tab.icon className="w-5 h-5" />
                    {tab.label}
                  </button>
                ))}
              </nav>
            </div>
          </aside>

          {/* Main Content */}
          <main className="flex-1">
            {/* Questions Tab */}
            {activeTab === 'questions' && (
              <div className="space-y-6">
                <div className="flex items-center justify-between">
                  <h2 className="text-2xl font-bold text-gray-800">إدارة الأسئلة</h2>
                  <button
                    onClick={() => setShowAddModal(true)}
                    className="flex items-center gap-2 bg-purple-600 text-white px-4 py-2 rounded-xl font-medium hover:bg-purple-700 transition-colors"
                  >
                    <Plus className="w-5 h-5" />
                    إضافة سؤال
                  </button>
                </div>

                {/* Questions List */}
                <div className="bg-white rounded-2xl shadow-lg overflow-hidden">
                  <div className="overflow-x-auto">
                    <table className="w-full">
                      <thead className="bg-gray-50 border-b">
                        <tr>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">#</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">السؤال</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">المادة</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">الصعوبة</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">النقاط</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">الإجراءات</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y">
                        {questions.map((question, index) => (
                          <tr key={question.id} className="hover:bg-gray-50">
                            <td className="px-6 py-4 text-gray-500">{index + 1}</td>
                            <td className="px-6 py-4">
                              <p className="text-gray-800 line-clamp-2 max-w-xs">
                                {question.questionText}
                              </p>
                            </td>
                            <td className="px-6 py-4">
                              <span className="bg-purple-100 text-purple-700 px-3 py-1 rounded-full text-sm">
                                {getSubjectName(question.subjectId)}
                              </span>
                            </td>
                            <td className="px-6 py-4">
                              <span className={cn(
                                'px-3 py-1 rounded-full text-sm',
                                question.difficulty === 'easy' && 'bg-green-100 text-green-700',
                                question.difficulty === 'medium' && 'bg-yellow-100 text-yellow-700',
                                question.difficulty === 'hard' && 'bg-red-100 text-red-700'
                              )}>
                                {question.difficulty === 'easy' && 'سهل'}
                                {question.difficulty === 'medium' && 'متوسط'}
                                {question.difficulty === 'hard' && 'صعب'}
                              </span>
                            </td>
                            <td className="px-6 py-4 text-gray-600">{question.points}</td>
                            <td className="px-6 py-4">
                              <div className="flex items-center gap-2">
                                <button
                                  onClick={() => setEditingQuestion(question)}
                                  className="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                >
                                  <Edit3 className="w-4 h-4" />
                                </button>
                                <button
                                  onClick={() => onDeleteQuestion(question.id)}
                                  className="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                >
                                  <Trash2 className="w-4 h-4" />
                                </button>
                              </div>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                  {questions.length === 0 && (
                    <div className="text-center py-12 text-gray-500">
                      لا توجد أسئلة. أضف سؤالك الأول!
                    </div>
                  )}
                </div>

                {/* Add Question Modal */}
                {showAddModal && (
                  <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
                    <div className="bg-white rounded-2xl p-6 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                      <div className="flex items-center justify-between mb-6">
                        <h3 className="text-xl font-bold text-gray-800">إضافة سؤال جديد</h3>
                        <button
                          onClick={() => setShowAddModal(false)}
                          className="p-2 text-gray-400 hover:text-gray-600 rounded-lg"
                        >
                          <X className="w-5 h-5" />
                        </button>
                      </div>

                      <div className="space-y-4">
                        <div className="grid grid-cols-2 gap-4">
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">المادة</label>
                            <div className="relative">
                              <select
                                value={questionForm.subjectId}
                                onChange={(e) => setQuestionForm({ ...questionForm, subjectId: Number(e.target.value) })}
                                className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none appearance-none bg-white"
                              >
                                <option value={0}>اختر المادة</option>
                                {subjects.map(s => (
                                  <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                              </select>
                              <ChevronDown className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none" />
                            </div>
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الصعوبة</label>
                            <div className="relative">
                              <select
                                value={questionForm.difficulty}
                                onChange={(e) => setQuestionForm({ ...questionForm, difficulty: e.target.value as 'easy' | 'medium' | 'hard' })}
                                className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none appearance-none bg-white"
                              >
                                <option value="easy">سهل</option>
                                <option value="medium">متوسط</option>
                                <option value="hard">صعب</option>
                              </select>
                              <ChevronDown className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none" />
                            </div>
                          </div>
                        </div>

                        <div>
                          <label className="block text-gray-700 font-medium mb-2">نص السؤال</label>
                          <textarea
                            value={questionForm.questionText}
                            onChange={(e) => setQuestionForm({ ...questionForm, questionText: e.target.value })}
                            rows={3}
                            className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none resize-none"
                            placeholder="اكتب نص السؤال هنا..."
                          />
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الخيار أ</label>
                            <input
                              type="text"
                              value={questionForm.optionA}
                              onChange={(e) => setQuestionForm({ ...questionForm, optionA: e.target.value })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الخيار ب</label>
                            <input
                              type="text"
                              value={questionForm.optionB}
                              onChange={(e) => setQuestionForm({ ...questionForm, optionB: e.target.value })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الخيار ج</label>
                            <input
                              type="text"
                              value={questionForm.optionC}
                              onChange={(e) => setQuestionForm({ ...questionForm, optionC: e.target.value })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الخيار د</label>
                            <input
                              type="text"
                              value={questionForm.optionD}
                              onChange={(e) => setQuestionForm({ ...questionForm, optionD: e.target.value })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الإجابة الصحيحة</label>
                            <div className="relative">
                              <select
                                value={questionForm.correctAnswer}
                                onChange={(e) => setQuestionForm({ ...questionForm, correctAnswer: e.target.value as 'A' | 'B' | 'C' | 'D' })}
                                className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none appearance-none bg-white"
                              >
                                <option value="A">أ</option>
                                <option value="B">ب</option>
                                <option value="C">ج</option>
                                <option value="D">د</option>
                              </select>
                              <ChevronDown className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none" />
                            </div>
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">النقاط</label>
                            <input
                              type="number"
                              min={1}
                              max={10}
                              value={questionForm.points}
                              onChange={(e) => setQuestionForm({ ...questionForm, points: Number(e.target.value) })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                        </div>

                        <div className="flex gap-3 pt-4">
                          <button
                            onClick={handleAddQuestion}
                            className="flex-1 flex items-center justify-center gap-2 bg-purple-600 text-white py-3 rounded-xl font-medium hover:bg-purple-700 transition-colors"
                          >
                            <Save className="w-5 h-5" />
                            حفظ السؤال
                          </button>
                          <button
                            onClick={() => setShowAddModal(false)}
                            className="px-6 py-3 bg-gray-200 text-gray-700 rounded-xl font-medium hover:bg-gray-300 transition-colors"
                          >
                            إلغاء
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                )}

                {/* Edit Question Modal */}
                {editingQuestion && (
                  <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
                    <div className="bg-white rounded-2xl p-6 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                      <div className="flex items-center justify-between mb-6">
                        <h3 className="text-xl font-bold text-gray-800">تعديل السؤال</h3>
                        <button
                          onClick={() => setEditingQuestion(null)}
                          className="p-2 text-gray-400 hover:text-gray-600 rounded-lg"
                        >
                          <X className="w-5 h-5" />
                        </button>
                      </div>

                      <div className="space-y-4">
                        <div className="grid grid-cols-2 gap-4">
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">المادة</label>
                            <div className="relative">
                              <select
                                value={editingQuestion.subjectId}
                                onChange={(e) => setEditingQuestion({ ...editingQuestion, subjectId: Number(e.target.value) })}
                                className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none appearance-none bg-white"
                              >
                                {subjects.map(s => (
                                  <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                              </select>
                              <ChevronDown className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none" />
                            </div>
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الصعوبة</label>
                            <div className="relative">
                              <select
                                value={editingQuestion.difficulty}
                                onChange={(e) => setEditingQuestion({ ...editingQuestion, difficulty: e.target.value as 'easy' | 'medium' | 'hard' })}
                                className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none appearance-none bg-white"
                              >
                                <option value="easy">سهل</option>
                                <option value="medium">متوسط</option>
                                <option value="hard">صعب</option>
                              </select>
                              <ChevronDown className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none" />
                            </div>
                          </div>
                        </div>

                        <div>
                          <label className="block text-gray-700 font-medium mb-2">نص السؤال</label>
                          <textarea
                            value={editingQuestion.questionText}
                            onChange={(e) => setEditingQuestion({ ...editingQuestion, questionText: e.target.value })}
                            rows={3}
                            className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none resize-none"
                          />
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الخيار أ</label>
                            <input
                              type="text"
                              value={editingQuestion.optionA}
                              onChange={(e) => setEditingQuestion({ ...editingQuestion, optionA: e.target.value })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الخيار ب</label>
                            <input
                              type="text"
                              value={editingQuestion.optionB}
                              onChange={(e) => setEditingQuestion({ ...editingQuestion, optionB: e.target.value })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الخيار ج</label>
                            <input
                              type="text"
                              value={editingQuestion.optionC}
                              onChange={(e) => setEditingQuestion({ ...editingQuestion, optionC: e.target.value })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الخيار د</label>
                            <input
                              type="text"
                              value={editingQuestion.optionD}
                              onChange={(e) => setEditingQuestion({ ...editingQuestion, optionD: e.target.value })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">الإجابة الصحيحة</label>
                            <div className="relative">
                              <select
                                value={editingQuestion.correctAnswer}
                                onChange={(e) => setEditingQuestion({ ...editingQuestion, correctAnswer: e.target.value as 'A' | 'B' | 'C' | 'D' })}
                                className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none appearance-none bg-white"
                              >
                                <option value="A">أ</option>
                                <option value="B">ب</option>
                                <option value="C">ج</option>
                                <option value="D">د</option>
                              </select>
                              <ChevronDown className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none" />
                            </div>
                          </div>
                          <div>
                            <label className="block text-gray-700 font-medium mb-2">النقاط</label>
                            <input
                              type="number"
                              min={1}
                              max={10}
                              value={editingQuestion.points}
                              onChange={(e) => setEditingQuestion({ ...editingQuestion, points: Number(e.target.value) })}
                              className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                            />
                          </div>
                        </div>

                        <div className="flex gap-3 pt-4">
                          <button
                            onClick={handleUpdateQuestion}
                            className="flex-1 flex items-center justify-center gap-2 bg-purple-600 text-white py-3 rounded-xl font-medium hover:bg-purple-700 transition-colors"
                          >
                            <Save className="w-5 h-5" />
                            حفظ التعديلات
                          </button>
                          <button
                            onClick={() => setEditingQuestion(null)}
                            className="px-6 py-3 bg-gray-200 text-gray-700 rounded-xl font-medium hover:bg-gray-300 transition-colors"
                          >
                            إلغاء
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                )}
              </div>
            )}

            {/* Subjects Tab */}
            {activeTab === 'subjects' && (
              <div className="space-y-6">
                <h2 className="text-2xl font-bold text-gray-800">إدارة المواد</h2>

                {/* Add Subject Form */}
                <div className="bg-white rounded-2xl shadow-lg p-6">
                  <h3 className="text-lg font-medium text-gray-800 mb-4">إضافة مادة جديدة</h3>
                  <div className="flex flex-wrap gap-4">
                    <input
                      type="text"
                      value={newSubjectName}
                      onChange={(e) => setNewSubjectName(e.target.value)}
                      placeholder="اسم المادة"
                      className="flex-1 min-w-[200px] px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                    />
                    <input
                      type="text"
                      value={newSubjectCode}
                      onChange={(e) => setNewSubjectCode(e.target.value)}
                      placeholder="الكود (اختياري)"
                      className="w-32 px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                    />
                    <button
                      onClick={handleAddSubject}
                      className="flex items-center gap-2 bg-purple-600 text-white px-6 py-3 rounded-xl font-medium hover:bg-purple-700 transition-colors"
                    >
                      <Plus className="w-5 h-5" />
                      إضافة
                    </button>
                  </div>
                </div>

                {/* Subjects List */}
                <div className="bg-white rounded-2xl shadow-lg overflow-hidden">
                  <table className="w-full">
                    <thead className="bg-gray-50 border-b">
                      <tr>
                        <th className="text-right px-6 py-4 font-medium text-gray-600">#</th>
                        <th className="text-right px-6 py-4 font-medium text-gray-600">اسم المادة</th>
                        <th className="text-right px-6 py-4 font-medium text-gray-600">الكود</th>
                        <th className="text-right px-6 py-4 font-medium text-gray-600">عدد الأسئلة</th>
                        <th className="text-right px-6 py-4 font-medium text-gray-600">الإجراءات</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y">
                      {subjects.map((subject, index) => (
                        <tr key={subject.id} className="hover:bg-gray-50">
                          <td className="px-6 py-4 text-gray-500">{index + 1}</td>
                          <td className="px-6 py-4 font-medium text-gray-800">{subject.name}</td>
                          <td className="px-6 py-4 text-gray-600">{subject.code || '-'}</td>
                          <td className="px-6 py-4 text-gray-600">
                            {questions.filter(q => q.subjectId === subject.id).length}
                          </td>
                          <td className="px-6 py-4">
                            <button
                              onClick={() => onDeleteSubject(subject.id)}
                              className="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            )}

            {/* Classes Tab */}
            {activeTab === 'classes' && (
              <div className="space-y-6">
                <h2 className="text-2xl font-bold text-gray-800">إدارة الفصول</h2>

                {/* Add Class Form */}
                <div className="bg-white rounded-2xl shadow-lg p-6">
                  <h3 className="text-lg font-medium text-gray-800 mb-4">إضافة فصل جديد</h3>
                  <div className="flex flex-wrap gap-4">
                    <input
                      type="text"
                      value={newClassName}
                      onChange={(e) => setNewClassName(e.target.value)}
                      placeholder="اسم الفصل"
                      className="flex-1 min-w-[200px] px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                    />
                    <input
                      type="number"
                      value={newClassLevel}
                      onChange={(e) => setNewClassLevel(Number(e.target.value))}
                      min={1}
                      max={12}
                      placeholder="المستوى"
                      className="w-32 px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                    />
                    <button
                      onClick={handleAddClass}
                      className="flex items-center gap-2 bg-purple-600 text-white px-6 py-3 rounded-xl font-medium hover:bg-purple-700 transition-colors"
                    >
                      <Plus className="w-5 h-5" />
                      إضافة
                    </button>
                  </div>
                </div>

                {/* Classes List */}
                <div className="bg-white rounded-2xl shadow-lg overflow-hidden">
                  <table className="w-full">
                    <thead className="bg-gray-50 border-b">
                      <tr>
                        <th className="text-right px-6 py-4 font-medium text-gray-600">#</th>
                        <th className="text-right px-6 py-4 font-medium text-gray-600">اسم الفصل</th>
                        <th className="text-right px-6 py-4 font-medium text-gray-600">المستوى</th>
                        <th className="text-right px-6 py-4 font-medium text-gray-600">الإجراءات</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y">
                      {classes.map((cls, index) => (
                        <tr key={cls.id} className="hover:bg-gray-50">
                          <td className="px-6 py-4 text-gray-500">{index + 1}</td>
                          <td className="px-6 py-4 font-medium text-gray-800">{cls.name}</td>
                          <td className="px-6 py-4 text-gray-600">{cls.gradeLevel || '-'}</td>
                          <td className="px-6 py-4">
                            <button
                              onClick={() => onDeleteClass(cls.id)}
                              className="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            )}

            {/* QR Codes Tab */}
            {activeTab === 'qrcodes' && (
              <div className="space-y-6">
                <h2 className="text-2xl font-bold text-gray-800">توليد رموز QR</h2>

                <div className="grid md:grid-cols-2 gap-6">
                  {/* QR Generator */}
                  <div className="bg-white rounded-2xl shadow-lg p-6">
                    <h3 className="text-lg font-medium text-gray-800 mb-4">إنشاء رمز QR</h3>
                    
                    <div className="mb-4">
                      <label className="block text-gray-700 font-medium mb-2">اختر المادة</label>
                      <div className="relative">
                        <select
                          value={selectedSubjectForQR}
                          onChange={(e) => setSelectedSubjectForQR(Number(e.target.value))}
                          className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none appearance-none bg-white"
                        >
                          <option value={0}>جميع المواد</option>
                          {subjects.map(s => (
                            <option key={s.id} value={s.id}>{s.name}</option>
                          ))}
                        </select>
                        <ChevronDown className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none" />
                      </div>
                    </div>

                    <div className="flex justify-center p-8 bg-gray-50 rounded-xl mb-4">
                      <QRCodeSVG
                        id="qr-code-svg"
                        value={`${window.location.origin}?subject=${selectedSubjectForQR}`}
                        size={200}
                        level="H"
                        includeMargin
                      />
                    </div>

                    <button
                      onClick={downloadQRCode}
                      className="w-full flex items-center justify-center gap-2 bg-purple-600 text-white py-3 rounded-xl font-medium hover:bg-purple-700 transition-colors"
                    >
                      <Download className="w-5 h-5" />
                      تحميل رمز QR
                    </button>
                  </div>

                  {/* QR Codes List */}
                  <div className="bg-white rounded-2xl shadow-lg p-6">
                    <h3 className="text-lg font-medium text-gray-800 mb-4">رموز QR للمواد</h3>
                    
                    <div className="grid grid-cols-2 gap-4">
                      {subjects.map(subject => (
                        <div key={subject.id} className="border rounded-xl p-4 text-center">
                          <QRCodeSVG
                            value={`${window.location.origin}?subject=${subject.id}`}
                            size={100}
                            level="H"
                            includeMargin
                          />
                          <p className="mt-2 font-medium text-gray-700">{subject.name}</p>
                        </div>
                      ))}
                    </div>
                  </div>
                </div>
              </div>
            )}

            {/* Reports Tab */}
            {activeTab === 'reports' && (
              <div className="space-y-6">
                <h2 className="text-2xl font-bold text-gray-800">التقارير والإحصائيات</h2>

                {/* Stats Cards */}
                <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                  <div className="bg-white rounded-2xl shadow-lg p-6">
                    <p className="text-gray-500 text-sm mb-1">إجمالي الجلسات</p>
                    <p className="text-3xl font-bold text-gray-800">{sessions.length}</p>
                  </div>
                  <div className="bg-white rounded-2xl shadow-lg p-6">
                    <p className="text-gray-500 text-sm mb-1">متوسط الدرجات</p>
                    <p className="text-3xl font-bold text-purple-600">
                      {sessions.length > 0 
                        ? Math.round(sessions.reduce((sum, s) => sum + s.percentage, 0) / sessions.length)
                        : 0}%
                    </p>
                  </div>
                  <div className="bg-white rounded-2xl shadow-lg p-6">
                    <p className="text-gray-500 text-sm mb-1">أعلى درجة</p>
                    <p className="text-3xl font-bold text-green-600">
                      {sessions.length > 0 
                        ? Math.max(...sessions.map(s => s.percentage))
                        : 0}%
                    </p>
                  </div>
                  <div className="bg-white rounded-2xl shadow-lg p-6">
                    <p className="text-gray-500 text-sm mb-1">عدد الأسئلة</p>
                    <p className="text-3xl font-bold text-blue-600">{questions.length}</p>
                  </div>
                </div>

                {/* Sessions Table */}
                <div className="bg-white rounded-2xl shadow-lg overflow-hidden">
                  <div className="p-6 border-b">
                    <h3 className="text-lg font-medium text-gray-800">سجل الجلسات</h3>
                  </div>
                  <div className="overflow-x-auto">
                    <table className="w-full">
                      <thead className="bg-gray-50 border-b">
                        <tr>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">الطالب</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">المادة</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">الفصل</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">الدرجة</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">النسبة</th>
                          <th className="text-right px-6 py-4 font-medium text-gray-600">التاريخ</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y">
                        {sessions.map(session => (
                          <tr key={session.id} className="hover:bg-gray-50">
                            <td className="px-6 py-4 font-medium text-gray-800">{session.studentName}</td>
                            <td className="px-6 py-4">
                              <span className="bg-purple-100 text-purple-700 px-3 py-1 rounded-full text-sm">
                                {getSubjectName(session.subjectId)}
                              </span>
                            </td>
                            <td className="px-6 py-4 text-gray-600">{getClassName(session.classId)}</td>
                            <td className="px-6 py-4 text-gray-600">{session.totalScore}/{session.maxScore}</td>
                            <td className="px-6 py-4">
                              <span className={cn(
                                'font-medium',
                                session.percentage >= 60 ? 'text-green-600' : 'text-red-600'
                              )}>
                                {session.percentage}%
                              </span>
                            </td>
                            <td className="px-6 py-4 text-gray-500 text-sm">
                              {new Date(session.startTime).toLocaleDateString('ar-SA')}
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                  {sessions.length === 0 && (
                    <div className="text-center py-12 text-gray-500">
                      لا توجد جلسات مسجلة بعد.
                    </div>
                  )}
                </div>
              </div>
            )}

            {/* Settings Tab */}
            {activeTab === 'settings' && (
              <div className="space-y-6">
                <h2 className="text-2xl font-bold text-gray-800">الإعدادات</h2>

                <div className="bg-white rounded-2xl shadow-lg p-6">
                  <h3 className="text-lg font-medium text-gray-800 mb-6">إعدادات الاختبار</h3>

                  <div className="space-y-6">
                    <div className="grid sm:grid-cols-2 gap-6">
                      <div>
                        <label className="block text-gray-700 font-medium mb-2">عدد الأسئلة الافتراضي</label>
                        <input
                          type="number"
                          defaultValue={5}
                          min={1}
                          max={50}
                          className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-gray-700 font-medium mb-2">الحد الزمني (بالدقائق)</label>
                        <input
                          type="number"
                          defaultValue={15}
                          min={5}
                          max={120}
                          className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-gray-700 font-medium mb-2">الحد الأدنى للنجاح (%)</label>
                        <input
                          type="number"
                          defaultValue={60}
                          min={0}
                          max={100}
                          className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                        />
                      </div>
                    </div>

                    <div className="space-y-3">
                      <label className="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" defaultChecked className="w-5 h-5 text-purple-600 rounded" />
                        <span className="text-gray-700">خلط ترتيب الأسئلة</span>
                      </label>
                      <label className="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" defaultChecked className="w-5 h-5 text-purple-600 rounded" />
                        <span className="text-gray-700">خلط ترتيب الخيارات</span>
                      </label>
                      <label className="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" defaultChecked className="w-5 h-5 text-purple-600 rounded" />
                        <span className="text-gray-700">عرض النتائج فوراً</span>
                      </label>
                    </div>

                    <button className="bg-purple-600 text-white px-6 py-3 rounded-xl font-medium hover:bg-purple-700 transition-colors">
                      حفظ الإعدادات
                    </button>
                  </div>
                </div>
              </div>
            )}
          </main>
        </div>
      </div>
    </div>
  );
}
