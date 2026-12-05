import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import {
    FileCheck2,
    Clock,
    Play,
    ShieldCheck,
    FlaskConical,
    Cpu,
    CheckCircle2,
    Lock,
    Calendar,
    BarChart3,
    Award,
    Users,
} from 'lucide-react';

interface ExamItem {
    id: number;
    exam_code: string;
    title: string;
    exam_mode: string;
    status: string;
    duration_minutes: number;
    max_attempts: number;
    pass_mark_percent: number;
    opens_at: string | null;
    closes_at: string | null;
    access_code: string | null;
    result_release_policy: string;
    sections_count: number;
    attempts_count: number;
    assignments_count: number;
    course?: { id: number; code: string; title: string } | null;
    cohort?: { id: number; code: string; name: string } | null;
}

interface AttemptItem {
    id: number;
    attempt_uid: string;
    status: string;
    started_at: string | null;
    submitted_at: string | null;
    examination?: { id: number; exam_code: string; title: string; exam_mode: string };
    result?: {
        total_score: number;
        max_score: number;
        percentage: number;
        grade_letter: string;
        competency_status: string;
        is_released: boolean;
        result_state: string;
    } | null;
}

interface Props {
    examinations: ExamItem[];
    myAttempts: AttemptItem[];
    modeFilter: string;
    timezone: string;
    stats: {
        published_exams: number;
        active_attempts: number;
        submitted_attempts: number;
        released_results: number;
    };
}

export default function ExamDashboard({ examinations, myAttempts, modeFilter, timezone, stats }: Props) {
    const { auth } = usePage<PageProps>().props;
    const isStaff = auth.user?.role !== 'trainee';
    const [accessCodes, setAccessCodes] = useState<Record<number, string>>({});

    const modes = [
        { key: '', label: 'All Examinations' },
        { key: 'hybrid', label: 'Hybrid' },
        { key: 'theory', label: 'Theory CBT' },
        { key: 'practical', label: 'Practical Lab' },
        { key: 'cyberchef', label: 'CyberChef' },
        { key: 'practice', label: 'Practice Tests' },
    ];

    const startExam = (exam: ExamItem) => {
        router.post(route('exams.start', exam.id), {
            access_code: accessCodes[exam.id] || '',
        });
    };

    const modeBadge = (mode: string) => {
        switch (mode) {
            case 'practical':
                return 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40';
            case 'cyberchef':
                return 'bg-purple-500/20 text-purple-300 border-purple-500/40';
            case 'hybrid':
                return 'bg-amber-500/20 text-amber-300 border-amber-500/40';
            case 'practice':
                return 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
            default:
                return 'bg-slate-700/60 text-slate-200 border-slate-600';
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <FileCheck2 className="w-5 h-5 text-amber-400" />
                            Examination Centre Dashboard
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            Authoritative CBT, Practical Lab, CyberChef &amp; Hybrid Cybersecurity Examinations • Timezone: {timezone}
                        </p>
                    </div>
                    {isStaff && (
                        <div className="flex flex-wrap gap-2">
                            <Link
                                href={route('exams.questions.index')}
                                className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200"
                            >
                                Question Bank
                            </Link>
                            <Link
                                href={route('exams.builder')}
                                className="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold"
                            >
                                + Build Examination
                            </Link>
                            <Link
                                href={route('exams.monitor')}
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold"
                            >
                                Live Monitor
                            </Link>
                        </div>
                    )}
                </div>
            }
        >
            <Head title="Examination Centre" />

            {/* KPI Strip */}
            <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4">
                    <div className="flex items-center justify-between text-xs text-slate-400">
                        <span>Published Exams</span>
                        <FileCheck2 className="w-4 h-4 text-amber-400" />
                    </div>
                    <div className="text-2xl font-black text-white mt-1">{stats.published_exams}</div>
                </div>
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4">
                    <div className="flex items-center justify-between text-xs text-slate-400">
                        <span>Active Sessions</span>
                        <Clock className="w-4 h-4 text-cyan-400" />
                    </div>
                    <div className="text-2xl font-black text-cyan-300 mt-1">{stats.active_attempts}</div>
                </div>
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4">
                    <div className="flex items-center justify-between text-xs text-slate-400">
                        <span>Submitted Attempts</span>
                        <CheckCircle2 className="w-4 h-4 text-emerald-400" />
                    </div>
                    <div className="text-2xl font-black text-emerald-300 mt-1">{stats.submitted_attempts}</div>
                </div>
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4">
                    <div className="flex items-center justify-between text-xs text-slate-400">
                        <span>Released Results</span>
                        <Award className="w-4 h-4 text-purple-400" />
                    </div>
                    <div className="text-2xl font-black text-purple-300 mt-1">{stats.released_results}</div>
                </div>
            </div>

            {/* Mode Filters */}
            <div className="flex flex-wrap items-center gap-2 mb-5">
                {modes.map((m) => (
                    <Link
                        key={m.key}
                        href={route('exams.dashboard', m.key ? { mode: m.key } : {})}
                        className={`px-3 py-1.5 rounded-lg text-xs font-bold border transition ${
                            modeFilter === m.key
                                ? 'bg-amber-500/20 text-amber-300 border-amber-500/50'
                                : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'
                        }`}
                    >
                        {m.label}
                    </Link>
                ))}
            </div>

            {/* Examination Schedule Cards */}
            <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mb-8">
                {examinations.length === 0 && (
                    <div className="col-span-full rounded-xl bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">
                        No examinations match this filter yet.
                    </div>
                )}
                {examinations.map((exam) => {
                    const activeAttempt = myAttempts.find(
                        (a) => a.examination?.id === exam.id && a.status === 'in_progress'
                    );
                    return (
                        <div
                            key={exam.id}
                            className="rounded-xl bg-slate-900 border border-slate-800 p-5 flex flex-col justify-between gap-4 hover:border-slate-700 transition"
                        >
                            <div>
                                <div className="flex items-center justify-between gap-2 mb-2">
                                    <span className="text-[11px] font-mono font-bold text-amber-400">{exam.exam_code}</span>
                                    <div className="flex items-center gap-1.5">
                                        <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border ${modeBadge(exam.exam_mode)}`}>
                                            {exam.exam_mode}
                                        </span>
                                        <span className="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-800 text-slate-300">
                                            {exam.status}
                                        </span>
                                    </div>
                                </div>
                                <h2 className="text-base font-bold text-white leading-snug">{exam.title}</h2>
                                {exam.course && (
                                    <p className="text-xs text-slate-400 mt-1">
                                        {exam.course.code} — {exam.course.title}
                                    </p>
                                )}

                                <div className="grid grid-cols-2 gap-2 mt-4 text-[11px] text-slate-300">
                                    <div className="flex items-center gap-1.5">
                                        <Clock className="w-3.5 h-3.5 text-cyan-400" />
                                        <span>{exam.duration_minutes} mins</span>
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" />
                                        <span>Pass: {exam.pass_mark_percent}%</span>
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        <Cpu className="w-3.5 h-3.5 text-amber-400" />
                                        <span>{exam.sections_count} section(s)</span>
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        <Users className="w-3.5 h-3.5 text-purple-400" />
                                        <span>{exam.assignments_count} registered</span>
                                    </div>
                                </div>

                                {(exam.opens_at || exam.closes_at) && (
                                    <div className="mt-3 p-2 rounded-lg bg-slate-950/70 border border-slate-800 text-[11px] text-slate-400 flex items-center gap-1.5">
                                        <Calendar className="w-3.5 h-3.5 text-slate-500 shrink-0" />
                                        <span>
                                            Window: {exam.opens_at ? new Date(exam.opens_at).toLocaleString() : 'Open now'} —{' '}
                                            {exam.closes_at ? new Date(exam.closes_at).toLocaleString() : 'No close date'}
                                        </span>
                                    </div>
                                )}
                            </div>

                            <div className="pt-3 border-t border-slate-800 space-y-2">
                                {!isStaff && exam.access_code && !activeAttempt && (
                                    <div className="flex items-center gap-2">
                                        <Lock className="w-3.5 h-3.5 text-amber-400 shrink-0" />
                                        <input
                                            type="text"
                                            placeholder="Enter invigilator access code"
                                            value={accessCodes[exam.id] || ''}
                                            onChange={(e) => setAccessCodes({ ...accessCodes, [exam.id]: e.target.value })}
                                            className="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                        />
                                    </div>
                                )}

                                <div className="flex items-center justify-between gap-2">
                                    {!isStaff ? (
                                        activeAttempt ? (
                                            <Link
                                                href={route('exams.attempts.take', activeAttempt.id)}
                                                className="w-full px-3 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold flex items-center justify-center gap-1.5"
                                            >
                                                <Play className="w-3.5 h-3.5" />
                                                Resume Active Attempt
                                            </Link>
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={() => startExam(exam)}
                                                className="w-full px-3 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black flex items-center justify-center gap-1.5"
                                            >
                                                <Play className="w-3.5 h-3.5" />
                                                Start Examination
                                            </button>
                                        )
                                    ) : (
                                        <div className="flex w-full gap-2">
                                            <Link
                                                href={route('exams.monitor', { examination_id: exam.id })}
                                                className="flex-1 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-center text-cyan-300"
                                            >
                                                Monitor ({exam.attempts_count})
                                            </Link>
                                            <Link
                                                href={route('exams.broadsheets', { examination_id: exam.id })}
                                                className="flex-1 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-center text-amber-300"
                                            >
                                                Broadsheet
                                            </Link>
                                        </div>
                                    )}
                                </div>
                            </div>
                        </div>
                    );
                })}
            </div>

            {/* Candidate Attempt History */}
            {myAttempts.length > 0 && (
                <div className="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                    <div className="px-5 py-3.5 border-b border-slate-800 flex items-center justify-between">
                        <h3 className="text-sm font-bold text-white flex items-center gap-2">
                            <BarChart3 className="w-4 h-4 text-cyan-400" />
                            My Examination Attempts
                        </h3>
                        <Link href={route('exams.results')} className="text-xs font-semibold text-amber-400 hover:text-amber-300">
                            View Released Results →
                        </Link>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-xs text-left">
                            <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                                <tr>
                                    <th className="px-4 py-2.5">Attempt UID</th>
                                    <th className="px-4 py-2.5">Examination</th>
                                    <th className="px-4 py-2.5">Status</th>
                                    <th className="px-4 py-2.5">Score</th>
                                    <th className="px-4 py-2.5">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {myAttempts.map((a) => (
                                    <tr key={a.id} className="hover:bg-slate-800/40">
                                        <td className="px-4 py-2.5 font-mono text-cyan-300">{a.attempt_uid}</td>
                                        <td className="px-4 py-2.5 font-semibold text-white">
                                            {a.examination?.exam_code} — {a.examination?.title}
                                        </td>
                                        <td className="px-4 py-2.5 uppercase text-[10px] font-bold text-slate-300">{a.status}</td>
                                        <td className="px-4 py-2.5">
                                            {a.result?.is_released ? (
                                                <span className="font-bold text-emerald-300">
                                                    {a.result.total_score}/{a.result.max_score} ({a.result.percentage}% • {a.result.grade_letter})
                                                </span>
                                            ) : (
                                                <span className="text-slate-400">Pending Release</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-2.5">
                                            {a.status === 'in_progress' ? (
                                                <Link
                                                    href={route('exams.attempts.take', a.id)}
                                                    className="px-2.5 py-1 rounded bg-cyan-600 text-white font-bold text-[11px]"
                                                >
                                                    Resume
                                                </Link>
                                            ) : (
                                                <span className="text-slate-500">Submitted</span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
