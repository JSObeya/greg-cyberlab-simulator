import React, { PropsWithChildren, ReactNode, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard,
    Cpu,
    ClipboardCheck,
    BarChart3,
    Users,
    BookOpen,
    Settings,
    LogOut,
    User as UserIcon,
    Menu,
    X,
    CheckCircle2,
    AlertTriangle,
    Shield,
} from 'lucide-react';
import { PageProps } from '@/types';

export default function AuthenticatedLayout({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const { auth, flash } = usePage<PageProps>().props;
    const user = auth.user!;
    const [mobileOpen, setMobileOpen] = useState(false);

    const isAdmin = user.role === 'super_admin' || user.role === 'training_admin';
    const isInstructor = user.role === 'instructor';

    const navItems = [
        { label: 'Dashboard', href: route('dashboard'), active: route().current('dashboard'), icon: LayoutDashboard, show: true },
        { label: 'Laboratories', href: route('labs.index'), active: route().current('labs.*') || route().current('simulator.*'), icon: Cpu, show: true },
        { label: 'Assessments', href: route('instructor.assessments'), active: route().current('instructor.*'), icon: ClipboardCheck, show: isAdmin || isInstructor },
        { label: 'Reports', href: route('reports.index'), active: route().current('reports.*'), icon: BarChart3, show: isAdmin || isInstructor },
        { label: 'Users', href: route('admin.users.index'), active: route().current('admin.users.*'), icon: Users, show: isAdmin },
        { label: 'Curriculum', href: route('admin.curriculum.index'), active: route().current('admin.curriculum.*'), icon: BookOpen, show: isAdmin },
        { label: 'Settings', href: route('admin.settings.index'), active: route().current('admin.settings.*'), icon: Settings, show: isAdmin },
    ].filter((i) => i.show);

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col">
            <nav className="sticky top-0 z-40 border-b border-slate-800/90 bg-slate-950/95 backdrop-blur-md">
                <div className="max-w-[1600px] mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                    <div className="flex items-center gap-6">
                        <Link href={route('dashboard')} className="flex items-center gap-2.5 shrink-0">
                            <img src="/images/logo.png" alt="Greg & Co. ICT Hub" className="h-9 w-auto rounded-lg bg-white p-0.5 shadow" />
                            <div className="leading-tight">
                                <div className="text-xs sm:text-sm font-black tracking-tight text-white">
                                    GREG &amp; CO. <span className="text-cyan-400">CYBERLAB</span>
                                </div>
                                <div className="text-[10px] text-slate-400 font-medium hidden sm:block">
                                    Practical Training Simulator • Greg &amp; Co. ICT Hub
                                </div>
                            </div>
                        </Link>

                        <div className="hidden lg:flex items-center gap-1">
                            {navItems.map((item) => {
                                const Icon = item.icon;
                                return (
                                    <Link
                                        key={item.label}
                                        href={item.href}
                                        className={`px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition ${
                                            item.active
                                                ? 'bg-cyan-600/20 text-cyan-300 border border-cyan-500/40'
                                                : 'text-slate-300 hover:text-white hover:bg-slate-800/80'
                                        }`}
                                    >
                                        <Icon className="w-3.5 h-3.5" />
                                        <span>{item.label}</span>
                                    </Link>
                                );
                            })}
                        </div>
                    </div>

                    <div className="flex items-center gap-3">
                        <div className="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800">
                            <Shield className="w-3.5 h-3.5 text-emerald-400" />
                            <div className="text-right leading-tight">
                                <div className="text-xs font-bold text-white">{user.name}</div>
                                <div className="text-[10px] text-cyan-400 font-semibold">{user.role_label}</div>
                            </div>
                        </div>

                        <Link
                            href={route('profile.edit')}
                            className="p-2 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-white transition"
                            title="Profile"
                        >
                            <UserIcon className="w-4 h-4" />
                        </Link>

                        <Link
                            href={route('logout')}
                            method="post"
                            as="button"
                            className="px-3 py-2 rounded-lg bg-slate-900 hover:bg-red-950/80 border border-slate-800 hover:border-red-800 text-slate-300 hover:text-red-300 text-xs font-semibold flex items-center gap-1.5 transition"
                        >
                            <LogOut className="w-3.5 h-3.5" />
                            <span className="hidden sm:inline">Sign Out</span>
                        </Link>

                        <button
                            type="button"
                            onClick={() => setMobileOpen(!mobileOpen)}
                            className="lg:hidden p-2 rounded-lg bg-slate-900 border border-slate-800 text-slate-300"
                        >
                            {mobileOpen ? <X className="w-4 h-4" /> : <Menu className="w-4 h-4" />}
                        </button>
                    </div>
                </div>

                {mobileOpen && (
                    <div className="lg:hidden border-t border-slate-800 bg-slate-900/95 px-4 py-3 space-y-1">
                        {navItems.map((item) => {
                            const Icon = item.icon;
                            return (
                                <Link
                                    key={item.label}
                                    href={item.href}
                                    onClick={() => setMobileOpen(false)}
                                    className={`block px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 ${
                                        item.active ? 'bg-cyan-600/20 text-cyan-300' : 'text-slate-300 hover:bg-slate-800'
                                    }`}
                                >
                                    <Icon className="w-4 h-4" />
                                    {item.label}
                                </Link>
                            );
                        })}
                    </div>
                )}
            </nav>

            {header && (
                <header className="border-b border-slate-800/80 bg-slate-900/40">
                    <div className="max-w-[1600px] mx-auto px-4 sm:px-6 py-4">{header}</div>
                </header>
            )}

            {(flash?.success || flash?.error) && (
                <div className="max-w-[1600px] w-full mx-auto px-4 sm:px-6 pt-4">
                    {flash.success && (
                        <div className="p-3 rounded-xl bg-emerald-950/70 border border-emerald-600/40 text-emerald-200 text-xs flex items-center gap-2">
                            <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" />
                            <span>{flash.success}</span>
                        </div>
                    )}
                    {flash.error && (
                        <div className="p-3 rounded-xl bg-red-950/70 border border-red-600/40 text-red-200 text-xs flex items-center gap-2">
                            <AlertTriangle className="w-4 h-4 text-red-400 shrink-0" />
                            <span>{flash.error}</span>
                        </div>
                    )}
                </div>
            )}

            <main className="flex-1 max-w-[1600px] w-full mx-auto px-4 sm:px-6 py-6">{children}</main>
        </div>
    );
}
