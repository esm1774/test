import { useState } from 'react';
import { QRCodeSVG } from 'qrcode.react';
import { 
  QrCode, 
  User, 
  BookOpen, 
  School, 
  Play, 
  Sparkles,
  CheckCircle2,
  ArrowLeft
} from 'lucide-react';
import { Subject, Class, Question, Session, Answer } from '@/types';
import { cn } from '@/utils/cn';

interface StudentPortalProps {
  subjects: Subject[];
  classes: Class[];
  questions: Question[];
  onStartQuiz: (session: Session, selectedQuestions: Question[]) => void;
  onSubmitQuiz: (session: Session, answers: Answer[]) => void;
  currentSession: Session | null;
  currentQuestions: Question[];
}

type Step = 'welcome' | 'form' | 'quiz' | 'result';

export function StudentPortal({
  subjects,
  classes,
  questions,
  onStartQuiz,
  onSubmitQuiz,
  currentSession,
  currentQuestions,
}: StudentPortalProps) {
  const [step, setStep] = useState<Step>('welcome');
  const [studentName, setStudentName] = useState('');
  const [selectedSubject, setSelectedSubject] = useState<number>(0);
  const [selectedClass, setSelectedClass] = useState<number>(0);
  const [currentQuestionIndex, setCurrentQuestionIndex] = useState(0);
  const [answers, setAnswers] = useState<Record<number, string>>({});
  const [selectedAnswer, setSelectedAnswer] = useState<string>('');
  const [showQR, setShowQR] = useState(false);
  const [quizResult, setQuizResult] = useState<{
    totalScore: number;
    maxScore: number;
    percentage: number;
    answers: Answer[];
  } | null>(null);

  const generateSessionId = () => {
    return 'sess_' + Math.random().toString(36).substring(2, 15);
  };

  const shuffleArray = <T,>(array: T[]): T[] => {
    const shuffled = [...array];
    for (let i = shuffled.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
    }
    return shuffled;
  };

  const handleStartQuiz = () => {
    if (!studentName.trim() || !selectedSubject || !selectedClass) {
      return;
    }

    // فلترة الأسئلة حسب المادة واختيار 5 أسئلة عشوائية
    const subjectQuestions = questions.filter(q => q.subjectId === selectedSubject);
    const randomQuestions = shuffleArray(subjectQuestions).slice(0, 5);
    
    const maxScore = randomQuestions.reduce((sum, q) => sum + q.points, 0);

    const session: Session = {
      id: Date.now(),
      sessionId: generateSessionId(),
      studentName: studentName.trim(),
      subjectId: selectedSubject,
      classId: selectedClass,
      numQuestions: randomQuestions.length,
      startTime: new Date(),
      totalScore: 0,
      maxScore,
      percentage: 0,
      isCompleted: false,
    };

    onStartQuiz(session, randomQuestions);
    setStep('quiz');
    setCurrentQuestionIndex(0);
    setAnswers({});
    setSelectedAnswer('');
  };

  const handleSelectAnswer = (answer: string) => {
    setSelectedAnswer(answer);
  };

  const handleNextQuestion = () => {
    if (!selectedAnswer || !currentSession) return;

    const newAnswers = { ...answers, [currentQuestions[currentQuestionIndex].id]: selectedAnswer };
    setAnswers(newAnswers);

    if (currentQuestionIndex < currentQuestions.length - 1) {
      setCurrentQuestionIndex(currentQuestionIndex + 1);
      setSelectedAnswer(newAnswers[currentQuestions[currentQuestionIndex + 1]?.id] || '');
    } else {
      // انتهاء الاختبار
      finishQuiz(newAnswers);
    }
  };

  const handlePreviousQuestion = () => {
    if (currentQuestionIndex > 0) {
      const prevIndex = currentQuestionIndex - 1;
      setCurrentQuestionIndex(prevIndex);
      setSelectedAnswer(answers[currentQuestions[prevIndex].id] || '');
    }
  };

  const finishQuiz = (finalAnswers: Record<number, string>) => {
    if (!currentSession) return;

    let totalScore = 0;
    const answersList: Answer[] = currentQuestions.map((q, index) => {
      const studentAnswer = finalAnswers[q.id] || '';
      const isCorrect = studentAnswer === q.correctAnswer;
      const score = isCorrect ? q.points : 0;
      totalScore += score;

      return {
        id: index + 1,
        sessionId: currentSession.id,
        questionId: q.id,
        studentAnswer,
        correctAnswer: q.correctAnswer,
        isCorrect,
        score,
      };
    });

    const maxScore = currentQuestions.reduce((sum, q) => sum + q.points, 0);
    const percentage = Math.round((totalScore / maxScore) * 100);

    const completedSession: Session = {
      ...currentSession,
      endTime: new Date(),
      totalScore,
      maxScore,
      percentage,
      isCompleted: true,
    };

    setQuizResult({ totalScore, maxScore, percentage, answers: answersList });
    onSubmitQuiz(completedSession, answersList);
    setStep('result');
  };

  const resetQuiz = () => {
    setStep('welcome');
    setStudentName('');
    setSelectedSubject(0);
    setSelectedClass(0);
    setCurrentQuestionIndex(0);
    setAnswers({});
    setSelectedAnswer('');
    setQuizResult(null);
  };

  const getGrade = (percentage: number): { grade: string; color: string; message: string } => {
    if (percentage >= 90) return { grade: 'A+', color: 'text-green-600', message: 'ممتاز! أداء رائع 🎉' };
    if (percentage >= 80) return { grade: 'A', color: 'text-green-500', message: 'جيد جداً! استمر 👏' };
    if (percentage >= 70) return { grade: 'B', color: 'text-blue-500', message: 'جيد! يمكنك التحسن 💪' };
    if (percentage >= 60) return { grade: 'C', color: 'text-yellow-500', message: 'مقبول! حاول أكثر 📚' };
    return { grade: 'F', color: 'text-red-500', message: 'تحتاج للمراجعة! لا تستسلم 🔄' };
  };

  const currentQuestion = currentQuestions[currentQuestionIndex];

  return (
    <div className="min-h-[calc(100vh-80px)] bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50">
      {/* Welcome Step */}
      {step === 'welcome' && (
        <div className="container mx-auto px-4 py-12">
          <div className="max-w-2xl mx-auto text-center">
            <div className="bg-white rounded-3xl shadow-2xl p-8 md:p-12">
              <div className="w-24 h-24 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                <Sparkles className="w-12 h-12 text-white" />
              </div>
              
              <h1 className="text-3xl md:text-4xl font-bold text-gray-800 mb-4">
                مرحباً بك في نظام الاختبارات الذكي
              </h1>
              <p className="text-gray-600 mb-8 text-lg">
                استعد لخوض تجربة اختبار تفاعلية وممتعة
              </p>

              <div className="flex flex-col sm:flex-row gap-4 justify-center">
                <button
                  onClick={() => setShowQR(true)}
                  className="flex items-center justify-center gap-3 bg-gradient-to-l from-indigo-600 to-purple-600 text-white px-8 py-4 rounded-xl font-bold text-lg hover:shadow-lg transition-all duration-300 hover:scale-105"
                >
                  <QrCode className="w-6 h-6" />
                  مسح QR Code
                </button>
                <button
                  onClick={() => setStep('form')}
                  className="flex items-center justify-center gap-3 bg-gray-100 text-gray-700 px-8 py-4 rounded-xl font-bold text-lg hover:bg-gray-200 transition-all duration-300"
                >
                  <Play className="w-6 h-6" />
                  ابدأ مباشرة
                </button>
              </div>

              {/* QR Code Modal */}
              {showQR && (
                <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
                  <div className="bg-white rounded-2xl p-8 max-w-md w-full">
                    <h3 className="text-xl font-bold text-center mb-4">رمز QR للاختبار</h3>
                    <div className="flex justify-center mb-4">
                      <QRCodeSVG 
                        value={window.location.href}
                        size={200}
                        level="H"
                        includeMargin
                      />
                    </div>
                    <p className="text-gray-600 text-center text-sm mb-4">
                      امسح هذا الرمز للوصول إلى الاختبار
                    </p>
                    <div className="flex gap-3">
                      <button
                        onClick={() => setShowQR(false)}
                        className="flex-1 bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-300"
                      >
                        إغلاق
                      </button>
                      <button
                        onClick={() => { setShowQR(false); setStep('form'); }}
                        className="flex-1 bg-purple-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-purple-700"
                      >
                        متابعة
                      </button>
                    </div>
                  </div>
                </div>
              )}
            </div>
          </div>
        </div>
      )}

      {/* Form Step */}
      {step === 'form' && (
        <div className="container mx-auto px-4 py-12">
          <div className="max-w-xl mx-auto">
            <div className="bg-white rounded-3xl shadow-2xl p-8">
              <div className="text-center mb-8">
                <div className="w-16 h-16 bg-gradient-to-br from-green-500 to-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                  <User className="w-8 h-8 text-white" />
                </div>
                <h2 className="text-2xl font-bold text-gray-800">أدخل بياناتك</h2>
                <p className="text-gray-600">قم بتعبئة المعلومات التالية لبدء الاختبار</p>
              </div>

              <div className="space-y-6">
                {/* Student Name */}
                <div>
                  <label className="flex items-center gap-2 text-gray-700 font-medium mb-2">
                    <User className="w-5 h-5 text-purple-500" />
                    اسم الطالب
                  </label>
                  <input
                    type="text"
                    value={studentName}
                    onChange={(e) => setStudentName(e.target.value)}
                    placeholder="أدخل اسمك الكامل"
                    className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none transition-colors text-lg"
                  />
                </div>

                {/* Subject */}
                <div>
                  <label className="flex items-center gap-2 text-gray-700 font-medium mb-2">
                    <BookOpen className="w-5 h-5 text-purple-500" />
                    المادة
                  </label>
                  <select
                    value={selectedSubject}
                    onChange={(e) => setSelectedSubject(Number(e.target.value))}
                    className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none transition-colors text-lg bg-white"
                  >
                    <option value={0}>اختر المادة</option>
                    {subjects.map(subject => (
                      <option key={subject.id} value={subject.id}>
                        {subject.name}
                      </option>
                    ))}
                  </select>
                </div>

                {/* Class */}
                <div>
                  <label className="flex items-center gap-2 text-gray-700 font-medium mb-2">
                    <School className="w-5 h-5 text-purple-500" />
                    الفصل
                  </label>
                  <select
                    value={selectedClass}
                    onChange={(e) => setSelectedClass(Number(e.target.value))}
                    className="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none transition-colors text-lg bg-white"
                  >
                    <option value={0}>اختر الفصل</option>
                    {classes.map(cls => (
                      <option key={cls.id} value={cls.id}>
                        {cls.name}
                      </option>
                    ))}
                  </select>
                </div>

                <button
                  onClick={handleStartQuiz}
                  disabled={!studentName.trim() || !selectedSubject || !selectedClass}
                  className={cn(
                    'w-full flex items-center justify-center gap-3 py-4 rounded-xl font-bold text-lg transition-all duration-300',
                    studentName.trim() && selectedSubject && selectedClass
                      ? 'bg-gradient-to-l from-green-500 to-emerald-600 text-white hover:shadow-lg hover:scale-[1.02]'
                      : 'bg-gray-200 text-gray-400 cursor-not-allowed'
                  )}
                >
                  <Play className="w-6 h-6" />
                  ابدأ الاختبار
                </button>

                <button
                  onClick={() => setStep('welcome')}
                  className="w-full text-gray-500 hover:text-gray-700 font-medium"
                >
                  رجوع
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Quiz Step */}
      {step === 'quiz' && currentQuestion && (
        <div className="container mx-auto px-4 py-8">
          <div className="max-w-3xl mx-auto">
            {/* Progress Bar */}
            <div className="bg-white rounded-2xl shadow-lg p-4 mb-6">
              <div className="flex items-center justify-between mb-2">
                <span className="text-sm font-medium text-gray-600">
                  السؤال {currentQuestionIndex + 1} من {currentQuestions.length}
                </span>
                <span className="text-sm font-medium text-purple-600">
                  {Math.round(((currentQuestionIndex + 1) / currentQuestions.length) * 100)}%
                </span>
              </div>
              <div className="h-3 bg-gray-200 rounded-full overflow-hidden">
                <div 
                  className="h-full bg-gradient-to-l from-indigo-500 to-purple-600 transition-all duration-500 rounded-full"
                  style={{ width: `${((currentQuestionIndex + 1) / currentQuestions.length) * 100}%` }}
                />
              </div>
            </div>

            {/* Question Card */}
            <div className="bg-white rounded-3xl shadow-2xl p-8">
              {/* Difficulty Badge */}
              <div className="flex items-center justify-between mb-6">
                <span className={cn(
                  'px-3 py-1 rounded-full text-sm font-medium',
                  currentQuestion.difficulty === 'easy' && 'bg-green-100 text-green-700',
                  currentQuestion.difficulty === 'medium' && 'bg-yellow-100 text-yellow-700',
                  currentQuestion.difficulty === 'hard' && 'bg-red-100 text-red-700'
                )}>
                  {currentQuestion.difficulty === 'easy' && 'سهل'}
                  {currentQuestion.difficulty === 'medium' && 'متوسط'}
                  {currentQuestion.difficulty === 'hard' && 'صعب'}
                </span>
                <span className="text-purple-600 font-bold">
                  {currentQuestion.points} {currentQuestion.points === 1 ? 'نقطة' : 'نقاط'}
                </span>
              </div>

              {/* Question Text */}
              <h3 className="text-xl md:text-2xl font-bold text-gray-800 mb-8 leading-relaxed">
                {currentQuestion.questionText}
              </h3>

              {/* Options */}
              <div className="space-y-4">
                {[
                  { key: 'A', value: currentQuestion.optionA },
                  { key: 'B', value: currentQuestion.optionB },
                  { key: 'C', value: currentQuestion.optionC },
                  { key: 'D', value: currentQuestion.optionD },
                ].map(option => (
                  <button
                    key={option.key}
                    onClick={() => handleSelectAnswer(option.key)}
                    className={cn(
                      'w-full text-right p-4 rounded-xl border-2 transition-all duration-200 flex items-center gap-4',
                      selectedAnswer === option.key
                        ? 'border-purple-500 bg-purple-50 shadow-md'
                        : 'border-gray-200 hover:border-purple-300 hover:bg-purple-50/50'
                    )}
                  >
                    <span className={cn(
                      'w-10 h-10 rounded-full flex items-center justify-center font-bold text-lg shrink-0',
                      selectedAnswer === option.key
                        ? 'bg-purple-500 text-white'
                        : 'bg-gray-100 text-gray-600'
                    )}>
                      {option.key}
                    </span>
                    <span className="text-lg text-gray-700">{option.value}</span>
                    {selectedAnswer === option.key && (
                      <CheckCircle2 className="w-6 h-6 text-purple-500 mr-auto" />
                    )}
                  </button>
                ))}
              </div>

              {/* Navigation Buttons */}
              <div className="flex items-center justify-between mt-8 pt-6 border-t border-gray-100">
                <button
                  onClick={handlePreviousQuestion}
                  disabled={currentQuestionIndex === 0}
                  className={cn(
                    'flex items-center gap-2 px-6 py-3 rounded-xl font-medium transition-all',
                    currentQuestionIndex === 0
                      ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                      : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                  )}
                >
                  السابق
                  <ArrowLeft className="w-5 h-5 rotate-180" />
                </button>

                <button
                  onClick={handleNextQuestion}
                  disabled={!selectedAnswer}
                  className={cn(
                    'flex items-center gap-2 px-8 py-3 rounded-xl font-bold transition-all',
                    selectedAnswer
                      ? 'bg-gradient-to-l from-indigo-600 to-purple-600 text-white hover:shadow-lg'
                      : 'bg-gray-200 text-gray-400 cursor-not-allowed'
                  )}
                >
                  <ArrowLeft className="w-5 h-5" />
                  {currentQuestionIndex === currentQuestions.length - 1 ? 'إنهاء الاختبار' : 'التالي'}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Result Step */}
      {step === 'result' && quizResult && (
        <div className="container mx-auto px-4 py-12">
          <div className="max-w-2xl mx-auto">
            <div className="bg-white rounded-3xl shadow-2xl p-8 text-center">
              {/* Result Icon */}
              <div className={cn(
                'w-32 h-32 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg',
                quizResult.percentage >= 60 
                  ? 'bg-gradient-to-br from-green-400 to-emerald-500'
                  : 'bg-gradient-to-br from-red-400 to-rose-500'
              )}>
                <span className="text-5xl font-black text-white">
                  {getGrade(quizResult.percentage).grade}
                </span>
              </div>

              <h2 className="text-3xl font-bold text-gray-800 mb-2">
                تم إنهاء الاختبار!
              </h2>
              <p className={cn('text-xl font-medium mb-8', getGrade(quizResult.percentage).color)}>
                {getGrade(quizResult.percentage).message}
              </p>

              {/* Score Details */}
              <div className="bg-gray-50 rounded-2xl p-6 mb-8">
                <div className="grid grid-cols-3 gap-4">
                  <div>
                    <p className="text-gray-500 text-sm mb-1">الدرجة</p>
                    <p className="text-2xl font-bold text-gray-800">
                      {quizResult.totalScore}/{quizResult.maxScore}
                    </p>
                  </div>
                  <div>
                    <p className="text-gray-500 text-sm mb-1">النسبة المئوية</p>
                    <p className="text-2xl font-bold text-purple-600">
                      {quizResult.percentage}%
                    </p>
                  </div>
                  <div>
                    <p className="text-gray-500 text-sm mb-1">الإجابات الصحيحة</p>
                    <p className="text-2xl font-bold text-green-600">
                      {quizResult.answers.filter(a => a.isCorrect).length}/{quizResult.answers.length}
                    </p>
                  </div>
                </div>
              </div>

              {/* Answers Review */}
              <div className="text-right mb-8">
                <h3 className="text-lg font-bold text-gray-800 mb-4">مراجعة الإجابات:</h3>
                <div className="space-y-3">
                  {quizResult.answers.map((answer, index) => {
                    const question = currentQuestions.find(q => q.id === answer.questionId);
                    return (
                      <div
                        key={answer.id}
                        className={cn(
                          'p-4 rounded-xl border-2',
                          answer.isCorrect 
                            ? 'border-green-200 bg-green-50'
                            : 'border-red-200 bg-red-50'
                        )}
                      >
                        <div className="flex items-start gap-3">
                          <span className={cn(
                            'w-8 h-8 rounded-full flex items-center justify-center shrink-0',
                            answer.isCorrect ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
                          )}>
                            {index + 1}
                          </span>
                          <div className="flex-1">
                            <p className="font-medium text-gray-800 mb-1">
                              {question?.questionText}
                            </p>
                            <p className="text-sm">
                              <span className="text-gray-500">إجابتك: </span>
                              <span className={answer.isCorrect ? 'text-green-600 font-medium' : 'text-red-600 font-medium'}>
                                {answer.studentAnswer || 'لم تجب'}
                              </span>
                              {!answer.isCorrect && (
                                <>
                                  <span className="text-gray-500"> | الإجابة الصحيحة: </span>
                                  <span className="text-green-600 font-medium">{answer.correctAnswer}</span>
                                </>
                              )}
                            </p>
                          </div>
                        </div>
                      </div>
                    );
                  })}
                </div>
              </div>

              <button
                onClick={resetQuiz}
                className="w-full bg-gradient-to-l from-indigo-600 to-purple-600 text-white py-4 rounded-xl font-bold text-lg hover:shadow-lg transition-all duration-300 hover:scale-[1.02]"
              >
                بدء اختبار جديد
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
