<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import UserAvatar from '../../Components/UserAvatar.vue';
import { useCurrency } from '../../composables/useCurrency';

const props = defineProps({
    borrowers: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const search = ref(props.filters.search ?? '');
const filter = ref(props.filters.filter ?? 'all');

const applyFilters = () => {
    router.get(
        '/borrowers',
        {
            search: search.value || undefined,
            filter: filter.value !== 'all' ? filter.value : undefined,
        },
        { preserveState: true, replace: true },
    );
};

const setFilterTab = (value) => {
    filter.value = value;
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    filter.value = 'all';
    applyFilters();
};

const { formatCurrency } = useCurrency();
</script>

<template>
    <AppLayout
        title="Book Borrowers"
        subtitle="View every member who borrowed books, their active loans, overdue items, and return history"
    >
        <Head title="Book Borrowers" />

        <div class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Total Borrowers</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ summary.totalBorrowers }}</div>
                    <div class="text-xs text-slate-500 mt-1">Members with borrow records</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Currently Borrowing</div>
                    <div class="mt-2 text-2xl font-bold text-sky-700 tabular-nums">{{ summary.activeBorrowers }}</div>
                    <div class="text-xs text-slate-500 mt-1">Members holding books now</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">With Overdue Books</div>
                    <div
                        class="mt-2 text-2xl font-bold tabular-nums"
                        :class="summary.overdueBorrowers > 0 ? 'text-rose-700' : 'text-slate-900'"
                    >
                        {{ summary.overdueBorrowers }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1">Borrowers past due date</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Active Checked-Out Copies</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ summary.totalActiveLoans }}</div>
                    <div class="text-xs text-slate-500 mt-1">Books currently out</div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="tab in [
                            { label: 'All Borrowers', value: 'all' },
                            { label: 'Currently Borrowing', value: 'active_loans' },
                            { label: 'With Overdue', value: 'overdue' },
                            { label: 'Pending Approval', value: 'pending' },
                            { label: 'Returned History', value: 'returned' },
                        ]"
                        :key="tab.value"
                        type="button"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-medium cursor-pointer transition-colors border"
                        :class="
                            filter === tab.value
                                ? 'bg-[#0B1324] border-[#0B1324] text-white'
                                : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                        "
                        @click="setFilterTab(tab.value)"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <form class="flex gap-2 w-full lg:w-96" @submit.prevent="applyFilters">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search member name, code, or book..."
                        class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                    />
                    <button
                        type="submit"
                        class="px-3.5 py-1.5 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer"
                    >
                        Search
                    </button>
                    <button
                        v-if="search || filter !== 'all'"
                        type="button"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Borrower</th>
                                <th class="px-5 py-3">Loan Summary</th>
                                <th class="px-5 py-3">Borrowed Books</th>
                                <th class="px-5 py-3">Total Fines</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="borrower in borrowers.data" :key="borrower.id" class="hover:bg-slate-50/70 transition-colors align-top">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="flex items-start gap-3">
                                        <UserAvatar :src="borrower.avatar_url" :name="borrower.name" size="md" />
                                        <div>
                                            <Link
                                                :href="`/members/${borrower.id}`"
                                                class="font-semibold text-slate-900 hover:text-sky-700 hover:underline underline-offset-4"
                                            >
                                                {{ borrower.name }}
                                            </Link>
                                            <div class="font-mono text-xs text-slate-500 mt-0.5">{{ borrower.member_code }}</div>
                                            <div class="text-xs text-slate-500 mt-0.5">{{ borrower.email }}</div>
                                            <span
                                                class="mt-1.5 inline-flex items-center px-2 py-0.5 rounded border text-[11px] font-medium capitalize"
                                                :class="
                                                    borrower.status === 'active'
                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                        : 'border-rose-200 bg-rose-50 text-rose-800'
                                                "
                                            >
                                                {{ borrower.status }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="space-y-1 text-xs">
                                        <div class="text-slate-700">
                                            Active: <span class="font-semibold text-sky-700 tabular-nums">{{ borrower.active_loans }}</span>
                                        </div>
                                        <div v-if="borrower.pending_loans > 0" class="text-slate-700">
                                            Pending: <span class="font-semibold text-amber-700 tabular-nums">{{ borrower.pending_loans }}</span>
                                        </div>
                                        <div v-if="borrower.overdue_loans > 0" class="text-slate-700">
                                            Overdue: <span class="font-semibold text-rose-700 tabular-nums">{{ borrower.overdue_loans }}</span>
                                        </div>
                                        <div class="text-slate-500">
                                            Total: <span class="font-semibold text-slate-800 tabular-nums">{{ borrower.total_loans }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 min-w-[260px]">
                                    <div class="space-y-2">
                                        <div
                                            v-for="loan in borrower.loans.slice(0, 3)"
                                            :key="loan.id"
                                            class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/70 px-3 py-2 text-xs"
                                        >
                                            <div class="min-w-0">
                                                <Link
                                                    :href="`/books/${loan.book_id}`"
                                                    class="font-medium text-slate-900 hover:text-sky-700 hover:underline truncate block"
                                                >
                                                    {{ loan.book_title }}
                                                </Link>
                                                <div class="text-[11px] text-slate-500 tabular-nums">
                                                    Borrowed {{ loan.borrowed_at }} · Due {{ loan.due_at }}
                                                </div>
                                            </div>
                                            <span
                                                v-if="loan.status === 'pending'"
                                                class="px-2 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-[10px] font-semibold"
                                            >
                                                Pending
                                            </span>
                                            <span
                                                v-else-if="loan.status === 'return_requested'"
                                                class="px-2 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-[10px] font-semibold"
                                            >
                                                Return Pending
                                            </span>
                                            <span
                                                v-else-if="loan.status === 'returned'"
                                                class="px-2 py-0.5 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 text-[10px] font-semibold"
                                            >
                                                Returned
                                            </span>
                                            <span
                                                v-else-if="loan.status === 'rejected'"
                                                class="px-2 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 text-[10px] font-semibold"
                                            >
                                                Declined
                                            </span>
                                            <span
                                                v-else-if="loan.is_overdue"
                                                class="px-2 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 text-[10px] font-semibold"
                                            >
                                                Overdue
                                            </span>
                                            <span
                                                v-else
                                                class="px-2 py-0.5 rounded-full border border-sky-200 bg-sky-50 text-sky-800 text-[10px] font-semibold"
                                            >
                                                Borrowed
                                            </span>
                                        </div>

                                        <div v-if="borrower.loans.length > 3" class="text-[11px] text-slate-500">
                                            +{{ borrower.loans.length - 3 }} more record{{ borrower.loans.length - 3 > 1 ? 's' : '' }}
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap tabular-nums">
                                    <span
                                        class="text-xs font-semibold"
                                        :class="borrower.total_fines > 0 ? 'text-rose-700' : 'text-slate-500'"
                                    >
                                        {{ formatCurrency(borrower.total_fines) }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <Link
                                        :href="`/members/${borrower.id}`"
                                        class="inline-flex items-center px-3 py-1.5 rounded-md bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 transition-colors"
                                    >
                                        View History
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="borrowers.data.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500 text-xs">
                                    No borrowers matched the current filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="borrowers.links" />
        </div>
    </AppLayout>
</template>
