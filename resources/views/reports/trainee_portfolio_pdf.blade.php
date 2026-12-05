<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Digital Evidence Portfolio</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #0f172a; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 16px; font-weight: bold; }
        .sub { font-size: 10px; color: #475569; margin-top: 3px; }
        .notice { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 8px; font-size: 9.5px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; vertical-align: top; }
        th { background: #0f172a; color: #ffffff; font-size: 9.5px; }
        h3 { margin-top: 14px; margin-bottom: 4px; font-size: 12px; }
        .pill { display: inline-block; padding: 2px 6px; background: #e2e8f0; border-radius: 3px; font-size: 9px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $institution }} — Trainee Digital Evidence Portfolio</div>
        <div class="sub">
            Trainee: {{ $bundle['portfolio_meta']['trainee_name'] }} ({{ $bundle['portfolio_meta']['trainee_code'] }}) |
            Scope: {{ $bundle['portfolio_meta']['collection_title'] }} |
            Generated: {{ $bundle['portfolio_meta']['generated_at'] }}
        </div>
    </div>

    <div class="notice">
        <strong>Data Protection &amp; Integrity Notice:</strong> {{ $bundle['portfolio_meta']['data_protection_notice'] }}
    </div>

    <table>
        <tr>
            <td><strong>Total Evidence Records:</strong> {{ $bundle['summary']['total_records'] }}</td>
            <td><strong>Approved Artifacts:</strong> {{ $bundle['summary']['approved_records'] }}</td>
            <td><strong>Demonstrated Competencies:</strong> {{ $bundle['summary']['demonstrated_skills_count'] }}</td>
            <td><strong>Outstanding Competencies:</strong> {{ $bundle['summary']['outstanding_competencies_count'] }}</td>
        </tr>
    </table>

    <h3>1. Summary of Demonstrated Practical Skills</h3>
    @if (count($bundle['demonstrated_practical_skills']) > 0)
        <ul>
            @foreach ($bundle['demonstrated_practical_skills'] as $sk)
                <li><strong>{{ $sk['code'] }}</strong> — {{ $sk['title'] }} ({{ $sk['framework'] }})</li>
            @endforeach
        </ul>
    @else
        <p>No competencies formally approved in this scope yet.</p>
    @endif

    <h3>2. Outstanding Competency Requirements</h3>
    @if (count($bundle['outstanding_competency_requirements']) > 0)
        <ul>
            @foreach ($bundle['outstanding_competency_requirements'] as $req)
                <li><strong>{{ $req['code'] }}</strong> — {{ $req['title'] }} ({{ $req['framework'] }})</li>
            @endforeach
        </ul>
    @else
        <p>All listed curriculum competencies have been demonstrated with approved evidence.</p>
    @endif

    <h3>3. Verified Evidence Artifact Register</h3>
    <table>
        <thead>
            <tr>
                <th>Evidence ID / Ver</th>
                <th>Category &amp; Source</th>
                <th>Title &amp; Description</th>
                <th>Competency</th>
                <th>Status</th>
                <th>SHA-256 Digest</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($bundle['evidence_records'] as $rec)
                <tr>
                    <td><strong>{{ $rec['evidence_uid'] }}</strong><br>v{{ $rec['version_number'] }}</td>
                    <td>{{ $rec['category_label'] }}<br><em>{{ $rec['source_activity'] }} ({{ $rec['activity_version'] }})</em></td>
                    <td><strong>{{ $rec['title'] }}</strong><br>{{ $rec['description'] }}@if($rec['instructor_comments'])<br><em>Instructor: {{ $rec['instructor_comments'] }}</em>@endif</td>
                    <td>{{ $rec['competency'] }}</td>
                    <td><span class="pill">{{ strtoupper($rec['assessment_status']) }}</span></td>
                    <td style="font-family: monospace; font-size: 8px; word-break: break-all;">{{ substr((string) $rec['integrity_hash'], 0, 24) }}...</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
