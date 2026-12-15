<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import { useCurrency } from '../../composables/useCurrency';

const props = defineProps({
    month: {
        type: String,
        required: true,
    },
    monthLabel: {
        type: String,
        required: true,
    },
    prevMonth: {
        type: String,
        required: true,
    },
    nextMonth: {
        type: String,
        required: true,
    },
    today: {
        type: String,
        required: true,
    },
    borrowings: {
        type: Array,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
});

const statusFilter = ref('all');

const defaultSelectedDate = computed(() => {
    if (props.today.startsWith(props.month)) {
        return props.today;
    }

    return `${props.month}-01`;
});

const selectedDate = ref(defaultSelectedDate.value);

const filteredBorrowings = computed(() => {
    return props.borrowings.filter((item) => {
        if (statusFilter.value === 'all') {
            return true;
        }
        if (statusFilter.value === 'overdue') {
            return item.is_overdue;
        }
        if (statusFilter.value === 'pending') {
            return item.status === 'pending' || item.status === 'return_requested';
        }

        return item.status === statusFilter.value;
    });
});

const calendarCells = computed(() => {
    const [year, monthNum] = props.month.split('-').map(Number);
    const firstDay = new Date(year, monthNum - 1, 1);
    const startWeekday = firstDay.getDay();
    const daysInMonth = new Date(year, monthNum, 0).getDate();

    const cells = [];

    for (let i = 0; i < startWeekday; i++) {
        cells.push(null);
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const iso = `${props.month}-${String(day).padStart(2, '0')}`;
        const dueItems = filteredBorrowings.value.filter((item) => item.due_at === iso);
        const borrowedItems = filteredBorrowings.value.filter((item) => item.borrowed_at === iso);

        const combinedBadges = [
            ...dueItems.map((item) => ({ ...item, badgeKind: 'due' })),
            ...borrowedItems.map((item) => ({ ...item, badgeKind: 'borrowed' })),
        ];

        cells.push({
            day,
            iso,
            isToday: iso === props.today,
            isSelected: iso === selectedDate.value,
            dueItems,
            borrowedItems,
            combinedBadges,
        });
    }

    return cells;
});

const selectedDayDue = computed(() =>
    filteredBorrowings.value.filter((item) => item.due_at === selectedDate.value),
);

const selectedDayBorrowed = computed(() =>
    filteredBorrowings.value.filter((item) => item.borrowed_at === selectedDate.value),
);

const monthDueSchedule = computed(() =>
    filteredBorrowings.value.filter((item) => item.due_at.startsWith(props.month)),
);

const goToMonth = (targetMonth) => {
    router.get('/calendar', { month: targetMonth }, {
        preserveScroll: true,
        onSuccess: () => {
            selectedDate.value = props.today.startsWith(targetMonth) ? props.today : `${targetMonth}-01`;
        },
    });
};

const goToToday = () => {
    const currentMonth = props.today.slice(0, 7);
    selectedDate.value = props.today;

    if (props.month !== currentMonth) {
        goToMonth(currentMonth);
    }
};

const confirmBorrow = (id) => {
    router.patch(`/borrowings/${id}/confirm-borrow`, {}, { preserveScroll: true });
};

const confirmReturn = (id) => {
    router.patch(`/borrowings/${id}/return`, {}, { preserveScroll: true });
};

const badgeClass = (item) => {
    if (item.badgeKind === 'borrowed') {
        return 'bg-slate-100 text-slate-700 border-slate-200';
    }
    if (item.status === 'returned') {
        return 'bg-emerald-50 text-emerald-800 border-emerald-200';
    }
    if (item.status === 'pending' || item.status === 'return_requested') {
        return 'bg-amber-50 text-amber-800 border-amber-200';
    }
    if (item.is_overdue) {
        return 'bg-rose-50 text-rose-800 border-rose-200';
    }

    return 'bg-sky-50 text-sky-900 border-sky-200';
};

const { formatCurrency } = useCurrency();
const weekDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
</script>

<template>
    <AppLayout
        title="Loan Calendar"
        subtitle="Track borrowed books, checkout dates, and upcoming due dates by month"
    >
        <Head title="Loan Calendar" />

        <div class="space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Borrowed This Month</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ summary.borrowedThisMonth }}</div>
                    <div class="text-xs text-slate-500 mt-1">Loans starting in {{ monthLabel }}</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Due This Month</div>
                    <div class="mt-2 text-2xl font-bold text-sky-800 tabular-nums">{{ summary.dueThisMonth }}</div>
                    <div class="text-xs text-slate-500 mt-1">Scheduled due dates</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Overdue Loans</div>
                    <div
                        class="mt-2 text-2xl font-bold tabular-nums"
                        :class="summary.overdueCount > 0 ? 'text-rose-700' : 'text-slate-900'"
                    >
                        {{ summary.overdueCount }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1">Past due date</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Pending Approvals</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">{{ summary.pendingCount }}</div>
                    <div class="text-xs text-slate-500 mt-1">Borrow or return requests</div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="p-2 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer"
                        aria-label="Previous month"
                        @click="goToMonth(prevMonth)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>

                    <div class="min-w-40 text-center text-base font-semibold text-slate-900">
                        {{ monthLabel }}
                    </div>

                    <button
                        type="button"
                        class="p-2 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer"
                        aria-label="Next month"
                        @click="goToMonth(nextMonth)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        class="ml-1 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer"
                        @click="goToToday"
                    >
                        Today
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        v-for="tab in [
                            { label: 'All', value: 'all' },
                            { label: 'Borrowed', value: 'borrowed' },
                            { label: 'Overdue', value: 'overdue' },
                            { label: 'Pending', value: 'pending' },
                            { label: 'Returned', value: 'returned' },
                        ]"
                        :key="tab.value"
                        type="button"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium cursor-pointer transition-colors border"
                        :class="
                            statusFilter === tab.value
                                ? 'bg-[#0A1628] border-[#0A1628] text-white'
                                : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                        "
                        @click="statusFilter = tab.value"
                    >
                        {{ tab.label }}
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <div class="xl:col-span-8 bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                    <div class="grid grid-cols-7 bg-slate-50 border-b border-slate-200 text-center">
                        <div
                            v-for="dayName in weekDays"
                            :key="dayName"
                            class="py-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500"
                        >
                            {{ dayName }}
                        </div>
                    </div>

                    <div class="grid grid-cols-7 divide-x divide-y divide-slate-200/80">
                        <template v-for="(cell, index) in calendarCells" :key="index">
                            <div v-if="!cell" class="min-h-24 bg-slate-50/50" />
                            <button
                                v-else
                                type="button"
                                class="min-h-24 p-2 text-left flex flex-col gap-1 transition-colors cursor-pointer align-top"
                                :class="
                                    cell.isSelected
                                        ? 'bg-sky-50/70 ring-2 ring-inset ring-sky-500/60'
                                        : cell.isToday
                                            ? 'bg-amber-50/30 hover:bg-slate-50'
                                            : 'bg-white hover:bg-slate-50/80'
                                "
                                @click="selectedDate = cell.iso"
                            >
                                <div class="flex items-center justify-between w-full">
                                    <span
                                        class="w-6 h-6 rounded-full text-xs font-semibold flex items-center justify-center tabular-nums"
                                        :class="
                                            cell.isToday
                                                ? 'bg-[#0A1628] text-white'
                                                : 'text-slate-700'
                                        "
                                    >
                                        {{ cell.day }}
                                    </span>
                                    <span
                                        v-if="cell.dueItems.length > 0"
                                        class="text-[10px] font-semibold text-slate-500 tabular-nums"
                                    >
                                        {{ cell.dueItems.length }} due
                                    </span>
                                </div>

                                <div class="space-y-1 w-full">
                                    <div
                                        v-for="(badge, bIdx) in cell.combinedBadges.slice(0, 2)"
                                        :key="`${badge.badgeKind}-${badge.id}-${bIdx}`"
                                        class="px-1.5 py-0.5 rounded border text-[10px] font-medium truncate"
                                        :class="badgeClass(badge)"
                                        :title="`${badge.badgeKind === 'due' ? 'Due' : 'Borrowed'}: ${badge.book_title} (${badge.member_name})`"
                                    >
                                        {{ badge.badgeKind === 'due' ? 'DUE' : 'OUT' }}: {{ badge.book_title }}
                                    </div>
                                    <div
                                        v-if="cell.combinedBadges.length > 2"
                                        class="text-[10px] font-semibold text-sky-700 px-1"
                                    >
                                        +{{ cell.combinedBadges.length - 2 }} more
                                    </div>
                                </div>
                            </button>
                        </template>
                    </div>

                    <div class="px-4 py-3 border-t border-slate-200/80 bg-slate-50/60 flex flex-wrap items-center gap-4 text-[11px] text-slate-600">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-xs bg-sky-100 border border-sky-300" />
                            Due (Borrowed)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-xs bg-rose-100 border border-rose-300" />
                            Due (Overdue)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-xs bg-amber-100 border border-amber-300" />
                            Pending Borrow / Return
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-xs bg-emerald-100 border border-emerald-300" />
                            Returned
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-xs bg-slate-100 border border-slate-300" />
                            OUT (Borrow Date)
                        </span>
                    </div>
                </div>

                <div class="xl:col-span-4 space-y-5">
                    <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">Schedule for {{ selectedDate }}</h2>
                                <p class="text-xs text-slate-500">Due dates &amp; checkouts on selected day</p>
                            </div>
                            <Link
                                href="/borrowings"
                                class="text-xs font-semibold text-sky-700 hover:text-sky-900 underline underline-offset-4"
                            >
                                All Loans
                            </Link>
                        </div>

                        <div class="p-5 space-y-5 max-h-[34rem] overflow-y-auto">
                            <div class="space-y-2.5">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    Due on {{ selectedDate }} ({{ selectedDayDue.length }})
                                </div>

                                <div
                                    v-for="item in selectedDayDue"
                                    :key="`due-${item.id}`"
                                    class="rounded-lg border border-slate-200 p-3.5 space-y-2"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <div class="font-semibold text-sm text-slate-900">{{ item.book_title }}</div>
                                            <div class="text-xs text-slate-600">
                                                {{ item.member_name }} ({{ item.member_code }})
                                            </div>
                                        </div>
                                        <span
                                            class="px-2 py-0.5 rounded-full border text-[11px] font-medium whitespace-nowrap"
                                            :class="badgeClass({ ...item, badgeKind: 'due' })"
                                        >
                                            {{
                                                item.status === 'pending'
                                                    ? 'Pending Borrow'
                                                    : item.status === 'return_requested'
                                                        ? 'Return Pending'
                                                        : item.is_overdue
                                                            ? `Overdue (${formatCurrency(item.estimated_fine)})`
                                                            : item.status === 'returned'
                                                                ? 'Returned'
                                                                : 'Borrowed'
                                            }}
                                        </span>
                                    </div>

                                    <div class="text-[11px] text-slate-500 tabular-nums">
                                        Borrowed: {{ item.borrowed_at }} &rarr; Due: {{ item.due_at }}
                                    </div>

                                    <div
                                        v-if="item.notes"
                                        class="text-xs text-amber-950 dark:text-amber-100 bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-400/35 rounded px-2.5 py-1 break-words"
                                    >
                                        Message: "{{ item.notes }}"
                                    </div>

                                    <div v-if="item.status === 'pending' || item.status === 'return_requested'" class="pt-1 flex justify-end">
                                        <button
                                            v-if="item.status === 'pending'"
                                            type="button"
                                            class="px-3 py-1.5 rounded-md bg-[#0A1628] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer"
                                            @click="confirmBorrow(item.id)"
                                        >
                                            Confirm Borrow
                                        </button>
                                        <button
                                            v-else
                                            type="button"
                                            class="px-3 py-1.5 rounded-md bg-emerald-700 text-white text-xs font-medium hover:bg-emerald-800 cursor-pointer"
                                            @click="confirmReturn(item.id)"
                                        >
                                            Confirm Return
                                        </button>
                                    </div>
                                </div>

                                <div v-if="selectedDayDue.length === 0" class="text-xs text-slate-500 py-2">
                                    No books due on this date.
                                </div>
                            </div>

                            <div class="pt-4 border-t border-slate-200 space-y-2.5">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    Borrowed on {{ selectedDate }} ({{ selectedDayBorrowed.length }})
                                </div>

                                <div
                                    v-for="item in selectedDayBorrowed"
                                    :key="`out-${item.id}`"
                                    class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 space-y-1"
                                >
                                    <div class="font-medium text-xs text-slate-900">{{ item.book_title }}</div>
                                    <div class="text-[11px] text-slate-600">
                                        {{ item.member_name }} ({{ item.member_code }}) · Due {{ item.due_at }}
                                    </div>
                                </div>

                                <div v-if="selectedDayBorrowed.length === 0" class="text-xs text-slate-500 py-2">
                                    No checkouts started on this date.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Due Dates in {{ monthLabel }}</h2>
                        <p class="text-xs text-slate-500">Complete chronological list of books due this month</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Due Date</th>
                                <th class="px-5 py-3">Book</th>
                                <th class="px-5 py-3">Member</th>
                                <th class="px-5 py-3">Borrowed</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr
                                v-for="item in monthDueSchedule"
                                :key="`list-${item.id}`"
                                class="hover:bg-slate-50/70 cursor-pointer"
                                @click="selectedDate = item.due_at"
                            >
                                <td class="px-5 py-3 font-semibold text-slate-900 tabular-nums text-xs">{{ item.due_at }}</td>
                                <td class="px-5 py-3">
                                    <div class="font-medium text-slate-900">{{ item.book_title }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ item.book_isbn }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="text-slate-800">{{ item.member_name }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ item.member_code }}</div>
                                </td>
                                <td class="px-5 py-3 text-slate-600 tabular-nums text-xs">{{ item.borrowed_at }}</td>
                                <td class="px-5 py-3">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-medium"
                                        :class="badgeClass({ ...item, badgeKind: 'due' })"
                                    >
                                        {{
                                            item.status === 'pending'
                                                ? 'Pending Borrow'
                                                : item.status === 'return_requested'
                                                    ? 'Return Pending'
                                                    : item.is_overdue
                                                        ? `Overdue (${formatCurrency(item.estimated_fine)})`
                                                        : item.status === 'returned'
                                                            ? 'Returned'
                                                            : 'Borrowed'
                                        }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="monthDueSchedule.length === 0">
                                <td colspan="5" class="px-5 py-8 text-center text-slate-500 text-sm">
                                    No books are due in {{ monthLabel }}.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
