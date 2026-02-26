import { BookOpen, LayoutDashboard, Home, BarChart3 } from 'lucide-react';
import { Page } from '@/types';
import { cn } from '@/utils/cn';

interface HeaderProps {
  currentPage: Page;
  onNavigate: (page: Page) => void;
}

export function Header({ currentPage, onNavigate }: HeaderProps) {
  const navItems = [
    { page: 'home' as Page, label: 'الرئيسية', icon: Home },
    { page: 'admin' as Page, label: 'لوحة التحكم', icon: LayoutDashboard },
    { page: 'results' as Page, label: 'النتائج', icon: BarChart3 },
  ];

  return (
    <header className="bg-gradient-to-l from-indigo-600 via-purple-600 to-pink-500 text-white shadow-lg">
      <div className="container mx-auto px-4">
        <div className="flex items-center justify-between py-4">
          {/* Logo */}
          <div 
            className="flex items-center gap-3 cursor-pointer" 
            onClick={() => onNavigate('home')}
          >
            <div className="bg-white/20 p-2 rounded-xl backdrop-blur">
              <BookOpen className="w-8 h-8" />
            </div>
            <div>
              <h1 className="text-xl font-bold">نظام الاختبارات الذكي</h1>
              <p className="text-xs text-white/80">Smart Quiz System</p>
            </div>
          </div>

          {/* Navigation */}
          <nav className="flex items-center gap-2">
            {navItems.map(({ page, label, icon: Icon }) => (
              <button
                key={page}
                onClick={() => onNavigate(page)}
                className={cn(
                  'flex items-center gap-2 px-4 py-2 rounded-lg transition-all duration-200',
                  currentPage === page
                    ? 'bg-white text-purple-600 shadow-lg'
                    : 'bg-white/10 hover:bg-white/20 text-white'
                )}
              >
                <Icon className="w-5 h-5" />
                <span className="font-medium hidden sm:inline">{label}</span>
              </button>
            ))}
          </nav>
        </div>
      </div>
    </header>
  );
}
