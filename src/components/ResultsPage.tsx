import { useState } from 'react';
import {
  BarChart3,
  TrendingUp,
  Users,
  Award,
  Search,
  Filter,
  Download,
  ChevronDown,
} from 'lucide-react';
import { Subject, Class, Session, Answer } from '@/types';
import { cn } from '@/utils/cn';

interface ResultsPageProps {
  subjects: Subject[];
  classes: Class[];
  sessions: Session[];
  answers: Answer[];
}

export function ResultsPage({
  subjects,
  classes,
  sessions,
}: ResultsPageProps) {
  const [searchTerm, setSearchTerm] = useState('');
  const [filterSubject, setFilterSubject] = useState<number>(0);
  const [filterClass, setFilterClass] = useState<number>(0);

  const getSubjectName = (id: number) => subjects.find(s => s.id === id)?.name || 'غير معروف';
  const getClassName = (id: number) => classes.find(c => c.id === id)?.name || 'غير معروف';

  // Filter sessions
  const filteredSessions = sessions.filter(session => {
    const matchesSearch = session.studentName.toLowerCase().includes(searchTerm.toLowerCase());
    const matchesSubject = filterSubject === 0 || session.subjectId === filterSubject;
    const matchesClass = filterClass === 0 || session.classId === filterClass;
    return matchesSearch && matchesSubject && matchesClass;
  });

  // Calculate statistics
  const totalSessions = sessions.length;
  const completedSessions = sessions.filter(s => s.isCompleted).length;
  const averageScore = sessions.length > 0 
    ? Math.round(sessions.reduce((sum, s) => sum + s.percentage, 0) / sessions.length) 
    : 0;
  const highestScore = sessions.length > 0 
    ? Math.max(...sessions.map(s => s.percentage)) 
    : 0;
  const lowestScore = sessions.length > 0 
    ? Math.min(...sessions.map(s => s.percentage)) 
    : 0;
  const passRate = completedSessions > 0 
    ? Math.round((sessions.filter(s => s.percentage >= 60).length / completedSessions) * 100) 
    : 0;

  // Subject performance
  const subjectStats = subjects.map(subject => {
    const subjectSessions = sessions.filter(s => s.subjectId === subject.id);
    const avg = subjectSessions.length > 0
      ? Math.round(subjectSessions.reduce((sum, s) => sum + s.percentage, 0) / subjectSessions.length)
      : 0;
    return { subject, count: subjectSessions.length, average: avg };
  }).sort((a, b) => b.count - a.count);

  const getGrade = (percentage: number): { grade: string; color: string } => {
    if (percentage >= 90) return { grade: 'A+', color: 'bg-green-500' };
    if (percentage >= 80) return { grade: 'A', color: 'bg-green-400' };
    if (percentage >= 70) return { grade: 'B', color: 'bg-blue-500' };
    if (percentage >= 60) return { grade: 'C', color: 'bg-yellow-500' };
    return { grade: 'F', color: 'bg-red-500' };
  };

  const exportToCSV = () => {
    const headers = ['اسم الطالب', 'المادة', 'الفصل', 'الدرجة', 'النسبة', 'التاريخ'];
    const rows = filteredSessions.map(s => [
      s.studentName,
      getSubjectName(s.subjectId),
      getClassName(s.classId),
      `${s.totalScore}/${s.maxScore}`,
      `${s.percentage}%`,
      new Date(s.startTime).toLocaleDateString('ar-SA'),
    ]);
    
    const csv = [headers, ...rows].map(row => row.join(',')).join('\n');
    const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'results.csv';
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <div className="min-h-[calc(100vh-80px)] bg-gray-50">
      <div className="container mx-auto px-4 py-8">
        {/* Header */}
        <div className="mb-8">
          <h1 className="text-3xl font-bold text-gray-800 mb-2">النتائج والتقارير</h1>
          <p className="text-gray-600">عرض وتحليل نتائج الاختبارات</p>
        </div>

        {/* Statistics Cards */}
        <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
          <div className="bg-white rounded-2xl shadow-lg p-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-gray-500 text-sm mb-1">إجمالي الجلسات</p>
                <p className="text-3xl font-bold text-gray-800">{totalSessions}</p>
              </div>
              <div className="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                <Users className="w-6 h-6 text-purple-600" />
              </div>
            </div>
          </div>

          <div className="bg-white rounded-2xl shadow-lg p-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-gray-500 text-sm mb-1">متوسط الدرجات</p>
                <p className="text-3xl font-bold text-purple-600">{averageScore}%</p>
              </div>
              <div className="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                <BarChart3 className="w-6 h-6 text-blue-600" />
              </div>
            </div>
          </div>

          <div className="bg-white rounded-2xl shadow-lg p-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-gray-500 text-sm mb-1">نسبة النجاح</p>
                <p className="text-3xl font-bold text-green-600">{passRate}%</p>
              </div>
              <div className="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                <TrendingUp className="w-6 h-6 text-green-600" />
              </div>
            </div>
          </div>

          <div className="bg-white rounded-2xl shadow-lg p-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-gray-500 text-sm mb-1">أعلى درجة</p>
                <p className="text-3xl font-bold text-amber-600">{highestScore}%</p>
              </div>
              <div className="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                <Award className="w-6 h-6 text-amber-600" />
              </div>
            </div>
          </div>
        </div>

        <div className="grid lg:grid-cols-3 gap-6 mb-8">
          {/* Subject Performance */}
          <div className="lg:col-span-2 bg-white rounded-2xl shadow-lg p-6">
            <h3 className="text-lg font-bold text-gray-800 mb-4">أداء المواد</h3>
            <div className="space-y-4">
              {subjectStats.map(({ subject, count, average }) => (
                <div key={subject.id} className="flex items-center gap-4">
                  <div className="w-24 font-medium text-gray-700 truncate">{subject.name}</div>
                  <div className="flex-1">
                    <div className="h-6 bg-gray-100 rounded-full overflow-hidden">
                      <div
                        className="h-full bg-gradient-to-l from-purple-500 to-indigo-500 rounded-full transition-all duration-500"
                        style={{ width: `${average}%` }}
                      />
                    </div>
                  </div>
                  <div className="w-16 text-left">
                    <span className="font-bold text-gray-800">{average}%</span>
                  </div>
                  <div className="w-16 text-left text-gray-500 text-sm">
                    ({count} جلسة)
                  </div>
                </div>
              ))}
              {subjectStats.length === 0 && (
                <p className="text-center text-gray-500 py-8">لا توجد بيانات</p>
              )}
            </div>
          </div>

          {/* Score Distribution */}
          <div className="bg-white rounded-2xl shadow-lg p-6">
            <h3 className="text-lg font-bold text-gray-800 mb-4">توزيع الدرجات</h3>
            <div className="space-y-3">
              {[
                { range: '90% - 100%', color: 'bg-green-500', grade: 'A+' },
                { range: '80% - 89%', color: 'bg-green-400', grade: 'A' },
                { range: '70% - 79%', color: 'bg-blue-500', grade: 'B' },
                { range: '60% - 69%', color: 'bg-yellow-500', grade: 'C' },
                { range: '0% - 59%', color: 'bg-red-500', grade: 'F' },
              ].map(item => {
                const count = sessions.filter(s => {
                  if (item.grade === 'A+') return s.percentage >= 90;
                  if (item.grade === 'A') return s.percentage >= 80 && s.percentage < 90;
                  if (item.grade === 'B') return s.percentage >= 70 && s.percentage < 80;
                  if (item.grade === 'C') return s.percentage >= 60 && s.percentage < 70;
                  return s.percentage < 60;
                }).length;
                const percentage = totalSessions > 0 ? Math.round((count / totalSessions) * 100) : 0;

                return (
                  <div key={item.grade} className="flex items-center gap-3">
                    <div className={cn('w-10 h-10 rounded-lg flex items-center justify-center text-white font-bold text-sm', item.color)}>
                      {item.grade}
                    </div>
                    <div className="flex-1">
                      <div className="flex items-center justify-between text-sm mb-1">
                        <span className="text-gray-600">{item.range}</span>
                        <span className="font-medium text-gray-800">{count}</span>
                      </div>
                      <div className="h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div
                          className={cn('h-full rounded-full', item.color)}
                          style={{ width: `${percentage}%` }}
                        />
                      </div>
                    </div>
                  </div>
                );
              })}
            </div>

            {/* Quick Stats */}
            <div className="mt-6 pt-6 border-t border-gray-100">
              <div className="grid grid-cols-2 gap-4 text-center">
                <div>
                  <p className="text-gray-500 text-sm">أقل درجة</p>
                  <p className="text-xl font-bold text-red-500">{lowestScore}%</p>
                </div>
                <div>
                  <p className="text-gray-500 text-sm">أعلى درجة</p>
                  <p className="text-xl font-bold text-green-500">{highestScore}%</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Sessions Table */}
        <div className="bg-white rounded-2xl shadow-lg overflow-hidden">
          {/* Filters */}
          <div className="p-6 border-b border-gray-100">
            <div className="flex flex-wrap items-center gap-4">
              <div className="flex-1 min-w-[200px] relative">
                <Search className="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" />
                <input
                  type="text"
                  value={searchTerm}
                  onChange={(e) => setSearchTerm(e.target.value)}
                  placeholder="البحث باسم الطالب..."
                  className="w-full pr-10 pl-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none"
                />
              </div>

              <div className="relative">
                <Filter className="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" />
                <select
                  value={filterSubject}
                  onChange={(e) => setFilterSubject(Number(e.target.value))}
                  className="pr-10 pl-8 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none appearance-none bg-white min-w-[150px]"
                >
                  <option value={0}>جميع المواد</option>
                  {subjects.map(s => (
                    <option key={s.id} value={s.id}>{s.name}</option>
                  ))}
                </select>
                <ChevronDown className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none" />
              </div>

              <div className="relative">
                <select
                  value={filterClass}
                  onChange={(e) => setFilterClass(Number(e.target.value))}
                  className="px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:outline-none appearance-none bg-white min-w-[150px]"
                >
                  <option value={0}>جميع الفصول</option>
                  {classes.map(c => (
                    <option key={c.id} value={c.id}>{c.name}</option>
                  ))}
                </select>
                <ChevronDown className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none" />
              </div>

              <button
                onClick={exportToCSV}
                className="flex items-center gap-2 bg-purple-600 text-white px-4 py-3 rounded-xl font-medium hover:bg-purple-700 transition-colors"
              >
                <Download className="w-5 h-5" />
                تصدير CSV
              </button>
            </div>
          </div>

          {/* Table */}
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead className="bg-gray-50 border-b">
                <tr>
                  <th className="text-right px-6 py-4 font-medium text-gray-600">#</th>
                  <th className="text-right px-6 py-4 font-medium text-gray-600">اسم الطالب</th>
                  <th className="text-right px-6 py-4 font-medium text-gray-600">المادة</th>
                  <th className="text-right px-6 py-4 font-medium text-gray-600">الفصل</th>
                  <th className="text-right px-6 py-4 font-medium text-gray-600">الدرجة</th>
                  <th className="text-right px-6 py-4 font-medium text-gray-600">النسبة</th>
                  <th className="text-right px-6 py-4 font-medium text-gray-600">التقدير</th>
                  <th className="text-right px-6 py-4 font-medium text-gray-600">التاريخ</th>
                </tr>
              </thead>
              <tbody className="divide-y">
                {filteredSessions.map((session, index) => {
                  const { grade, color } = getGrade(session.percentage);
                  return (
                    <tr key={session.id} className="hover:bg-gray-50">
                      <td className="px-6 py-4 text-gray-500">{index + 1}</td>
                      <td className="px-6 py-4 font-medium text-gray-800">{session.studentName}</td>
                      <td className="px-6 py-4">
                        <span className="bg-purple-100 text-purple-700 px-3 py-1 rounded-full text-sm">
                          {getSubjectName(session.subjectId)}
                        </span>
                      </td>
                      <td className="px-6 py-4 text-gray-600">{getClassName(session.classId)}</td>
                      <td className="px-6 py-4 text-gray-600">
                        {session.totalScore}/{session.maxScore}
                      </td>
                      <td className="px-6 py-4">
                        <span className={cn(
                          'font-bold',
                          session.percentage >= 60 ? 'text-green-600' : 'text-red-600'
                        )}>
                          {session.percentage}%
                        </span>
                      </td>
                      <td className="px-6 py-4">
                        <span className={cn('px-3 py-1 rounded-full text-white text-sm font-bold', color)}>
                          {grade}
                        </span>
                      </td>
                      <td className="px-6 py-4 text-gray-500 text-sm">
                        {new Date(session.startTime).toLocaleDateString('ar-SA', {
                          year: 'numeric',
                          month: 'short',
                          day: 'numeric',
                          hour: '2-digit',
                          minute: '2-digit',
                        })}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>

          {filteredSessions.length === 0 && (
            <div className="text-center py-12 text-gray-500">
              <BarChart3 className="w-12 h-12 mx-auto mb-4 text-gray-300" />
              <p className="text-lg font-medium">لا توجد نتائج</p>
              <p className="text-sm">ابدأ اختباراً لعرض النتائج هنا</p>
            </div>
          )}

          {/* Pagination Info */}
          {filteredSessions.length > 0 && (
            <div className="p-6 border-t border-gray-100 text-center text-gray-500">
              عرض {filteredSessions.length} من {sessions.length} نتيجة
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
