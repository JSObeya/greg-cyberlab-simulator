import React, { PropsWithChildren, ReactNode, useEffect, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import ThemeToggleButton from '@/Components/ThemeToggleButton';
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
    ChevronRight,
    Bell,
    FileCheck2,
    Radar,
    Flag,
    Briefcase,
    FlaskConical,
    PanelLeftClose,
    PanelLeftOpen,
} from 'lucide-react';
import { PageProps } from '@/types';

type MenuKey = 'lms' | 'cyberchef' | 'exam' | 'soc' | 'ctf' | 'portfolio' | 'analytics' | 'admin';

interface SubMenuItem {
    label: string;
    href: string;
    active?: boolean;
    show: boolean;
}

interface SidebarGroup {
    key: MenuKey;
    label: string;
    icon: React.ComponentType<{ className?: string }>;
    active: boolean;
    accentClass: string;
    items: SubMenuItem[];
    badge?: number;
    show: boolean;
}

const SIDEBAR_STORAGE_KEY = 'greg_cyberlab_sidebar_collapsed';

export default function AuthenticatedLayout({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const { auth, flash, lmsUnreadNotifications = 0 } = usePage<PageProps>().props;
    const user = auth.user!;

    const [mobileOpen, setMobileOpen] = useState(false);
    const [collapsed, setCollapsed] = useState<boolean>(() => {
        try {
            return localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
        } catch {
            return false;
        }
    });

    const isAdmin = user.role === 'super_admin' || user.role === 'training_admin';
    const isInstructor = user.role === 'instructor';
    const isStaff = isAdmin || isInstructor;

    const currentUrl = typeof window !== 'undefined' ? window.location.pathname : '';

    const lmsSubmenu: SubMenuItem[] = [
        { label: 'Learning Dashboard', href: route('lms.dashboard'), active: route().current('lms.dashboard'), show: true },
        { label: 'Course Catalogue', href: route('lms.catalogue'), active: route().current('lms.catalogue'), show: true },
        { label: 'My Courses', href: route('lms.my-courses'), active: route().current('lms.my-courses'), show: true },
        { label: 'Learning Pathways', href: route('lms.pathways'), active: route().current('lms.pathways'), show: true },
        { label: 'Lessons', href: route('lms.lessons.index'), active: route().current('lms.lessons.*'), show: true },
        { label: 'Training Resources', href: route('lms.resources.index'), active: route().current('lms.resources.*'), show: true },
        { label: 'Practical Laboratories', href: route('labs.index'), active: route().current('labs.*') || route().current('simulator.*'), show: true },
        { label: 'My Sandbox Labs', href: route('sandbox.index'), active: route().current('sandbox.*'), show: true },
        { label: 'Assignments', href: route('lms.assignments.index'), active: route().current('lms.assignments.*'), show: true },
        { label: 'Quizzes', href: route('lms.quizzes.index'), active: route().current('lms.quizzes.*'), show: true },
        { label: 'Discussion Forum', href: route('lms.discussions.index'), active: route().current('lms.discussions.*'), show: true },
        { label: 'Attendance', href: route('lms.attendance.index'), active: route().current('lms.attendance.*'), show: true },
        { label: 'Gradebook', href: route('lms.gradebook.index'), active: route().current('lms.gradebook.*'), show: true },
        { label: 'Competency Tracker', href: route('lms.competencies.index'), active: route().current('lms.competencies.*'), show: true },
        { label: 'Certificates', href: route('lms.certificates.index'), active: route().current('lms.certificates.*'), show: true },
        { label: 'Course Administration', href: route('lms.admin.courses'), active: route().current('lms.admin.*'), show: isStaff },
    ].filter((i) => i.show);

    const cyberchefSubmenu: SubMenuItem[] = [
        { label: 'CyberChef Dashboard', href: route('cyberchef.dashboard'), active: route().current('cyberchef.dashboard'), show: true },
        { label: 'CyberChef Workspace', href: route('cyberchef.free-workspace'), active: route().current('cyberchef.free-workspace'), show: true },
        { label: 'Guided Practical Exercises', href: route('cyberchef.index'), active: route().current('cyberchef.index') || route().current('cyberchef.workspace'), show: true },
        { label: 'Recipe Library', href: route('cyberchef.recipes.index'), active: route().current('cyberchef.recipes.*'), show: true },
        { label: 'My Saved Recipes', href: route('cyberchef.saved-recipes.index'), active: route().current('cyberchef.saved-recipes.*'), show: true },
        { label: 'Data Encoding and Decoding', href: route('cyberchef.domain', 'encoding'), active: currentUrl.endsWith('/cyberchef/domain/encoding'), show: true },
        { label: 'Cryptography and Hashing', href: route('cyberchef.domain', 'cryptography'), active: currentUrl.endsWith('/cyberchef/domain/cryptography'), show: true },
        { label: 'Digital Forensics', href: route('cyberchef.domain', 'forensics'), active: currentUrl.endsWith('/cyberchef/domain/forensics'), show: true },
        { label: 'Threat Intelligence Analysis', href: route('cyberchef.domain', 'threat-intel'), active: currentUrl.endsWith('/cyberchef/domain/threat-intel'), show: true },
        { label: 'CyberChef Assessments', href: route('cyberchef.assessments.index'), active: route().current('cyberchef.assessments.*'), show: true },
        { label: 'CyberChef Worksheets', href: route('cyberchef.worksheets.index'), active: route().current('cyberchef.worksheets.*'), show: true },
        { label: 'CyberChef Results', href: route('cyberchef.results.index'), active: route().current('cyberchef.results.*'), show: true },
        { label: 'Instructor Management', href: route('cyberchef.manage.index'), active: route().current('cyberchef.manage.*'), show: isStaff },
    ].filter((i) => i.show);

    const examSubmenu: SubMenuItem[] = [
        { label: 'Examination Dashboard', href: route('exams.dashboard'), active: route().current('exams.dashboard'), show: true },
        { label: 'Question Bank', href: route('exams.questions.index'), active: route().current('exams.questions.*'), show: isStaff },
        { label: 'Examination Builder', href: route('exams.builder'), active: route().current('exams.builder'), show: isStaff },
        { label: 'Examination Categories', href: route('exams.categories.index'), active: route().current('exams.categories.*'), show: isStaff },
        { label: 'Examination Schedules', href: route('exams.schedules'), active: route().current('exams.schedules'), show: true },
        { label: 'Candidate Registration', href: route('exams.registrations'), active: route().current('exams.registrations'), show: isStaff },
        { label: 'Examination Groups', href: route('exams.groups'), active: route().current('exams.groups'), show: isStaff },
        { label: 'Practice Tests', href: route('exams.practice'), active: route().current('exams.practice'), show: true },
        { label: 'Live Examination Monitor', href: route('exams.monitor'), active: route().current('exams.monitor'), show: isStaff },
        { label: 'Practical Examinations', href: route('exams.practical'), active: route().current('exams.practical'), show: true },
        { label: 'CyberChef Examinations', href: route('exams.cyberchef'), active: route().current('exams.cyberchef'), show: true },
        { label: 'Manual Grading', href: route('exams.grading'), active: route().current('exams.grading'), show: isStaff },
        { label: 'Examination Moderation', href: route('exams.moderation'), active: route().current('exams.moderation'), show: isStaff },
        { label: 'Results', href: route('exams.results'), active: route().current('exams.results'), show: true },
        { label: 'Examination Broadsheets', href: route('exams.broadsheets'), active: route().current('exams.broadsheets'), show: isStaff },
        { label: 'Question Analysis', href: route('exams.analysis'), active: route().current('exams.analysis'), show: isStaff },
        { label: 'Examination Settings', href: route('exams.settings'), active: route().current('exams.settings'), show: isAdmin },
        { label: 'Audit Logs', href: route('exams.audit-logs'), active: route().current('exams.audit-logs'), show: isStaff },
    ].filter((i) => i.show);

    const socSubmenu: SubMenuItem[] = [
        { label: 'SOC Dashboard', href: route('soc.dashboard'), active: route().current('soc.dashboard'), show: true },
        { label: 'Asset Inventory', href: route('soc.assets.index'), active: route().current('soc.assets.*'), show: true },
        { label: 'Security Events', href: route('soc.events.index'), active: route().current('soc.events.*'), show: true },
        { label: 'Alert Queue', href: route('soc.alerts.index'), active: route().current('soc.alerts.*'), show: true },
        { label: 'Incident Tickets', href: route('soc.incidents.index'), active: route().current('soc.incidents.*'), show: true },
        { label: 'Threat Intelligence', href: route('soc.threat-intel.index'), active: route().current('soc.threat-intel.*'), show: true },
        { label: 'Investigation Workspace', href: route('soc.workspace'), active: route().current('soc.workspace'), show: true },
        { label: 'Detection Rules', href: route('soc.rules.index'), active: route().current('soc.rules.*'), show: true },
        { label: 'Incident Response Playbooks', href: route('soc.playbooks.index'), active: route().current('soc.playbooks.*'), show: true },
        { label: 'MITRE ATT&CK Mapping', href: route('soc.mitre.index'), active: route().current('soc.mitre.*'), show: true },
        { label: 'Digital Evidence', href: route('soc.evidence.index'), active: route().current('soc.evidence.*'), show: true },
        { label: 'Analyst Reports', href: route('soc.reports.index'), active: route().current('soc.reports.*'), show: true },
        { label: 'SOC Training Scenarios', href: route('soc.scenarios.index'), active: route().current('soc.scenarios.*'), show: true },
    ];

    const ctfSubmenu: SubMenuItem[] = [
        { label: 'Challenge Catalogue', href: route('ctf.index'), active: route().current('ctf.index'), show: true },
        { label: 'Competitions & Teams', href: route('ctf.competitions.index'), active: route().current('ctf.competitions.*'), show: true },
        { label: 'Cohort Leaderboards', href: route('ctf.leaderboard.index'), active: route().current('ctf.leaderboard.*'), show: true },
        { label: 'Challenge Administration', href: route('ctf.admin.index'), active: route().current('ctf.admin.*'), show: isStaff },
    ].filter((i) => i.show);

    const portfolioSubmenu: SubMenuItem[] = [
        { label: 'My Evidence Portfolio', href: route('portfolio.index'), active: route().current('portfolio.index'), show: true },
        { label: 'Portfolio Collections', href: route('portfolio.collections.index'), active: route().current('portfolio.collections.*'), show: true },
        { label: 'Competency Matrix & Export', href: route('portfolio.export.view'), active: route().current('portfolio.export.*'), show: true },
        { label: 'Instructor Review Queue', href: route('portfolio.review.index'), active: route().current('portfolio.review.*'), show: isStaff },
    ].filter((i) => i.show);

    const analyticsSubmenu: SubMenuItem[] = [
        { label: 'Institutional Analytics', href: route('analytics.index'), active: route().current('analytics.*'), show: true },
        { label: 'Reports & Broadsheets', href: route('reports.index'), active: route().current('reports.*'), show: isStaff },
        { label: 'Lab Assessments Queue', href: route('instructor.assessments'), active: route().current('instructor.*'), show: isStaff },
        { label: 'Invigilator Dashboard', href: route('dashboard.invigilator'), active: route().current('dashboard.invigilator'), show: isStaff },
        { label: 'Assessor Dashboard', href: route('dashboard.assessor'), active: route().current('dashboard.assessor'), show: isStaff },
    ].filter((i) => i.show);

    const adminSubmenu: SubMenuItem[] = [
        { label: 'Users & Approvals', href: route('admin.users.index'), active: route().current('admin.users.*'), show: isAdmin },
        { label: 'Curriculum & Cohorts', href: route('admin.curriculum.index'), active: route().current('admin.curriculum.*'), show: isAdmin },
        { label: 'System Settings', href: route('admin.settings.index'), active: route().current('admin.settings.*'), show: isAdmin },
    ].filter((i) => i.show);

    const sidebarGroups: SidebarGroup[] = (
        [
            {
                key: 'lms',
                label: 'Cybersecurity LMS',
                icon: GraduationCap,
                active: route().current('lms.*') || route().current('labs.*') || route().current('simulator.*') || route().current('sandbox.*'),
                accentClass: 'text-emerald-400',
                items: lmsSubmenu,
                badge: lmsUnreadNotifications,
                show: true,
            },
            {
                key: 'cyberchef',
                label: 'CyberChef Laboratory',
                icon: FlaskConical,
                active: route().current('cyberchef.*'),
                accentClass: 'text-teal-400',
                items: cyberchefSubmenu,
                show: true,
            },
            {
                key: 'exam',
                label: 'Examination Centre',
                icon: FileCheck2,
                active: route().current('exams.*'),
                accentClass: 'text-amber-400',
                items: examSubmenu,
                show: true,
            },
            {
                key: 'soc',
                label: 'Virtual SOC',
                icon: Radar,
                active: route().current('soc.*'),
                accentClass: 'text-cyan-400',
                items: socSubmenu,
                show: true,
            },
            {
                key: 'ctf',
                label: 'Cybersecurity Challenges',
                icon: Flag,
                active: route().current('ctf.*'),
                accentClass: 'text-purple-400',
                items: ctfSubmenu,
                show: true,
            },
            {
                key: 'portfolio',
                label: 'Digital Evidence Portfolio',
                icon: Briefcase,
                active: route().current('portfolio.*'),
                accentClass: 'text-indigo-400',
                items: portfolioSubmenu,
                show: true,
            },
            {
                key: 'analytics',
                label: 'Analytics & Reports',
                icon: BarChart3,
                active:
                    route().current('analytics.*') ||
                    route().current('reports.*') ||
                    route().current('instructor.*') ||
                    route().current('dashboard.invigilator') ||
                    route().current('dashboard.assessor'),
                accentClass: 'text-sky-400',
                items: analyticsSubmenu,
                show: true,
            },
            {
                key: 'admin',
                label: 'Administration',
                icon: Settings,
                active: route().current('admin.*'),
                accentClass: 'text-rose-400',
                items: adminSubmenu,
                show: isAdmin,
            },
        ] as SidebarGroup[]
    ).filter((g) => g.show);

    const activeGroup = sidebarGroups.find((g) => g.active) || null;
    const [openGroup, setOpenGroup] = useState<MenuKey | null>(activeGroup?.key ?? null);

    useEffect(() => {
        if (activeGroup?.key) {
            setOpenGroup(activeGroup.key);
        }
    }, [activeGroup?.key]);

    const toggleCollapse = () => {
        setCollapsed((prev) => {
            const next = !prev;
            try {
                localStorage.setItem(SIDEBAR_STORAGE_KEY, next ? '1' : '0');
            } catch {}
            return next;
        });
    };

    const handleGroupClick = (key: MenuKey) => {
        if (collapsed) {
            setCollapsed(false);
            try {
                localStorage.setItem(SIDEBAR_STORAGE_KEY, '0');
            } catch {}
            setOpenGroup(key);
            return;
        }
        setOpenGroup((cur) => (cur === key ? null : key));
    };

    const renderNavContent = (isMobileDrawer: boolean) => {
        const isCompact = !isMobileDrawer && collapsed;

        return (
            <div className="flex flex-col h-full">
                {/* Brand Header */}
                <div className={`h-14 px-3 border-b border-slate-800/90 flex items-center ${isCompact ? 'justify-center' : 'justify-between'} gap-2 shrink-0`}>
                    <Link
                        href="/"
                        onClick={() => isMobileDrawer && setMobileOpen(false)}
                        className="flex items-center gap-2.5 min-w-0 hover:opacity-90 transition"
                        title="Return to Greg & Co. CyberLab Home Page"
                    >
                        <img src="/images/logo.png" alt="Greg & Co. ICT Hub" className="h-8 w-8 object-contain rounded-lg bg-white p-0.5 shadow shrink-0" />
                        {!isCompact && (
                            <div className="leading-tight truncate">
                                <div className="text-xs font-black tracking-tight text-white truncate">
                                    GREG &amp; CO. <span className="text-cyan-400">CYBERLAB</span>
                                </div>
                                <div className="text-[9px] text-slate-400 font-medium truncate">
                                    Practical Training Simulator
                                </div>
                            </div>
                        )}
                    </Link>

                    {isMobileDrawer && (
                        <button
                            type="button"
                            onClick={() => setMobileOpen(false)}
                            className="p-1.5 rounded-lg bg-slate-900 border border-slate-800 text-slate-300 hover:text-white"
                            aria-label="Close navigation"
                        >
                            <X className="w-4 h-4" />
                        </button>
                    )}
                </div>

                {/* Scrollable Module Accordions */}
                <div className="flex-1 overflow-y-auto px-2 py-3 space-y-1">
                    <Link
                        href={route('dashboard')}
                        onClick={() => isMobileDrawer && setMobileOpen(false)}
                        title="Dashboard"
                        className={`flex items-center ${isCompact ? 'justify-center px-2' : 'px-3'} py-2 rounded-lg text-xs font-bold gap-2.5 transition ${
                            route().current('dashboard')
                                ? 'bg-cyan-600/20 text-cyan-300 border border-cyan-500/40'
                                : 'text-slate-300 hover:text-white hover:bg-slate-800/80 border border-transparent'
                        }`}
                    >
                        <LayoutDashboard className="w-4 h-4 shrink-0 text-cyan-400" />
                        {!isCompact && <span className="truncate">Dashboard</span>}
                    </Link>

                    <div className="pt-2 mt-2 border-t border-slate-800/80 space-y-1">
                        {sidebarGroups.map((grp) => {
                            const Icon = grp.icon;
                            const isExpanded = !isCompact && openGroup === grp.key;

                            return (
                                <div key={grp.key} className="space-y-0.5">
                                    <button
                                        type="button"
                                        onClick={() => handleGroupClick(grp.key)}
                                        title={grp.label}
                                        className={`w-full flex items-center ${isCompact ? 'justify-center px-2' : 'justify-between px-3'} py-2 rounded-lg text-xs font-bold transition ${
                                            grp.active
                                                ? 'bg-slate-800/95 text-white border border-slate-700'
                                                : 'text-slate-300 hover:text-white hover:bg-slate-800/70 border border-transparent'
                                        }`}
                                    >
                                        <span className="flex items-center gap-2.5 min-w-0">
                                            <Icon className={`w-4 h-4 shrink-0 ${grp.accentClass}`} />
                                            {!isCompact && <span className="truncate">{grp.label}</span>}
                                        </span>
                                        {!isCompact && (
                                            <span className="flex items-center gap-1.5 shrink-0">
                                                {grp.badge && grp.badge > 0 ? (
                                                    <span className="px-1.5 py-0.2 rounded-full bg-rose-600 text-white text-[9px] font-black">
                                                        {grp.badge}
                                                    </span>
                                                ) : null}
                                                {isExpanded ? (
                                                    <ChevronDown className="w-3.5 h-3.5 text-slate-400" />
                                                ) : (
                                                    <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
                                                )}
                                            </span>
                                        )}
                                    </button>

                                    {isExpanded && (
                                        <div className="ml-3 pl-3 border-l border-slate-800 space-y-0.5 py-1">
                                            {grp.items.map((sub) => (
                                                <Link
                                                    key={sub.label}
                                                    href={sub.href}
                                                    onClick={() => isMobileDrawer && setMobileOpen(false)}
                                                    className={`flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[11.5px] font-semibold transition ${
                                                        sub.active
                                                            ? 'bg-cyan-500/15 text-cyan-300 border border-cyan-500/30'
                                                            : 'text-slate-400 hover:text-white hover:bg-slate-800/70'
                                                    }`}
                                                >
                                                    <span className="truncate">{sub.label}</span>
                                                    {sub.label === 'Learning Dashboard' && lmsUnreadNotifications > 0 && (
                                                        <span className="inline-flex items-center gap-0.5 text-[10px] text-amber-300 shrink-0 ml-1">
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

                {/* Sidebar Bottom Role Footer */}
                {!isCompact && (
                    <div className="p-3 border-t border-slate-800/90 bg-slate-900/40 shrink-0">
                        <div className="flex items-center gap-2">
                            <Shield className="w-4 h-4 text-emerald-400 shrink-0" />
                            <div className="min-w-0 leading-tight">
                                <div className="text-xs font-bold text-white truncate">{user.name}</div>
                                <div className="text-[10px] text-cyan-400 font-semibold truncate">{user.role_label}</div>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        );
    };

    return (
        <div className="min-h-screen w-full overflow-x-hidden bg-slate-950 text-slate-100 flex">
            {/* Desktop Collapsible Left Sidebar */}
            <aside
                aria-label="Primary Sidebar Navigation"
                className={`hidden lg:flex flex-col shrink-0 sticky top-0 h-screen border-r border-slate-800/90 bg-slate-950 transition-all duration-200 z-40 ${
                    collapsed ? 'w-16' : 'w-64'
                }`}
            >
                <nav className="h-full" aria-label="Main Navigation">
                    {renderNavContent(false)}
                </nav>
            </aside>

            {/* Mobile / Tablet Slide-Over Drawer */}
            {mobileOpen && (
                <div className="fixed inset-0 z-50 lg:hidden flex">
                    <div
                        className="fixed inset-0 bg-black/70 backdrop-blur-xs"
                        onClick={() => setMobileOpen(false)}
                        aria-hidden="true"
                    />
                    <aside className="relative w-72 max-w-[85vw] h-full bg-slate-950 border-r border-slate-800 shadow-2xl z-10">
                        <nav className="h-full" aria-label="Mobile Navigation">
                            {renderNavContent(true)}
                        </nav>
                    </aside>
                </div>
            )}

            {/* Right Main Column (min-w-0 prevents flex children from forcing horizontal page scroll) */}
            <div className="flex-1 min-w-0 flex flex-col">
                {/* Slim Uncluttered Top Bar */}
                <div className="sticky top-0 z-30 h-14 border-b border-slate-800/90 bg-slate-950/95 backdrop-blur-md px-3 sm:px-5 flex items-center justify-between gap-3">
                    <div className="flex items-center gap-2.5 min-w-0">
                        <button
                            type="button"
                            onClick={() => setMobileOpen(true)}
                            className="lg:hidden p-2 rounded-lg bg-slate-900 border border-slate-800 text-slate-300 hover:text-white"
                            aria-label="Open menu"
                        >
                            <Menu className="w-4 h-4" />
                        </button>

                        <button
                            type="button"
                            onClick={toggleCollapse}
                            className="hidden lg:inline-flex p-2 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-white transition"
                            title={collapsed ? 'Expand sidebar menu' : 'Collapse sidebar menu'}
                            aria-label={collapsed ? 'Expand sidebar menu' : 'Collapse sidebar menu'}
                        >
                            {collapsed ? <PanelLeftOpen className="w-4 h-4" /> : <PanelLeftClose className="w-4 h-4" />}
                        </button>

                        <div className="flex items-center gap-2 min-w-0">
                            <Link
                                href="/"
                                className="lg:hidden flex items-center gap-1.5 text-xs font-black text-white truncate hover:opacity-90 transition"
                                title="Return to Home Page"
                            >
                                <img src="/images/logo.png" alt="Greg & Co." className="h-6 w-6 object-contain rounded bg-white p-0.5 shrink-0" />
                                <span className="truncate">
                                    GREG &amp; CO. <span className="text-cyan-400">CYBERLAB</span>
                                </span>
                            </Link>
                            {activeGroup ? (
                                <span className="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800 text-xs font-bold text-slate-200 truncate">
                                    <activeGroup.icon className={`w-3.5 h-3.5 shrink-0 ${activeGroup.accentClass}`} />
                                    <span className="truncate">{activeGroup.label}</span>
                                </span>
                            ) : (
                                <span className="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800 text-xs font-bold text-slate-200">
                                    <LayoutDashboard className="w-3.5 h-3.5 text-cyan-400" />
                                    <span>Dashboard</span>
                                </span>
                            )}
                        </div>
                    </div>

                    <div className="flex items-center gap-2 shrink-0">
                        <ThemeToggleButton />

                        {lmsUnreadNotifications > 0 && (
                            <Link
                                href={route('lms.dashboard')}
                                className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-950/50 border border-amber-500/30 text-amber-300 text-xs font-bold hover:bg-amber-900/50"
                                title="Unread notifications"
                            >
                                <Bell className="w-3.5 h-3.5" />
                                <span>{lmsUnreadNotifications}</span>
                            </Link>
                        )}

                        <div className="hidden md:flex items-center gap-2 px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800">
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
                            <span className="hidden sm:inline">Sign Out</span>
                        </Link>
                    </div>
                </div>

                {header && (
                    <header className="border-b border-slate-800/80 bg-slate-900/40">
                        <div className="max-w-[1520px] w-full mx-auto px-4 sm:px-6 py-4">{header}</div>
                    </header>
                )}

                {(flash?.success || flash?.error) && (
                    <div className="max-w-[1520px] w-full mx-auto px-4 sm:px-6 pt-4">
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

                <main className="flex-1 max-w-[1520px] w-full mx-auto px-4 sm:px-6 py-6 min-w-0">{children}</main>
            </div>
        </div>
    );
}
