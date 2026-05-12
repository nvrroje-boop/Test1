<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSG Management System | CPSU Hinoba-an Campus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('ssg-logo.png') }}">
    <link href="/css/welcome.css" rel="stylesheet">
</head>
@php
    $currentUser = auth()->user();
    $kioskUrl = route('kiosk.login');
    $kioskLabel = 'Kiosk Login';
    $kioskCopy = 'Admins and SSG officers sign in to launch the attendance kiosk.';

    if ($currentUser?->isAdmin()) {
        $kioskLabel = 'Open Admin Kiosk';
        $kioskCopy = 'Jump into the admin attendance workspace and open the event kiosk.';
    } elseif ($currentUser?->isOfficer()) {
        $kioskLabel = 'Open Officer Kiosk';
        $kioskCopy = 'Jump into the officer attendance workspace and open the event kiosk.';
    }
@endphp
<body>
    <a href="#main-content" class="skip-link">Skip to content</a>
    <header class="public-nav">
        <div class="container public-nav-inner">
            <a href="{{ route('welcome') }}" class="nav-brand" aria-label="SSG Management System home">
                <div class="nav-brand-mark">
                    <img src="/ssg-logo.png" alt="CPSU SSG logo">
                </div>
                <div>
                    <div class="nav-brand-name">SSG Management System</div>
                    <div class="nav-brand-sub">CPSU Hinoba-an Campus</div>
                </div>
            </a>

            <nav class="public-nav-actions">
                <button class="nav-toggle" type="button" id="navToggle" aria-label="Toggle navigation">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                <div class="nav-links" id="navLinks">
                    <a href="#home" class="nav-link">Home</a>
                    <a href="#announcements" class="nav-link">Announcements</a>
                    <a href="#events" class="nav-link">Events</a>
                    <a href="#about" class="nav-link">About</a>
                    @if ($currentUser?->isAdmin() || $currentUser?->isOfficer())
                        <a href="{{ $kioskUrl }}" class="nav-link nav-link--kiosk">Kiosk</a>
                    @endif
                </div>
            </nav>
        </div>
    </header>

    <main id="main-content">
        <section class="hero" id="home">
            <div class="container hero-inner">
                <div class="hero-copy">
                    <span class="ssg-badge"><span class="ssg-badge-dot"></span> Supreme Student Government</span>
                    <h1 class="hero-title">Empowering <span class="hero-title__emphasis">Student Voice</span>.</h1>
                    <h1 class="hero-title">& <span class="hero-title__emphasis">Leadership</span>.</h1>
                    <p class="hero-body">The official management portal of the Supreme Student Government at Central Philippines State University &ndash; Hinoba-an Campus. Stay updated with announcements, events, and student support through a single public-facing portal for official notices, event schedules, and attendance management across CPSU Hinoba-an.</p>
                    <div class="hero-highlights">
                        <div class="hero-highlight">
                            <strong>Public</strong>
                            <span>Announcements and event schedules are accessible to everyone on any device.</span>
                        </div>
                        <div class="hero-highlight">
                            <strong>Full access after login</strong>
                            <span>Students, officers, move into role-based workspaces.</span>
                        </div>
                    </div>
                    <div class="hero-actions-group">
                        <div class="hero-actions">
                            <a href="{{ route('login') }}" class="btn-gold">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:18px;height:18px;"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                                <span>Sign In to Portal</span>
                            </a>
                            <a href="{{ $kioskUrl }}" class="btn-kiosk-ghost">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:18px;height:18px;"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 7h.01"/><path d="M17 7h.01"/><path d="M7 17h.01"/><path d="M17 17h.01"/></svg>
                                <span>Continue to Kiosk</span>
                            </a>
                        </div>
                    </div>
                    <div class="hero-proof">
                        <span>Live public access via ngrok</span>
                        <span>QR attendance ready</span>
                        <span>Concern reply workflow active</span>
                    </div>
                </div>

                <aside class="hero-visual" aria-label="Today's campus snapshot">
                    <div class="hero-orb hero-orb-one"></div>
                    <div class="hero-orb hero-orb-two"></div>
                    <div class="hero-summary">
                        <div class="hero-summary-head">
                            <span class="summary-kicker">What's On Today</span>
                        </div>
                        <div class="hero-stats">
                            <div class="stat-item">
                                <div class="stat-value">{{ $stats['students'] ?? 0 }}</div>
                                <div class="stat-name">Active Students</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value">{{ $stats['events'] ?? 0 }}</div>
                                <div class="stat-name">Upcoming Events</div>
                            </div>
                        </div>
                        <div class="hero-summary-note">
                            <p>The portal delivers role-based access for all campus activities, announcements, and event management.</p>
                        </div>
                        <div class="hero-kiosk-card">
                            <span class="hero-kiosk-card__eyebrow">Attendance Kiosk</span>
                            <strong>{{ $kioskLabel }}</strong>
                            <p>{{ $kioskCopy }}</p>
                            
                            <div class="hero-kiosk-card__action-zone">
                                <span class="hero-kiosk-card__hint">For SSG officers scanning QR attendance.</span>
                                <a href="{{ $kioskUrl }}" class="hero-kiosk-card__button" aria-label="Launch kiosk mode">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
                                    <span>Launch Kiosk</span>
                                </a>
                            </div>
                        </div>
                        <div class="hero-summary-footer">
                            <small>Live campus operations, available anytime, anywhere, on all devices.</small>
                        </div>
                    </div>
                </aside>
            </div>
        </section>

        <section class="signal-band" aria-label="Platform highlights">
            <div class="container signal-grid">
                <article class="signal-item">
                    <span class="signal-index">01</span>
                    <div>
                        <strong>Official announcement feed</strong>
                        <p>Public visitors see current notices instantly, while students receive full role-targeted content after sign-in.</p>
                    </div>
                </article>
                <article class="signal-item">
                    <span class="signal-index">02</span>
                    <div>
                        <strong>Attendance workflows with QR</strong>
                        <p>Attendance-required events are prepared for secure QR issuance, scanning, and validation.</p>
                    </div>
                </article>
                <article class="signal-item">
                    <span class="signal-index">03</span>
                    <div>
                        <strong>Student concerns with reply tracking</strong>
                        <p>Students submit concerns in one place, and officers or admins manage replies through the portal.</p>
                    </div>
                </article>
            </div>
        </section>

        <section class="public-section" id="announcements">
            <div class="container">
                <div class="section-head">
                    <div>
                        <span class="section-kicker">Official Notices</span>
                        <h2 class="section-title">Latest announcements from the SSG.</h2>
                    </div>
                    <p class="section-copy">The public feed shows currently published campus-wide updates from the student government. Students see role-targeted content after sign-in.</p>
                </div>

                <div class="content-grid">
                    @forelse ($announcements->take(3) as $announcement)
                        <article class="feed-card">
                            <div class="feed-card-body">
                                <span class="feed-chip">Published</span>
                                <h3>{{ $announcement->title }}</h3>
                                <p>{{ $announcement->description ?: \Illuminate\Support\Str::limit($announcement->message, 140) }}</p>
                                <div class="feed-meta">
                                    <span>Published {{ $announcement->sent_at?->format('M d, Y') ?? $announcement->created_at?->format('M d, Y') }}</span>
                                    <span>Campus notice</span>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="feed-card">
                            <div class="feed-card-body">
                                <span class="feed-chip">No notices</span>
                                <h3>No published announcements yet.</h3>
                                <p>New public notices will appear here once they are sent through the system.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
                <div class="section-footer">
                    <a href="{{ route('login') }}" class="btn-text">View all announcements &rarr;</a>
                </div>
            </div>
        </section>

        <section class="public-section" id="events" style="padding-top: 0;">
            <div class="container">
                <div class="section-head">
                    <div>
                        <span class="section-kicker">Upcoming Events</span>
                        <h2 class="section-title">Public event schedules and attendance-ready activities.</h2>
                    </div>
                    <p class="section-copy">Students can register attendance through secure QR workflows in the portal. Officers and admins manage publishing, scheduling, and monitoring from their dashboards.</p>
                </div>

                <div class="content-grid">
                    @forelse ($events->take(3) as $event)
                        <article class="feed-card">
                            <div class="feed-card-body">
                                <span class="feed-chip">{{ $event->attendance_required ? 'Attendance Required' : 'Open Event' }}</span>
                                <h3>{{ $event->event_title }}</h3>
                                <p>{{ $event->event_description }}</p>
                                <div class="feed-meta">
                                    <span>{{ optional($event->event_date)->format('M d, Y') ?? $event->event_date }} {{ substr((string) $event->event_time, 0, 5) }}</span>
                                    <span>{{ $event->location }}</span>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="feed-card">
                            <div class="feed-card-body">
                                <span class="feed-chip">No events</span>
                                <h3>No upcoming events yet.</h3>
                                <p>Once officers publish new event schedules, they will appear in this section automatically.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="public-section portal-band" id="workspaces">
            <div class="container">
                <div class="section-head">
                    <div>
                        <span class="section-kicker">Role-Based Workspaces</span>
                        <h2 class="section-title" style="color: var(--cream);">Designed for public access, student action, officer operations, and admin control.</h2>
                    </div>
                    <p class="section-copy">Each portal surface is built around a different operating need: public information, student participation, officer publishing, and administrative oversight.</p>
                </div>

                <div class="role-cards-grid">
                    <div class="role-card">
                        <div class="role-card__icon role-card__icon--public">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <strong class="role-card__name">Public</strong>
                        <span class="role-card__desc">Open campus updates, public events, and the front-door experience for the SSG system.</span>
                    </div>
                    <div class="role-card">
                        <div class="role-card__icon role-card__icon--student">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        <strong class="role-card__name">Student</strong>
                        <span class="role-card__desc">Announcements, events, profile updates, attendance presentation, and concern submission with tracked replies.</span>
                    </div>
                    <div class="role-card">
                        <div class="role-card__icon role-card__icon--officer">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        </div>
                        <strong class="role-card__name">Officer</strong>
                        <span class="role-card__desc">Announcement and event management, concern handling, and attendance monitoring for operational workflows.</span>
                    </div>
                    <div class="role-card">
                        <div class="role-card__icon role-card__icon--admin">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </div>
                        <strong class="role-card__name">Admin</strong>
                        <span class="role-card__desc">Full system configuration, database oversight, permission control, and semester-level timeline synchronization.</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="vmg-band" id="about">
            <div class="container">
                <div class="vmg-head">
                    <h2 class="vmg-title">Vision, Mission, and Goal</h2>
                    <p class="vmg-lead">The institutional direction that guides CPSU service delivery, academic quality, and technology-driven development.</p>
                </div>
                <div class="vmg-grid">
                    <article class="vmg-item vmg-item--vision">
                        <div class="vmg-item__head">
                            <span class="vmg-item__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="3"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="M2 12h2"></path><path d="M20 12h2"></path></svg>
                            </span>
                            <h3 class="vmg-item__title">Vision</h3>
                        </div>
                        <p class="vmg-item__text">CPSU as the leading technology-driven multi-disciplinary university by 2030.</p>
                    </article>
                    <article class="vmg-item vmg-item--mission">
                        <div class="vmg-item__head">
                            <span class="vmg-item__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16"></path><path d="M4 12h10"></path><path d="M4 18h7"></path><path d="M19 15l2.5 2.5L19 20"></path></svg>
                            </span>
                            <h3 class="vmg-item__title">Mission</h3>
                        </div>
                        <p class="vmg-item__text">CPSU is committed to producing competent graduates who can generate and extend leading technologies in multi-disciplinary areas beneficial to the community.</p>
                    </article>
                    <article class="vmg-item vmg-item--goal">
                        <div class="vmg-item__head">
                            <span class="vmg-item__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h10v10H7z"></path><path d="m9 12 2 2 4-4"></path></svg>
                            </span>
                            <h3 class="vmg-item__title">Goal</h3>
                        </div>
                        <p class="vmg-item__text">To provide efficient, quality, technology-driven, and gender-sensitive products and services.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="cta-band">
            <div class="container">
                <div class="cta-panel">
                    <div>
                        <span class="section-kicker">Portal Access</span>
                        <h2 class="section-title">Ready to continue into your workspace?</h2>
                        <p>Students, officers, and administrators use the same system with separate dashboards, permissions, and database-backed actions.</p>
                    </div>
                    <div class="cta-actions">
                        <a href="{{ route('login') }}" class="btn-gold">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:18px;height:18px;"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                            <span>Sign In to Portal</span>
                        </a>
                        <a href="{{ $kioskUrl }}" class="btn-kiosk btn-kiosk--surface">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:18px;height:18px;"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 7h.01"/><path d="M17 7h.01"/><path d="M7 17h.01"/><path d="M17 17h.01"/></svg>
                            <span>Continue to Kiosk</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-title">SSG Management System</div>
                    <div class="footer-contact">
                        <span>Central Philippines State University</span>
                        <span>Hinoba-an Campus</span>
                    </div>
                </div>
                <div class="footer-section">
                    <div class="footer-links">
                        <a href="#home">Home</a>
                        <a href="#announcements">Announcements</a>
                        <a href="#events">Events</a>
                        <a href="#about">About</a>
                    </div>
                </div>
                <div class="footer-section">
                    <div class="footer-year">Academic Year {{ now()->format('Y') }}</div>
                    <div class="footer-copy">&copy; {{ now()->format('Y') }} Supreme Student Government. All rights reserved.</div>
                </div>
            </div>
        </div>
    </footer>

    <script>
        (() => {
            const navToggle = document.getElementById('navToggle');
            const navLinks = document.getElementById('navLinks');

            navToggle?.addEventListener('click', () => {
                navLinks?.classList.toggle('open');
            });

            navLinks?.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => navLinks.classList.remove('open'));
            });
        })();
    </script>
</body>
</html>
