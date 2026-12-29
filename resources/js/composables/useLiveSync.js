import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const POLL_INTERVAL_MS = 2000;
const TOAST_TTL_MS = 6500;
const FORM_ONLY_ROUTES = ['/books/create', '/profile', '/settings'];

const knownNotificationIds = new Set();
const activeToasts = ref([]);
const toastTimers = new Map();
let trackedUserId = null;

export const isLiveSyncReloading = ref(false);

const dismissToast = (id) => {
    const timer = toastTimers.get(id);
    if (timer) {
        clearTimeout(timer);
        toastTimers.delete(id);
    }

    activeToasts.value = activeToasts.value.filter((item) => item.id !== id);
};

const clearAllToasts = () => {
    for (const timer of toastTimers.values()) {
        clearTimeout(timer);
    }
    toastTimers.clear();
    activeToasts.value = [];
};

const pushToast = (notification) => {
    if (!notification?.id) {
        return;
    }

    if (activeToasts.value.some((existing) => existing.id === notification.id)) {
        return;
    }

    activeToasts.value = [notification, ...activeToasts.value].slice(0, 3);

    const timer = setTimeout(() => {
        dismissToast(notification.id);
    }, TOAST_TTL_MS);

    toastTimers.set(notification.id, timer);
};

const seedKnownNotifications = (items) => {
    for (const item of items ?? []) {
        if (item?.id) {
            knownNotificationIds.add(item.id);
        }
    }
};

const isFormOnlyRoute = (path) => FORM_ONLY_ROUTES.includes(path);

const isPageBusy = () => {
    if (typeof document === 'undefined') {
        return false;
    }

    if (document.querySelector('main .fixed.inset-0.z-50, main [data-modal-open]')) {
        return true;
    }

    const activeEl = document.activeElement;
    if (!activeEl) {
        return false;
    }

    const tag = activeEl.tagName;
    if (tag === 'TEXTAREA' || tag === 'SELECT') {
        return true;
    }

    if (tag === 'INPUT') {
        const type = (activeEl.getAttribute('type') || 'text').toLowerCase();

        return !['button', 'submit', 'reset', 'checkbox', 'radio'].includes(type);
    }

    return activeEl.isContentEditable === true;
};

/**
 * Keep the active authenticated workspace synchronized in near real time
 * without interrupting open modals or active form inputs.
 */
export function useLiveSync() {
    const page = usePage();
    const authUser = computed(() => page.props.auth?.user ?? null);
    const currentPath = computed(() => page.url.split('?')[0]);

    const syncStatus = ref(
        typeof navigator !== 'undefined' && !navigator.onLine ? 'offline' : 'live',
    );
    const lastSyncedVersion = ref(page.props.liveVersion ?? null);
    const lastNotifVersion = ref(page.props.liveVersion ?? null);
    const latestServerVersion = ref(page.props.liveVersion ?? null);

    let pollTimer = null;
    let flushTimer = null;
    let isPolling = false;
    let isReloading = false;
    let userRequestInFlight = false;
    let lastCheckAt = 0;
    let destroyed = false;
    let removeInertiaStartListener = null;
    let removeInertiaFinishListener = null;

    watch(
        () => [authUser.value?.id ?? null, page.props.notifications?.items],
        ([userId, items]) => {
            if (!userId) {
                trackedUserId = null;
                knownNotificationIds.clear();
                clearAllToasts();

                return;
            }

            if (trackedUserId !== userId) {
                trackedUserId = userId;
                knownNotificationIds.clear();
                clearAllToasts();
                seedKnownNotifications(items);

                return;
            }

            if (!isReloading) {
                seedKnownNotifications(items);
            }
        },
        { immediate: true },
    );

    watch(
        () => page.props.liveVersion,
        (nextVersion) => {
            if (!nextVersion) {
                return;
            }

            lastSyncedVersion.value = nextVersion;
            lastNotifVersion.value = nextVersion;
            latestServerVersion.value = nextVersion;
        },
    );

    const scheduleNextPoll = () => {
        if (pollTimer) {
            clearTimeout(pollTimer);
            pollTimer = null;
        }

        if (destroyed || !authUser.value) {
            return;
        }

        if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
            return;
        }

        pollTimer = setTimeout(() => {
            checkNow();
        }, POLL_INTERVAL_MS);
    };

    const handleNewNotificationsFromReload = (reloadedPage) => {
        const items = reloadedPage?.props?.notifications?.items
            ?? page.props.notifications?.items
            ?? [];

        const newUnread = [...items]
            .reverse()
            .filter((item) => item?.id && !item.is_read && !knownNotificationIds.has(item.id));

        for (const item of newUnread) {
            pushToast(item);
        }

        seedKnownNotifications(items);
    };

    const triggerReload = ({ onlyNotificationsOnly, targetVersion }) => {
        if (isReloading || destroyed) {
            return;
        }

        isReloading = true;
        isLiveSyncReloading.value = true;
        syncStatus.value = 'syncing';

        const options = {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (reloadedPage) => {
                handleNewNotificationsFromReload(reloadedPage);
                lastNotifVersion.value = targetVersion;

                if (!onlyNotificationsOnly || isFormOnlyRoute(currentPath.value)) {
                    lastSyncedVersion.value = reloadedPage?.props?.liveVersion ?? targetVersion;
                }
            },
            onFinish: () => {
                isReloading = false;
                isLiveSyncReloading.value = false;
                if (destroyed) {
                    return;
                }

                if (typeof navigator !== 'undefined' && !navigator.onLine) {
                    syncStatus.value = 'offline';
                } else if (isPageBusy() && latestServerVersion.value !== lastSyncedVersion.value) {
                    syncStatus.value = 'paused';
                } else {
                    syncStatus.value = 'live';
                }

                scheduleNextPoll();
            },
        };

        if (onlyNotificationsOnly) {
            options.only = ['notifications'];
        } else {
            options.except = ['flash'];
        }

        router.reload(options);
    };

    const applyServerVersion = (serverVersion) => {
        if (!serverVersion || isReloading || destroyed) {
            return;
        }

        latestServerVersion.value = serverVersion;

        if (isFormOnlyRoute(currentPath.value)) {
            if (serverVersion !== lastNotifVersion.value) {
                triggerReload({
                    onlyNotificationsOnly: true,
                    targetVersion: serverVersion,
                });
            }

            return;
        }

        if (serverVersion === lastSyncedVersion.value) {
            if (typeof navigator === 'undefined' || navigator.onLine) {
                syncStatus.value = 'live';
            }

            return;
        }

        if (userRequestInFlight || isPageBusy()) {
            syncStatus.value = userRequestInFlight ? 'syncing' : 'paused';

            if (!userRequestInFlight && serverVersion !== lastNotifVersion.value) {
                triggerReload({
                    onlyNotificationsOnly: true,
                    targetVersion: serverVersion,
                });
            }

            return;
        }

        triggerReload({
            onlyNotificationsOnly: false,
            targetVersion: serverVersion,
        });
    };

    const checkNow = async ({ force = false } = {}) => {
        if (destroyed || !authUser.value) {
            return;
        }

        if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
            return;
        }

        if (typeof navigator !== 'undefined' && !navigator.onLine) {
            syncStatus.value = 'offline';
            scheduleNextPoll();

            return;
        }

        const now = Date.now();
        if (!force && (isPolling || isReloading || now - lastCheckAt < 400)) {
            scheduleNextPoll();

            return;
        }

        isPolling = true;
        lastCheckAt = now;

        try {
            const response = await fetch('/live-state', {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (response.status === 401) {
                if (typeof window !== 'undefined' && window.location.pathname !== '/login') {
                    window.location.href = '/login';
                }

                return;
            }

            if (response.status === 419) {
                syncStatus.value = 'paused';

                return;
            }

            if (response.ok) {
                const payload = await response.json();
                if (payload?.version) {
                    applyServerVersion(payload.version);
                }
            }
        } catch {
            syncStatus.value = typeof navigator !== 'undefined' && !navigator.onLine ? 'offline' : 'paused';
        } finally {
            isPolling = false;
            if (!isReloading) {
                scheduleNextPoll();
            }
        }
    };

    const scheduleDeferredFlush = () => {
        if (flushTimer) {
            clearTimeout(flushTimer);
        }

        flushTimer = setTimeout(() => {
            if (destroyed || !authUser.value || isReloading) {
                return;
            }

            if (!userRequestInFlight && !isPageBusy() && latestServerVersion.value && latestServerVersion.value !== lastSyncedVersion.value) {
                applyServerVersion(latestServerVersion.value);
            }
        }, 180);
    };

    const handleVisibilityOrFocus = () => {
        if (typeof document !== 'undefined' && document.visibilityState === 'visible') {
            checkNow();
        }
    };

    const handleOnline = () => {
        syncStatus.value = 'live';
        checkNow({ force: true });
    };

    const handleOffline = () => {
        syncStatus.value = 'offline';
    };

    onMounted(() => {
        if (!authUser.value) {
            return;
        }

        removeInertiaStartListener = router.on('start', () => {
            if (!isReloading) {
                userRequestInFlight = true;
            }
        });

        removeInertiaFinishListener = router.on('finish', () => {
            if (!isReloading) {
                userRequestInFlight = false;
                seedKnownNotifications(page.props.notifications?.items);
            }
        });

        document.addEventListener('visibilitychange', handleVisibilityOrFocus);
        document.addEventListener('focusout', scheduleDeferredFlush);
        document.addEventListener('click', scheduleDeferredFlush);
        window.addEventListener('focus', handleVisibilityOrFocus);
        window.addEventListener('online', handleOnline);
        window.addEventListener('offline', handleOffline);

        scheduleNextPoll();
    });

    onBeforeUnmount(() => {
        destroyed = true;
        if (isReloading) {
            isLiveSyncReloading.value = false;
        }

        if (pollTimer) {
            clearTimeout(pollTimer);
        }

        if (flushTimer) {
            clearTimeout(flushTimer);
        }

        if (typeof removeInertiaStartListener === 'function') {
            removeInertiaStartListener();
        }

        if (typeof removeInertiaFinishListener === 'function') {
            removeInertiaFinishListener();
        }

        document.removeEventListener('visibilitychange', handleVisibilityOrFocus);
        document.removeEventListener('focusout', scheduleDeferredFlush);
        document.removeEventListener('click', scheduleDeferredFlush);
        window.removeEventListener('focus', handleVisibilityOrFocus);
        window.removeEventListener('online', handleOnline);
        window.removeEventListener('offline', handleOffline);
    });

    return {
        syncStatus,
        liveToasts: activeToasts,
        dismissToast,
        checkNow,
    };
}
