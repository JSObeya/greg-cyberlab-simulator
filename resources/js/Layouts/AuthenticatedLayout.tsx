import React, { PropsWithChildren, ReactNode, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard,
    BarChart3,
    Settings,
    LogOut,
    User as UserIcon,
    Menu,
    X,
    CheckCircle2,
    AlertTriangle,
    Shield,
    GraduationCap,
    ChevronDown,
    Bell,
    FileCheck2,
    Radar,
    Flag,
    Briefcase,
    FlaskConical,
} from 'lucide-react';
import { PageProps } from '@/types';

type OpenMenu = null | 'lms' | 'cyberchef' | 'exam' | 'soc' | 'ctf' | 'portfolio' | 'analytics' | 'admin';

export default function AuthenticatedLayout({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const { auth, flash, lmsUnreadNotifications = 0 } = usePage<PageProps>().props;
    const user = auth.user!;
    const [mobileOpen, setMobileOpen] = useState(false);
    const [openMenu, setOpenMenu] = useState<OpenMenu>(null);

    const isAdmin = user.role === 'super_admin' || user.role === 'training_admin';
    const isInstructor = user.role === 'instructor';
    const isStaff = isAdmin || isInstructor;

    const toggleMenu = (key: OpenMenu) => setOpenMenu((cur) => (cur === key ? null : key));

    const lmsSubmenu = [
        { label: 'Learning Dashboard', href: route('lms.dashboard'), show: true },
        { label: 'Course Catalogue', href: route('lms.catalogue'), show: true },
        { label: 'My Courses', href: route('lms.my-courses'), show: true },
        { label: 'Learning Pathways', href: route('lms.pathways'), show: true },
        { label: 'Lessons', href: route('lms.lessons.index'), show: true },
        { label: 'Training Resources', href: route('lms.resources.index'), show: true },
        { label: 'Practical Laboratories', href: route('labs.index'), show: true },
        { label: 'CyberChef Exercises', href: route('cyberchef.index'), show: true },
        { label: 'Assignments', href: route('lms.assignments.index'), show: true },
        { label: 'Quizzes', href: route('lms.quizzes.index'), show: true },
        { label: 'Discussion Forum', href: route('lms.discussions.index'), show: true },
        { label: 'Attendance', href: route('lms.attendance.index'), show: true },
        { label: 'Gradebook', href: route('lms.gradebook.index'), show: true },
        { label: 'Competency Tracker', href: route('lms.competencies.index'), show: true },
        { label: 'Certificates', href: route('lms.certificates.index'), show: true },
        { label: 'Course Administration', href: route('lms.admin.courses'), show: isStaff },
    ].filter((i) => i.show);

    const cyberchefSubmenu = [
        { label: 'CyberChef Dashboard', href: route('cyberchef.dashboard'), show: true },
        { label: 'CyberChef Workspace', href: route('cyberchef.free-workspace'), show: true },
        { label: 'Guided Practical Exercises', href: route('cyberchef.index'), show: true },
        { label: 'Recipe Library', href: route('cyberchef.recipes.index'), show: true },
        { label: 'My Saved Recipes', href: route('cyberchef.saved-recipes.index'), show: true },
        { label: 'Data Encoding and Decoding', href: route('cyberchef.domain', 'encoding'), show: true },
        { label: 'Cryptography and Hashing', href: route('cyberchef.domain', 'cryptography'), show: true },
        { label: 'Digital Forensics', href: route('cyberchef.domain', 'forensics'), show: true },
        { label: 'Threat Intelligence Analysis', href: route('cyberchef.domain', 'threat-intel'), show: true },
        { label: 'CyberChef Assessments', href: route('cyberchef.assessments.index'), show: true },
        { label: 'CyberChef Worksheets', href: route('cyberchef.worksheets.index'), show: true },
        { label: 'CyberChef Results', href: route('cyberchef.results.index'), show: true },
        { label: 'Instructor Management', href: route('cyberchef.manage.index'), show: isStaff },
    ].filter((i) => i.show);

    const examSubmenu = [
        { label: 'Examination Dashboard', href: route('exams.dashboard'), show: true },
        { label: 'Question Bank', href: route('exams.questions.index'), show: isStaff },
        { label: 'Examination Builder', href: route('exams.builder'), show: isStaff },
        { label: 'Examination Categories', href: route('exams.categories.index'), show: isStaff },
        { label: 'Examination Schedules', href: route('exams.schedules'), show: true },
        { label: 'Candidate Registration', href: route('exams.registrations'), show: isStaff },
        { label: 'Examination Groups', href: route('exams.groups'), show: isStaff },
        { label: 'Practice Tests', href: route('exams.practice'), show: true },
        { label: 'Live Examination Monitor', href: route('exams.monitor'), show: isStaff },
        { label: 'Practical Examinations', href: route('exams.practical'), show: true },
        { label: 'CyberChef Examinations', href: route('exams.cyberchef'), show: true },
        { label: 'Manual Grading', href: route('exams.grading'), show: isStaff },
        { label: 'Examination Moderation', href: route('exams.moderation'), show: isStaff },
        { label: 'Results', href: route('exams.results'), show: true },
        { label: 'Examination Broadsheets', href: route('exams.broadsheets'), show: isStaff },
        { label: 'Question Analysis', href: route('exams.analysis'), show: isStaff },
        { label: 'Examination Settings', href: route('exams.settings'), show: isAdmin },
        { label: 'Audit Logs', href: route('exams.audit-logs'), show: isStaff },
    ].filter((i) => i.show);

    const socSubmenu = [
        { label: 'SOC Dashboard', href: route('soc.dashboard'), show: true },
        { label: 'Asset Inventory', href: route('soc.assets.index'), show: true },
        { label: 'Security Events', href: route('soc.events.index'), show: true },
        { label: 'Alert Queue', href: route('soc.alerts.index'), show: true },
        { label: 'Incident Tickets', href: route('soc.incidents.index'), show: true },
        { label: 'Threat Intelligence', href: route('soc.threat-intel.index'), show: true },
        { label: 'Investigation Workspace', href: route('soc.workspace'), show: true },
        { label: 'Detection Rules', href: route('soc.rules.index'), show: true },
        { label: 'Incident Response Playbooks', href: route('soc.playbooks.index'), show: true },
        { label: 'MITRE ATT&CK Mapping', href: route('soc.mitre.index'), show: true },
        { label: 'Digital Evidence', href: route('soc.evidence.index'), show: true },
        { label: 'Analyst Reports', href: route('soc.reports.index'), show: true },
        { label: 'SOC Training Scenarios', href: route('soc.scenarios.index'), show: true },
    ];

    const ctfSubmenu = [
        { label: 'Challenge Catalogue', href: route('ctf.index'), show: true },
        { label: 'Competitions & Teams', href: route('ctf.competitions.index'), show: true },
        { label: 'Cohort Leaderboards', href: route('ctf.leaderboard.index'), show: true },
        { label: 'Challenge Administration', href: route('ctf.admin.index'), show: isStaff },
    ].filter((i) => i.show);

    const portfolioSubmenu = [
        { label: 'My Evidence Portfolio', href: route('portfolio.index'), show: true },
        { label: 'Portfolio Collections', href: route('portfolio.collections.index'), show: true },
        { label: 'Competency Matrix & Export', href: route('portfolio.export.view'), show: true },
        { label: 'Instructor Review Queue', href: route('portfolio.review.index'), show: isStaff },
    ].filter((i) => i.show);

    const analyticsSubmenu = [
        { label: 'Institutional Analytics', href: route('analytics.index'), show: true },
        { label: 'Reports & Broadsheets', href: route('reports.index'), show: isStaff },
        { label: 'Lab Assessments Queue', href: route('instructor.assessments'), show: isStaff },
        { label: 'Invigilator Dashboard', href: route('dashboard.invigilator'), show: isStaff },
        { label: 'Assessor Dashboard', href: route('dashboard.assessor'), show: isStaff },
    ].filter((i) => i.show);

    const adminSubmenu = [
        { label: 'Users & Approvals', href: route('admin.users.index'), show: isAdmin },
        { label: 'Curriculum & Cohorts', href: route('admin.curriculum.index'), show: isAdmin },
        { label: 'System Settings', href: route('admin.settings.index'), show: isAdmin },
    ].filter((i) => i.show);

    const allDropdownGroups: Array<{
        key: OpenMenu;
        label: string;
        icon: any;
        active: boolean;
        accent: string;
        items: Array<{ label: string; href: string }>;
        badge?: number;
        show: boolean;
    }> = [
        {
            key: 'lms',
            label: 'Cybersecurity LMS',
            icon: GraduationCap,
            active: route().current('lms.*') || route().current('labs.*') || route().current('simulator.*'),
            accent: 'emerald',
            items: lmsSubmenu,
            badge: lmsUnreadNotifications,
            show: true,
        },
        {
            key: 'cyberchef',
            label: 'CyberChef Laboratory',
            icon: FlaskConical,
            active: route().current('cyberchef.*'),
            accent: 'teal',
            items: cyberchefSubmenu,
            show: true,
        },
        {
            key: 'exam',
            label: 'Examination Centre',
            icon: FileCheck2,
            active: route().current('exams.*'),
            accent: 'amber',
            items: examSubmenu,
            show: true,
        },
        {
            key: 'soc',
            label: 'Virtual SOC',
            icon: Radar,
            active: route().current('soc.*'),
            accent: 'cyan',
            items: socSubmenu,
            show: true,
        },
        {
            key: 'ctf',
            label: 'Cybersecurity Challenges',
            icon: Flag,
            active: route().current('ctf.*'),
            accent: 'purple',
            items: ctfSubmenu,
            show: true,
        },
        {
            key: 'portfolio',
            label: 'Digital Evidence Portfolio',
            icon: Briefcase,
            active: route().current('portfolio.*'),
            accent: 'indigo',
            items: portfolioSubmenu,
            show: true,
        },
        {
            key: 'analytics',
            label: 'Analytics & Reports',
            icon: BarChart3,
            active: route().current('analytics.*') || route().current('reports.*') || route().current('instructor.*'),
            accent: 'sky',
            items: analyticsSubmenu,
            show: true,
        },
        {
            key: 'admin',
            label: 'Administration',
            icon: Settings,
            active: route().current('admin.*'),
            accent: 'rose',
            items: adminSubmenu,
            show: isAdmin,
        },
    ];

    const dropdownGroups = allDropdownGroups.filter((g) => g.show);

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col">
            <nav className="sticky top-0 z-40 border-b border-slate-800/90 bg-slate-950/95 backdrop-blur-md">
                <div className="max-w-[1680px] mx-auto px-3 sm:px-5 h-16 flex items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <Link href={route('dashboard')} className="flex items-center gap-2 shrink-0">
                            <img src="/images/logo.png" alt="Greg & Co. ICT Hub" className="h-8 w-auto rounded-lg bg-white p-0.5 shadow" />
                            <div className="leading-tight">
                                <div className="text-xs font-black tracking-tight text-white">
                                    GREG &amp; CO. <span className="text-cyan-400">CYBERLAB</span>
                                </div>
                                <div className="text-[9px] text-slate-400 font-medium hidden xl:block">
                                    Practical Training Simulator
                                </div>
                            </div>
                        </Link>

                        <div className="hidden lg:flex items-center gap-1">
                            <Link
                                href={route('dashboard')}
                                className={`px-2.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition ${
                                    route().current('dashboard')
                                        ? 'bg-cyan-600/20 text-cyan-300 border border-cyan-500/40'
                                        : 'text-slate-300 hover:text-white hover:bg-slate-800/80'
                                }`}
                            >
                                <LayoutDashboard className="w-3.5 h-3.5" />
                                <span>Dashboard</span>
                            </Link>

                            {dropdownGroups.map((grp) => {
                                const Icon = grp.icon;
                                return (
                                    <div key={grp.key} className="relative">
                                        <button
                                            type="button"
                                            onClick={() => toggleMenu(grp.key)}
                                            className={`px-2.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1 transition whitespace-nowrap ${
                                                grp.active
                                                    ? 'bg-cyan-500/20 text-cyan-200 border border-cyan-500/40'
                                                    : 'text-slate-200 hover:text-white hover:bg-slate-800/80 border border-slate-800/80'
                                            }`}
                                        >
                                            <Icon className="w-3.5 h-3.5 shrink-0" />
                                            <span>{grp.label}</span>
                                            {grp.badge && grp.badge > 0 ? (
                                                <span className="px-1.5 py-0.2 rounded-full bg-rose-600 text-white text-[9px] font-black">{grp.badge}</span>
                                            ) : null}
                                            <ChevronDown className="w-3 h-3 opacity-70" />
                                        </button>

                                        {openMenu === grp.key && (
                                            <div
                                                onMouseLeave={() => setOpenMenu(null)}
                                                className="absolute left-0 mt-1.5 w-64 rounded-xl bg-slate-900 border border-slate-700 shadow-2xl p-1.5 grid grid-cols-1 gap-0.5 z-50 max-h-[75vh] overflow-y-auto"
                                            >
                                                {grp.items.map((sub) => (
                                                    <Link
                                                        key={sub.label}
                                                        href={sub.href}
                                                        onClick={() => setOpenMenu(null)}
                                                        className="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-200 hover:bg-cyan-600/20 hover:text-cyan-300 transition flex items-center justify-between"
                                                    >
                                                        <span>{sub.label}</span>
                                                        {sub.label === 'Learning Dashboard' && lmsUnreadNotifications > 0 && (
                                                            <span className="inline-flex items-center gap-0.5 text-[10px] text-amber-300">
                                                                <Bell className="w-3 h-3" /> {lmsUnreadNotifications}
                                                            </span>
                                                        )}
                                                    </Link>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    <div className="flex items-center gap-2 shrink-0">
                        <div className="hidden 2xl:flex items-center gap-2 px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800">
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
                            className="px-2.5 py-2 rounded-lg bg-slate-900 hover:bg-red-950/80 border border-slate-800 hover:border-red-800 text-slate-300 hover:text-red-300 text-xs font-semibold flex items-center gap-1.5 transition"
                        >
                            <LogOut className="w-3.5 h-3.5" />
                            <span className="hidden xl:inline">Sign Out</span>
                        </Link>

                        <button
                            type="button"
                            onClick={() => setMobileOpen(!mobileOpen)}
                            className="lg:hidden p-2 rounded-lg bg-slate-900 border border-slate-800 text-slate-300"
                            aria-label="Toggle Menu"
                        >
                            {mobileOpen ? <X className="w-4 h-4" /> : <Menu className="w-4 h-4" />}
                        </button>
                    </div>
                </div>

                {mobileOpen && (
                    <div className="lg:hidden border-t border-slate-800 bg-slate-900/95 px-4 py-3 space-y-2 max-h-[75vh] overflow-y-auto">
                        <Link
                            href={route('dashboard')}
                            onClick={() => setMobileOpen(false)}
                            className="block px-3 py-2 rounded-lg text-xs font-bold text-cyan-300 bg-slate-800/60"
                        >
                            Dashboard
                        </Link>
                        {dropdownGroups.map((grp) => (
                            <div key={grp.key} className="pt-2 border-t border-slate-800 space-y-0.5">
                                <div className="text-[10px] font-black uppercase tracking-wider text-cyan-400 px-3 pb-1">{grp.label}</div>
                                {grp.items.map((sub) => (
                                    <Link
                                        key={sub.label}
                                        href={sub.href}
                                        onClick={() => setMobileOpen(false)}
                                        className="block px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-300 hover:bg-slate-800"
                                    >
                                        {sub.label}
                                    </Link>
                                ))}
                            </div>
                        ))}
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
