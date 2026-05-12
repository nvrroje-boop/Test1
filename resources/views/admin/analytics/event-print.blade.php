<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report - {{ $event->event_title }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 24px;
            color: #111827;
        }

        h1, h2, p {
            margin: 0 0 8px;
        }

        .meta {
            margin-bottom: 16px;
            color: #4b5563;
        }

        .stats {
            display: flex;
            gap: 16px;
            margin: 16px 0 20px;
            flex-wrap: wrap;
        }

        .stat {
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 10px 12px;
            min-width: 160px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        th, td {
            border: 1px solid #d1d5db;
            padding: 8px;
            text-align: left;
        }

        th {
            background: #f3f4f6;
        }

        .actions {
            margin-top: 16px;
        }

        .actions button {
            border: 1px solid #1f2937;
            background: #1f2937;
            color: #fff;
            border-radius: 4px;
            padding: 8px 12px;
            cursor: pointer;
        }

        @media print {
            .actions {
                display: none;
            }
        }
    </style>
</head>
<body>
    <h1>Attendance Report</h1>
    <h2>{{ $event->event_title }}</h2>
    <p class="meta">
        Date: {{ $event->event_date?->format('F j, Y') ?? 'TBA' }}
        | Time: {{ substr((string) $event->event_time, 0, 5) }}
    </p>

    <div class="stats">
        <div class="stat">Total Students: <strong>{{ $totalStudents }}</strong></div>
        <div class="stat">Present: <strong>{{ $attendanceCount }}</strong></div>
        <div class="stat">Absent: <strong>{{ $totalStudents - $attendanceCount }}</strong></div>
        <div class="stat">Attendance Rate: <strong>{{ $attendanceRate }}%</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student Name</th>
                <th>Student Number</th>
                <th>Department</th>
                <th>Email</th>
                <th>Status</th>
                <th>Time In</th>
                <th>Time Out</th>
                <th>Last Scanned At</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($attendances as $attendance)
                <tr>
                    <td>{{ $attendance->student?->name ?? 'Unknown student' }}</td>
                    <td>{{ $attendance->student?->student_number ?? 'N/A' }}</td>
                    <td>{{ $attendance->student?->department?->department_name ?? 'N/A' }}</td>
                    <td>{{ $attendance->student?->email ?? 'N/A' }}</td>
                    <td>{{ ucfirst((string) ($attendance->status ?? 'present')) }}</td>
                    <td>{{ $attendance->time_in?->format('M d, Y h:i A') ?? '-' }}</td>
                    <td>{{ $attendance->time_out?->format('M d, Y h:i A') ?? '-' }}</td>
                    <td>{{ ($attendance->last_scanned_at ?? $attendance->time_in ?? $attendance->scanned_at)?->format('M d, Y h:i A') ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No attendance records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="actions">
        <button type="button" onclick="window.print()">Print</button>
    </div>
</body>
</html>
