<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import ImagePreviewModal from '../Components/ImagePreviewModal.vue';
import { useCurrency } from '../composables/useCurrency';
import magellanIcon from '../../images/magellan-icon.png';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    recentBorrowings: {
        type: Array,
        required: true,
    },
    overdueBorrowings: {
        type: Array,
        required: true,
    },
    categoriesSummary: {
        type: Array,
        required: true,
    },
    monthlyTrend: {
        type: Array,
        default: () => [],
    },
    topBooks: {
        type: Array,
        default: () => [],
    },
    topBorrowers: {
        type: Array,
        default: () => [],
    },
    dailyFineRate: {
        type: Number,
        required: true,
    },
});

const availabilityPercent = computed(() => {
    if (!props.stats.totalCopies) {
        return 0;
    }

    return Math.round((props.stats.availableCopies / props.stats.totalCopies) * 100);
});

const checkedOutCopies = computed(() =>
    Math.max(0, (props.stats.totalCopies ?? 0) - (props.stats.availableCopies ?? 0)),
);

const maxCategoryBooks = computed(() => {
    const counts = props.categoriesSummary.map((c) => c.books_count);

    return Math.max(1, ...counts);
});

const gaugeCircumference = 2 * Math.PI * 42;
const gaugeDashOffset = computed(
    () => gaugeCircumference - (availabilityPercent.value / 100) * gaugeCircumference,
);

const initials = (name) => {
    const parts = (name || 'U').trim().split(/\s+/);

    return parts.slice(0, 2).map((part) => part[0]?.toUpperCase() ?? '').join('');
};

const confirmBorrow = (id) => {
    router.patch(`/borrowings/${id}/confirm-borrow`, {}, { preserveScroll: true });
};

const maxMonthlyActivity = computed(() => {
    const counts = props.monthlyTrend.flatMap((m) => [Number(m.borrowed ?? 0), Number(m.returned ?? 0)]);

    return Math.max(1, ...counts);
});

const barHeight = (value) => {
    const count = Number(value ?? 0);
    if (count <= 0) {
        return '4%';
    }

    return `${Math.max(10, Math.round((count / maxMonthlyActivity.value) * 100))}%`;
};

const confirmingReturnItem = ref(null);
const declineReturnError = ref('');
const modalImage = ref(null);

const openProofPreviewModal = (item) => {
    modalImage.value = {
        src: item.return_proof_url,
        title: 'Proof of Return Photo',
        subtitle: `${item.book_title} · ${item.member_name}`,
        notes: item.return_notes || '',
    };
};
const rejectReturnForm = useForm({
    reason: '',
});

const openReturnProofModal = (item) => {
    rejectReturnForm.reset();
    declineReturnError.value = '';
    confirmingReturnItem.value = item;
};

const confirmReturnFromDashboard = () => {
    if (!confirmingReturnItem.value) {
        return;
    }

    router.patch(`/borrowings/${confirmingReturnItem.value.id}/return`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            confirmingReturnItem.value = null;
        },
    });
};

const rejectReturnFromDashboard = () => {
    if (!confirmingReturnItem.value) {
        return;
    }

    if (!rejectReturnForm.reason.trim()) {
        declineReturnError.value = 'Please enter the reason why this return proof is declined.';

        return;
    }

    declineReturnError.value = '';
    rejectReturnForm.patch(`/borrowings/${confirmingReturnItem.value.id}/reject-return`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmingReturnItem.value = null;
        },
    });
};

const { formatCurrency } = useCurrency();
</script>

<template>
    <AppLayout
        title="Executive Dashboard"
        subtitle="Real-time command center for catalog holdings, circulation, and approvals"
    >
        <Head title="Dashboard" />

        <div class="space-y-6">
            <div class="relative rounded-2xl bg-gradient-to-br from-[#060F1D] via-[#0B1E38] to-[#0D2E54] text-white p-6 sm:p-8 overflow-hidden shadow-[0_18px_45px_rgba(7,17,32,0.22)] ring-1 ring-white/10">
                <div
                    class="pointer-events-none absolute inset-0 opacity-20"
                    style="background-image: radial-gradient(rgba(56, 189, 248, 0.25) 1px, transparent 1px); background-size: 24px 24px;"
                />
                <div class="pointer-events-none absolute -top-24 -left-20 w-72 h-72 rounded-full bg-sky-500/20 blur-3xl" />
                <img
                    :src="magellanIcon"
                    alt=""
                    aria-hidden="true"
                    class="pointer-events-none select-none absolute -right-12 -bottom-14 w-64 h-64 opacity-[0.08]"
                />

                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-7">
                    <div class="space-y-4 max-w-2xl">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-400/15 border border-sky-400/30 text-[11px] font-semibold uppercase tracking-wider text-sky-300">
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-400 animate-pulse" />
                                Magellan Library Command
                            </span>

                            <Link
                                v-if="stats.pendingBorrowsCount > 0"
                                href="/borrowings?status=pending"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/35 text-[11px] font-semibold text-amber-200 hover:bg-amber-400/25 transition-colors"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse" />
                                {{ stats.pendingBorrowsCount }} Borrow Request{{ stats.pendingBorrowsCount > 1 ? 's' : '' }} Pending
                            </Link>

                            <Link
                                v-if="stats.pendingReturnsCount > 0"
                                href="/borrowings?status=return_requested"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-400/15 border border-emerald-400/35 text-[11px] font-semibold text-emerald-200 hover:bg-emerald-400/25 transition-colors"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" />
                                {{ stats.pendingReturnsCount }} Return{{ stats.pendingReturnsCount > 1 ? 's' : '' }} to Confirm
                            </Link>

                            <Link
                                v-if="stats.pendingRenewalsCount > 0"
                                href="/borrowings?status=renewal_requested"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-400/15 border border-sky-400/35 text-[11px] font-semibold text-sky-200 hover:bg-sky-400/25 transition-colors"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-sky-400 animate-pulse" />
                                {{ stats.pendingRenewalsCount }} Renewal{{ stats.pendingRenewalsCount > 1 ? 's' : '' }}
                            </Link>
                        </div>

                        <div>
                            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">
                                <span class="bg-gradient-to-r from-white via-sky-100 to-cyan-300 bg-clip-text text-transparent">
                                    Library Operations Overview
                                </span>
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-300/90 mt-1.5 leading-relaxed">
                                {{ stats.totalTitles }} titles across {{ categoriesSummary.length }} subject categories ·
                                {{ stats.activeMembers }} active members · {{ stats.activeBorrowings }} books currently in circulation.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2.5 pt-1">
                            <Link
                                href="/books/create"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-gradient-to-r from-sky-400 to-cyan-300 text-slate-950 text-xs font-bold hover:brightness-105 transition-all shadow-[0_6px_18px_rgba(56,189,248,0.3)]"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                Add Book
                            </Link>
                            <Link
                                href="/books"
                                class="px-4 py-2.5 rounded-xl bg-white/[0.08] border border-white/15 text-white text-xs font-medium hover:bg-white/[0.14] transition-colors backdrop-blur-xs"
                            >
                                View Books
                            </Link>
                            <Link
                                href="/borrowings"
                                class="px-4 py-2.5 rounded-xl bg-white/[0.08] border border-white/15 text-white text-xs font-medium hover:bg-white/[0.14] transition-colors backdrop-blur-xs"
                            >
                                Borrowings &amp; Returns
                            </Link>
                            <Link
                                href="/calendar"
                                class="px-4 py-2.5 rounded-xl bg-white/[0.08] border border-white/15 text-white text-xs font-medium hover:bg-white/[0.14] transition-colors backdrop-blur-xs"
                            >
                                Loan Calendar
                            </Link>
                        </div>
                    </div>

                    <div class="flex items-center gap-5 rounded-2xl bg-white/[0.06] border border-white/10 px-5 py-4 backdrop-blur-xs shrink-0">
                        <div class="relative w-24 h-24 shrink-0">
                            <svg class="w-24 h-24 -rotate-90" viewBox="0 0 100 100">
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="42"
                                    fill="none"
                                    stroke="rgba(255,255,255,0.12)"
                                    stroke-width="8"
                                />
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="42"
                                    fill="none"
                                    stroke="url(#magellanGauge)"
                                    stroke-width="8"
                                    stroke-linecap="round"
                                    :stroke-dasharray="gaugeCircumference"
                                    :stroke-dashoffset="gaugeDashOffset"
                                />
                                <defs>
                                    <linearGradient id="magellanGauge" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#38bdf8" />
                                        <stop offset="100%" stop-color="#22d3ee" />
                                    </linearGradient>
                                </defs>
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-lg font-bold text-white tabular-nums">{{ availabilityPercent }}%</span>
                                <span class="text-[9px] uppercase tracking-wider text-slate-300">On Shelf</span>
                            </div>
                        </div>

                        <div class="space-y-1.5 text-xs">
                            <div class="font-semibold text-white">Shelf Readiness</div>
                            <div class="flex items-center gap-2 text-slate-300">
                                <span class="w-2 h-2 rounded-full bg-cyan-400" />
                                <span class="tabular-nums">{{ stats.availableCopies }} available copies</span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-300">
                                <span class="w-2 h-2 rounded-full bg-white/30" />
                                <span class="tabular-nums">{{ checkedOutCopies }} checked out</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_8px_rgba(10,22,40,0.04)] overflow-hidden hover:-translate-y-0.5 hover:shadow-[0_12px_28px_rgba(10,22,40,0.08)] transition-all duration-200">
                    <div class="h-1 bg-gradient-to-r from-[#0A1628] to-slate-600" />
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">Book Titles</span>
                            <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2.5 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.totalTitles }}</div>
                        <div class="text-xs text-slate-500 mt-1">{{ stats.totalCopies }} total copies</div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_8px_rgba(10,22,40,0.04)] overflow-hidden hover:-translate-y-0.5 hover:shadow-[0_12px_28px_rgba(10,22,40,0.08)] transition-all duration-200">
                    <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-400" />
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">Available</span>
                            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ stats.availableCopies }}</div>
                        <div class="text-xs text-slate-500 mt-1">Ready for checkout</div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_8px_rgba(10,22,40,0.04)] overflow-hidden hover:-translate-y-0.5 hover:shadow-[0_12px_28px_rgba(10,22,40,0.08)] transition-all duration-200">
                    <div class="h-1 bg-gradient-to-r from-indigo-600 to-sky-500" />
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">Active Members</span>
                            <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Z" />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2.5 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.activeMembers }}</div>
                        <div class="text-xs text-slate-500 mt-1">of {{ stats.totalMembers }} registered</div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_8px_rgba(10,22,40,0.04)] overflow-hidden hover:-translate-y-0.5 hover:shadow-[0_12px_28px_rgba(10,22,40,0.08)] transition-all duration-200">
                    <div class="h-1 bg-gradient-to-r from-sky-600 to-cyan-400" />
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">On Loan</span>
                            <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-700 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2.5 text-2xl font-bold text-sky-800 tabular-nums">{{ stats.activeBorrowings }}</div>
                        <div class="text-xs text-slate-500 mt-1">Active loans</div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_8px_rgba(10,22,40,0.04)] overflow-hidden hover:-translate-y-0.5 hover:shadow-[0_12px_28px_rgba(10,22,40,0.08)] transition-all duration-200">
                    <div class="h-1 bg-gradient-to-r from-rose-600 to-pink-500" />
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">Overdue</span>
                            <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-700 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </span>
                        </div>
                        <div
                            class="mt-2.5 text-2xl font-bold tabular-nums"
                            :class="stats.overdueCount > 0 ? 'text-rose-700' : 'text-slate-900'"
                        >
                            {{ stats.overdueCount }}
                        </div>
                        <div class="text-xs text-slate-500 mt-1">{{ formatCurrency(dailyFineRate) }}/day penalty</div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_8px_rgba(10,22,40,0.04)] overflow-hidden hover:-translate-y-0.5 hover:shadow-[0_12px_28px_rgba(10,22,40,0.08)] transition-all duration-200">
                    <div class="h-1 bg-gradient-to-r from-amber-500 to-orange-400" />
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">Fines Settled</span>
                            <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2.5 text-2xl font-bold text-amber-700 tabular-nums">{{ formatCurrency(stats.totalFines) }}</div>
                        <div class="text-xs text-slate-500 mt-1">Total collected</div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Recent Circulation Log</h2>
                            <p class="text-xs text-slate-500">Latest borrow requests, active loans, and return confirmations</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <Link href="/calendar" class="text-xs font-semibold text-slate-600 hover:text-slate-950">
                                Calendar
                            </Link>
                            <Link href="/borrowings" class="text-xs font-semibold text-sky-700 hover:text-sky-900 underline underline-offset-4">
                                View All
                            </Link>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3">Book &amp; Message</th>
                                    <th class="px-5 py-3">Member</th>
                                    <th class="px-5 py-3">Due Date</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/80">
                                <tr v-for="item in recentBorrowings" :key="item.id" class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <div class="font-medium text-slate-900">{{ item.book_title }}</div>
                                        <div class="font-mono text-xs text-slate-500">{{ item.book_isbn }}</div>
                                        <div
                                            v-if="item.notes"
                                            class="mt-1.5 text-xs text-amber-950 dark:text-amber-100 bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-400/35 rounded-md px-2.5 py-1 inline-block break-words max-w-xs sm:max-w-sm"
                                        >
                                            Message: "{{ item.notes }}"
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-7 h-7 rounded-full bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700 flex items-center justify-center shrink-0">
                                                {{ initials(item.member_name) }}
                                            </span>
                                            <div>
                                                <div class="text-slate-800 font-medium text-xs sm:text-sm">{{ item.member_name }}</div>
                                                <div class="font-mono text-[11px] text-slate-500">{{ item.member_code }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600 tabular-nums text-xs whitespace-nowrap">{{ item.due_at }}</td>
                                    <td class="px-5 py-3.5">
                                        <span
                                            v-if="item.status === 'pending'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium whitespace-nowrap"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse" />
                                            Pending Borrow
                                        </span>
                                        <span
                                            v-else-if="item.status === 'rejected'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium whitespace-nowrap"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600" />
                                            Declined
                                        </span>
                                        <span
                                            v-else-if="item.status === 'returned'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium whitespace-nowrap"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600" />
                                            Returned
                                        </span>
                                        <span
                                            v-else-if="item.status === 'return_requested'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium whitespace-nowrap"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse" />
                                            Return Pending
                                        </span>
                                        <span
                                            v-else-if="item.is_overdue"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium whitespace-nowrap"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600" />
                                            Overdue ({{ formatCurrency(item.estimated_fine) }})
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-sky-200 bg-sky-50 text-sky-900 text-xs font-medium whitespace-nowrap"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-sky-600" />
                                            Borrowed
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <button
                                            v-if="item.status === 'pending'"
                                            type="button"
                                            class="px-3 py-1.5 rounded-lg bg-[#0A1628] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer transition-colors shadow-xs"
                                            @click="confirmBorrow(item.id)"
                                        >
                                            Confirm Borrow
                                        </button>
                                        <button
                                            v-else-if="item.status === 'return_requested'"
                                            type="button"
                                            class="px-3 py-1.5 rounded-lg bg-emerald-700 text-white text-xs font-medium hover:bg-emerald-800 cursor-pointer transition-colors shadow-xs"
                                            @click="openReturnProofModal(item)"
                                        >
                                            Review Return
                                        </button>
                                        <span v-else-if="item.status === 'borrowed'" class="text-xs text-slate-500">
                                            Awaiting Client Return
                                        </span>
                                        <span v-else-if="item.status === 'rejected'" class="text-xs text-rose-600">
                                            Declined
                                        </span>
                                        <span v-else class="text-xs text-slate-400 tabular-nums">
                                            {{ item.returned_at }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="recentBorrowings.length === 0">
                                    <td colspan="5" class="px-5 py-10 text-center text-slate-500 text-sm">
                                        No borrowing activity recorded yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                            <h2 class="text-sm font-semibold text-slate-900">Approval Queue</h2>
                            <Link href="/borrowings" class="text-xs font-semibold text-sky-700 hover:text-sky-900 underline underline-offset-4">
                                Open Desk
                            </Link>
                        </div>
                        <div class="p-4 space-y-2.5">
                            <Link
                                href="/borrowings?status=pending"
                                class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 hover:border-amber-300 hover:bg-amber-50/40 transition-colors"
                            >
                                <span class="text-xs font-medium text-slate-700">Pending Borrow Requests</span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-xs font-bold tabular-nums"
                                    :class="stats.pendingBorrowsCount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500'"
                                >
                                    {{ stats.pendingBorrowsCount }}
                                </span>
                            </Link>

                            <Link
                                href="/borrowings?status=return_requested"
                                class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 hover:border-emerald-300 hover:bg-emerald-50/40 transition-colors"
                            >
                                <span class="text-xs font-medium text-slate-700">Returns Awaiting Confirmation</span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-xs font-bold tabular-nums"
                                    :class="stats.pendingReturnsCount > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500'"
                                >
                                    {{ stats.pendingReturnsCount }}
                                </span>
                            </Link>

                            <Link
                                href="/borrowings?status=renewal_requested"
                                class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 hover:border-sky-300 hover:bg-sky-50/40 transition-colors"
                            >
                                <span class="text-xs font-medium text-slate-700">Loan Renewal Requests</span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-xs font-bold tabular-nums"
                                    :class="stats.pendingRenewalsCount > 0 ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-500'"
                                >
                                    {{ stats.pendingRenewalsCount ?? 0 }}
                                </span>
                            </Link>

                            <Link
                                href="/fines?status=unpaid"
                                class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 hover:border-rose-300 hover:bg-rose-50/40 transition-colors"
                            >
                                <span class="text-xs font-medium text-slate-700">Unpaid Fines Balance</span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-xs font-bold tabular-nums"
                                    :class="(stats.unpaidFinesTotal ?? 0) > 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-500'"
                                >
                                    {{ formatCurrency(stats.unpaidFinesTotal ?? 0) }}
                                </span>
                            </Link>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                            <h2 class="text-sm font-semibold text-slate-900">Overdue Notices</h2>
                            <Link
                                href="/borrowings?status=overdue"
                                class="text-xs font-semibold text-sky-700 hover:text-sky-900 underline underline-offset-4"
                            >
                                View All
                            </Link>
                        </div>
                        <div class="divide-y divide-slate-200/80">
                            <div v-for="item in overdueBorrowings" :key="item.id" class="px-5 py-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-slate-900 truncate">{{ item.book_title }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5 truncate">
                                        {{ item.member_name }} ({{ item.member_code }}) · Due {{ item.due_at }}
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 whitespace-nowrap tabular-nums">
                                    {{ formatCurrency(item.estimated_fine) }}
                                </span>
                            </div>
                            <div v-if="overdueBorrowings.length === 0" class="px-5 py-7 text-xs text-slate-500 text-center">
                                No overdue items at this time.
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                            <h2 class="text-sm font-semibold text-slate-900">Catalog by Category</h2>
                            <Link href="/categories" class="text-xs font-semibold text-sky-700 hover:text-sky-900 underline underline-offset-4">
                                Manage
                            </Link>
                        </div>
                        <div class="p-5 space-y-3.5">
                            <div v-for="cat in categoriesSummary" :key="cat.id" class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-slate-800 font-medium">{{ cat.name }}</span>
                                    <span class="text-slate-500 font-semibold tabular-nums">{{ cat.books_count }} titles</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-gradient-to-r from-[#0A1628] to-sky-500 transition-all"
                                        :style="{ width: `${Math.round((cat.books_count / maxCategoryBooks) * 100)}%` }"
                                    />
                                </div>
                            </div>
                            <div v-if="categoriesSummary.length === 0" class="py-4 text-xs text-slate-500 text-center">
                                No categories configured.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">6-Month Circulation Trend</h2>
                            <p class="text-xs text-slate-500">Monthly checkouts compared with verified returns</p>
                        </div>
                        <div class="flex items-center gap-3 text-[11px] font-medium text-slate-600">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-xs bg-sky-500" />
                                Borrowed
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-xs bg-emerald-500" />
                                Returned
                            </span>
                        </div>
                    </div>

                    <div class="p-5">
                        <div v-if="monthlyTrend.length > 0" class="grid grid-cols-6 gap-3 items-end">
                            <div
                                v-for="month in monthlyTrend"
                                :key="month.label"
                                class="flex flex-col items-center gap-2"
                            >
                                <div class="flex items-end justify-center gap-1.5 w-full h-36 pt-4 border-b border-slate-200">
                                    <div
                                        class="w-3.5 sm:w-4 rounded-t-md bg-sky-500 transition-all"
                                        :style="{ height: barHeight(month.borrowed) }"
                                        :title="`${month.label}: ${month.borrowed} borrowed`"
                                    />
                                    <div
                                        class="w-3.5 sm:w-4 rounded-t-md bg-emerald-500 transition-all"
                                        :style="{ height: barHeight(month.returned) }"
                                        :title="`${month.label}: ${month.returned} returned`"
                                    />
                                </div>
                                <div class="text-center">
                                    <div class="text-[11px] font-semibold text-slate-700">{{ month.shortLabel }}</div>
                                    <div class="text-[10px] text-slate-500 tabular-nums">
                                        {{ month.borrowed }} / {{ month.returned }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-else class="py-10 text-center text-xs text-slate-500">
                            No monthly circulation data available yet.
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                        <h2 class="text-sm font-semibold text-slate-900">Top Borrowed Books</h2>
                        <Link href="/books" class="text-xs font-semibold text-sky-700 hover:underline">
                            Catalog
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-200/80">
                        <Link
                            v-for="(book, idx) in topBooks"
                            :key="book.book_id"
                            :href="`/books/${book.book_id}`"
                            class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 h-5 rounded-md bg-sky-50 border border-sky-200 text-sky-700 text-[10px] font-bold flex items-center justify-center shrink-0">
                                    {{ idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-slate-900 truncate">{{ book.title }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ book.author }}</div>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-slate-700 tabular-nums shrink-0">
                                {{ book.loans_count }}
                            </span>
                        </Link>
                        <div v-if="topBooks.length === 0" class="px-5 py-8 text-center text-xs text-slate-500">
                            No loans recorded yet.
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                        <h2 class="text-sm font-semibold text-slate-900">Most Active Borrowers</h2>
                        <Link href="/borrowers" class="text-xs font-semibold text-sky-700 hover:underline">
                            Directory
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-200/80">
                        <Link
                            v-for="(borrower, idx) in topBorrowers"
                            :key="borrower.member_id"
                            :href="`/members/${borrower.member_id}`"
                            class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 h-5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold flex items-center justify-center shrink-0">
                                    {{ idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-slate-900 truncate">{{ borrower.name }}</div>
                                    <div class="text-[11px] font-mono text-slate-500 truncate">{{ borrower.member_code }}</div>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-slate-700 tabular-nums shrink-0">
                                {{ borrower.loans_count }}
                            </span>
                        </Link>
                        <div v-if="topBorrowers.length === 0" class="px-5 py-8 text-center text-xs text-slate-500">
                            No active borrowers yet.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="confirmingReturnItem"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                    <h2 class="text-base font-semibold text-slate-900">Review Return Proof</h2>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-medium cursor-pointer"
                        @click="confirmingReturnItem = null"
                    >
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                        <div class="font-semibold text-sm text-slate-900">{{ confirmingReturnItem.book_title }}</div>
                        <div class="text-xs text-slate-600 mt-0.5">
                            {{ confirmingReturnItem.member_name }} ({{ confirmingReturnItem.member_code }})
                        </div>
                    </div>

                    <div v-if="confirmingReturnItem.return_proof_url" class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700">Proof of Return Photo</span>
                            <button
                                type="button"
                                class="text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                @click="openProofPreviewModal(confirmingReturnItem)"
                            >
                                View Enlarged Photo
                            </button>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-2 flex items-center justify-center overflow-hidden">
                            <img
                                :src="confirmingReturnItem.return_proof_url"
                                alt="Proof of return"
                                class="max-h-56 w-auto object-contain rounded"
                            />
                        </div>
                    </div>
                    <div
                        v-else
                        class="rounded-lg border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-xs text-amber-800"
                    >
                        No proof photo was attached to this return request.
                    </div>

                    <div
                        v-if="confirmingReturnItem.return_notes"
                        class="rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-700"
                    >
                        <span class="font-semibold">Return Note:</span> "{{ confirmingReturnItem.return_notes }}"
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                            Decline Reason (required if declining proof — shown to client)
                        </label>
                        <input
                            v-model="rejectReturnForm.reason"
                            type="text"
                            placeholder="Explain why the photo is blurry or incorrect..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"
                        />
                        <div v-if="declineReturnError || rejectReturnForm.errors.reason" class="text-xs text-rose-700 mt-1">
                            {{ declineReturnError || rejectReturnForm.errors.reason }}
                        </div>
                    </div>

                    <div class="flex justify-between gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-3 py-2 rounded-lg border border-rose-200 bg-rose-50 text-xs font-medium text-rose-700 hover:bg-rose-100 cursor-pointer"
                            @click="rejectReturnFromDashboard"
                        >
                            Decline Proof
                        </button>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                @click="confirmingReturnItem = null"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-medium hover:bg-emerald-800 cursor-pointer"
                                @click="confirmReturnFromDashboard"
                            >
                                Confirm Return
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <ImagePreviewModal
            :src="modalImage?.src ?? null"
            :title="modalImage?.title ?? 'Proof of Return Photo'"
            :subtitle="modalImage?.subtitle ?? ''"
            :notes="modalImage?.notes ?? ''"
            @close="modalImage = null"
        />
    </AppLayout>
</template>
