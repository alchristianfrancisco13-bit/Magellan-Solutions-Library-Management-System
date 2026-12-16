<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ThemeToggle from '../Components/ThemeToggle.vue';
import AppFooter from '../Components/AppFooter.vue';
import { useLiveSync } from '../composables/useLiveSync';
import magellanLogoFull from '../../images/magellan-logo-full.png';

defineProps({
    title: {
        type: String,
        default: 'Library Administration',
    },
    subtitle: {
        type: String,
        default: '',
    },
});

const page = usePage();
const showFlash = ref(true);
const mobileMenuOpen = ref(false);
const SIDEBAR_STORAGE_KEY = 'lms_desktop_sidebar_open';
const desktopSidebarOpen = ref(
    typeof window === 'undefined'
        ? true
        : (window.localStorage.getItem(SIDEBAR_STORAGE_KEY) ?? 'true') === 'true',
);
const notificationsOpen = ref(false);

const isDesktopViewport = () => typeof window !== 'undefined' && window.innerWidth >= 1024;

const toggleSidebar = () => {
    if (isDesktopViewport()) {
        desktopSidebarOpen.value = !desktopSidebarOpen.value;
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, String(desktopSidebarOpen.value));

        return;
    }

    mobileMenuOpen.value = !mobileMenuOpen.value;
};

const closeSidebar = () => {
    if (isDesktopViewport()) {
        desktopSidebarOpen.value = false;
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, 'false');

        return;
    }

    mobileMenuOpen.value = false;
};

const { syncStatus, liveToasts, dismissToast, checkNow } = useLiveSync();

const syncBadgeLabel = computed(() => {
    if (syncStatus.value === 'syncing') {
        return 'Syncing';
    }
    if (syncStatus.value === 'paused') {
        return 'Editing';
    }
    if (syncStatus.value === 'offline') {
        return 'Offline';
    }

    return 'Live';
});

const currentPath = computed(() => page.url.split('?')[0]);
const authUser = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => authUser.value?.role === 'admin');
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);
const notifications = computed(() => page.props.notifications?.items ?? []);
const unreadCount = computed(() => page.props.notifications?.unreadCount ?? 0);

const userInitials = computed(() => {
    const name = authUser.value?.name?.trim() ?? '';
    if (!name) {
        return 'U';
    }

    const parts = name.split(/\s+/);
    return parts.slice(0, 2).map((part) => part[0]?.toUpperCase() ?? '').join('');
});

watch([flashSuccess, flashError], () => {
    showFlash.value = true;
});

watch(currentPath, () => {
    mobileMenuOpen.value = false;
    notificationsOpen.value = false;
});

const navSections = computed(() => {
    if (isAdmin.value) {
        return [
            {
                heading: 'Overview',
                items: [
                    { label: 'Dashboard', href: '/', icon: 'dashboard' },
                    { label: 'Reports (PDF)', href: '/reports', icon: 'reports' },
                    { label: 'Activity Log', href: '/activity-logs', icon: 'audit' },
                ],
            },
            {
                heading: 'Catalog & Circulation',
                items: [
                    { label: 'View Books', href: '/books', icon: 'books' },
                    { label: 'Add Book', href: '/books/create', icon: 'add-book' },
                    { label: 'Borrowings & Returns', href: '/borrowings', icon: 'borrowings' },
                    { label: 'Waitlist Queue', href: '/reservations', icon: 'reservations' },
                    { label: 'Fines & Payments', href: '/fines', icon: 'fines' },
                    { label: 'Book Borrowers', href: '/borrowers', icon: 'borrowers' },
                    { label: 'Loan Calendar', href: '/calendar', icon: 'calendar' },
                    { label: 'Categories', href: '/categories', icon: 'categories' },
                ],
            },
            {
                heading: 'Directory & Account',
                items: [
                    { label: 'Library Members', href: '/members', icon: 'members' },
                    { label: 'System Settings', href: '/settings', icon: 'settings' },
                    { label: 'Edit Profile', href: '/profile', icon: 'profile' },
                ],
            },
        ];
    }

    return [
        {
            heading: 'Client Portal',
            items: [
                { label: 'Browse Catalog', href: '/client', icon: 'books' },
                { label: 'My Borrowings', href: '/client/borrowings', icon: 'borrowings' },
                { label: 'Waitlist & Reserves', href: '/client/reservations', icon: 'reservations' },
                { label: 'My Wishlist', href: '/client/wishlist', icon: 'wishlist' },
                { label: 'My Fines', href: '/client/fines', icon: 'fines' },
                { label: 'FAQs', href: '/client/faqs', icon: 'faqs' },
            ],
        },
        {
            heading: 'Account',
            items: [
                { label: 'Edit Profile', href: '/profile', icon: 'profile' },
            ],
        },
    ];
});

const isActive = (href) => {
    if (href === '/' || href === '/client' || href === '/books/create' || href === '/profile') {
        return currentPath.value === href;
    }

    if (href === '/books') {
        return currentPath.value === '/books' || (currentPath.value.startsWith('/books/') && currentPath.value !== '/books/create');
    }

    return currentPath.value.startsWith(href);
};

const openNotification = (item) => {
    notificationsOpen.value = false;
    dismissToast(item.id);

    if (!item.is_read) {
        router.patch(
            `/notifications/${item.id}/read`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    router.visit(item.action_url || '/');
                },
            },
        );
    } else {
        router.visit(item.action_url || '/');
    }
};

const markAllAsRead = () => {
    router.post('/notifications/read-all', {}, { preserveScroll: true });
};

const logout = () => {
    router.post('/logout');
};

const formattedDate = new Intl.DateTimeFormat('en-US', {
    weekday: 'short',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
}).format(new Date());
</script>

<template>
    <div class="min-h-screen bg-[#F3F6FA] text-slate-900 flex">
        <div
            v-if="mobileMenuOpen"
            class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-[2px] lg:hidden"
            @click="mobileMenuOpen = false"
        />

        <div
            v-if="notificationsOpen"
            class="fixed inset-0 z-20"
            @click="notificationsOpen = false"
        />

        <aside
            class="fixed inset-y-0 left-0 z-50 bg-gradient-to-b from-[#071120] via-[#0B1B33] to-[#081224] text-slate-200 border-slate-800/80 flex flex-col transition-all duration-200 lg:sticky lg:top-0 lg:h-screen lg:z-30 shrink-0 shadow-xl lg:shadow-none"
            :class="[
                mobileMenuOpen ? 'translate-x-0 w-68 border-r' : '-translate-x-full w-68 border-r',
                desktopSidebarOpen
                    ? 'lg:translate-x-0 lg:w-68 lg:border-r lg:opacity-100'
                    : 'lg:-translate-x-full lg:w-0 lg:border-r-0 lg:overflow-hidden lg:opacity-0 lg:pointer-events-none',
            ]"
        >
            <div class="w-68 h-full flex flex-col min-h-0">
                <div class="px-5 h-16 bg-white logo-surface border-b border-slate-200/90 flex items-center justify-between gap-2 shrink-0">
                    <Link :href="isAdmin ? '/' : '/client'" class="flex items-center min-w-0">
                        <img
                            :src="magellanLogoFull"
                            alt="Magellan Solutions"
                            class="h-9 w-auto object-contain"
                        />
                    </Link>

                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-900 p-1 rounded-md hover:bg-slate-100 transition-colors cursor-pointer"
                        aria-label="Hide sidebar"
                        title="Hide sidebar"
                        @click="closeSidebar"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

            <div class="px-5 py-3 border-b border-white/[0.08] bg-white/[0.03] shrink-0">
                <div class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sky-400">
                    Library Management
                </div>
                <div class="text-[11px] text-slate-400 mt-0.5">
                    {{ isAdmin ? 'Administration Workspace' : 'Client Member Portal' }}
                </div>
            </div>

            <nav class="flex-1 px-3 py-5 space-y-6 overflow-y-auto sidebar-scroll">
                <div v-for="section in navSections" :key="section.heading">
                    <div class="px-3 mb-2 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400/90">
                        {{ section.heading }}
                    </div>
                    <div class="space-y-1">
                        <Link
                            v-for="item in section.items"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium transition-all border-l-2"
                            :class="
                                isActive(item.href)
                                    ? 'bg-gradient-to-r from-sky-500/20 to-cyan-500/5 text-white border-sky-400 shadow-[inset_0_1px_0_rgba(255,255,255,0.06)]'
                                    : 'text-slate-300/90 border-transparent hover:bg-white/[0.06] hover:text-white'
                            "
                        >
                            <svg
                                v-if="item.icon === 'dashboard'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'reports'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'books'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'add-book'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'borrowings'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'borrowers'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'calendar'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'categories'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'audit'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'wishlist'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'reservations'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'fines'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'faqs'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'settings'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>

                            <svg
                                v-else-if="item.icon === 'profile'"
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>

                            <svg
                                v-else
                                class="w-4 h-4 shrink-0"
                                :class="isActive(item.href) ? 'text-sky-400' : 'text-slate-400'"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>

                            <span>{{ item.label }}</span>
                        </Link>
                    </div>
                </div>
            </nav>

            <div v-if="authUser" class="p-4 border-t border-white/[0.08] bg-black/25 space-y-3 shrink-0">
                <Link href="/profile" class="flex items-center gap-3 group">
                    <div class="w-9 h-9 rounded-full bg-sky-500/15 border border-sky-400/30 text-sky-300 text-xs font-semibold flex items-center justify-center shrink-0 overflow-hidden">
                        <img
                            v-if="authUser.avatar_url"
                            :src="authUser.avatar_url"
                            :alt="authUser.name"
                            class="w-full h-full object-cover"
                        />
                        <span v-else>{{ userInitials }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-[13px] font-medium text-white truncate group-hover:text-sky-300 transition-colors">
                            {{ authUser.name }}
                        </div>
                        <div class="text-[11px] text-slate-400 truncate">{{ authUser.email }}</div>
                    </div>
                </Link>

                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span
                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded font-semibold uppercase tracking-wider border whitespace-nowrap"
                        :class="
                            isAdmin
                                ? 'border-sky-400/30 bg-sky-500/10 text-sky-300'
                                : 'border-white/10 bg-white/5 text-slate-300'
                        "
                    >
                        <span class="w-1.5 h-1.5 rounded-full" :class="isAdmin ? 'bg-sky-400' : 'bg-emerald-400'" />
                        {{ isAdmin ? 'Administrator' : 'Member' }}
                    </span>
                    <span v-if="authUser.member_code" class="font-mono text-slate-400 whitespace-nowrap">
                        {{ authUser.member_code }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <Link
                        href="/profile"
                        class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg border border-white/10 bg-white/[0.05] text-xs font-medium text-slate-200 hover:bg-white/[0.1] hover:text-white transition-colors"
                    >
                        <span>Profile</span>
                    </Link>
                    <button
                        type="button"
                        class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg border border-white/10 bg-white/[0.05] text-xs font-medium text-slate-200 hover:bg-rose-500/20 hover:border-rose-400/30 hover:text-white transition-colors cursor-pointer"
                        @click="logout"
                    >
                        <span>Sign Out</span>
                    </button>
                </div>
            </div>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            <header class="bg-white/90 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-30">
                <div class="px-3 sm:px-5 h-16 flex items-center justify-between gap-4 w-full">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            class="p-2 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 cursor-pointer transition-colors"
                            aria-label="Toggle sidebar"
                            title="Show / hide sidebar"
                            @click="toggleSidebar"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                        <div class="min-w-0">
                            <h1 class="text-base sm:text-lg font-semibold text-slate-900 tracking-tight truncate">
                                {{ title }}
                            </h1>
                            <p v-if="subtitle" class="text-xs text-slate-500 truncate">
                                {{ subtitle }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <button
                            v-if="authUser"
                            type="button"
                            :title="
                                syncStatus === 'paused'
                                    ? 'Auto-refresh paused while modal or input is active — resumes automatically'
                                    : 'Real-time sync active (click to check now)'
                            "
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-slate-200 bg-white text-slate-700 text-xs font-medium whitespace-nowrap hover:bg-slate-50 transition-colors cursor-pointer"
                            @click="checkNow({ force: true })"
                        >
                            <span
                                class="w-2 h-2 rounded-full shrink-0"
                                :class="
                                    syncStatus === 'syncing'
                                        ? 'bg-sky-500 animate-pulse'
                                        : syncStatus === 'paused'
                                            ? 'bg-amber-500'
                                            : syncStatus === 'offline'
                                                ? 'bg-rose-500'
                                                : 'bg-emerald-500 animate-pulse'
                                "
                            />
                            <span class="hidden md:inline">{{ syncBadgeLabel }}</span>
                        </button>

                        <span class="hidden sm:inline-flex items-center px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-medium whitespace-nowrap">
                            {{ formattedDate }}
                        </span>

                        <ThemeToggle />

                        <div v-if="authUser" class="relative">
                            <button
                                type="button"
                                class="relative p-2 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 cursor-pointer transition-colors"
                                aria-label="Notifications"
                                @click="notificationsOpen = !notificationsOpen"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                                </svg>
                                <span
                                    v-if="unreadCount > 0"
                                    class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center tabular-nums shadow-xs"
                                >
                                    {{ unreadCount > 9 ? '9+' : unreadCount }}
                                </span>
                            </button>

                            <div
                                v-if="notificationsOpen"
                                class="absolute right-0 mt-2 w-80 sm:w-96 rounded-xl border border-slate-200 bg-white shadow-2xl z-50 overflow-hidden"
                            >
                                <div class="px-4 py-3 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                                        Notifications
                                        <span v-if="unreadCount > 0" class="ml-1 text-rose-600">({{ unreadCount }})</span>
                                    </div>
                                    <button
                                        v-if="unreadCount > 0"
                                        type="button"
                                        class="text-xs font-medium text-sky-700 hover:text-sky-900 underline underline-offset-4 cursor-pointer"
                                        @click="markAllAsRead"
                                    >
                                        Mark all read
                                    </button>
                                </div>

                                <div class="max-h-80 overflow-y-auto divide-y divide-slate-200/80">
                                    <button
                                        v-for="item in notifications"
                                        :key="item.id"
                                        type="button"
                                        class="w-full text-left px-4 py-3 hover:bg-slate-50 transition-colors flex items-start gap-3 cursor-pointer"
                                        :class="item.is_read ? 'bg-white' : 'bg-sky-50/40'"
                                        @click="openNotification(item)"
                                    >
                                        <span
                                            class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                                            :class="
                                                item.is_read
                                                    ? 'bg-slate-300'
                                                    : item.type === 'return_requested' || item.type === 'borrow_requested'
                                                        ? 'bg-amber-500'
                                                        : item.type === 'return_confirmed' || item.type === 'borrow_confirmed'
                                                            ? 'bg-emerald-600'
                                                            : 'bg-sky-600'
                                            "
                                        />
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-semibold text-slate-900">{{ item.title }}</span>
                                                <span class="text-[11px] text-slate-400 shrink-0">{{ item.created_at }}</span>
                                            </div>
                                            <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">{{ item.message }}</p>
                                        </div>
                                    </button>

                                    <div v-if="notifications.length === 0" class="px-4 py-8 text-center text-xs text-slate-500">
                                        No notifications yet.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <Link
                            v-if="authUser"
                            href="/profile"
                            title="Edit Profile"
                            class="w-8 h-8 rounded-full border border-slate-200 bg-slate-100 overflow-hidden flex items-center justify-center text-[11px] font-semibold text-slate-700 hover:ring-2 hover:ring-sky-500/30 transition-all"
                        >
                            <img
                                v-if="authUser.avatar_url"
                                :src="authUser.avatar_url"
                                :alt="authUser.name"
                                class="w-full h-full object-cover"
                            />
                            <span v-else>{{ userInitials }}</span>
                        </Link>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 sm:px-8 py-7 max-w-7xl w-full mx-auto">
                <div
                    v-if="showFlash && flashSuccess"
                    class="mb-6 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm text-emerald-900 shadow-[0_1px_2px_rgba(15,23,42,0.03)]"
                >
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>{{ flashSuccess }}</span>
                    </div>
                    <button
                        type="button"
                        class="text-xs font-semibold text-emerald-700 hover:text-emerald-950 cursor-pointer"
                        @click="showFlash = false"
                    >
                        Dismiss
                    </button>
                </div>

                <div
                    v-if="showFlash && flashError"
                    class="mb-6 flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-sm text-rose-900 shadow-[0_1px_2px_rgba(15,23,42,0.03)]"
                >
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>{{ flashError }}</span>
                    </div>
                    <button
                        type="button"
                        class="text-xs font-semibold text-rose-700 hover:text-rose-950 cursor-pointer"
                        @click="showFlash = false"
                    >
                        Dismiss
                    </button>
                </div>

                <slot />
            </main>

            <AppFooter :is-admin="isAdmin" />
        </div>

        <div
            v-if="authUser && liveToasts.length > 0"
            class="fixed bottom-5 right-5 z-[60] max-w-sm w-[calc(100vw-2.5rem)] space-y-2.5 pointer-events-none"
        >
            <div
                v-for="toast in liveToasts"
                :key="toast.id"
                class="pointer-events-auto rounded-xl border border-slate-200 bg-white/95 backdrop-blur-md shadow-2xl p-3.5 flex items-start gap-3 transition-all"
            >
                <span
                    class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0"
                    :class="
                        toast.type === 'return_requested' || toast.type === 'borrow_requested' || toast.type === 'fine_payment_submitted'
                            ? 'bg-amber-500'
                            : toast.type === 'return_confirmed' || toast.type === 'borrow_confirmed' || toast.type === 'fine_paid'
                                ? 'bg-emerald-600'
                                : 'bg-sky-600'
                    "
                />
                <button
                    type="button"
                    class="min-w-0 flex-1 text-left cursor-pointer"
                    @click="openNotification(toast)"
                >
                    <div class="text-xs font-semibold text-slate-900 truncate">
                        {{ toast.title }}
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5 leading-relaxed line-clamp-2">
                        {{ toast.message }}
                    </p>
                    <div class="mt-1 text-[11px] font-medium text-sky-700">
                        Open details &rarr;
                    </div>
                </button>
                <button
                    type="button"
                    aria-label="Dismiss notification"
                    class="text-xs font-semibold text-slate-400 hover:text-slate-700 px-1 py-0.5 cursor-pointer"
                    @click="dismissToast(toast.id)"
                >
                    &times;
                </button>
            </div>
        </div>
    </div>
</template>
