import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Award, Printer, ShieldAlert, RefreshCw, ExternalLink } from 'lucide-react';

export default function LmsCertificates({ certificates, courses, trainees, canManage }: any) {
    const [form, setForm] = useState({ trainee_id: trainees[0]?.id || '', course_id: courses[0]?.id || '', certificate_type: 'course_completion', title: 'Certificate of Practical Cybersecurity Completion', signatory_name: 'Director of Cybersecurity Training', signatory_title: 'Greg & Co. ICT Hub' });
    const [printCert, setPrintCert] = useState<any | null>(null);

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Certificates &amp; Offline QR Verification</h2>}>
            <Head title="Certificates — Cybersecurity LMS" />

            <div className="space-y-6 text-xs">
                {canManage && (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.post(route('lms.certificates.issue'), form);
                        }}
                        className="p-4 rounded-xl bg-slate-900 border border-slate-800 grid grid-cols-1 md:grid-cols-5 gap-2.5"
                    >
                        <select value={form.trainee_id} onChange={(e) => setForm({ ...form, trainee_id: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5">
                            {trainees.map((t: any) => <option key={t.id} value={t.id}>{t.user?.name} ({t.trainee_code})</option>)}
                        </select>
                        <select value={form.course_id} onChange={(e) => setForm({ ...form, course_id: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5">
                            {courses.map((c: any) => <option key={c.id} value={c.id}>{c.code}: {c.title}</option>)}
                        </select>
                        <select value={form.certificate_type} onChange={(e) => setForm({ ...form, certificate_type: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5">
                            <option value="course_completion">Course Completion</option>
                            <option value="competency">Practical Competency</option>
                        </select>
                        <input required placeholder="Certificate Title" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <button type="submit" className="rounded bg-emerald-600 text-white font-black">Issue Certificate</button>
                    </form>
                )}

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    {certificates.map((cert: any) => (
                        <div key={cert.id} className="p-4 rounded-2xl bg-slate-900 border border-slate-800 flex flex-wrap justify-between gap-4">
                            <div className="space-y-1.5 flex-1">
                                <div className="flex items-center gap-2">
                                    <Award className="w-4 h-4 text-amber-400" />
                                    <span className="font-mono font-black text-cyan-300">{cert.certificate_number}</span>
                                    <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${cert.status === 'active' ? 'bg-emerald-950 text-emerald-300' : 'bg-rose-950 text-rose-300'}`}>
                                        {cert.status}
                                    </span>
                                </div>
                                <div className="text-sm font-black text-white">{cert.title}</div>
                                <div className="text-slate-300">Recipient: <strong>{cert.trainee_name_snapshot}</strong> • Course: {cert.course_title_snapshot}</div>
                                <div className="text-[10px] text-slate-400">{cert.accreditation_notice}</div>
                                <div className="flex flex-wrap gap-2 pt-2">
                                    <button type="button" onClick={() => setPrintCert(cert)} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold inline-flex items-center gap-1"><Printer className="w-3 h-3" /> Print Certificate</button>
                                    <a href={cert.verification_url} target="_blank" rel="noreferrer" className="px-2.5 py-1 rounded bg-slate-800 text-cyan-300 font-bold inline-flex items-center gap-1"><ExternalLink className="w-3 h-3" /> Verify Page</a>
                                    {canManage && cert.status === 'active' && (
                                        <>
                                            <button type="button" onClick={() => router.post(route('lms.certificates.replace', cert.id), { reason: 'Re-issued with updated trainee metadata' })} className="px-2.5 py-1 rounded bg-amber-700 text-white font-bold inline-flex items-center gap-1"><RefreshCw className="w-3 h-3" /> Replace</button>
                                            <button type="button" onClick={() => router.post(route('lms.certificates.revoke', cert.id), { reason: 'Revoked by administrator review' })} className="px-2.5 py-1 rounded bg-rose-800 text-white font-bold inline-flex items-center gap-1"><ShieldAlert className="w-3 h-3" /> Revoke</button>
                                        </>
                                    )}
                                </div>
                            </div>
                            <div className="shrink-0 bg-white p-1.5 rounded-lg" dangerouslySetInnerHTML={{ __html: cert.qr_svg }} />
                        </div>
                    ))}
                </div>

                {printCert && (
                    <div className="fixed inset-0 z-50 bg-slate-950/85 flex items-center justify-center p-4">
                        <div className="max-w-2xl w-full bg-white text-slate-900 rounded-2xl p-8 border-8 border-double border-slate-800 space-y-4 text-center">
                            <div className="text-xs uppercase tracking-widest font-bold text-cyan-700">Greg &amp; Co. ICT Hub • Cybersecurity Practical Training</div>
                            <h2 className="text-2xl font-black">{printCert.title}</h2>
                            <p className="text-xs text-slate-600">This certifies that</p>
                            <div className="text-xl font-black text-slate-900 underline">{printCert.trainee_name_snapshot}</div>
                            <p className="text-xs text-slate-700">has successfully satisfied the practical training requirements for <strong>{printCert.course_title_snapshot}</strong>.</p>
                            <div className="flex items-center justify-around pt-4">
                                <div className="text-left text-[11px]">
                                    <div className="font-bold">{printCert.signatory_name}</div>
                                    <div className="text-slate-500">{printCert.signatory_title}</div>
                                    <div className="font-mono text-[10px] mt-1">Cert No: {printCert.certificate_number}</div>
                                </div>
                                <div dangerouslySetInnerHTML={{ __html: printCert.qr_svg }} />
                            </div>
                            <div className="text-[10px] text-slate-500 pt-2 border-t">{printCert.accreditation_notice}</div>
                            <div className="flex justify-center gap-2 pt-3 print:hidden">
                                <button type="button" onClick={() => window.print()} className="px-4 py-1.5 rounded bg-cyan-700 text-white font-bold">Print / Save PDF</button>
                                <button type="button" onClick={() => setPrintCert(null)} className="px-4 py-1.5 rounded bg-slate-200 text-slate-800 font-bold">Close</button>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
