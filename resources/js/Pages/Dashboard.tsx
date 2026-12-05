import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';
import { Bar } from 'react-chartjs-2';
import {
    Cpu,
    Users,
    Award,
    ClipboardCheck,
    Clock,
    BarChart3,
    Play,
    BookOpen,
    ShieldCheck,
    Server,
    AlertTriangle,
    FileCheck2,
    Activity,
    Briefcase,
} from 'lucide-react';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

export default function Dashboard({
    roleView,
    activePerspective = 'trainee',
    allowedPerspectives = ['trainee'],
    stats,
    roleData = {},
    cohorts = [],
    chartData = { labels: [], scores: [] },
}: PageProps<{
    roleView: string;
    activePerspective?: string;
    allowedPerspectives?: string[];
    stats: Record<string, number>;
    roleData?: any;
    cohorts?: any[];
    chartData?: { labels: string[]; scores: number[] };
}>) {
    const isTrainee = activePerspective === 'trainee' || roleView === 'trainee';

    const barData = {
        labels: chartData.labels.length ? chartData.labels : ['LAB-01', 'LAB-02', 'LAB-03', 'LAB-04', 'LAB-05', 'LAB-06'],
        datasets: [
            {
                label: isTrainee ? 'My Score (%)' : 'Average Lab Score (%)',
                data: chartData.scores.length ? chartData.scores : [0, 0, 0, 0, 0, 0],
                backgroundColor: 'rgba(6, 182, 212, 0.7)',
                borderColor: 'rgb(34, 211, 238)',
                borderWidth: 1,
                borderRadius: 6,
            },
        ],
    };

    const barOptions = {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, max: 100, grid: { color: '#1e293b' }, ticks: { color: '#94a3b8' } },
            x: { grid: { display: false }, ticks: { color: '#94a3b8' } },
        },
        plugins: {
            legend: { labels: { color: '#cbd5e1' } },
        },
    };

    const perspectiveTitle: Record<string, string> = {
        administrator: 'Administrator Institutional Command Dashboard',
        instructor: 'Instructor Teaching & Workload Dashboard',
        trainee: 'Trainee Learning & Practical Operations Dashboard',
        invigilator: 'Invigilator Live Examination Dashboard',
        assessor: 'Assessor Evidence, Moderation & Competency Dashboard',
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-xl font-black text-white">
                            {perspectiveTitle[activePerspective] || 'Greg & Co. CyberLab Command Center'}
                        </h1>
                        <p className="text-xs text-slate-400">
                            Authoritative Real-Time Institutional Metrics • Greg &amp; Co. ICT Hub
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {allowedPerspectives.length > 1 && (
                            <div className="flex items-center gap-1 p-1 rounded-xl bg-slate-900 border border-slate-800">
                                {allowedPerspectives.map((p) => (
                                    <button
                                        key={p}
                                        type="button"
                                        onClick={() => router.get(route('dashboard', { view: p }))}
                                        className={`px-2.5 py-1 rounded-lg text-[11px] font-bold capitalize transition ${
                                            activePerspective === p
                                                ? 'bg-cyan-600 text-white'
                                                : 'text-slate-400 hover:text-white'
                                        }`}
                                    >
                                        {p}
                                    </button>
                                ))}
                            </div>
                        )}

                        <Link
                            href={route('analytics.index')}
                            className="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold flex items-center gap-1.5 transition"
                        >
                            <BarChart3 className="w-4 h-4" />
                            Analytics Hub
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title="Dashboard" />

            <div className="space-y-6">
                {/* 1. ADMINISTRATOR DASHBOARD */}
                {activePerspective === 'administrator' && roleData?.institutional_stats && (
                    <>
                        <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                            {[
                                { label: 'Enrolments', val: roleData.institutional_stats.total_enrolments, color: 'text-white' },
                                { label: 'Active Courses', val: roleData.institutional_stats.active_courses, color: 'text-cyan-300' },
                                { label: 'Instructors / Cohorts', val: `${roleData.institutional_stats.total_instructors} / ${roleData.institutional_stats.total_cohorts}`, color: 'text-indigo-300' },
                                { label: 'Core Lab / CyberChef', val: `${roleData.institutional_stats.core_lab_sessions} / ${roleData.institutional_stats.cyberchef_sessions}`, color: 'text-emerald-300' },
                                { label: 'Exam Avg / Pass %', val: `${roleData.institutional_stats.exam_average_percent}% / ${roleData.institutional_stats.exam_pass_rate}%`, color: 'text-amber-300' },
                                { label: 'Pending Approvals', val: roleData.institutional_stats.pending_user_approvals, color: 'text-rose-300' },
                            ].map((k) => (
                                <div key={k.label} className="p-4 rounded-xl bg-slate-900 border border-slate-800">
                                    <div className="text-[11px] text-slate-400">{k.label}</div>
                                    <div className={`text-xl font-black mt-1 ${k.color}`}>{k.val}</div>
                                </div>
                            ))}
                        </div>

                        <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <div className="lg:col-span-5 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <h2 className="text-sm font-bold text-white flex items-center gap-1.5">
                                    <Server className="w-4 h-4 text-emerald-400" /> System Health &amp; Storage Usage
                                </h2>
                                <div className="grid grid-cols-2 gap-2.5 text-xs">
                                    <div className="p-3 rounded-lg bg-slate-950 border border-slate-800">
                                        <div className="text-slate-400">Database Status</div>
                                        <div className="font-black text-emerald-300 uppercase">
                                            {roleData.storage_and_health.database_status} ({roleData.storage_and_health.database_driver})
                                        </div>
                                    </div>
                                    <div className="p-3 rounded-lg bg-slate-950 border border-slate-800">
                                        <div className="text-slate-400">Local Storage Used</div>
                                        <div className="font-black text-cyan-300">{roleData.storage_and_health.storage_used_mb} MB</div>
                                    </div>
                                    <div className="p-3 rounded-lg bg-slate-950 border border-slate-800">
                                        <div className="text-slate-400">Runtime</div>
                                        <div className="font-bold text-white">
                                            PHP {roleData.storage_and_health.php_version} • Laravel {roleData.storage_and_health.laravel_version}
                                        </div>
                                    </div>
                                    <div className="p-3 rounded-lg bg-slate-950 border border-slate-800">
                                        <div className="text-slate-400">Competency Mastery</div>
                                        <div className="font-black text-amber-300">
                                            {roleData.institutional_stats.competency_achieved} / {roleData.institutional_stats.competency_total}
                                        </div>
                                    </div>
                                </div>
                                <div className="flex flex-wrap gap-2 pt-2">
                                    <Link href={route('admin.users.index')} className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white">
                                        User Approvals ({roleData.institutional_stats.pending_user_approvals})
                                    </Link>
                                    <Link href={route('admin.curriculum.index')} className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold text-cyan-300">
                                        Curriculum &amp; Cohorts
                                    </Link>
                                    <Link href={route('reports.index')} className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold text-amber-300">
                                        Broadsheets
                                    </Link>
                                </div>
                            </div>

                            <div className="lg:col-span-7 rounded-xl bg-slate-900 border border-slate-800 p-5">
                                <h2 className="text-sm font-bold text-white mb-3">Laboratory Performance Overview (%)</h2>
                                <div className="h-56">
                                    <Bar data={barData} options={barOptions} />
                                </div>
                            </div>
                        </div>
                    </>
                )}

                {/* 2. INSTRUCTOR DASHBOARD */}
                {activePerspective === 'instructor' && roleData?.workload && (
                    <>
                        <div className="grid grid-cols-2 lg:grid-cols-6 gap-3">
                            {[
                                { label: 'Assigned Courses', val: roleData.workload.assigned_courses_count, href: route('lms.admin.courses'), color: 'text-cyan-300' },
                                { label: 'Assigned Cohorts', val: roleData.workload.assigned_cohorts_count, href: route('lms.attendance.index'), color: 'text-white' },
                                { label: 'Pending Submissions', val: roleData.workload.pending_assignment_submissions, href: route('lms.assignments.index'), color: 'text-amber-300' },
                                { label: 'Manual Exam Marking', val: roleData.workload.manual_exam_marking_queue, href: route('exams.grading'), color: 'text-rose-300' },
                                { label: 'Portfolio Reviews', val: roleData.workload.pending_portfolio_reviews, href: route('portfolio.review.index'), color: 'text-indigo-300' },
                                { label: 'Lab Reviews', val: roleData.workload.pending_lab_reviews, href: route('instructor.assessments'), color: 'text-emerald-300' },
                            ].map((k) => (
                                <Link key={k.label} href={k.href} className="p-4 rounded-xl bg-slate-900 border border-slate-800 hover:border-cyan-500/40 transition">
                                    <div className="text-[11px] text-slate-400">{k.label}</div>
                                    <div className={`text-2xl font-black mt-1 ${k.color}`}>{k.val}</div>
                                </Link>
                            ))}
                        </div>

                        <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <div className="lg:col-span-6 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <div className="flex justify-between items-center">
                                    <h2 className="text-sm font-bold text-white">Upcoming Classes &amp; Exam Schedules</h2>
                                    <Link href={route('exams.builder')} className="text-xs font-bold text-amber-300">Manage Exams →</Link>
                                </div>
                                {(roleData.upcoming_classes || []).map((c: any) => (
                                    <div key={c.id} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 text-xs flex justify-between">
                                        <span className="font-bold text-white">{c.title}</span>
                                        <span className="text-cyan-300">{c.session_date} {c.start_time || ''}</span>
                                    </div>
                                ))}
                                {(roleData.exam_schedules || []).map((ex: any) => (
                                    <div key={ex.id} className="p-2.5 rounded-lg bg-slate-950 border border-amber-500/30 text-xs flex justify-between">
                                        <span className="font-bold text-amber-200">{ex.exam_code} — {ex.title}</span>
                                        <span className="text-slate-400">{ex.duration_minutes}m</span>
                                    </div>
                                ))}
                            </div>

                            <div className="lg:col-span-6 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-2.5">
                                <div className="flex justify-between items-center">
                                    <h2 className="text-sm font-bold text-white">Cohort Competency Gaps</h2>
                                    <Link href={route('lms.competencies.index')} className="text-xs font-bold text-cyan-300">Open Tracker →</Link>
                                </div>
                                {(roleData.competency_gaps || []).map((g: any) => (
                                    <div key={g.id} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 text-xs">
                                        <div className="flex justify-between">
                                            <span className="font-bold text-white">{g.code} — {g.title}</span>
                                            <span className="text-amber-300 font-bold">{g.mastery_percent}% mastered ({g.gap_count} gap)</span>
                                        </div>
                                        <div className="w-full h-1.5 rounded bg-slate-800 mt-1.5 overflow-hidden">
                                            <div className="h-full bg-cyan-500" style={{ width: `${Math.min(100, g.mastery_percent)}%` }} />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </>
                )}

                {/* 3. TRAINEE DASHBOARD */}
                {activePerspective === 'trainee' && roleData?.progress && (
                    <>
                        {/* Primary Continue Learning & Resume Practical Session CTA Strip */}
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div className="p-5 rounded-2xl bg-gradient-to-br from-emerald-950/60 to-slate-900 border border-emerald-500/40 flex items-center justify-between gap-4">
                                <div>
                                    <div className="text-[11px] font-black uppercase text-emerald-400">Continue Learning</div>
                                    <div className="text-base font-black text-white mt-0.5">
                                        {roleData.continue_learning
                                            ? `${roleData.continue_learning.course_code} — ${roleData.continue_learning.course_title}`
                                            : 'Browse Cybersecurity LMS Catalogue'}
                                    </div>
                                    <div className="text-xs text-slate-300 mt-1">
                                        Progress: {roleData.progress.learning_progress_percent}% ({roleData.progress.completed_lessons}/{roleData.progress.total_lessons} lessons)
                                    </div>
                                </div>
                                <Link
                                    href={roleData.continue_learning?.href || route('lms.catalogue')}
                                    className="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black flex items-center gap-1.5 shrink-0"
                                >
                                    <BookOpen className="w-4 h-4" /> Continue Learning
                                </Link>
                            </div>

                            <div className="p-5 rounded-2xl bg-gradient-to-br from-cyan-950/60 to-slate-900 border border-cyan-500/40 flex items-center justify-between gap-4">
                                <div>
                                    <div className="text-[11px] font-black uppercase text-cyan-400">Resume Practical Session</div>
                                    <div className="text-base font-black text-white mt-0.5">
                                        {roleData.resume_practical
                                            ? `${roleData.resume_practical.code} — ${roleData.resume_practical.title}`
                                            : 'Launch a Practical Lab or Virtual SOC'}
                                    </div>
                                    <div className="text-xs text-slate-300 mt-1">
                                        Core Labs: {roleData.progress.completed_core_labs}/{roleData.progress.total_core_labs} • CyberChef: {roleData.progress.completed_cyberchef}/{roleData.progress.total_cyberchef}
                                    </div>
                                </div>
                                <Link
                                    href={roleData.resume_practical?.href || route('labs.index')}
                                    className="px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black flex items-center gap-1.5 shrink-0"
                                >
                                    <Play className="w-4 h-4" /> {roleData.resume_practical ? 'Resume Session' : 'Open Labs'}
                                </Link>
                            </div>
                        </div>

                        {/* Trainee KPI Row */}
                        <div className="grid grid-cols-2 lg:grid-cols-5 gap-3">
                            {[
                                { label: 'Enrolled Courses', val: roleData.progress.enrolled_courses_count, color: 'text-white' },
                                { label: 'Completed Lessons', val: `${roleData.progress.completed_lessons}/${roleData.progress.total_lessons}`, color: 'text-emerald-300' },
                                { label: 'Completed Labs', val: roleData.progress.completed_core_labs, color: 'text-cyan-300' },
                                { label: 'Pending Assignments', val: roleData.progress.pending_assignments_count, color: 'text-amber-300' },
                                { label: 'Certificates Earned', val: roleData.progress.certificates_count, color: 'text-purple-300' },
                            ].map((k) => (
                                <div key={k.label} className="p-4 rounded-xl bg-slate-900 border border-slate-800">
                                    <div className="text-[11px] text-slate-400">{k.label}</div>
                                    <div className={`text-2xl font-black mt-1 ${k.color}`}>{k.val}</div>
                                </div>
                            ))}
                        </div>

                        <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <div className="lg:col-span-6 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <h2 className="text-sm font-bold text-white">Upcoming Examinations &amp; Released Results</h2>
                                {(roleData.upcoming_exams || []).map((ex: any) => (
                                    <div key={ex.id} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 text-xs flex justify-between">
                                        <span className="font-bold text-white">{ex.exam_code} — {ex.title}</span>
                                        <Link href={route('exams.dashboard')} className="text-amber-300 font-bold">Open →</Link>
                                    </div>
                                ))}
                                {(roleData.released_results || []).map((r: any) => (
                                    <div key={r.id} className="p-2.5 rounded-lg bg-emerald-950/40 border border-emerald-500/30 text-xs flex justify-between">
                                        <span className="font-bold text-emerald-200">{r.examination?.exam_code} — {r.examination?.title}</span>
                                        <span className="font-black text-emerald-300">{r.percentage}% ({r.grade_letter})</span>
                                    </div>
                                ))}
                            </div>

                            <div className="lg:col-span-6 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <h2 className="text-sm font-bold text-white">Recent Instructor Feedback &amp; Certificates</h2>
                                {(roleData.instructor_feedback || []).map((fb: any, i: number) => (
                                    <div key={i} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 text-xs">
                                        <div className="font-bold text-cyan-300">{fb.source} — {fb.instructor}</div>
                                        <div className="text-slate-300 mt-0.5">{fb.comment}</div>
                                    </div>
                                ))}
                                {(roleData.certificates || []).map((cert: any) => (
                                    <div key={cert.id} className="p-2.5 rounded-lg bg-purple-950/40 border border-purple-500/30 text-xs flex justify-between">
                                        <span className="font-bold text-purple-200">{cert.certificate_number} — {cert.course?.title}</span>
                                        <Link href={route('lms.certificates.index')} className="text-purple-300 font-bold">View →</Link>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </>
                )}

                {/* 4. INVIGILATOR DASHBOARD */}
                {activePerspective === 'invigilator' && roleData?.summary && (
                    <>
                        <div className="grid grid-cols-2 lg:grid-cols-5 gap-3">
                            {[
                                { label: 'Active Examinations', val: roleData.summary.active_examinations, color: 'text-amber-300' },
                                { label: 'In-Progress Candidates', val: roleData.summary.in_progress_sessions, color: 'text-cyan-300' },
                                { label: 'Connection Interruptions', val: roleData.summary.interrupted_sessions, color: 'text-rose-300' },
                                { label: 'Submitted Attempts', val: roleData.summary.submitted_sessions, color: 'text-emerald-300' },
                                { label: 'Open Incidents', val: roleData.summary.open_incidents, color: 'text-amber-300' },
                            ].map((k) => (
                                <div key={k.label} className="p-4 rounded-xl bg-slate-900 border border-slate-800">
                                    <div className="text-[11px] text-slate-400">{k.label}</div>
                                    <div className={`text-2xl font-black mt-1 ${k.color}`}>{k.val}</div>
                                </div>
                            ))}
                        </div>

                        <div className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                            <div className="flex justify-between items-center">
                                <h2 className="text-sm font-bold text-white flex items-center gap-1.5">
                                    <Activity className="w-4 h-4 text-cyan-400" /> Live Candidate Session States
                                </h2>
                                <Link href={route('exams.monitor')} className="px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 text-xs font-black">
                                    Open Incident Management Console →
                                </Link>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full text-xs text-left">
                                    <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                                        <tr>
                                            <th className="px-3 py-2">Candidate</th>
                                            <th className="px-3 py-2">Exam</th>
                                            <th className="px-3 py-2">State</th>
                                            <th className="px-3 py-2">Drops / Focus</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-800">
                                        {(roleData.candidate_sessions || []).map((s: any) => (
                                            <tr key={s.id}>
                                                <td className="px-3 py-2 font-bold text-white">{s.candidate_name} ({s.candidate_code})</td>
                                                <td className="px-3 py-2 font-mono text-amber-300">{s.exam_code}</td>
                                                <td className="px-3 py-2 uppercase text-[10px] font-bold text-cyan-300">{s.status}</td>
                                                <td className="px-3 py-2 text-slate-300">Drops: {s.connection_interruptions} • Focus: {s.focus_events_count}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </>
                )}

                {/* 5. ASSESSOR DASHBOARD */}
                {activePerspective === 'assessor' && roleData?.summary && (
                    <>
                        <div className="grid grid-cols-2 lg:grid-cols-5 gap-3">
                            {[
                                { label: 'Evidence Awaiting Review', val: roleData.summary.evidence_awaiting_review, href: route('portfolio.review.index'), color: 'text-indigo-300' },
                                { label: 'Outstanding Competencies', val: roleData.summary.outstanding_competencies, href: route('lms.competencies.index'), color: 'text-amber-300' },
                                { label: 'Active Rubric Criteria', val: roleData.summary.active_rubric_criteria, href: route('instructor.assessments'), color: 'text-cyan-300' },
                                { label: 'Moderation Requests', val: roleData.summary.moderation_requests, href: route('exams.moderation'), color: 'text-purple-300' },
                                { label: 'Reassessments Required', val: roleData.summary.reassessment_requirements, href: route('portfolio.review.index'), color: 'text-rose-300' },
                            ].map((k) => (
                                <Link key={k.label} href={k.href} className="p-4 rounded-xl bg-slate-900 border border-slate-800 hover:border-indigo-500/40 transition">
                                    <div className="text-[11px] text-slate-400">{k.label}</div>
                                    <div className={`text-2xl font-black mt-1 ${k.color}`}>{k.val}</div>
                                </Link>
                            ))}
                        </div>

                        <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            <div className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-2.5">
                                <div className="flex justify-between items-center">
                                    <h2 className="text-sm font-bold text-white flex items-center gap-1.5">
                                        <Briefcase className="w-4 h-4 text-indigo-400" /> Portfolio Evidence Awaiting Review
                                    </h2>
                                    <Link href={route('portfolio.review.index')} className="text-xs font-bold text-indigo-300">Review All →</Link>
                                </div>
                                {(roleData.evidence_queue || []).map((ev: any) => (
                                    <div key={ev.id} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 text-xs flex justify-between">
                                        <span>
                                            <span className="font-mono text-indigo-300 mr-2">{ev.evidence_uid}</span>
                                            <strong className="text-white">{ev.title}</strong>
                                        </span>
                                        <span className="text-slate-400">{ev.trainee?.user?.name}</span>
                                    </div>
                                ))}
                            </div>

                            <div className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-2.5">
                                <div className="flex justify-between items-center">
                                    <h2 className="text-sm font-bold text-white flex items-center gap-1.5">
                                        <AlertTriangle className="w-4 h-4 text-rose-400" /> Reassessment &amp; Moderation Queue
                                    </h2>
                                    <Link href={route('exams.moderation')} className="text-xs font-bold text-amber-300">Moderate →</Link>
                                </div>
                                {(roleData.reassessments || []).map((r: any, i: number) => (
                                    <div key={i} className="p-2.5 rounded-lg bg-slate-950 border border-rose-500/20 text-xs flex justify-between">
                                        <span>
                                            <strong className="text-white">{r.source}</strong> — {r.trainee}
                                            <div className="text-[10px] text-rose-300">{r.reason}</div>
                                        </span>
                                        <span className="font-bold text-amber-300">{r.score}</span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </>
                )}

                {/* Cohorts quick table for staff */}
                {!isTrainee && cohorts.length > 0 && (
                    <div className="rounded-xl bg-slate-900 border border-slate-800 p-5">
                        <div className="flex justify-between items-center mb-3">
                            <h3 className="text-sm font-bold text-white">Active Training Cohorts</h3>
                            <span className="text-[11px] text-slate-400 flex items-center gap-1">
                                <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" /> Authoritative DB Telemetry ({stats.total_labs ?? 0} Labs)
                            </span>
                        </div>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                            {cohorts.slice(0, 6).map((c: any) => (
                                <div key={c.id} className="p-3 rounded-lg bg-slate-950 border border-slate-800 text-xs">
                                    <div className="font-mono text-cyan-400 font-bold">{c.code}</div>
                                    <div className="font-bold text-white">{c.name}</div>
                                    <div className="text-[11px] text-slate-400 mt-1">
                                        {c.enrolments_count ?? 0} trainees • {c.laboratories_count ?? 0} labs assigned
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
