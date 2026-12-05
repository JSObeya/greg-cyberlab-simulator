import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Save, Trash2, ArrowUp, ArrowDown, Plus } from 'lucide-react';

const BLOCK_TYPES = [
    { type: 'heading', label: 'Heading' },
    { type: 'rich_text', label: 'Rich Text' },
    { type: 'image', label: 'Image' },
    { type: 'video', label: 'Video' },
    { type: 'audio', label: 'Audio' },
    { type: 'pdf_document', label: 'PDF Document' },
    { type: 'word_document', label: 'Downloadable Word Doc' },
    { type: 'code_snippet', label: 'Code Snippet' },
    { type: 'terminal_example', label: 'Simulated Terminal Example' },
    { type: 'table', label: 'Table' },
    { type: 'diagram', label: 'Diagram' },
    { type: 'warning_notice', label: 'Warning / Safety Notice' },
    { type: 'learning_objective', label: 'Learning Objective' },
    { type: 'knowledge_check', label: 'Knowledge Check' },
    { type: 'interactive_question', label: 'Interactive Question' },
    { type: 'practical_lab_link', label: 'Practical Lab Link' },
    { type: 'cyberchef_link', label: 'CyberChef Exercise Link' },
    { type: 'assignment_link', label: 'Assignment Link' },
    { type: 'external_reference', label: 'External Reference' },
    { type: 'lesson_summary', label: 'Lesson Summary' },
];

export default function LmsLessonBuilder({ course, lesson, laboratories, assignments, resources }: any) {
    const [moduleId, setModuleId] = useState(lesson?.lms_module_id || course.modules?.[0]?.id || '');
    const [title, setTitle] = useState(lesson?.title || '');
    const [summary, setSummary] = useState(lesson?.summary || '');
    const [minutes, setMinutes] = useState(lesson?.estimated_minutes || 25);
    const [blocks, setBlocks] = useState<any[]>(lesson?.blocks_json || [
        { id: 'blk-1', type: 'learning_objective', title: 'Lesson Objective', content: 'Explain defensive cybersecurity controls.' },
    ]);

    const addBlock = (type: string) => {
        setBlocks((prev) => [
            ...prev,
            {
                id: `blk-${Date.now()}`,
                type,
                title: BLOCK_TYPES.find((b) => b.type === type)?.label || type,
                content: '',
                options: type === 'knowledge_check' || type === 'interactive_question' ? ['Option A', 'Option B'] : undefined,
                correct_answer: type === 'knowledge_check' || type === 'interactive_question' ? 'Option A' : undefined,
            },
        ]);
    };

    const moveBlock = (idx: number, dir: -1 | 1) => {
        const target = idx + dir;
        if (target < 0 || target >= blocks.length) return;
        const copy = [...blocks];
        [copy[idx], copy[target]] = [copy[target], copy[idx]];
        setBlocks(copy);
    };

    const saveLesson = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(route('lms.lessons.save', course.id), {
            id: lesson?.id || null,
            lms_module_id: moduleId,
            title,
            summary,
            estimated_minutes: minutes,
            is_published: true,
            completion_rules: { required_activities: ['reviewed_content'], min_knowledge_check_score: blocks.some((b) => b.type === 'knowledge_check') ? 70 : 0 },
            blocks,
        });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Lesson Block Builder — {course.code}: {course.title}</h2>}>
            <Head title="Lesson Block Builder — Cybersecurity LMS" />

            <form onSubmit={saveLesson} className="grid grid-cols-1 lg:grid-cols-4 gap-4 text-xs">
                <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                    <div className="font-black text-amber-300">20 Content Blocks (Click or Drag)</div>
                    <div className="grid grid-cols-1 gap-1 max-h-[65vh] overflow-y-auto">
                        {BLOCK_TYPES.map((b) => (
                            <button
                                key={b.type}
                                type="button"
                                draggable
                                onDragStart={(e) => e.dataTransfer.setData('text/plain', b.type)}
                                onClick={() => addBlock(b.type)}
                                className="px-2.5 py-1.5 rounded-lg bg-slate-950 hover:bg-slate-800 border border-slate-800 text-left text-cyan-200 font-semibold flex items-center justify-between"
                            >
                                <span>{b.label}</span>
                                <Plus className="w-3 h-3 text-cyan-400" />
                            </button>
                        ))}
                    </div>
                </div>

                <div
                    onDragOver={(e) => e.preventDefault()}
                    onDrop={(e) => {
                        e.preventDefault();
                        const t = e.dataTransfer.getData('text/plain');
                        if (t) addBlock(t);
                    }}
                    className="lg:col-span-3 space-y-4"
                >
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 grid grid-cols-1 md:grid-cols-3 gap-3">
                        <select required value={moduleId} onChange={(e) => setModuleId(e.target.value)} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5">
                            {(course.modules || []).map((m: any) => <option key={m.id} value={m.id}>{m.title}</option>)}
                        </select>
                        <input required placeholder="Lesson Title" value={title} onChange={(e) => setTitle(e.target.value)} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                        <input type="number" min={5} value={minutes} onChange={(e) => setMinutes(Number(e.target.value))} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" placeholder="Duration (mins)" />
                        <input placeholder="Lesson summary..." value={summary} onChange={(e) => setSummary(e.target.value)} className="md:col-span-3 bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                    </div>

                    <div className="space-y-3">
                        {blocks.map((blk, idx) => (
                            <div key={blk.id || idx} className="p-3.5 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                                <div className="flex items-center justify-between">
                                    <span className="px-2 py-0.5 rounded bg-cyan-950 text-cyan-300 font-mono text-[10px] font-black uppercase">{blk.type}</span>
                                    <div className="flex items-center gap-1">
                                        <button type="button" onClick={() => moveBlock(idx, -1)} className="p-1 rounded bg-slate-800 text-slate-300"><ArrowUp className="w-3 h-3" /></button>
                                        <button type="button" onClick={() => moveBlock(idx, 1)} className="p-1 rounded bg-slate-800 text-slate-300"><ArrowDown className="w-3 h-3" /></button>
                                        <button type="button" onClick={() => setBlocks(blocks.filter((_, i) => i !== idx))} className="p-1 rounded bg-rose-950 text-rose-300"><Trash2 className="w-3 h-3" /></button>
                                    </div>
                                </div>
                                <input
                                    placeholder="Block heading / title"
                                    value={blk.title || ''}
                                    onChange={(e) => setBlocks(blocks.map((b, i) => (i === idx ? { ...b, title: e.target.value } : b)))}
                                    className="w-full bg-slate-950 border border-slate-700 rounded px-2 py-1"
                                />
                                <textarea
                                    rows={2}
                                    placeholder="Block content (HTML sanitized server-side) / URL / code / question prompt..."
                                    value={blk.content || ''}
                                    onChange={(e) => setBlocks(blocks.map((b, i) => (i === idx ? { ...b, content: e.target.value } : b)))}
                                    className="w-full bg-slate-950 border border-slate-700 rounded px-2 py-1 font-mono text-[11px]"
                                />
                                {(blk.type === 'knowledge_check' || blk.type === 'interactive_question') && (
                                    <div className="grid grid-cols-2 gap-2">
                                        <input
                                            placeholder="Options (comma-separated)"
                                            value={(blk.options || []).join(', ')}
                                            onChange={(e) => setBlocks(blocks.map((b, i) => (i === idx ? { ...b, options: e.target.value.split(',').map((s) => s.trim()) } : b)))}
                                            className="bg-slate-950 border border-slate-700 rounded px-2 py-1"
                                        />
                                        <input
                                            placeholder="Exact correct answer"
                                            value={blk.correct_answer || ''}
                                            onChange={(e) => setBlocks(blocks.map((b, i) => (i === idx ? { ...b, correct_answer: e.target.value } : b)))}
                                            className="bg-slate-950 border border-slate-700 rounded px-2 py-1"
                                        />
                                    </div>
                                )}
                                {(blk.type === 'practical_lab_link' || blk.type === 'cyberchef_link') && (
                                    <select
                                        value={blk.reference_id || ''}
                                        onChange={(e) => setBlocks(blocks.map((b, i) => (i === idx ? { ...b, reference_id: Number(e.target.value) } : b)))}
                                        className="w-full bg-slate-950 border border-slate-700 rounded px-2 py-1"
                                    >
                                        <option value="">Select linked Laboratory / CyberChef Exercise...</option>
                                        {(laboratories || []).map((l: any) => <option key={l.id} value={l.id}>{l.lab_code}: {l.title}</option>)}
                                    </select>
                                )}
                            </div>
                        ))}
                    </div>

                    <div className="flex items-center justify-between">
                        <Link href={route('lms.admin.courses')} className="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 font-bold">Back to Courses</Link>
                        <button type="submit" className="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-black inline-flex items-center gap-1.5">
                            <Save className="w-4 h-4" /> Save &amp; Publish Lesson
                        </button>
                    </div>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
