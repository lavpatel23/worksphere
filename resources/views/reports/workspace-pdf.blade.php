<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $workspace->name }} — Analytics Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; margin: 24px; }
        h1 { font-size: 20px; margin-bottom: 4px; color: #312e81; }
        h2 { font-size: 14px; margin-top: 24px; margin-bottom: 8px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        .meta { color: #64748b; font-size: 11px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #e2e8f0; padding: 8px; text-align: left; }
        th { background-color: #f8fafc; font-weight: bold; }
        .kpi-grid td { width: 25%; text-align: center; }
        .kpi-val { font-size: 18px; font-weight: bold; color: #4f46e5; }
    </style>
</head>
<body>
    <h1>WorkSphere — {{ $workspace->name }} Summary Report</h1>
    <p class="meta">Generated: {{ $generatedAt->toDayDateTimeString() }} ({{ $generatedAt->timezoneName }})</p>

    <table class="kpi-grid">
        <tr>
            <th>Total Projects</th>
            <th>Total Tasks</th>
            <th>Overdue Tasks</th>
            <th>Team Members</th>
        </tr>
        <tr>
            <td class="kpi-val">{{ $metrics['total_projects'] }}</td>
            <td class="kpi-val">{{ $metrics['total_tasks'] }}</td>
            <td class="kpi-val">{{ $metrics['overdue_tasks'] }}</td>
            <td class="kpi-val">{{ $metrics['team_members_count'] }}</td>
        </tr>
    </table>

    <h2>Task Distribution by Status</h2>
    <table>
        <thead>
            <tr>
                <th>Status</th>
                <th>Count</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($metrics['task_distribution'] as $item)
                <tr>
                    <td>{{ $item['label'] }}</td>
                    <td>{{ $item['count'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Project Progress</h2>
    <table>
        <thead>
            <tr>
                <th>Project</th>
                <th>Status</th>
                <th>Completion</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($metrics['project_progress'] as $proj)
                <tr>
                    <td>{{ $proj['name'] }}</td>
                    <td>{{ $proj['status'] }}</td>
                    <td>{{ $proj['progress'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">No active projects found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
