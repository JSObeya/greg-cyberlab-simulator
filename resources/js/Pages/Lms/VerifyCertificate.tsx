import React from 'react';
import { Head } from '@inertiajs/react';
import { CheckCircle2, ShieldAlert } from 'lucide-react';

export default function VerifyCertificate({ certificate, qrSvg }: any) {
    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-6">
            <Head title="Certificate Verification — Greg & Co. ICT Hub" />

            <div className="max-w-lg w-full p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-4 text-xs">
                <div className="text-center border-b border-slate-800 pb-3">
                    <div className="text-sm font-black text-white">GREG &amp; CO. ICT HUB — CERTIFICATE VERIFICATION</div>
                    <div className="text-[11px] text-slate-400">Local Offline &amp; Portal Verification Registry</div>
                </div>

                {!certificate ? (
                    <div className="p-4 rounded-xl bg-rose-950/50 border border-rose-500/50 text-rose-200 flex items-center gap-2 font-bold">
                        <ShieldAlert className="w-5 h-5 text-rose-400" />
                        Certificate verification token not found.
                    </div>
                ) : (
                    <div className="space-y-3">
                        <div className={`p-3 rounded-xl border flex items-center gap-2 font-black ${certificate.status === 'active' ? 'bg-emerald-950/50 border-emerald-500/50 text-emerald-300' : 'bg-rose-950/50 border-rose-500/50 text-rose-300'}`}>
                            {certificate.status === 'active' ? <CheckCircle2 className="w-5 h-5" /> : <ShieldAlert className="w-5 h-5" />}
                            <span>STATUS: {String(certificate.status).toUpperCase()}</span>
                        </div>
                        <div className="space-y-1 text-slate-300">
                            <div><strong>Certificate Number:</strong> <span className="font-mono text-cyan-300">{certificate.certificate_number}</span></div>
                            <div><strong>Recipient:</strong> {certificate.trainee_name_snapshot}</div>
                            <div><strong>Course / Competency:</strong> {certificate.course_title_snapshot}</div>
                            <div><strong>Signatory:</strong> {certificate.signatory_name} ({certificate.signatory_title})</div>
                            <div><strong>Issued At:</strong> {String(certificate.issued_at).slice(0, 10)}</div>
                            {certificate.revocation_reason && <div className="text-rose-300"><strong>Revocation/Replacement Note:</strong> {certificate.revocation_reason}</div>}
                        </div>
                        {qrSvg && <div className="flex justify-center pt-2"><div className="bg-white p-2 rounded-lg" dangerouslySetInnerHTML={{ __html: qrSvg }} /></div>}
                        <div className="text-[10px] text-slate-400 border-t border-slate-800 pt-2">{certificate.accreditation_notice}</div>
                    </div>
                )}
            </div>
        </div>
    );
}
