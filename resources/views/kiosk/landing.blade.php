<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Attendance Kiosk | SSG Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/design-system.css') }}" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
    <link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
</head>
<body class="kiosk-mode">
    <!-- Kiosk Top Bar -->
    <div class="kiosk-topbar">
        <div class="kiosk-topbar-inner">
            <div class="kiosk-header">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <h1 class="kiosk-title">Event Attendance Kiosk</h1>
                    <span class="status-indicator">
                        <span class="status-pulse"></span>
                        Online
                    </span>
                </div>
                <p class="kiosk-subtitle">Scan student QR codes to record attendance</p>
            </div>
            <div class="kiosk-user-info">
                <span class="kiosk-user">{{ Auth::user()->name }}</span>
                <span class="kiosk-role">{{ Auth::user()->role?->display_name ?? Auth::user()->role?->role_name ?? 'Unknown' }}</span>
                <a id="kioskLogoutLink" href="{{ route('kiosk.logout') }}" class="kiosk-logout-btn">Logout</a>
            </div>
        </div>
    </div>

    <main class="kiosk-main">
        <div class="portal-page-stack">
            <!-- Metrics -->
            <section class="dashboard__metrics kiosk-metrics" aria-label="Attendance summary metrics">
                @foreach ($summaryCards as $card)
                    <article class="dashboard-metric kiosk-metric-card">
                        <div class="dashboard-metric__icon dashboard-metric__icon--{{ $card['tone'] }}">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="{{ $card['icon'] }}" fill="currentColor" />
                            </svg>
                        </div>
                        <div>
                            <p class="dashboard-metric__label">{{ $card['label'] }}</p>
                            <h2 class="dashboard-metric__value" style="font-size: 2.5rem;">{{ $card['value'] }}</h2>
                            <p class="dashboard-metric__caption">
                                {{ $card['value'] == 0 ? 'Waiting for first scan...' : $card['caption'] }}
                            </p>
                        </div>
                    </article>
                @endforeach
            </section>

            <!-- Kiosk Main Grid -->
            <section class="kiosk-grid">
                <!-- Primary Column (Scanner) -->
                <div class="kiosk-primary">
                    <div class="card scanner-card">
                        <div class="card-header scanner-card-header">
                            <div>
                                <h3 class="card-title" style="font-size: 1.5rem;">Live QR Scanner</h3>
                                <p class="card-subtitle">Ready to accept high-volume scanning</p>
                            </div>
                            <span class="badge badge-info" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;">Ready</span>
                        </div>
                        <div class="card-body">
                            <div class="scanner-header-v2">
                                <div class="scanner-title-group">
                                    <h2 id="current-event-title" class="scanner-title">Initializing...</h2>
                                    <div id="attendance-status-badge" class="attendance-status-badge">
                                        <span class="status-dot"></span>
                                        <span id="status-label">FETCHING STATUS</span>
                                    </div>
                                </div>
                                <div class="scanner-windows">
                                    <div class="window-item">
                                        <span class="window-label">TIME-IN</span>
                                        <span id="time-in-window" class="window-value">--:--</span>
                                    </div>
                                    <div class="window-item">
                                        <span class="window-label">TIME-OUT</span>
                                        <span id="time-out-window" class="window-value">--:--</span>
                                    </div>
                                </div>
                            </div>
                            <div class="scanner-container">
                                <div id="attendance-reader" class="scanner-reader"></div>
                                <!-- Scan Target Frame (shown when camera is active) -->
                                <div id="scan-target-frame" class="scan-target-frame" style="display: none;">
                                    <div class="scan-target-inner">
                                        <span class="corner tl"></span>
                                        <span class="corner tr"></span>
                                        <span class="corner bl"></span>
                                        <span class="corner br"></span>
                                        <p class="scan-target-label">Hold QR code here</p>
                                    </div>
                                </div>
                                <!-- Success Overlay (Visual Verification) -->
                                <div id="scanner-success-overlay" class="scanner-success-overlay">
                                    <div class="verification-card">
                                        <div class="verification-header">
                                            <div class="success-badge">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                <span id="verification-action">TIME-IN SUCCESS</span>
                                            </div>
                                            <span class="verification-time" id="verification-timestamp">08:00 AM</span>
                                        </div>
                                        
                                        <div class="verification-body">
                                            <div class="student-avatar-wrapper">
                                                <img id="verification-photo" src="" alt="Student Photo">
                                            </div>
                                            <div class="student-info">
                                                <h2 id="verification-name" class="student-name">Student Name</h2>
                                                <p id="verification-id" class="student-id">2024-0000</p>
                                                <div class="student-meta">
                                                    <span id="verification-course">BSIT 1A</span>
                                                    <span class="meta-separator">•</span>
                                                    <span id="verification-department">Department</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="verification-footer">
                                            <p id="verification-event" class="event-title">Event Title</p>
                                        </div>
                                    </div>
                                </div>
                                <!-- Failure Overlay -->
                                <div id="scanner-failure-overlay" class="scanner-failure-overlay">
                                    <div class="failure-icon-wrapper">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="18" y1="6" x2="6" y2="18"></line>
                                            <line x1="6" y1="6" x2="18" y2="18"></line>
                                        </svg>
                                    </div>
                                    <p class="failure-message-text" id="failure-message-content">Scan Failed</p>
                                </div>
                            </div>
                            
                            <div id="attendance-scan-result" class="scanner-result"></div>
                            
                            <div class="scanner-actions">
                                <button id="startAttendanceScan" type="button" class="btn btn-primary btn-lg">Start Camera</button>
                                <button id="stopAttendanceScan" type="button" class="btn btn-danger btn-lg" style="display: none;">Stop Camera</button>
                            </div>

                            <p class="scanner-help text-center">
                                <strong>Continuous Mode:</strong> Scanner remains active for back-to-back processing.
                            </p>

                            <!-- Manual Entry Collapsible -->
                            <details class="manual-entry-details">
                                <summary>Use Manual Entry Instead</summary>
                                <div class="details-content">
                                    <form id="manualAttendanceForm" class="form-grid">
                                        <div class="field">
                                            <label for="attendanceToken">QR URL or Token</label>
                                            <input id="attendanceToken" name="attendance_token" type="text" inputmode="numeric" class="form-input form-input-lg" placeholder="Enter token or paste URL">
                                        </div>
                                        <div class="actions">
                                            <button type="submit" class="btn btn-secondary btn-full">Validate Token</button>
                                        </div>
                                    </form>
                                </div>
                            </details>
                        </div>
                    </div>
                </div>

                <!-- Secondary Column (Info & History) -->
                <div class="kiosk-secondary">
                    <!-- Recent Scans -->
                    <div class="card recent-scans-card">
                        <div class="card-header">
                            <h3 class="card-title">Recent Scans</h3>
                            <p class="card-subtitle">Latest attendance records</p>
                        </div>
                        <div class="card-body" style="padding: 0; max-height: 400px; overflow-y: auto;">
                            <table class="portal-responsive-table kiosk-table" aria-label="Recent attendance scans">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Event</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentAttendance as $entry)
                                        <tr class="{{ stripos($entry['student'], 'unknown') !== false ? 'row-warning' : '' }}">
                                            <td data-label="Student">
                                                <strong>{{ $entry['student'] }}</strong>
                                                @if(stripos($entry['student'], 'unknown') !== false)
                                                    <span class="badge badge-warning" style="font-size: 0.7rem; margin-left: 0.5rem;">Unregistered</span>
                                                @endif
                                            </td>
                                            <td data-label="Event" class="text-sm">{{ $entry['event'] }}</td>
                                            <td data-label="Time" class="text-sm">{{ $entry['time'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="portal-responsive-table__empty kiosk-empty-state">
                                                <div class="kiosk-empty-icon">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                                    </svg>
                                                </div>
                                                <h3>Waiting for first scan...</h3>
                                                <p>Successful validations will appear here.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Active Sessions -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Session Queue</h3>
                        </div>
                        <div class="card-body">
                            @php
                                $activeSessions = collect($sessions)->where('status', '!=', 'Completed')->values();
                                $completedSessions = collect($sessions)->where('status', 'Completed')->values();
                            @endphp
                            <div class="session-group">
                                <h4 class="session-group__title">Live & Upcoming</h4>
                                <div class="portal-session-list">
                                    @forelse ($activeSessions as $session)
                                        <article class="portal-session-list__item session--active" style="padding: 1rem; background: #f9fafb; border-radius: 8px; margin-bottom: 0.5rem;">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                                                <div style="flex: 1;">
                                                    <h4 class="portal-session-list__title" style="margin: 0 0 0.25rem 0;">{{ $session['event'] }}</h4>
                                                    <p class="portal-session-list__text" style="font-size: 0.85rem; margin: 0 0 0.5rem 0;">{{ $session['window'] }}</p>
                                                    <span class="badge badge-info">{{ $session['status'] }}</span>
                                                </div>
                                                <div style="flex-shrink: 0;">
                                                    @if ($session['attendance_active'])
                                                        <a href="{{ route('kiosk.attendance.stop', $session['id']) }}" class="btn btn-danger" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">Stop Attendance</a>
                                                    @else
                                                        <a href="{{ route('kiosk.attendance.start', $session['id']) }}" class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">Start Attendance</a>
                                                    @endif
                                                </div>
                                            </div>
                                        </article>
                                    @empty
                                        <p class="session-group__empty">No live or upcoming sessions right now.</p>
                                    @endforelse
                                </div>
                            </div>
                            @if ($completedSessions->isNotEmpty())
                                <div class="session-group session-group--completed">
                                    <h4 class="session-group__title">Completed</h4>
                                    <div class="portal-session-list">
                                        @foreach ($completedSessions as $session)
                                            <article class="portal-session-list__item session--completed" style="padding: 1rem; background: #f9fafb; border-radius: 8px; margin-bottom: 0.5rem;">
                                                <h4 class="portal-session-list__title" style="margin: 0 0 0.25rem 0;">{{ $session['event'] }}</h4>
                                                <p class="portal-session-list__text" style="font-size: 0.85rem; margin: 0 0 0.5rem 0;">{{ $session['window'] }}</p>
                                                <span class="badge badge-secondary">Completed</span>
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <style>
        .kiosk-topbar {
            background: linear-gradient(135deg, #0f2d1c 0%, #1e5c35 100%);
            color: #ffffff !important;
            padding: 1.25rem 0;
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .kiosk-topbar * {
            color: inherit;
        }

        .kiosk-topbar-inner {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 2rem;
        }

        .kiosk-header {
            flex: 1;
        }

        .kiosk-title {
            margin: 0;
            font-size: 1.75rem;
            font-weight: 800;
            color: #ffffff !important;
            letter-spacing: -0.01em;
        }

        .kiosk-subtitle {
            margin: 0.3rem 0 0 0;
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.85) !important;
            font-weight: 400;
        }

        /* Status Indicator */
        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(209, 250, 229, 0.2);
            border: 1px solid rgba(110, 231, 183, 0.4);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #a7f3d0;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status-pulse {
            width: 8px;
            height: 8px;
            background-color: #34d399;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 0 rgba(52, 211, 153, 0.7);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7); }
            70% { box-shadow: 0 0 0 6px rgba(52, 211, 153, 0); }
            100% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0); }
        }

        .kiosk-user-info {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            white-space: nowrap;
        }

        .kiosk-user {
            font-weight: 600;
            color: #ffffff !important;
        }

        .kiosk-role {
            background: rgba(255, 255, 255, 0.15);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            color: #ffffff !important;
        }

        .kiosk-logout-btn {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.35);
            color: #ffffff !important;
            padding: 0.5rem 1.25rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
            font-size: 0.95rem;
        }

        .kiosk-logout-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
        }

        .kiosk-main {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
        }

        /* Layout Grid */
        .kiosk-grid {
            display: grid;
            grid-template-columns: 3fr 2fr;
            gap: 2rem;
            align-items: start;
        }

        .kiosk-metrics {
            margin-bottom: 2rem;
        }

        .kiosk-metric-card {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .card {
            background: var(--surface);
            border: 1px solid rgba(15, 45, 28, 0.1);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid #f3f4f6;
        }

        .scanner-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
        }

        .card-title {
            margin: 0;
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .card-subtitle {
            margin: 0.5rem 0 0 0;
            font-size: 0.875rem;
            color: var(--text-muted);
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Scanner Styles */
        .scanner-container {
            position: relative;
            background: #000;
            border-radius: 12px;
            overflow: hidden;
            min-height: 400px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            box-shadow: inset 0 0 20px rgba(0,0,0,0.5);
        }

        .scanner-reader {
            width: 100%;
            height: 100%;
        }

        .scanner-success-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 45, 28, 0.92);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 100;
            opacity: 0;
            pointer-events: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 1.5rem;
        }

        .scanner-success-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        .verification-card {
            background: white;
            width: 100%;
            max-width: 440px;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            transform: translateY(20px) scale(0.95);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .scanner-success-overlay.active .verification-card {
            transform: translateY(0) scale(1);
        }

        .verification-header {
            background: #10b981;
            color: white;
            padding: 1.25rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .success-badge {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 800;
            font-size: 1.1rem;
            letter-spacing: 0.02em;
        }

        .success-badge svg {
            width: 24px;
            height: 24px;
        }

        .verification-time {
            font-weight: 600;
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .verification-body {
            padding: 2.5rem 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 1.5rem;
        }

        .student-avatar-wrapper {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            border: 6px solid #f0fdf4;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.15);
            background: #f8fafc;
        }

        .student-avatar-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .student-name {
            margin: 0;
            font-size: 1.75rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
        }

        .student-id {
            margin: 0.25rem 0 0 0;
            font-size: 1.1rem;
            color: #64748b;
            font-weight: 600;
            font-family: monospace;
        }

        .student-meta {
            margin-top: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            color: #475569;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .meta-separator {
            color: #cbd5e1;
        }

        .verification-footer {
            background: #f8fafc;
            padding: 1.25rem;
            text-align: center;
            border-top: 1px solid #f1f5f9;
        }

        .event-title {
            margin: 0;
            font-weight: 700;
            color: #1e293b;
            font-size: 1rem;
        }

        .success-message-text,
        .failure-message-text {
            color: white;
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
            text-align: center;
            padding: 0.5rem 1.2rem;
            background: rgba(0,0,0,0.6);
            border-radius: 20px;
            backdrop-filter: blur(4px);
        }

        .scanner-failure-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: transparent;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding-top: 2rem;
            z-index: 10;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease-in-out;
            box-shadow: inset 0 0 0 10px rgba(220, 38, 38, 0.8); /* Border Pulse instead of full cover */
        }

        .scanner-failure-overlay.active {
            opacity: 1;
        }

        .failure-icon-wrapper {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.75rem;
            color: white;
            transform: scale(0.5);
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .session--completed {
            opacity: 0.6;
            filter: grayscale(100%);
            transition: opacity 0.2s;
        }

        .session--completed:hover {
            opacity: 0.85;
            filter: grayscale(50%);
        }

        .session--active {
            border: 1px solid rgba(59, 130, 246, 0.18);
        }

        .session-group + .session-group {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px dashed rgba(15, 45, 28, 0.14);
        }

        .session-group__title {
            margin: 0 0 0.6rem;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #334155;
        }

        .session-group__empty {
            margin: 0;
            font-size: 0.88rem;
            color: #6b7280;
            padding: 0.4rem 0;
        }

        /* Scan Target Frame */
        .scan-target-frame {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: 5;
            pointer-events: none;
        }

        .scan-target-inner {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 80%;
            height: 80%;
            max-width: 340px;
            max-height: 340px;
        }

        .corner {
            position: absolute;
            width: 28px;
            height: 28px;
            border-color: #34d399;
            border-style: solid;
        }

        .corner.tl { top: 0; left: 0; border-width: 3px 0 0 3px; border-radius: 4px 0 0 0; }
        .corner.tr { top: 0; right: 0; border-width: 3px 3px 0 0; border-radius: 0 4px 0 0; }
        .corner.bl { bottom: 0; left: 0; border-width: 0 0 3px 3px; border-radius: 0 0 0 4px; }
        .corner.br { bottom: 0; right: 0; border-width: 0 3px 3px 0; border-radius: 0 0 4px 0; }

        .scan-target-label {
            position: absolute;
            bottom: -2rem;
            left: 50%;
            transform: translateX(-50%);
            color: rgba(255,255,255,0.85);
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
            text-shadow: 0 1px 3px rgba(0,0,0,0.7);
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .scanner-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            justify-content: center;
        }


        .scanner-help {
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 1rem;
        }

        .text-center { text-align: center; }

        /* Buttons */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-lg {
            padding: 1rem 2rem;
            font-size: 1.125rem;
            min-width: 200px;
        }

        .btn-full { width: 100%; }

        .btn-primary {
            background: #1e5c35;
            color: var(--cream);
        }

        .btn-primary:hover:not(:disabled) {
            background: #18462d;
        }

        .btn-secondary {
            background: #f3f4f6;
            color: var(--text-primary);
            border: 1px solid rgba(15, 45, 28, 0.2);
        }

        .btn-secondary:hover:not(:disabled) {
            background: #e5e7eb;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover:not(:disabled) {
            background: #dc2626;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Manual Entry Collapsible */
        .manual-entry-details {
            margin-top: 1.5rem;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
        }

        .manual-entry-details summary {
            padding: 1rem 1.5rem;
            font-weight: 600;
            cursor: pointer;
            color: #4b5563;
            user-select: none;
            list-style: none; /* Hide default arrow */
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .manual-entry-details summary::-webkit-details-marker {
            display: none;
        }

        .manual-entry-details summary::after {
            content: "▼";
            font-size: 0.8rem;
            transition: transform 0.2s;
        }

        .manual-entry-details[open] summary::after {
            transform: rotate(180deg);
        }

        .details-content {
            padding: 0 1.5rem 1.5rem 1.5rem;
            border-top: 1px solid #e5e7eb;
        }

        .form-grid {
            display: grid;
            gap: 1rem;
            margin-top: 1rem;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-input {
            padding: 0.75rem;
            border: 1px solid rgba(15, 45, 28, 0.2);
            border-radius: 4px;
            font-size: 1rem;
            font-family: inherit;
        }

        .form-input-lg {
            padding: 1rem;
            font-size: 1.125rem;
        }

        .form-input:focus {
            outline: none;
            border-color: #2e8b4a;
            box-shadow: 0 0 0 3px rgba(46, 139, 74, 0.12);
        }

        /* Recent Scans Table */
        .kiosk-table th {
            background: #f8fafc;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
        }

        .kiosk-table td {
            font-size: 1.05rem;
            padding: 1rem;
        }
        
        .text-sm { font-size: 0.9rem !important; color: #64748b; }

        .row-warning {
            background-color: #fffbeb !important;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .kiosk-empty-state {
            padding: 3rem 1rem !important;
            text-align: center;
        }

        .kiosk-empty-icon {
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        .kiosk-empty-icon svg {
            width: 48px;
            height: 48px;
        }

        .scanner-result {
            margin-top: 1rem;
        }

        .portal-alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .portal-alert--success {
            background: #d1fae5;
            border: 1px solid #6ee7b7;
            color: #065f46;
        }

        .portal-alert--error {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #7f1d1d;
        }

        .portal-alert--info {
            background: #e0f2fe;
            border: 1px solid #7dd3fc;
            color: #075985;
        }

        @media (max-width: 992px) {
            .kiosk-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .kiosk-topbar-inner {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .kiosk-user-info {
                width: 100%;
                justify-content: space-between;
            }
        }

        /* Kiosk Status Header V2 */
        .scanner-header-v2 {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
        }

        .scanner-title-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .scanner-title {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: -0.02em;
        }

        .attendance-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            border-radius: 99px;
            font-size: 0.75rem;
            font-weight: 700;
            background: #e2e8f0;
            color: #475569;
            width: fit-content;
        }

        .attendance-status-badge.status--open {
            background: #dcfce7;
            color: #166534;
        }

        .attendance-status-badge.status--closed {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.2); }
            100% { opacity: 1; transform: scale(1); }
        }

        .scanner-windows {
            display: flex;
            gap: 1.5rem;
        }

        .window-item {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .window-label {
            font-size: 0.7rem;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .window-value {
            font-size: 1rem;
            font-weight: 700;
            color: #475569;
            font-family: monospace;
        }

        @media (max-width: 768px) {
            .scanner-header-v2 {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            .window-item {
                align-items: flex-start;
            }
        }
    </style>

    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Status Polling
            async function updateKioskStatus() {
                try {
                    const response = await fetch('{{ route('attendance.kiosk-status') }}');
                    const data = await response.json();
                    
                    const titleEl = document.getElementById('current-event-title');
                    const badgeEl = document.getElementById('attendance-status-badge');
                    const labelEl = document.getElementById('status-label');
                    const timeInEl = document.getElementById('time-in-window');
                    const timeOutEl = document.getElementById('time-out-window');

                    if (data.active) {
                        if (titleEl) titleEl.textContent = data.event_title;
                        if (labelEl) labelEl.textContent = data.status_label;
                        if (timeInEl) timeInEl.textContent = data.time_in;
                        if (timeOutEl) timeOutEl.textContent = data.time_out;

                        // Update Badge Class
                        if (badgeEl) {
                            badgeEl.className = 'attendance-status-badge';
                            if (data.phase === 'time_in' || data.phase === 'time_out') {
                                badgeEl.classList.add('status--open');
                            } else {
                                badgeEl.classList.add('status--closed');
                            }
                        }
                    } else {
                        if (titleEl) titleEl.textContent = 'No Active Session';
                        if (labelEl) labelEl.textContent = 'CLOSED';
                        if (badgeEl) badgeEl.className = 'attendance-status-badge status--closed';
                        if (timeInEl) timeInEl.textContent = '--:--';
                        if (timeOutEl) timeOutEl.textContent = '--:--';
                    }
                } catch (error) {
                    console.error('Status check failed:', error);
                }
            }

            // Initial and interval status check
            updateKioskStatus();
            setInterval(updateKioskStatus, 15000); // Every 15 seconds

            const kioskLogoutLink = document.getElementById('kioskLogoutLink');
            const readerId = 'attendance-reader';
            const result = document.getElementById('attendance-scan-result');
            const startButton = document.getElementById('startAttendanceScan');
            const stopButton = document.getElementById('stopAttendanceScan');
            const manualForm = document.getElementById('manualAttendanceForm');
            const manualInput = document.getElementById('attendanceToken');
            const successOverlay = document.getElementById('scanner-success-overlay');
            const failureOverlay = document.getElementById('scanner-failure-overlay');
            const failureMessageContent = document.getElementById('failure-message-content');
            const scanUrlTemplate = @json(route('attendance.scan', ['token' => '__TOKEN__']));
            
            const idleTimeoutMs = 600000; // Increased to 10 mins for high volume kiosks
            let scanner = null;
            let active = false;
            let requestInFlight = false;
            let idleTimer = null;
            
            // Audio context for beep sound
            let audioCtx = null;

            const playBeep = (type = 'success') => {
                try {
                    if (!audioCtx) {
                        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                    }
                    if (audioCtx.state === 'suspended') {
                        audioCtx.resume();
                    }
                    
                    const oscillator = audioCtx.createOscillator();
                    const gainNode = audioCtx.createGain();
                    
                    oscillator.connect(gainNode);
                    gainNode.connect(audioCtx.destination);
                    
                    if (type === 'success') {
                        oscillator.type = 'sine';
                        oscillator.frequency.setValueAtTime(800, audioCtx.currentTime);
                        oscillator.frequency.exponentialRampToValueAtTime(1200, audioCtx.currentTime + 0.1);
                        gainNode.gain.setValueAtTime(0.5, audioCtx.currentTime);
                        gainNode.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.2);
                        oscillator.start();
                        oscillator.stop(audioCtx.currentTime + 0.2);
                    } else {
                        oscillator.type = 'sawtooth';
                        oscillator.frequency.setValueAtTime(300, audioCtx.currentTime);
                        oscillator.frequency.exponentialRampToValueAtTime(150, audioCtx.currentTime + 0.3);
                        gainNode.gain.setValueAtTime(0.5, audioCtx.currentTime);
                        gainNode.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.3);
                        oscillator.start();
                        oscillator.stop(audioCtx.currentTime + 0.3);
                    }
                } catch (e) {
                    console.warn('Audio context failed', e);
                }
            };

            // Debouncing for continuous scanning
            let lastScannedToken = null;
            let lastScanTime = 0;

            const renderResult = (message, tone = 'error') => {
                const normalizedTone = ['success', 'error', 'info'].includes(tone) ? tone : 'error';
                result.innerHTML = `<div class="portal-alert portal-alert--${normalizedTone}"><div class="portal-alert__content">${message}</div></div>`;
                
                // Clear message after 5 seconds to keep UI clean
                setTimeout(() => {
                    if (result.innerHTML.includes(message)) {
                        result.innerHTML = '';
                    }
                }, 5000);
            };

            const triggerSuccessAnimation = (data) => {
                playBeep('success');
                if (successOverlay && data) {
                    const actionEl = document.getElementById('verification-action');
                    const timeEl = document.getElementById('verification-timestamp');
                    const photoEl = document.getElementById('verification-photo');
                    const nameEl = document.getElementById('verification-name');
                    const idEl = document.getElementById('verification-id');
                    const courseEl = document.getElementById('verification-course');
                    const deptEl = document.getElementById('verification-department');
                    const eventEl = document.getElementById('verification-event');

                    if (actionEl) actionEl.textContent = data.action_label || 'SCAN SUCCESS';
                    if (timeEl) timeEl.textContent = data.timestamp || '';
                    if (photoEl) photoEl.src = data.student?.photo_url || '';
                    if (nameEl) nameEl.textContent = data.student?.name || '';
                    if (idEl) idEl.textContent = data.student?.student_number || '';
                    if (courseEl) courseEl.textContent = data.student?.course || '';
                    if (deptEl) deptEl.textContent = data.student?.department || '';
                    if (eventEl) eventEl.textContent = data.event?.title || '';

                    successOverlay.classList.add('active');
                    setTimeout(() => {
                        successOverlay.classList.remove('active');
                    }, 4000); // Visual verification stays for 4 seconds
                }
            };

            const triggerFailureAnimation = (message) => {
                playBeep('failure');
                if (failureOverlay) {
                    if (failureMessageContent) {
                        failureMessageContent.textContent = message || 'Scan Failed';
                    }
                    failureOverlay.classList.add('active');
                    // Stay longer if it's an "Unregistered" or critical error
                    const duration = (message && (message.includes('Unknown') || message.includes('Unregistered'))) ? 4000 : 2000;
                    setTimeout(() => {
                        failureOverlay.classList.remove('active');
                    }, duration);
                }
            };

            const setButtons = (running) => {
                const targetFrame = document.getElementById('scan-target-frame');
                if (startButton) {
                    startButton.style.display = running ? 'none' : 'inline-flex';
                }
                if (stopButton) {
                    stopButton.style.display = running ? 'inline-flex' : 'none';
                }
                if (targetFrame) {
                    targetFrame.style.display = running ? 'block' : 'none';
                }
            };

            const scheduleIdleLogout = () => {
                if (idleTimer !== null) {
                    window.clearTimeout(idleTimer);
                }
                idleTimer = window.setTimeout(() => {
                    if (kioskLogoutLink?.href) {
                        window.location.assign(kioskLogoutLink.href);
                    }
                }, idleTimeoutMs);
            };

            const extractToken = (value) => {
                const trimmed = String(value || '').trim();
                if (trimmed === '') return '';
                try {
                    const url = new URL(trimmed);
                    const segments = url.pathname.split('/').filter(Boolean);
                    return segments[segments.length - 1] || '';
                } catch (error) {
                    return trimmed.split('/').filter(Boolean).pop() || trimmed;
                }
            };

            const normalizeFailureMessage = (message) => {
                const fallback = String(message || 'Scan failed.');
                const folded = fallback.toLowerCase();
                if (folded.includes('invalid') || folded.includes('unreadable') || folded.includes('unregistered')) {
                    return 'Unknown student - Unregistered QR. Ask the student to verify their account QR.';
                }

                return fallback;
            };

            const submitToken = async (rawValue, source = 'scanner') => {
                if (requestInFlight) return;

                const token = extractToken(rawValue);
                if (!token) {
                    renderResult('Enter a valid QR token or scan URL.', 'error');
                    return;
                }

                const requestUrl = scanUrlTemplate.replace('__TOKEN__', encodeURIComponent(token));
                requestInFlight = true;
                
                try {
                    const response = await fetch(requestUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ token })
                    });

                    // 419 Page Expired handling
                    if (response.status === 419) {
                        window.location.reload();
                        return;
                    }

                    if (!response.ok && [401, 403].includes(response.status)) {
                        renderResult('Session expired or unauthorized. Please sign in again.', 'error');
                        setTimeout(() => window.location.assign(@json(route('kiosk.login'))), 1200);
                        return;
                    }

                    const contentType = response.headers.get('content-type') || '';
                    if (!contentType.includes('application/json')) {
                        renderResult('Unexpected server response. Refreshing kiosk session...', 'error');
                        setTimeout(() => window.location.reload(), 1000);
                        return;
                    }

                    const data = await response.json();
                    
                    if (data.success === true) {
                        triggerSuccessAnimation(data);
                        renderResult(data.message || 'Attendance processed.', 'success');
                        if (source === 'manual' && manualInput) {
                            manualInput.value = '';
                        }
                    } else {
                        const failureMessage = normalizeFailureMessage(data.message);
                        triggerFailureAnimation(failureMessage);
                        renderResult(failureMessage, 'error');
                    }

                } catch (error) {
                    renderResult('Attendance validation failed. Check your connection.', 'error');
                } finally {
                    requestInFlight = false;
                }
            };

            const stopScanner = async () => {
                if (!scanner || !active) return;
                try { await scanner.stop(); } catch (error) {}
                try { await scanner.clear(); } catch (error) {}
                active = false;
                setButtons(false);
                lastScannedToken = null;
            };

            startButton?.addEventListener('click', async () => {
                scheduleIdleLogout();
                if (active || requestInFlight) return;

                if (typeof Html5Qrcode === 'undefined') {
                    renderResult('QR scanner library could not be loaded. Use manual entry.', 'error');
                    return;
                }

                scanner = new Html5Qrcode(readerId);

                try {
                    setButtons(true);
                    result.innerHTML = '';
                    
                    await scanner.start(
                        { facingMode: 'environment' },
                        {
                            fps: 20,
                            // Use a dynamic qrbox that takes up 85% of the scanning area
                            // This prevents the "must be inside the small box" problem
                            qrbox: (viewfinderWidth, viewfinderHeight) => {
                                const minDim = Math.min(viewfinderWidth, viewfinderHeight);
                                const size = Math.floor(minDim * 0.85);
                                return { width: size, height: size };
                            },
                            // Do NOT set aspectRatio — let the camera use its native ratio
                            // to avoid black bars and scanning dead zones
                            rememberLastUsedCamera: true,
                            showTorchButtonIfSupported: true,
                            experimentalFeatures: {
                                useBarCodeDetectorIfSupported: true  // Uses native browser API when available (faster)
                            }
                        },
                        async (decodedText) => {
                            if (requestInFlight) return;
                            
                            const now = Date.now();
                            // Debounce: ignore same token within 4 seconds
                            if (decodedText === lastScannedToken && (now - lastScanTime) < 4000) {
                                return;
                            }
                            
                            lastScannedToken = decodedText;
                            lastScanTime = now;
                            
                            // Visual feedback that scan happened
                            if (result) result.innerHTML = '<div class="portal-alert portal-alert--info">Processing scan...</div>';
                            
                            await submitToken(decodedText, 'scanner');
                        }
                    );

                    active = true;
                } catch (error) {
                    setButtons(false);
                    renderResult('Camera access unavailable. Use manual token validation.', 'error');
                }
            });

            stopButton?.addEventListener('click', async () => {
                scheduleIdleLogout();
                await stopScanner();
                renderResult('Camera stopped.', 'success');
            });

            manualForm?.addEventListener('submit', async (event) => {
                event.preventDefault();
                scheduleIdleLogout();
                await submitToken(manualInput?.value || '', 'manual');
            });

            ['click', 'keydown', 'touchstart', 'mousemove'].forEach((eventName) => {
                document.addEventListener(eventName, scheduleIdleLogout, { passive: true });
            });

            setButtons(false);
            scheduleIdleLogout();
        });
    </script>
</body>
</html>


