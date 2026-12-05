import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    Briefcase,
    Search,
    Download,
    ShieldCheck,
    FolderPlus,
    FileCheck2,
    GitBranch,
    CheckCircle2,
    AlertTriangle,
    Plus,
} from 'lucide-react';

interface EvidenceRow {
    id: number;
    evidence_uid: string;
    version_number: number;
    is_latest_version: boolean;
    evidence_category: string;
    title: string;
    description: string;
    source_activity: string;
    activity_version: string;
    integrity_hash: string | null;
    assessment_status: string;
    instructor_comments: string | null;
    access_restriction: string;
    submitted_at: string;
    artifact_payload_json: Record<string, any> | null;
    trainee?: { id: number; trainee_code: string; user?: { name: string } };
    course?: { id: number; code: string; title: string } | null;
    laboratory?: { id: number; lab_code: string; title: string } | null;
    examination?: { id: number; exam_code: string; title: string } | null;
    competency?: { id: number; code: string; title: string } | null;
}

interface CollectionRow {
    id: number;
    collection_uid: string;
    title: string;
    description: string | null;
    evidence_records: Array<{
        id: number;
        evidence_uid: string;
        title: string;
        evidence_category: string;
        assessment_status: string;
        version_number: number;
    }>;
}

interface Props {
    initialTab?: string;
    records: EvidenceRow[];
    collections: CollectionRow[];
    exportBundle: {
        portfolio_meta: { data_protection_notice: string; trainee_name: string; trainee_code: string };
        summary: {
            total_records: number;
            approved_records: number;
            demonstrated_skills_count: number;
            outstanding_competencies_count: number;
        };
        demonstrated_practical_skills: Array<{ code: string; title: string; framework: string }>;
        outstanding_competency_requirements: Array<{ code: string; title: string; framework: string }>;
    } | null;
    targetTrainee: { id: number; trainee_code: string; name: string } | null;
    trainees: Array<{ id: number; trainee_code: string; name: string }>;
    categories: Record<string, string>;
    accessRestrictions: Record<string, string>;
    competencies: Array<{ id: number; code: string; title: string }>;
    courses: Array<{ id: number; code: string; title: string }>;
    laboratories: Array<{ id: number; lab_code: string; title: string }>;
    examinations: Array<{ id: number; exam_code: string; title: string }>;
    filters: { q: string; category: string; status: string };
    canManage: boolean;
}

export default function PortfolioIndex({
    initialTab = 'evidence',
    records,
    collections,
    exportBundle,
    targetTrainee,
    trainees,
    categories,
    accessRestrictions,
    competencies,
    courses,
    laboratories,
    examinations,
    filters,
    canManage,
}: Props) {
    const [tab, setTab] = useState<string>(initialTab);
    const [q, setQ] = useState(filters.q || '');
    const [category, setCategory] = useState(filters.category || '');
    const [status, setStatus] = useState(filters.status || '');
    const [selected, setSelected] = useState<EvidenceRow | null>(records[0] || null);
    const [reviseDesc, setReviseDesc] = useState('');
    const [reviseNotes, setReviseNotes] = useState('');
    const [reviewForms, setReviewForms] = useState<Record<number, { decision: string; comments: string }>>({});
    const [attachRecordId, setAttachRecordId] = useState<Record<number, string>>({});

    const createForm = useForm({
        evidence_category: 'capstone_project',
        title: '',
        description: '',
        source_activity: 'CAPSTONE-2026',
        activity_version: '1.0',
        course_id: courses[0]?.id ? String(courses[0].id) : '',
        laboratory_id: '',
        examination_id: '',
        competency_id: competencies[0]?.id ? String(competencies[0].id) : '',
        access_restriction: 'trainee_and_staff',
        artifact_notes: '',
    });

    const colForm = useForm({
        title: '',
        description: '',
    });

    const activeRecord = selected ? records.find((r) => r.id === selected.id) || selected : null;

    const applyFilters = () => {
        router.get(
            route('portfolio.index'),
            { q, category, status, tab, trainee_id: targetTrainee?.id },
            { preserveState: true }
        );
    };

    const statusColor = (st: string) => {
        switch (st) {
            case 'approved':
                return 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
            case 'rejected':
                return 'bg-rose-500/20 text-rose-300 border-rose-500/40';
            case 'correction_requested':
                return 'bg-amber-500/20 text-amber-300 border-amber-500/40';
            default:
                return 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40';
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <Briefcase className="w-5 h-5 text-indigo-400" />
                            Digital Evidence Portfolio
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            Immutable Versioned Practical Evidence • 14 Evidence Categories • Competency Matrix • Redacted PDF / Word / JSON Exports
                        </p>
                    </div>
                    {canManage && trainees.length > 0 && (
                        <select
                            value={targetTrainee?.id || ''}
                            onChange={(e) => router.get(route('portfolio.index', { trainee_id: e.target.value, tab }))}
                            className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white"
                        >
                            {trainees.map((t) => (
                                <option key={t.id} value={t.id}>
                                    {t.trainee_code} — {t.name}
                                </option>
                            ))}
                        </select>
                    )}
                </div>
            }
        >
            <Head title="Digital Evidence Portfolio" />

            <div className="mb-4 p-3 rounded-xl bg-slate-900 border border-emerald-500/30 text-xs text-emerald-200 flex items-center gap-2">
                <ShieldCheck className="w-4 h-4 shrink-0" />
                <span>
                    Privacy &amp; Security Guardrail Active: Automated sanitization strips private cryptographic keys, authentication secrets, and unauthorized personal data from all evidence records and exports.
                </span>
            </div>

            {/* Navigation Tabs */}
            <div className="flex flex-wrap gap-2 mb-5">
                {[
                    { id: 'evidence', label: `Evidence Locker (${records.length})` },
                    { id: 'submit', label: '+ Submit Evidence Artifact' },
                    { id: 'collections', label: `Portfolio Collections (${collections.length})` },
                    { id: 'export', label: 'Competency Matrix & Exports' },
                    ...(canManage ? [{ id: 'review', label: 'Instructor Review Queue' }] : []),
                ].map((t) => (
                    <button
                        key={t.id}
                        type="button"
                        onClick={() => setTab(t.id)}
                        className={`px-3.5 py-2 rounded-lg text-xs font-bold border transition ${
                            tab === t.id
                                ? 'bg-indigo-600/25 text-indigo-200 border-indigo-400/60'
                                : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'
                        }`}
                    >
                        {t.label}
                    </button>
                ))}
            </div>

            {/* EVIDENCE LOCKER + PREVIEW + VERSIONED CORRECTION */}
            {tab === 'evidence' && (
                <div className="space-y-4">
                    <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 flex flex-wrap gap-2 items-center">
                        <div className="flex-1 min-w-[200px] relative">
                            <Search className="w-3.5 h-3.5 text-slate-500 absolute left-3 top-2.5" />
                            <input
                                type="text"
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder="Search evidence ID, title, source activity..."
                                className="w-full pl-8 pr-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                        <select
                            value={category}
                            onChange={(e) => setCategory(e.target.value)}
                            className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">All 14 Evidence Types</option>
                            {Object.entries(categories).map(([k, v]) => (
                                <option key={k} value={k}>
                                    {v}
                                </option>
                            ))}
                        </select>
                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">All Statuses</option>
                            <option value="submitted">Submitted</option>
                            <option value="approved">Approved</option>
                            <option value="correction_requested">Correction Requested</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <button type="button" onClick={applyFilters} className="px-4 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-bold">
                            Filter
                        </button>
                    </div>

                    <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                        <div className="xl:col-span-5 space-y-2.5">
                            {records.map((r) => (
                                <button
                                    key={r.id}
                                    type="button"
                                    onClick={() => setSelected(r)}
                                    className={`w-full text-left p-4 rounded-xl border transition ${
                                        activeRecord?.id === r.id
                                            ? 'bg-indigo-600/15 border-indigo-400'
                                            : 'bg-slate-900 border-slate-800 hover:border-slate-700'
                                    }`}
                                >
                                    <div className="flex items-center justify-between gap-2 mb-1">
                                        <span className="font-mono text-[11px] font-bold text-indigo-300">
                                            {r.evidence_uid} • v{r.version_number}
                                        </span>
                                        <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border ${statusColor(r.assessment_status)}`}>
                                            {r.assessment_status.replace('_', ' ')}
                                        </span>
                                    </div>
                                    <div className="text-sm font-bold text-white">{r.title}</div>
                                    <div className="text-[11px] text-slate-400 mt-1">
                                        {categories[r.evidence_category] || r.evidence_category} • {r.source_activity}
                                    </div>
                                </button>
                            ))}
                            {records.length === 0 && (
                                <div className="rounded-xl bg-slate-900 border border-slate-800 p-8 text-center text-xs text-slate-400">
                                    No evidence records match these filters.
                                </div>
                            )}
                        </div>

                        <div className="xl:col-span-7">
                            {activeRecord ? (
                                <div className="rounded-xl bg-slate-900 border border-slate-800 p-6 space-y-4">
                                    <div className="flex flex-wrap justify-between gap-3 pb-3 border-b border-slate-800">
                                        <div>
                                            <div className="text-xs font-mono text-indigo-300">
                                                {activeRecord.evidence_uid} (Version v{activeRecord.version_number})
                                            </div>
                                            <h2 className="text-lg font-black text-white">{activeRecord.title}</h2>
                                            <div className="text-xs text-slate-400 mt-0.5">
                                                {categories[activeRecord.evidence_category]} • Source: {activeRecord.source_activity} (
                                                {activeRecord.activity_version})
                                            </div>
                                        </div>
                                        <a
                                            href={route('portfolio.evidence.download', activeRecord.id)}
                                            className="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-emerald-300 text-xs font-bold inline-flex items-center gap-1.5 h-fit"
                                        >
                                            <Download className="w-3.5 h-3.5" /> Authorized Download (JSON)
                                        </a>
                                    </div>

                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                                        <div className="p-3 rounded-lg bg-slate-950 border border-slate-800">
                                            <div className="text-[10px] text-slate-500">Competency Mapping</div>
                                            <div className="font-bold text-cyan-300">
                                                {activeRecord.competency
                                                    ? `${activeRecord.competency.code} — ${activeRecord.competency.title}`
                                                    : 'Unmapped'}
                                            </div>
                                        </div>
                                        <div className="p-3 rounded-lg bg-slate-950 border border-slate-800">
                                            <div className="text-[10px] text-slate-500">Access Restriction</div>
                                            <div className="font-bold text-amber-300">
                                                {accessRestrictions[activeRecord.access_restriction] || activeRecord.access_restriction}
                                            </div>
                                        </div>
                                        <div className="p-3 rounded-lg bg-slate-950 border border-slate-800 md:col-span-2">
                                            <div className="text-[10px] text-slate-500">SHA-256 Integrity Digest</div>
                                            <div className="font-mono text-[11px] text-emerald-300 break-all">
                                                {activeRecord.integrity_hash || 'N/A'}
                                            </div>
                                        </div>
                                    </div>

                                    <p className="text-xs text-slate-200 leading-relaxed">{activeRecord.description}</p>

                                    {activeRecord.artifact_payload_json && (
                                        <pre className="p-3.5 rounded-lg bg-slate-950 border border-slate-800 font-mono text-[11px] text-slate-300 overflow-x-auto max-h-56">
                                            {JSON.stringify(activeRecord.artifact_payload_json, null, 2)}
                                        </pre>
                                    )}

                                    {activeRecord.instructor_comments && (
                                        <div className="p-3 rounded-lg bg-amber-950/40 border border-amber-500/40 text-xs text-amber-200">
                                            <strong>Instructor Comments:</strong> {activeRecord.instructor_comments}
                                        </div>
                                    )}

                                    {/* Non-Destructive Versioned Correction Form */}
                                    {!canManage && (
                                        <div className="pt-4 border-t border-slate-800 space-y-2.5">
                                            <div className="text-xs font-bold text-indigo-300 flex items-center gap-1.5">
                                                <GitBranch className="w-3.5 h-3.5" />
                                                Submit Corrected New Version (Preserves Original v{activeRecord.version_number} Immutably)
                                            </div>
                                            <textarea
                                                rows={2}
                                                value={reviseDesc}
                                                onChange={(e) => setReviseDesc(e.target.value)}
                                                placeholder="Describe corrections applied in this new version..."
                                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                            />
                                            <textarea
                                                rows={2}
                                                value={reviseNotes}
                                                onChange={(e) => setReviseNotes(e.target.value)}
                                                placeholder="Updated evidence notes / findings (secrets automatically redacted)..."
                                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                            />
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        route('portfolio.evidence.revise', activeRecord.id),
                                                        { description: reviseDesc, artifact_notes: reviseNotes },
                                                        {
                                                            onSuccess: () => {
                                                                setReviseDesc('');
                                                                setReviseNotes('');
                                                            },
                                                        }
                                                    )
                                                }
                                                className="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black"
                                            >
                                                Submit Version v{activeRecord.version_number + 1}
                                            </button>
                                        </div>
                                    )}
                                </div>
                            ) : (
                                <div className="rounded-xl bg-slate-900 border border-slate-800 p-10 text-center text-xs text-slate-400">
                                    Select an evidence artifact to preview.
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* SUBMIT NEW EVIDENCE */}
            {tab === 'submit' && (
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        createForm.post(route('portfolio.evidence.store'), {
                            onSuccess: () => {
                                createForm.reset('title', 'description', 'artifact_notes');
                                setTab('evidence');
                            },
                        });
                    }}
                    className="max-w-3xl rounded-xl bg-slate-900 border border-slate-800 p-6 space-y-4"
                >
                    <h2 className="text-sm font-bold text-white flex items-center gap-1.5">
                        <Plus className="w-4 h-4 text-indigo-400" /> Submit Digital Evidence Artifact
                    </h2>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <select
                            value={createForm.data.evidence_category}
                            onChange={(e) => createForm.setData('evidence_category', e.target.value)}
                            className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            {Object.entries(categories).map(([k, v]) => (
                                <option key={k} value={k}>
                                    {v}
                                </option>
                            ))}
                        </select>
                        <input
                            type="text"
                            required
                            placeholder="Source Activity (e.g. LAB-30, SOC-01, CAPSTONE-2026)"
                            value={createForm.data.source_activity}
                            onChange={(e) => createForm.setData('source_activity', e.target.value)}
                            className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                    </div>
                    <input
                        type="text"
                        required
                        placeholder="Evidence Title"
                        value={createForm.data.title}
                        onChange={(e) => createForm.setData('title', e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                    />
                    <textarea
                        required
                        rows={3}
                        placeholder="Description of demonstrated practical skill & verification steps..."
                        value={createForm.data.description}
                        onChange={(e) => createForm.setData('description', e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                    />
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <select
                            value={createForm.data.course_id}
                            onChange={(e) => createForm.setData('course_id', e.target.value)}
                            className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">Optional Course Link</option>
                            {courses.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.code} — {c.title}
                                </option>
                            ))}
                        </select>
                        <select
                            value={createForm.data.laboratory_id}
                            onChange={(e) => createForm.setData('laboratory_id', e.target.value)}
                            className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">Optional Lab Link</option>
                            {laboratories.map((l) => (
                                <option key={l.id} value={l.id}>
                                    {l.lab_code} — {l.title}
                                </option>
                            ))}
                        </select>
                        <select
                            value={createForm.data.competency_id}
                            onChange={(e) => createForm.setData('competency_id', e.target.value)}
                            className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">Map Competency</option>
                            {competencies.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.code} — {c.title}
                                </option>
                            ))}
                        </select>
                    </div>
                    <textarea
                        rows={3}
                        placeholder="Artifact findings / configuration / chain-of-custody notes (real keys/secrets are automatically redacted)..."
                        value={createForm.data.artifact_notes}
                        onChange={(e) => createForm.setData('artifact_notes', e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-slate-200"
                    />
                    <button type="submit" className="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black">
                        Submit Evidence &amp; Generate SHA-256 Digest
                    </button>
                </form>
            )}

            {/* COLLECTIONS */}
            {tab === 'collections' && (
                <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                    {!canManage && (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                colForm.post(route('portfolio.collections.store'), { onSuccess: () => colForm.reset() });
                            }}
                            className="xl:col-span-4 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3 h-fit"
                        >
                            <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                                <FolderPlus className="w-4 h-4 text-indigo-400" /> Create Portfolio Collection
                            </h3>
                            <input
                                type="text"
                                required
                                placeholder="Collection Title (e.g. Blue Team Capstone Binder)"
                                value={colForm.data.title}
                                onChange={(e) => colForm.setData('title', e.target.value)}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <textarea
                                rows={2}
                                placeholder="Collection purpose..."
                                value={colForm.data.description}
                                onChange={(e) => colForm.setData('description', e.target.value)}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <button type="submit" className="w-full px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-black">
                                Create Collection
                            </button>
                        </form>
                    )}

                    <div className={`${!canManage ? 'xl:col-span-8' : 'xl:col-span-12'} space-y-4`}>
                        {collections.map((col) => (
                            <div key={col.id} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <div className="flex flex-wrap justify-between gap-2">
                                    <div>
                                        <span className="font-mono text-xs text-indigo-300 mr-2">{col.collection_uid}</span>
                                        <strong className="text-sm text-white">{col.title}</strong>
                                        {col.description && <p className="text-xs text-slate-400 mt-0.5">{col.description}</p>}
                                    </div>
                                    <div className="flex gap-1.5">
                                        {(['pdf', 'word', 'json'] as const).map((fmt) => (
                                            <a
                                                key={fmt}
                                                href={route('portfolio.export', { format: fmt, collection_id: col.id, trainee_id: targetTrainee?.id })}
                                                className="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[11px] font-bold uppercase text-amber-300"
                                            >
                                                {fmt}
                                            </a>
                                        ))}
                                    </div>
                                </div>
                                <div className="space-y-1 text-xs">
                                    {col.evidence_records.map((er) => (
                                        <div key={er.id} className="p-2 rounded bg-slate-950 border border-slate-800 flex justify-between">
                                            <span>
                                                <span className="font-mono text-cyan-300 mr-2">{er.evidence_uid}</span>
                                                {er.title}
                                            </span>
                                            <span className="uppercase text-[10px] font-bold text-emerald-300">{er.assessment_status}</span>
                                        </div>
                                    ))}
                                </div>
                                {!canManage && records.length > 0 && (
                                    <div className="flex gap-2 pt-2 border-t border-slate-800">
                                        <select
                                            value={attachRecordId[col.id] || String(records[0].id)}
                                            onChange={(e) => setAttachRecordId({ ...attachRecordId, [col.id]: e.target.value })}
                                            className="flex-1 px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white"
                                        >
                                            {records.map((r) => (
                                                <option key={r.id} value={r.id}>
                                                    {r.evidence_uid} — {r.title}
                                                </option>
                                            ))}
                                        </select>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.post(route('portfolio.collections.items.store', col.id), {
                                                    evidence_record_id: Number(attachRecordId[col.id] || records[0].id),
                                                })
                                            }
                                            className="px-3 py-1.5 rounded bg-cyan-600 text-white text-xs font-bold"
                                        >
                                            + Add Artifact
                                        </button>
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {/* COMPETENCY MATRIX & EXPORTS */}
            {tab === 'export' && exportBundle && (
                <div className="space-y-5">
                    <div className="rounded-xl bg-slate-900 border border-slate-800 p-5 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 className="text-base font-black text-white">
                                Printable Practical Portfolio: {exportBundle.portfolio_meta.trainee_name} ({exportBundle.portfolio_meta.trainee_code})
                            </h2>
                            <p className="text-xs text-slate-400 mt-0.5">
                                {exportBundle.summary.approved_records} Approved Artifacts • {exportBundle.summary.demonstrated_skills_count} Demonstrated Skills •{' '}
                                {exportBundle.summary.outstanding_competencies_count} Outstanding Requirements
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {(['pdf', 'word', 'json'] as const).map((fmt) => (
                                <a
                                    key={fmt}
                                    href={route('portfolio.export', { format: fmt, trainee_id: targetTrainee?.id })}
                                    className="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black inline-flex items-center gap-1.5 uppercase"
                                >
                                    <Download className="w-3.5 h-3.5" /> Export {fmt === 'word' ? 'Editable Word' : fmt}
                                </a>
                            ))}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div className="rounded-xl bg-slate-900 border border-emerald-500/30 p-5 space-y-2">
                            <h3 className="text-sm font-bold text-emerald-300 flex items-center gap-1.5">
                                <CheckCircle2 className="w-4 h-4" /> Demonstrated Practical Skills ({exportBundle.demonstrated_practical_skills.length})
                            </h3>
                            {exportBundle.demonstrated_practical_skills.map((s) => (
                                <div key={s.code} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 text-xs">
                                    <strong className="text-white">{s.code}</strong> — {s.title}{' '}
                                    <span className="text-[10px] text-slate-400">({s.framework})</span>
                                </div>
                            ))}
                            {exportBundle.demonstrated_practical_skills.length === 0 && (
                                <div className="text-xs text-slate-400">No competencies approved yet.</div>
                            )}
                        </div>

                        <div className="rounded-xl bg-slate-900 border border-amber-500/30 p-5 space-y-2">
                            <h3 className="text-sm font-bold text-amber-300 flex items-center gap-1.5">
                                <AlertTriangle className="w-4 h-4" /> Outstanding Competency Requirements ({exportBundle.outstanding_competency_requirements.length})
                            </h3>
                            {exportBundle.outstanding_competency_requirements.map((s) => (
                                <div key={s.code} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 text-xs">
                                    <strong className="text-white">{s.code}</strong> — {s.title}{' '}
                                    <span className="text-[10px] text-slate-400">({s.framework})</span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            {/* INSTRUCTOR REVIEW QUEUE */}
            {tab === 'review' && canManage && (
                <div className="space-y-3">
                    {records.map((r) => {
                        const rf = reviewForms[r.id] || { decision: 'approved', comments: r.instructor_comments || '' };
                        return (
                            <div key={r.id} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <div className="flex flex-wrap justify-between text-xs">
                                    <div>
                                        <span className="font-mono text-indigo-300 mr-2">
                                            {r.evidence_uid} (v{r.version_number})
                                        </span>
                                        <strong className="text-white">{r.title}</strong>
                                        <span className="text-slate-400 ml-2">by {r.trainee?.user?.name}</span>
                                    </div>
                                    <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border ${statusColor(r.assessment_status)}`}>
                                        {r.assessment_status}
                                    </span>
                                </div>
                                <p className="text-xs text-slate-300">{r.description}</p>
                                <div className="grid grid-cols-1 md:grid-cols-12 gap-2">
                                    <select
                                        value={rf.decision}
                                        onChange={(e) => setReviewForms({ ...reviewForms, [r.id]: { ...rf, decision: e.target.value } })}
                                        className="md:col-span-3 px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white"
                                    >
                                        <option value="approved">Approve Evidence</option>
                                        <option value="correction_requested">Request Corrections</option>
                                        <option value="rejected">Reject Evidence</option>
                                    </select>
                                    <input
                                        type="text"
                                        value={rf.comments}
                                        onChange={(e) => setReviewForms({ ...reviewForms, [r.id]: { ...rf, comments: e.target.value } })}
                                        placeholder="Mandatory instructor assessment comment..."
                                        className="md:col-span-7 px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white"
                                    />
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(route('portfolio.evidence.review', r.id), {
                                                decision: rf.decision,
                                                comments: rf.comments,
                                            })
                                        }
                                        className="md:col-span-2 px-3 py-1.5 rounded bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black inline-flex items-center justify-center gap-1"
                                    >
                                        <FileCheck2 className="w-3.5 h-3.5" /> Submit
                                    </button>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}
        </AuthenticatedLayout>
    );
}
