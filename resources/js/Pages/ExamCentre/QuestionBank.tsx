import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    Database,
    Plus,
    Upload,
    Download,
    CheckCircle2,
    AlertTriangle,
    FolderTree,
    Search,
} from 'lucide-react';

interface Category {
    id: number;
    name: string;
    slug: string;
    description: string | null;
}

interface QuestionItem {
    id: number;
    question_uid: string;
    subject_name: string;
    topic: string;
    question_type: string;
    difficulty: string;
    question_text: string;
    marks: number;
    status: string;
    version_number: number;
    category?: { id: number; name: string } | null;
    options?: Array<{ id: number; label: string; option_text: string; is_correct: boolean }>;
}

interface Props {
    initialTab?: string;
    questions: QuestionItem[];
    categories: Category[];
    competencies: Array<{ id: number; code: string; title: string }>;
    laboratories: Array<{ id: number; lab_code: string; title: string; lab_type: string }>;
    questionTypes: Record<string, string>;
    filters: { category_id: string | number; status: string; type: string; q: string };
}

interface CsvPreviewResult {
    headers_valid: boolean;
    total_rows: number;
    valid_count: number;
    error_count: number;
    duplicate_count: number;
    valid_rows: Array<Record<string, unknown>>;
    errors: Array<{ row: number; message: string }>;
    duplicates: Array<{ row: number; question_text: string }>;
}

export default function QuestionBank({
    initialTab = 'bank',
    questions,
    categories,
    competencies,
    laboratories,
    questionTypes,
    filters,
}: Props) {
    const [tab, setTab] = useState<'bank' | 'create' | 'csv' | 'categories'>(
        (initialTab as 'bank' | 'create' | 'csv' | 'categories') || 'bank'
    );
    const [searchText, setSearchText] = useState(filters.q || '');
    const [filterType, setFilterType] = useState(filters.type || '');
    const [filterStatus, setFilterStatus] = useState(filters.status || '');

    const catForm = useForm({ name: '', description: '' });

    const [qType, setQType] = useState('single_mcq');
    const [qForm, setQForm] = useState({
        category_id: categories[0]?.id ? String(categories[0].id) : '',
        subject_name: 'Network Security',
        topic: 'Packet Analysis',
        difficulty: 'Intermediate',
        learning_outcome: '',
        competency_id: '',
        question_text: '',
        reading_passage: '',
        explanation: '',
        marks: '2',
        status: 'published',
        allow_option_shuffle: true,
        options: [
            { text: '', is_correct: true },
            { text: '', is_correct: false },
            { text: '', is_correct: false },
            { text: '', is_correct: false },
        ],
        numerical_value: '443',
        numerical_tolerance: '0',
        accepted_answers: '',
        matching_json: '{"DNS":"53","HTTPS":"443"}',
        sequence_text: 'Preparation\nIdentification\nContainment\nEradication',
        laboratory_id: laboratories[0]?.id ? String(laboratories[0].id) : '',
        cyberchef_input: 'GregCyberLab',
        cyberchef_expected: 'R3JlZ0N5YmVyTGFi',
    });

    const [csvText, setCsvText] = useState(
        'exam_title,duration_minutes,category,subject_name,question_text,option_1,option_2,option_3,option_4,correct_option_index,points,image_path,reading_passage\n' +
            '"Cyber Foundations",45,"Network Security","TCP/IP","Which protocol resolves IPv4 addresses to MAC addresses on a local LAN?","ARP","DNS","SMTP","SNMP",1,2,"",""'
    );
    const [csvPreview, setCsvPreview] = useState<CsvPreviewResult | null>(null);
    const [csvMessage, setCsvMessage] = useState<string>('');
    const [csvBusy, setCsvBusy] = useState(false);

    const applyFilters = () => {
        router.get(
            route('exams.questions.index'),
            { q: searchText, type: filterType, status: filterStatus },
            { preserveState: true }
        );
    };

    const submitQuestion = (e: React.FormEvent) => {
        e.preventDefault();
        let answer_key: Record<string, any> = {};
        let config: Record<string, any> = {};

        if (qType === 'numerical') {
            answer_key = {
                value: parseFloat(qForm.numerical_value || '0'),
                tolerance: parseFloat(qForm.numerical_tolerance || '0'),
            };
        } else if (['short_answer', 'fill_blank', 'simulated_terminal'].includes(qType)) {
            answer_key = {
                accepted: qForm.accepted_answers
                    .split('\n')
                    .map((s) => s.trim())
                    .filter(Boolean),
            };
        } else if (['matching', 'drag_classification', 'image_labeling', 'network_topology'].includes(qType)) {
            try {
                const parsed = JSON.parse(qForm.matching_json);
                answer_key = { mapping: parsed };
                config = { left_items: Object.keys(parsed), right_targets: Object.values(parsed) };
            } catch {
                answer_key = { mapping: {} };
            }
        } else if (qType === 'ordering') {
            const seq = qForm.sequence_text
                .split('\n')
                .map((s) => s.trim())
                .filter(Boolean);
            answer_key = { sequence: seq };
            config = { items: [...seq].reverse() };
        } else if (qType === 'practical_lab') {
            config = { laboratory_id: Number(qForm.laboratory_id) };
        } else if (qType === 'cyberchef_recipe') {
            config = {
                laboratory_id: Number(qForm.laboratory_id),
                input_data: qForm.cyberchef_input,
            };
            answer_key = { expected_output: qForm.cyberchef_expected };
        }

        router.post(
            route('exams.questions.store'),
            {
                category_id: qForm.category_id || null,
                subject_name: qForm.subject_name,
                topic: qForm.topic,
                question_type: qType,
                difficulty: qForm.difficulty,
                learning_outcome: qForm.learning_outcome || null,
                competency_id: qForm.competency_id || null,
                question_text: qForm.question_text,
                reading_passage: qForm.reading_passage || null,
                explanation: qForm.explanation || null,
                marks: parseFloat(qForm.marks || '1'),
                status: qForm.status,
                allow_option_shuffle: qForm.allow_option_shuffle,
                options: qForm.options,
                answer_key,
                config,
            },
            {
                onSuccess: () => {
                    setQForm({ ...qForm, question_text: '', explanation: '' });
                    setTab('bank');
                },
            }
        );
    };

    const runCsvPreview = async () => {
        setCsvBusy(true);
        setCsvMessage('');
        try {
            const { data } = await axios.post(route('exams.questions.import.preview'), { csv_text: csvText });
            setCsvPreview(data);
        } catch {
            setCsvMessage('Failed to validate CSV payload.');
        } finally {
            setCsvBusy(false);
        }
    };

    const handleCsvFileUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const text = await file.text();
        setCsvText(text);
    };

    const commitCsv = async () => {
        if (!csvPreview || csvPreview.valid_rows.length === 0) return;
        setCsvBusy(true);
        try {
            const { data } = await axios.post(route('exams.questions.import.commit'), {
                valid_rows: csvPreview.valid_rows,
                status: 'published',
            });
            setCsvMessage(`Imported ${data.imported_count} validated question(s) into the Question Bank.`);
            setCsvPreview(null);
            router.reload({ only: ['questions', 'categories'] });
        } catch {
            setCsvMessage('Error committing CSV import.');
        } finally {
            setCsvBusy(false);
        }
    };

    const changeStatus = (q: QuestionItem, status: string) => {
        router.put(route('exams.questions.status', q.id), { status });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <Database className="w-5 h-5 text-amber-400" />
                            Comprehensive Question Bank &amp; Greg CSV Engine
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            22 Cybersecurity Question Types • Versioned Workflow (Draft → Review → Approved → Published) • Greg CSV Import/Export
                        </p>
                    </div>
                    <a
                        href={route('exams.questions.export.csv')}
                        className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-bold text-emerald-300 inline-flex items-center gap-1.5"
                    >
                        <Download className="w-3.5 h-3.5" />
                        Export Greg CSV
                    </a>
                </div>
            }
        >
            <Head title="Exam Question Bank" />

            <div className="flex flex-wrap gap-2 mb-5">
                {[
                    { id: 'bank', label: `Question Bank (${questions.length})`, icon: Database },
                    { id: 'create', label: 'Author New Question', icon: Plus },
                    { id: 'csv', label: 'Greg CSV Bulk Import', icon: Upload },
                    { id: 'categories', label: `Examination Categories (${categories.length})`, icon: FolderTree },
                ].map((t) => {
                    const Icon = t.icon;
                    return (
                        <button
                            key={t.id}
                            type="button"
                            onClick={() => setTab(t.id as typeof tab)}
                            className={`px-3.5 py-2 rounded-lg text-xs font-bold flex items-center gap-1.5 border transition ${
                                tab === t.id
                                    ? 'bg-amber-500/20 text-amber-300 border-amber-500/50'
                                    : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'
                            }`}
                        >
                            <Icon className="w-3.5 h-3.5" />
                            {t.label}
                        </button>
                    );
                })}
            </div>

            {tab === 'bank' && (
                <div className="space-y-4">
                    <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 flex flex-wrap gap-3 items-center">
                        <div className="flex-1 min-w-[200px] relative">
                            <Search className="w-3.5 h-3.5 text-slate-500 absolute left-3 top-2.5" />
                            <input
                                type="text"
                                value={searchText}
                                onChange={(e) => setSearchText(e.target.value)}
                                placeholder="Search UID, subject, or question stem..."
                                className="w-full pl-8 pr-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                        <select
                            value={filterType}
                            onChange={(e) => setFilterType(e.target.value)}
                            className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">All 22 Question Types</option>
                            {Object.entries(questionTypes).map(([k, v]) => (
                                <option key={k} value={k}>
                                    {v}
                                </option>
                            ))}
                        </select>
                        <select
                            value={filterStatus}
                            onChange={(e) => setFilterStatus(e.target.value)}
                            className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">All States</option>
                            {['draft', 'under_review', 'approved', 'published', 'archived'].map((s) => (
                                <option key={s} value={s}>
                                    {s}
                                </option>
                            ))}
                        </select>
                        <button
                            type="button"
                            onClick={applyFilters}
                            className="px-3.5 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold"
                        >
                            Filter
                        </button>
                    </div>

                    <div className="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="w-full text-xs text-left">
                                <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                                    <tr>
                                        <th className="px-4 py-2.5">UID</th>
                                        <th className="px-4 py-2.5">Type &amp; Subject</th>
                                        <th className="px-4 py-2.5">Question Stem</th>
                                        <th className="px-4 py-2.5">Marks</th>
                                        <th className="px-4 py-2.5">Workflow State</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-800">
                                    {questions.map((q) => (
                                        <tr key={q.id} className="hover:bg-slate-800/40">
                                            <td className="px-4 py-3 font-mono text-amber-300 whitespace-nowrap">
                                                {q.question_uid}
                                                <div className="text-[10px] text-slate-500">v{q.version_number}</div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="font-bold text-cyan-300">{questionTypes[q.question_type] || q.question_type}</div>
                                                <div className="text-[11px] text-slate-400">
                                                    {q.subject_name} • {q.difficulty}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-slate-200 max-w-md">{q.question_text}</td>
                                            <td className="px-4 py-3 font-bold text-white">{q.marks}</td>
                                            <td className="px-4 py-3">
                                                <select
                                                    value={q.status}
                                                    onChange={(e) => changeStatus(q, e.target.value)}
                                                    className="px-2 py-1 rounded bg-slate-950 border border-slate-700 text-[11px] font-bold text-emerald-300"
                                                >
                                                    {['draft', 'under_review', 'approved', 'published', 'archived'].map((s) => (
                                                        <option key={s} value={s}>
                                                            {s}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>
                                        </tr>
                                    ))}
                                    {questions.length === 0 && (
                                        <tr>
                                            <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                                                No questions found. Use "Author New Question" or "Greg CSV Bulk Import".
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            )}

            {tab === 'create' && (
                <form onSubmit={submitQuestion} className="rounded-xl bg-slate-900 border border-slate-800 p-6 space-y-4">
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-1">Question Type (22 Supported)</label>
                            <select
                                value={qType}
                                onChange={(e) => setQType(e.target.value)}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                {Object.entries(questionTypes).map(([k, v]) => (
                                    <option key={k} value={k}>
                                        {v}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-1">Category</label>
                            <select
                                value={qForm.category_id}
                                onChange={(e) => setQForm({ ...qForm, category_id: e.target.value })}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="">Uncategorized</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-1">Difficulty (Author-Assigned)</label>
                            <select
                                value={qForm.difficulty}
                                onChange={(e) => setQForm({ ...qForm, difficulty: e.target.value })}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="Foundation">Foundation</option>
                                <option value="Intermediate">Intermediate</option>
                                <option value="Advanced">Advanced</option>
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-1">Subject Name</label>
                            <input
                                type="text"
                                required
                                value={qForm.subject_name}
                                onChange={(e) => setQForm({ ...qForm, subject_name: e.target.value })}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-1">Topic / Competency</label>
                            <select
                                value={qForm.competency_id}
                                onChange={(e) => setQForm({ ...qForm, competency_id: e.target.value })}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="">Optional LMS Competency Link</option>
                                {competencies.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.code} — {c.title}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1">Marks</label>
                                <input
                                    type="number"
                                    step="0.5"
                                    min="0.5"
                                    value={qForm.marks}
                                    onChange={(e) => setQForm({ ...qForm, marks: e.target.value })}
                                    className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1">Initial State</label>
                                <select
                                    value={qForm.status}
                                    onChange={(e) => setQForm({ ...qForm, status: e.target.value })}
                                    className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                >
                                    {['draft', 'under_review', 'approved', 'published'].map((s) => (
                                        <option key={s} value={s}>
                                            {s}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-300 mb-1">Question Prompt / Stem</label>
                        <textarea
                            required
                            rows={3}
                            value={qForm.question_text}
                            onChange={(e) => setQForm({ ...qForm, question_text: e.target.value })}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            placeholder="Enter the examination question prompt..."
                        />
                    </div>

                    {['reading_passage', 'scenario', 'code_interpretation', 'packet_analysis', 'security_log_analysis'].includes(qType) && (
                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-1">Reading Passage / Code / Synthetic Log Exhibit</label>
                            <textarea
                                rows={3}
                                value={qForm.reading_passage}
                                onChange={(e) => setQForm({ ...qForm, reading_passage: e.target.value })}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-cyan-200"
                            />
                        </div>
                    )}

                    {['single_mcq', 'multiple_response', 'true_false', 'scenario', 'reading_passage', 'code_interpretation', 'packet_analysis', 'security_log_analysis'].includes(qType) && (
                        <div className="space-y-2">
                            <div className="text-xs font-bold text-amber-300">Answer Options (check correct option(s))</div>
                            {qForm.options.map((opt, idx) => (
                                <div key={idx} className="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        checked={opt.is_correct}
                                        onChange={(e) => {
                                            const next = qForm.options.map((o, i) =>
                                                qType === 'single_mcq' || qType === 'true_false'
                                                    ? { ...o, is_correct: i === idx }
                                                    : i === idx
                                                    ? { ...o, is_correct: e.target.checked }
                                                    : o
                                            );
                                            setQForm({ ...qForm, options: next });
                                        }}
                                    />
                                    <span className="text-xs font-mono text-slate-400 w-5">{String.fromCharCode(65 + idx)}.</span>
                                    <input
                                        type="text"
                                        value={opt.text}
                                        onChange={(e) => {
                                            const next = [...qForm.options];
                                            next[idx] = { ...next[idx], text: e.target.value };
                                            setQForm({ ...qForm, options: next });
                                        }}
                                        placeholder={`Option ${idx + 1}`}
                                        className="flex-1 px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                    />
                                </div>
                            ))}
                        </div>
                    )}

                    {qType === 'numerical' && (
                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1">Expected Numeric Value</label>
                                <input
                                    type="number"
                                    step="any"
                                    value={qForm.numerical_value}
                                    onChange={(e) => setQForm({ ...qForm, numerical_value: e.target.value })}
                                    className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1">Tolerance (±)</label>
                                <input
                                    type="number"
                                    step="any"
                                    value={qForm.numerical_tolerance}
                                    onChange={(e) => setQForm({ ...qForm, numerical_tolerance: e.target.value })}
                                    className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                />
                            </div>
                        </div>
                    )}

                    {['short_answer', 'fill_blank', 'simulated_terminal'].includes(qType) && (
                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-1">Accepted Answers / Commands (one per line)</label>
                            <textarea
                                rows={3}
                                value={qForm.accepted_answers}
                                onChange={(e) => setQForm({ ...qForm, accepted_answers: e.target.value })}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-emerald-300"
                                placeholder="dig @192.0.2.10 intranet.example A"
                            />
                        </div>
                    )}

                    {['matching', 'drag_classification', 'image_labeling', 'network_topology'].includes(qType) && (
                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-1">Expected Key-Target Mapping JSON</label>
                            <textarea
                                rows={3}
                                value={qForm.matching_json}
                                onChange={(e) => setQForm({ ...qForm, matching_json: e.target.value })}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-amber-200"
                            />
                        </div>
                    )}

                    {qType === 'ordering' && (
                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-1">Correct Sequence (one step per line, top to bottom)</label>
                            <textarea
                                rows={4}
                                value={qForm.sequence_text}
                                onChange={(e) => setQForm({ ...qForm, sequence_text: e.target.value })}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                    )}

                    {['practical_lab', 'cyberchef_recipe'].includes(qType) && (
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1">Linked Laboratory / CyberChef Exercise</label>
                                <select
                                    value={qForm.laboratory_id}
                                    onChange={(e) => setQForm({ ...qForm, laboratory_id: e.target.value })}
                                    className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                >
                                    {laboratories.map((l) => (
                                        <option key={l.id} value={l.id}>
                                            {l.lab_code} — {l.title}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            {qType === 'cyberchef_recipe' && (
                                <>
                                    <div>
                                        <label className="block text-xs font-bold text-slate-300 mb-1">Approved Synthetic Input</label>
                                        <input
                                            type="text"
                                            value={qForm.cyberchef_input}
                                            onChange={(e) => setQForm({ ...qForm, cyberchef_input: e.target.value })}
                                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-white"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-bold text-slate-300 mb-1">Expected Output</label>
                                        <input
                                            type="text"
                                            value={qForm.cyberchef_expected}
                                            onChange={(e) => setQForm({ ...qForm, cyberchef_expected: e.target.value })}
                                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-emerald-300"
                                        />
                                    </div>
                                </>
                            )}
                        </div>
                    )}

                    <div className="flex justify-end">
                        <button
                            type="submit"
                            className="px-5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black"
                        >
                            Save Versioned Question
                        </button>
                    </div>
                </form>
            )}

            {tab === 'csv' && (
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-6 space-y-4">
                    <div className="text-xs text-slate-300">
                        <strong className="text-amber-300">Greg CSV Format Supported:</strong>{' '}
                        <code className="text-cyan-300">
                            exam_title,duration_minutes,category,subject_name,question_text,option_1,option_2,option_3,option_4,correct_option_index,points,image_path,reading_passage
                        </code>
                        <div className="text-[11px] text-slate-400 mt-1">
                            Validates <code>correct_option_index</code> (1–4), detects duplicates, neutralizes spreadsheet formulas, and previews row-specific errors before importing.
                        </div>
                    </div>

                    <div className="flex items-center gap-3">
                        <input type="file" accept=".csv,.txt" onChange={handleCsvFileUpload} className="text-xs text-slate-300" />
                    </div>

                    <textarea
                        rows={7}
                        value={csvText}
                        onChange={(e) => setCsvText(e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-[11px] text-slate-200"
                    />

                    <div className="flex items-center gap-3">
                        <button
                            type="button"
                            disabled={csvBusy}
                            onClick={runCsvPreview}
                            className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold disabled:opacity-50"
                        >
                            1. Validate &amp; Preview CSV
                        </button>
                        {csvPreview && csvPreview.valid_count > 0 && (
                            <button
                                type="button"
                                disabled={csvBusy}
                                onClick={commitCsv}
                                className="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold disabled:opacity-50"
                            >
                                2. Commit {csvPreview.valid_count} Valid Question(s)
                            </button>
                        )}
                    </div>

                    {csvMessage && (
                        <div className="p-3 rounded-lg bg-emerald-950/60 border border-emerald-600/40 text-xs text-emerald-200 flex items-center gap-2">
                            <CheckCircle2 className="w-4 h-4 text-emerald-400" />
                            {csvMessage}
                        </div>
                    )}

                    {csvPreview && (
                        <div className="rounded-lg bg-slate-950 border border-slate-800 p-4 space-y-3 text-xs">
                            <div className="flex flex-wrap gap-4 font-bold">
                                <span className="text-slate-300">Total Rows: {csvPreview.total_rows}</span>
                                <span className="text-emerald-400">Valid: {csvPreview.valid_count}</span>
                                <span className="text-rose-400">Errors: {csvPreview.error_count}</span>
                                <span className="text-amber-400">Duplicates: {csvPreview.duplicate_count}</span>
                            </div>
                            {csvPreview.errors.length > 0 && (
                                <div className="space-y-1">
                                    {csvPreview.errors.map((err, i) => (
                                        <div key={i} className="text-rose-300 flex items-center gap-1.5">
                                            <AlertTriangle className="w-3.5 h-3.5 shrink-0" />
                                            Row {err.row}: {err.message}
                                        </div>
                                    ))}
                                </div>
                            )}
                            {csvPreview.duplicates.length > 0 && (
                                <div className="space-y-1 text-amber-300">
                                    {csvPreview.duplicates.map((dup, i) => (
                                        <div key={i}>
                                            Duplicate skipped (Row {dup.row}): {dup.question_text}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}
                </div>
            )}

            {tab === 'categories' && (
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            catForm.post(route('exams.categories.store'), { onSuccess: () => catForm.reset() });
                        }}
                        className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3"
                    >
                        <h3 className="text-sm font-bold text-white">Create Examination Category</h3>
                        <input
                            type="text"
                            required
                            placeholder="Category Name (e.g. Digital Forensics)"
                            value={catForm.data.name}
                            onChange={(e) => catForm.setData('name', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <textarea
                            rows={2}
                            placeholder="Description..."
                            value={catForm.data.description}
                            onChange={(e) => catForm.setData('description', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <button
                            type="submit"
                            className="w-full px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black"
                        >
                            Save Category
                        </button>
                    </form>

                    <div className="lg:col-span-2 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-2">
                        <h3 className="text-sm font-bold text-white mb-3">Active Examination Categories</h3>
                        {categories.map((c) => (
                            <div key={c.id} className="p-3 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between">
                                <div>
                                    <div className="text-xs font-bold text-white">{c.name}</div>
                                    {c.description && <div className="text-[11px] text-slate-400">{c.description}</div>}
                                </div>
                                <span className="text-[10px] font-mono text-slate-500">{c.slug}</span>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
