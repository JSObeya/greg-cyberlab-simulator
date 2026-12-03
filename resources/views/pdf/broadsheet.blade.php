<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Examination Broadsheet — {{ $cohort->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; margin: 18px; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; color: #1e3a8a; margin: 0; }
        .subtitle { font-size: 11px; color: #475569; margin: 3px 0 0; }
        .meta { margin: 10px 0 14px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; font-size: 10px; }
        .badge-pass { color: #047857; font-weight: bold; }
        .badge-fail { color: #b91c1c; font-weight: bold; }
        .footer { margin-top: 24px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">GREG &amp; CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR</p>
        <p class="subtitle">Greg &amp; Co. ICT Hub — Official Practical Examination Broadsheet</p>
    </div>

    <div class="meta">
        <strong>Cohort:</strong> {{ $cohort->name }} ({{ $cohort->code }}) &nbsp;|&nbsp;
        <strong>Course:</strong> {{ $cohort->course?->title ?? 'N/A' }} &nbsp;|&nbsp;
        <strong>Assessor:</strong> {{ $cohort->instructor?->user?->name ?? 'Unassigned' }} &nbsp;|&nbsp;
        <strong>Competency Threshold:</strong> {{ $cohort->competency_threshold }}% &nbsp;|&nbsp;
        <strong>Generated:</strong> {{ $generatedAt }}
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Trainee Code</th>
                <th>Trainee Name</th>
                @foreach($laboratories as $lab)
                    <th>{{ $lab->lab_code }}</th>
                @endforeach
                <th>Overall Avg</th>
                <th>Competency Verdict</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $row['trainee_code'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    @foreach($laboratories as $lab)
                        <td>{{ $row['scores'][$lab->lab_code] ?? '—' }}</td>
                    @endforeach
                    <td><strong>{{ $row['overall'] }}%</strong></td>
                    <td class="{{ $row['verdict'] === 'COMPETENT' ? 'badge-pass' : 'badge-fail' }}">
                        {{ $row['verdict'] }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($laboratories) + 5 }}">No enrolled trainees in this cohort.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generated offline by Greg &amp; Co. Cybersecurity Practical Training Simulator (Greg &amp; Co. ICT Hub). All scores reflect verified virtual workspace configurations, simulated procedure execution, evidence artifacts and worksheet completion.
    </div>
</body>
</html>
