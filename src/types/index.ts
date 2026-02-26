// أنواع البيانات الأساسية

export interface Subject {
  id: number;
  name: string;
  description?: string;
  code?: string;
}

export interface Class {
  id: number;
  name: string;
  gradeLevel?: number;
}

export interface Question {
  id: number;
  subjectId: number;
  questionText: string;
  questionType: 'multiple_choice' | 'true_false' | 'short_answer';
  optionA: string;
  optionB: string;
  optionC: string;
  optionD: string;
  correctAnswer: 'A' | 'B' | 'C' | 'D';
  difficulty: 'easy' | 'medium' | 'hard';
  points: number;
}

export interface Session {
  id: number;
  sessionId: string;
  studentName: string;
  subjectId: number;
  classId: number;
  numQuestions: number;
  startTime: Date;
  endTime?: Date;
  totalScore: number;
  maxScore: number;
  percentage: number;
  isCompleted: boolean;
}

export interface Answer {
  id: number;
  sessionId: number;
  questionId: number;
  studentAnswer: string;
  correctAnswer: string;
  isCorrect: boolean;
  score: number;
}

export interface ExamSettings {
  id: number;
  subjectId: number;
  numQuestions: number;
  timeLimit?: number;
  passPercentage: number;
  shuffleQuestions: boolean;
  shuffleOptions: boolean;
  showResultsImmediately: boolean;
}

export type Page = 'home' | 'quiz' | 'results' | 'admin';
export type AdminTab = 'questions' | 'subjects' | 'classes' | 'settings' | 'qrcodes' | 'reports';
