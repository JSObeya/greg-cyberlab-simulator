<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $examination->exam_code }} — Examination Broadsheet</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #0f172a; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 16px; }
        .header h2 { margin: 4px 0 0; font-size: 12px; color: #334155; }
        .meta { width: 100%; margin-bottom: 10px; font-size: 9px; }
        table.sheet { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.sheet th, table.sheet td { border: 1px solid #334155; padding: 5px 6px; text-align: left; }
        table.sheet th { background: #e2e8f0; font-weight: bold; font-size: 9px; }
        .summary { margin-top: 12px; padding: 8px; background: #f8fafc; border: 1px solid #cbd5e1; }
        .sigs { width: 100%; margin-top: 28px; }
        .sigs td { width: 33%; text-align: center; padding-top: 24px; border-top: 1px solid #334155; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $institution }}</h1>
        <h2>OFFICIAL EXAMINATION BROADSHEET — {{ $examination->title }} ({{ $examination->exam_code }})</h2>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Examination Ref:</strong> {{ $examination->exam_code }} (v{{ $examination->version_number }})</td>
            <td><strong>Mode:</strong> {{ strtoupper($examination->exam_mode) }}</td>
            <td><strong>Generated:</strong> {{ $generatedAt }}</td>
        </tr>
    </table>

    <table class="sheet">
        <thead>
            <tr>
                <th>S/N</th>
                <th>Registration Number</th>
                <th>Full Name</th>
                <th>Cohort</th>
                <th>Theory Score</th>
                <th>Practical Score</th>
                <th>CyberChef Score</th>
                <th>Total</th>
                <th>Percentage</th>
                <th>Grade</th>
                <th>Competency Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['sn'] }}</td>
                    <td>{{ $r['registration_number'] }}</td>
                    <td>{{ $r['full_name'] }}</td>
                    <td>{{ $r['cohort'] }}</td>
                    <td>{{ $r['theory_score'] }}</td>
                    <td>{{ $r['practical_score'] }}</td>
                    <td>{{ $r['cyberchef_score'] }}</td>
                    <td>{{ $r['total'] }} / {{ $r['max_score'] }}</td>
                    <td>{{ $r['percentage'] }}%</td>
                    <td>{{ $r['grade'] }}</td>
                    <td>{{ $r['competency_status'] }}</td>
                </tr>
            @empty
                <tr><td colspan="11" style="text-align:center;">No examination results recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        <strong>Summary Statistics:</strong>
        Candidates: {{ $summary['candidate_count'] ?? 0 }} |
        Average: {{ $summary['average_percentage'] ?? 0 }}% |
        Median: {{ $summary['median_percentage'] ?? 0 }}% |
        Passed: {{ $summary['pass_count'] ?? 0 }} |
        Failed: {{ $summary['fail_count'] ?? 0 }} |
        Pass Rate: {{ $summary['pass_rate'] ?? 0 }}%
    </div>

    <table class="sigs">
        <tr>
            <td>Chief Examiner / Instructor Signature &amp; Date</td>
            <td>Internal Moderator Signature &amp; Date</td>
            <td>Director of Training Approval &amp; Stamp</td>
        </tr>
    </table>
</body>
</html>
