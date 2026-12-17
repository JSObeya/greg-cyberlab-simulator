import React, { useEffect, useState } from 'react';
import { Sun, Moon } from 'lucide-react';

export type ThemeMode = 'dark' | 'light';

export function getStoredTheme(): ThemeMode {
    if (typeof window === 'undefined') return 'dark';
    try {
        return localStorage.getItem('theme') === 'light' ? 'light' : 'dark';
    } catch {
        return 'dark';
    }
}

export function applyTheme(mode: ThemeMode): void {
    if (typeof document === 'undefined') return;
    if (mode === 'light') {
        document.documentElement.classList.remove('dark');
        document.documentElement.setAttribute('data-theme', 'light');
    } else {
        document.documentElement.classList.add('dark');
        document.documentElement.setAttribute('data-theme', 'dark');
    }
    try {
        localStorage.setItem('theme', mode);
    } catch {}
    window.dispatchEvent(new CustomEvent('greg-theme-change', { detail: mode }));
}

export default function ThemeToggleButton({ compact = false }: { compact?: boolean }) {
    const [theme, setTheme] = useState<ThemeMode>(() => getStoredTheme());

    useEffect(() => {
        const sync = () => setTheme(getStoredTheme());
        window.addEventListener('greg-theme-change', sync);
        window.addEventListener('storage', sync);
        return () => {
            window.removeEventListener('greg-theme-change', sync);
            window.removeEventListener('storage', sync);
        };
    }, []);

    const toggle = () => {
        const next: ThemeMode = theme === 'dark' ? 'light' : 'dark';
        applyTheme(next);
        setTheme(next);
    };

    return (
        <button
            type="button"
            onClick={toggle}
            className="inline-flex items-center gap-1.5 px-2.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-200 hover:text-white text-xs font-bold transition shrink-0"
            title={theme === 'dark' ? 'Switch to Light Theme' : 'Switch to Dark Theme'}
            aria-label={theme === 'dark' ? 'Switch to Light Theme' : 'Switch to Dark Theme'}
        >
            {theme === 'dark' ? (
                <>
                    <Sun className="w-4 h-4 text-amber-400" />
                    {!compact && <span className="hidden sm:inline">Light</span>}
                </>
            ) : (
                <>
                    <Moon className="w-4 h-4 text-indigo-600" />
                    {!compact && <span className="hidden sm:inline">Dark</span>}
                </>
            )}
        </button>
    );
}
