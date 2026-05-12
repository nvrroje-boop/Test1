<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semester Clearance Summary</title>
    <style>
        body { font-family: Arial, sans-serif; color: #222; margin: 24px; }
        h1 { margin: 0 0 6px; font-size: 22px; }
        p { margin: 0 0 6px; }
        .meta { margin-bottom: 16px; color: #555; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #d8d8d8; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #f4f4f4; }
    </style>
</head>
<body>
    <h1>Semester Clearance Summary</h1>
    <p><strong>Semester:</strong> {{ $clearanceSummary['label'] }}</p>
    <p><strong>Range:</strong> {{ $clearanceSummary['range'] }}</p>
    <p class="meta"><strong>Generated:</strong> {{ now()->format('M d, Y h:i A') }}</p>

    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Student Number</th>
                <th>Department</th>
                <th>Section</th>
                <th>Required</th>
                <th>Present</th>
                <th>Absences</th>
                <th>Rate</th>
                <th>Penalty</th>
                <th>Clearance</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($clearanceSummary['rows'] as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['student_number'] }}</td>
                    <td>{{ $row['department'] }}</td>
                    <td>{{ $row['section'] }}</td>
                    <td>{{ $row['required_events'] }}</td>
                    <td>{{ $row['present_count'] }}</td>
                    <td>{{ $row['absence_count'] }}</td>
                    <td>{{ $row['attendance_rate'] }}</td>
                    <td>{{ $row['penalty']['description'] ?? 'None' }}</td>
                    <td>{{ $row['clearance_status'] ?? 'for_review' }}</td>
                    <td>{{ $row['penalty_workflow']['status_label'] ?? 'Not required' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
