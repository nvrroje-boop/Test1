document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const dropdownButtons = document.querySelectorAll('[data-dropdown-target]');
    const notificationsUrl = body.dataset.notificationsUrl;
    const notificationsReadUrlTemplate = body.dataset.notificationsReadUrlTemplate;
    const notificationsReadAllUrl = body.dataset.notificationsReadAllUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const desktopQuery = window.matchMedia('(min-width: 1024px)');

    const closeAllDropdowns = (exceptId = null) => {
        document.querySelectorAll('.dropdown-menu.show').forEach((menu) => {
            if (menu.id !== exceptId) {
                menu.classList.remove('show');
            }
        });
    };

    const closeSidebar = () => {
        sidebar?.classList.remove('open');
        sidebarOverlay?.classList.remove('show');
    };

    const syncDesktopState = () => {
        if (desktopQuery.matches) {
            closeSidebar();
        }
    };

    const dismissAlerts = () => {
        document.querySelectorAll('[data-alert]').forEach((alert) => {
            const closeButton = alert.querySelector('[data-alert-close]');
            const dismiss = () => alert.remove();

            closeButton?.addEventListener('click', dismiss);
            window.setTimeout(dismiss, 5000);
        });
    };

    const escapeHtml = (text) => {
        const value = String(text ?? '');
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        };

        return value.replace(/[&<>"']/g, (character) => map[character]);
    };

    const renderNotifications = (data) => {
        const notificationCount = document.getElementById('notification-count');
        const notificationHeader = document.getElementById('notification-header');
        const notificationList = document.getElementById('notification-list');
        const notificationMarkAll = document.getElementById('notificationMarkAll');

        if (!notificationList || !notificationHeader || !notificationCount || !notificationMarkAll) {
            return;
        }

        notificationCount.textContent = data.unread;
        notificationCount.style.display = data.unread > 0 ? 'flex' : 'none';
        notificationHeader.textContent = `Notifications (${data.unread})`;
        notificationMarkAll.style.display = data.unread > 0 ? 'inline-flex' : 'none';

        if (!data.notifications || data.notifications.length === 0) {
            notificationList.innerHTML = '<div class="dropdown-item portal-dropdown__item--muted">No notifications yet.</div>';
            return;
        }

        notificationList.innerHTML = data.notifications.map((notification) => `
            <button
                type="button"
                class="dropdown-item portal-notification-item ${notification.read ? '' : 'portal-notification-item--unread'}"
                data-notification-id="${notification.id}"
                data-notification-link="${encodeURIComponent(notification.link || '')}"
            >
                <div class="portal-notification-item__body">
                    <strong>${escapeHtml(notification.title)}</strong>
                    <div class="portal-notification__message">${escapeHtml(notification.message || '')}</div>
                    <div class="portal-notification__time">${escapeHtml(notification.time)}</div>
                </div>
                ${notification.read ? '' : '<span class="portal-notification-item__dot" aria-hidden="true"></span>'}
            </button>
        `).join('');
    };

    const postNotificationAction = async (url) => {
        if (!url) {
            return;
        }

        await fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        });
    };

    const markNotificationRead = async (id) => {
        if (!notificationsReadUrlTemplate) {
            return;
        }

        const url = notificationsReadUrlTemplate.replace('/0/read', `/${id}/read`);
        await postNotificationAction(url);
    };

    const loadNotifications = () => {
        if (!notificationsUrl) {
            return;
        }

        fetch(notificationsUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then((response) => response.json())
            .then(renderNotifications)
            .catch(() => {});
    };

    document.getElementById('notificationMarkAll')?.addEventListener('click', async (event) => {
        event.preventDefault();
        await postNotificationAction(notificationsReadAllUrl);
        loadNotifications();
    });

    document.getElementById('notification-list')?.addEventListener('click', async (event) => {
        const item = event.target.closest('[data-notification-id]');

        if (!item) {
            return;
        }

        const id = item.dataset.notificationId;
        const link = decodeURIComponent(item.dataset.notificationLink || '');

        await markNotificationRead(id);
        loadNotifications();

        if (link) {
            window.location.href = link;
        }
    });

    sidebarToggle?.addEventListener('click', () => {
        if (desktopQuery.matches) {
            return;
        }

        sidebar?.classList.toggle('open');
        sidebarOverlay?.classList.toggle('show');
    });

    sidebarOverlay?.addEventListener('click', closeSidebar);

    dropdownButtons.forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const target = document.getElementById(button.dataset.dropdownTarget);

            if (!target) {
                return;
            }

            const willOpen = !target.classList.contains('show');
            closeAllDropdowns(button.dataset.dropdownTarget);
            target.classList.toggle('show', willOpen);
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.dropdown-wrap')) {
            closeAllDropdowns();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllDropdowns();
            closeSidebar();
        }
    });

    desktopQuery.addEventListener('change', syncDesktopState);

    dismissAlerts();
    syncDesktopState();
    loadNotifications();
    window.setInterval(loadNotifications, 5000);

    // PWA Service Worker Registration with proper error handling
    let serviceWorkerReady = false;
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js')
            .then((registration) => {
                serviceWorkerReady = true;
                console.log('✓ Service Worker registered successfully');
                // After SW is ready, trigger install check
                window.dispatchEvent(new CustomEvent('ssg:service-worker-ready'));
            })
            .catch((error) => {
                console.warn('✗ Service Worker registration failed:', error);
            });
    }

    // Use the global deferredInstallPrompt and installPromptAvailable set in the head
    // This ensures we capture the beforeinstallprompt event early
    window.ssgPwaInstall = async () => {
        if (window.deferredInstallPrompt) {
            try {
                console.log('Showing install prompt...');
                window.deferredInstallPrompt.prompt();
                const choice = await window.deferredInstallPrompt.userChoice;

                if (choice.outcome === 'accepted') {
                    console.log('✓ User accepted PWA installation');
                    window.deferredInstallPrompt = null;
                    window.installPromptAvailable = false;
                    return true;
                } else {
                    console.log('✗ User dismissed PWA installation');
                    window.deferredInstallPrompt = null;
                    return false;
                }
            } catch (error) {
                console.error('Error showing install prompt:', error);
                return false;
            }
        }
        return false;
    };

    // Check PWA criteria
    window.checkPwaCriteria = async () => {
        const checks = {
            https: window.location.protocol === 'https:' || window.location.hostname === 'localhost',
            manifest: document.querySelector('link[rel="manifest"]') !== null,
            serviceWorker: serviceWorkerReady,
            installPrompt: window.installPromptAvailable,
        };
        console.log('PWA Criteria Check:', checks);
        return checks;
    };

    // Validate manifest
    window.validateManifest = async () => {
        try {
            const manifestLink = document.querySelector('link[rel="manifest"]');
            if (!manifestLink) {
                console.warn('✗ Manifest link not found in HTML');
                return { valid: false, error: 'Manifest link missing' };
            }

            const manifestUrl = manifestLink.getAttribute('href');
            const response = await fetch(manifestUrl);
            if (!response.ok) {
                console.warn(`✗ Manifest fetch failed: ${response.status}`);
                return { valid: false, error: `HTTP ${response.status}` };
            }

            const manifest = await response.json();
            console.log('✓ Manifest loaded:', manifest);

            // Validate required fields
            const required = ['name', 'short_name', 'start_url', 'display', 'icons'];
            const missing = required.filter(field => !manifest[field]);
            if (missing.length > 0) {
                console.warn('Manifest missing fields:', missing);
                return { valid: false, error: `Missing fields: ${missing.join(', ')}` };
            }

            return { valid: true, manifest };
        } catch (error) {
            console.error('Manifest validation error:', error);
            return { valid: false, error: error.message };
        }
    };

    window.ssgPwaInstall = async () => {
        if (deferredInstallPrompt) {
            try {
                deferredInstallPrompt.prompt();
                const choice = await deferredInstallPrompt.userChoice;
                deferredInstallPrompt = null;
                installPromptAvailable = false;
                return choice.outcome === 'accepted';
            } catch (error) {
                console.error('Error showing install prompt:', error);
                return false;
            }
        }
        return false;
    };

    const OFFLINE_QUEUE_KEY = 'ssg_offline_queue_v1';

    const readQueue = () => {
        try {
            return JSON.parse(localStorage.getItem(OFFLINE_QUEUE_KEY) || '[]');
        } catch {
            return [];
        }
    };

    const writeQueue = (items) => {
        localStorage.setItem(OFFLINE_QUEUE_KEY, JSON.stringify(items));
        window.dispatchEvent(new CustomEvent('ssg:offline-queue-updated', { detail: { count: items.length } }));
    };

    const enqueueOfflineAction = (action) => {
        const queue = readQueue();
        queue.push({
            ...action,
            id: `${Date.now()}_${Math.random().toString(16).slice(2)}`,
            queuedAt: new Date().toISOString(),
        });
        writeQueue(queue);
    };

    const flushOfflineQueue = async () => {
        if (!navigator.onLine) {
            return;
        }

        const queue = readQueue();
        if (!queue.length) {
            return;
        }

        const remaining = [];
        for (const item of queue) {
            try {
                const response = await fetch(item.url, {
                    method: item.method || 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(item.payload || {}),
                });

                if (!response.ok) {
                    remaining.push(item);
                }
            } catch {
                remaining.push(item);
            }
        }

        writeQueue(remaining);
    };

    window.ssgOfflineQueue = {
        enqueue: enqueueOfflineAction,
        flush: flushOfflineQueue,
        count: () => readQueue().length,
    };

    window.addEventListener('online', () => {
        flushOfflineQueue();
    });

    flushOfflineQueue();
});
