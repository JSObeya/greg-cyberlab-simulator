<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Virtual SOC Analyst Performance Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; color: #0f172a; }
        .sub { font-size: 10px; color: #475569; margin-top: 3px; }
        .kpi-table, .rubric-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .kpi-table td, .rubric-table th, .rubric-table td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        .rubric-table th { background: #0f172a; color: #ffffff; font-size: 10px; }
        .badge { display: inline-block; padding: 3px 8px; font-weight: bold; background: #e2e8f0; border-radius: 4px; }
        .footer { margin-top: 18px; font-size: 9px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $institution }} — Virtual SOC Analyst Performance Report</div>
        <div class="sub">
            Scenario: {{ $assessment->scenario?->scenario_code }} — {{ $assessment->scenario?->title }} |
            Session: {{ $assessment->session?->session_uid }} |
            Generated: {{ $generatedAt }}
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td><strong>Analyst Name:</strong> {{ $assessment->trainee?->user?->name }}</td>
            <td><strong>Trainee Code:</strong> {{ $assessment->trainee?->trainee_code }}</td>
            <td><strong>Total Score:</strong> {{ $assessment->total_score }} / 100 ({{ $assessment->percentage }}%)</td>
            <td><strong>Grade / Status:</strong> <span class="badge">{{ $assessment->grade_letter }} — {{ strtoupper(str_replace('_', ' ', $assessment->competency_status)) }}</span></td>
        </tr>
    </table>

    <h3 style="margin-top:16px; margin-bottom:6px;">7-Dimension SOC Analyst Rubric Breakdown</h3>
    <table class="rubric-table">
        <thead>
            <tr>
                <th>Assessment Dimension</th>
                <th>Awarded Marks</th>
                <th>Maximum Marks</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>1. Alert Triage Accuracy &amp; Justifications</td><td>{{ $assessment->alert_triage_score }}</td><td>15</td></tr>
            <tr><td>2. Evidence Capture &amp; Event/IOC Correlation</td><td>{{ $assessment->evidence_correlation_score }}</td><td>15</td></tr>
            <tr><td>3. Severity Justification</td><td>{{ $assessment->severity_justification_score }}</td><td>15</td></tr>
            <tr><td>4. Incident Classification &amp; MITRE ATT&amp;CK Mapping</td><td>{{ $assessment->incident_classification_score }}</td><td>15</td></tr>
            <tr><td>5. Containment Decisions &amp; Detection Rule Authoring</td><td>{{ $assessment->containment_decisions_score }}</td><td>15</td></tr>
            <tr><td>6. Remediation &amp; Recovery Verification</td><td>{{ $assessment->recovery_verification_score }}</td><td>15</td></tr>
            <tr><td>7. Report Quality, Notes &amp; Analyst Handover</td><td>{{ $assessment->report_quality_score }}</td><td>10</td></tr>
        </tbody>
    </table>

    <h3 style="margin-top:16px; margin-bottom:6px;">Incident Tickets &amp; Captured Digital Evidence</h3>
    <p>
        Incidents Logged: <strong>{{ $assessment->session?->incidents->count() ?? 0 }}</strong> |
        Evidence Cards Captured: <strong>{{ $assessment->session?->evidenceItems->count() ?? 0 }}</strong> |
        Detection Rules Tested: <strong>{{ $assessment->session?->detectionRules->count() ?? 0 }}</strong>
    </p>

    @if ($assessment->instructor_feedback)
        <h3 style="margin-top:14px; margin-bottom:4px;">Instructor Feedback</h3>
        <p>{{ $assessment->instructor_feedback }}</p>
    @endif

    <div class="footer">
        SIMULATED TRAINING ARTIFACT — Generated offline by Greg &amp; Co. Virtual Security Operations Centre. All alerts, telemetry, and containment actions are synthetic training exercises.
    </div>
</body>
</html>
