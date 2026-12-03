import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Printer, FileDown, ArrowLeft } from 'lucide-react';

export default function Broadsheet({
    cohort,
    laboratories = [],
    rows = [],
    generatedAt,
}: PageProps<{
    cohort: any;
    laboratories: any[];
    rows: any[];
    generatedAt: string;
}>) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3 print:hidden">
                    <div className="flex items-center gap-3">
                        <Link href={route('reports.index')} className="p-2 rounded-lg bg-slate-900 border border-slate-800 text-slate-300">
                            <ArrowLeft className="w-4 h-4" />
                        </Link>
                        <div>
                            <h1 className="text-lg font-black text-white">Examination Broadsheet — {cohort.code}</h1>
                            <p className="text-xs text-slate-400">{cohort.name} • Competency Threshold: {cohort.competency_threshold}%</p>
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        <button type="button" onClick={() => window.print()} className="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold flex items-center gap-1.5">
                            <Printer className="w-4 h-4" /> Print Broadsheet
                        </button>
                        <a href={route('reports.broadsheet.pdf', cohort.id)} className="px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold flex items-center gap-1.5">
                            <FileDown className="w-4 h-4" /> Download Official PDF
                        </a>
                    </div>
                </div>
            }
        >
            <Head title={`Broadsheet ${cohort.code}`} />

            <div className="p-6 rounded-2xl bg-white text-slate-900 shadow-2xl space-y-5">
                <div className="border-b-2 border-slate-900 pb-4 flex items-center justify-between">
                    <div className="flex items-center gap-3">
                        <img src="/images/logo.png" alt="Greg & Co. ICT Hub" className="h-12 w-auto" />
                        <div>
                            <h2 className="text-lg font-black text-slate-900">GREG &amp; CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR</h2>
                            <p className="text-xs font-semibold text-slate-600">Greg &amp; Co. ICT Hub — Official Practical Examination Broadsheet</p>
                        </div>
                    </div>
                    <div className="text-right text-xs text-slate-600">
                        <div><strong>Cohort:</strong> {cohort.name} ({cohort.code})</div>
                        <div><strong>Assessor:</strong> {cohort.instructor?.user?.name || 'Unassigned'}</div>
                        <div><strong>Generated:</strong> {generatedAt}</div>
                    </div>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full border-collapse text-xs">
                        <thead>
                            <tr className="bg-slate-100">
                                <th className="border border-slate-300 p-2 text-left">#</th>
                                <th className="border border-slate-300 p-2 text-left">Trainee Code</th>
                                <th className="border border-slate-300 p-2 text-left">Trainee Name</th>
                                {laboratories.map((lab) => (
                                    <th key={lab.id} className="border border-slate-300 p-2 text-center font-mono">{lab.lab_code}</th>
                                ))}
                                <th className="border border-slate-300 p-2 text-center">Overall %</th>
                                <th className="border border-slate-300 p-2 text-center">Competency Verdict</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((r, idx) => (
                                <tr key={r.trainee_code}>
                                    <td className="border border-slate-300 p-2">{idx + 1}</td>
                                    <td className="border border-slate-300 p-2 font-mono">{r.trainee_code}</td>
                                    <td className="border border-slate-300 p-2 font-bold">{r.name}</td>
                                    {laboratories.map((lab) => {
                                        const sc = r.scores?.[lab.lab_code];
                                        return (
                                            <td key={lab.id} className="border border-slate-300 p-2 text-center font-mono">
                                                {sc ? `${sc.percentage}%` : '—'}
                                            </td>
                                        );
                                    })}
                                    <td className="border border-slate-300 p-2 text-center font-black">{r.overall_percentage}%</td>
                                    <td className={`border border-slate-300 p-2 text-center font-black ${r.verdict === 'COMPETENT' ? 'text-emerald-700' : 'text-red-700'}`}>
                                        {r.verdict}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
