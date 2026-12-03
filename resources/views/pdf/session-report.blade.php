<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lab Assessment Report — {{ $session->laboratory->lab_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; margin: 20px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .title { font-size: 15px; font-weight: bold; color: #1e3a8a; margin: 0; }
        .sub { font-size: 10px; color: #475569; margin-top: 3px; }
        .box { border: 1px solid #cbd5e1; border-radius: 4px; padding: 10px; margin-bottom: 12px; background: #f8fafc; }
        h3 { font-size: 12px; color: #1e3a8a; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin: 14px 0 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; font-size: 10px; }
        th { background: #f1f5f9; }
        .pass { color: #047857; font-weight: bold; }
        .fail { color: #b91c1c; font-weight: bold; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">GREG &amp; CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR</p>
        <p class="sub">Greg &amp; Co. ICT Hub — Practical Laboratory Worksheet &amp; Competency Report</p>
    </div>

    <div class="box">
        <strong>Laboratory:</strong> {{ $session->laboratory->lab_code }} — {{ $session->laboratory->title }}<br>
        <strong>Trainee:</strong> {{ $session->trainee?->user?->name }} ({{ $session->trainee?->trainee_code }}) &nbsp;|&nbsp;
        <strong>Mode:</strong> {{ ucfirst($session->learning_mode) }} &nbsp;|&nbsp;
        <strong>Attempt #:</strong> {{ $session->attempt_number }}<br>
        <strong>Submitted:</strong> {{ $session->submitted_at?->format('Y-m-d H:i') ?? 'In Progress' }} &nbsp;|&nbsp;
        <strong>Generated:</strong> {{ $generatedAt }}
    </div>

    @if($session->assessmentResult)
        <h3>Competency Score Summary (100 Marks Scale)</h3>
        <table>
            <thead>
                <tr>
                    <th>Component &amp; Config (20)</th>
                    <th>Practical Procedure (30)</th>
                    <th>Evidence Collection (25)</th>
                    <th>Worksheet (15)</th>
                    <th>Recommendations (10)</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $session->assessmentResult->component_score }}</td>
                    <td>{{ $session->assessmentResult->procedure_score }}</td>
                    <td>{{ $session->assessmentResult->evidence_score }}</td>
                    <td>{{ $session->assessmentResult->worksheet_score }}</td>
                    <td>{{ $session->assessmentResult->recommendations_score }}</td>
                    <td><strong>{{ $session->assessmentResult->total_score }} / {{ $session->assessmentResult->max_score }} ({{ $session->assessmentResult->percentage }}%)</strong></td>
                    <td class="{{ $session->assessmentResult->status === 'competent' ? 'pass' : 'fail' }}">
                        {{ strtoupper(str_replace('_', ' ', $session->assessmentResult->status)) }}
                    </td>
                </tr>
            </tbody>
        </table>
        @if($session->assessmentResult->is_overridden)
            <div class="box">
                <strong>Instructor Override Applied:</strong> Score set to {{ $session->assessmentResult->override_score }} / {{ $session->assessmentResult->max_score }}.<br>
                <strong>Justification:</strong> {{ $session->assessmentResult->override_justification }}
            </div>
        @endif
    @endif

    <h3>Captured Evidence Records ({{ $session->evidenceRecords->count() }})</h3>
    <table>
        <thead>
            <tr><th>UID</th><th>Source Tool</th><th>Title</th><th>Summary</th></tr>
        </thead>
        <tbody>
            @forelse($session->evidenceRecords as $ev)
                <tr>
                    <td class="mono">{{ $ev->evidence_uid }}</td>
                    <td>{{ $ev->source_tool }}</td>
                    <td>{{ $ev->title }}</td>
                    <td>{{ $ev->summary }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No evidence records captured in this session.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>Worksheet Responses</h3>
    <table>
        <thead>
            <tr><th>#</th><th>Question</th><th>Trainee Response</th><th>Auto Score</th></tr>
        </thead>
        <tbody>
            @forelse($session->worksheetResponses as $idx => $resp)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $resp->question?->prompt }}</td>
                    <td>{{ is_array($resp->response_json) ? json_encode($resp->response_json) : $resp->response_json }}</td>
                    <td>{{ $resp->auto_score }} / {{ $resp->question?->max_marks }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No worksheet answers recorded.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($session->assessmentResult && $session->assessmentResult->feedbackEntries->isNotEmpty())
        <h3>Instructor / Assessor Feedback</h3>
        @foreach($session->assessmentResult->feedbackEntries as $fb)
            <div class="box">
                <strong>{{ $fb->instructor?->user?->name ?? 'Assessor' }}</strong> ({{ $fb->created_at?->format('Y-m-d H:i') }}):<br>
                {{ $fb->feedback_text }}
            </div>
        @endforeach
    @endif
</body>
</html>
