<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';

const props = defineProps({
    borrowings: {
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

const status = ref(props.filters.status ?? 'all');
const selectedBorrowing = ref(null);
const returnForm = useForm({});

const setStatusFilter = (value) => {
    status.value = value;
    router.get(
        '/client/borrowings',
        { status: value !== 'all' ? value : undefined },
        { preserveState: true, replace: true },
    );
};

const openReturnConfirmation = (borrowing) => {
    selectedBorrowing.value = borrowing;
};

const closeReturnConfirmation = () => {
    selectedBorrowing.value = null;
};

const confirmReturnRequest = () => {
    if (!selectedBorrowing.value) {
        return;
    }

    returnForm.patch(`/client/borrowings/${selectedBorrowing.value.id}/return`, {
        preserveScroll: true,
        onSuccess: () => {
            closeReturnConfirmation();
        },
    });
};

const formatCurrency = (amount) => `$${Number(amount ?? 0).toFixed(2)}`;
</script>

<template>
    <AppLayout
        title="My Borrowings"
        subtitle="Track borrow approval, active loans, and return confirmations"
    >
        <Head title="My Borrowings" />

        <div class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Pending Borrow Approval</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">{{ summary.pendingBorrowCount }}</div>
                    <div class="text-xs text-slate-500 mt-1">Awaiting admin approval</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Active Loans</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ summary.activeCount }}</div>
                    <div class="text-xs text-slate-500 mt-1">Currently checked out</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Return Pending</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">{{ summary.pendingReturnCount }}</div>
                    <div class="text-xs text-slate-500 mt-1">Awaiting return confirmation</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Overdue Items</div>
                    <div
                        class="mt-2 text-2xl font-bold tabular-nums"
                        :class="summary.overdueCount > 0 ? 'text-rose-700' : 'text-slate-900'"
                    >
                        {{ summary.overdueCount }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1">{{ formatCurrency(summary.dailyFineRate) }}/day penalty</div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 flex flex-wrap gap-1.5">
                <button
                    v-for="tab in [
                        { label: 'All', value: 'all' },
                        { label: 'Pending Approval', value: 'pending' },
                        { label: 'Borrowed', value: 'borrowed' },
                        { label: 'Return Pending', value: 'return_requested' },
                        { label: 'Overdue', value: 'overdue' },
                        { label: 'Returned', value: 'returned' },
                        { label: 'Declined', value: 'rejected' },
                    ]"
                    :key="tab.value"
                    type="button"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-medium cursor-pointer transition-colors border"
                    :class="
                        status === tab.value
                            ? 'bg-[#0B1324] border-[#0B1324] text-white'
                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                    "
                    @click="setStatusFilter(tab.value)"
                >
                    {{ tab.label }}
                </button>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Book &amp; Message</th>
                                <th class="px-5 py-3">Shelf</th>
                                <th class="px-5 py-3">Borrowed</th>
                                <th class="px-5 py-3">Due Date</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Fine</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="item in borrowings.data" :key="item.id" class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-slate-900">{{ item.book_title }}</div>
                                    <div class="text-xs text-slate-500">{{ item.book_author }} · {{ item.book_isbn }}</div>
                                    <div
                                        v-if="item.notes"
                                        class="mt-1.5 text-xs text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded px-2.5 py-1 inline-block break-words max-w-xs sm:max-w-sm"
                                    >
                                        Message: "{{ item.notes }}"
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ item.shelf_location || '—' }}</td>
                                <td class="px-5 py-3.5 text-slate-600 tabular-nums text-xs">{{ item.borrowed_at }}</td>
                                <td class="px-5 py-3.5 text-slate-600 tabular-nums text-xs">{{ item.due_at }}</td>
                                <td class="px-5 py-3.5">
                                    <span
                                        v-if="item.status === 'pending'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500" />
                                        Pending Borrow Approval
                                    </span>
                                    <span
                                        v-else-if="item.status === 'rejected'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600" />
                                        Declined
                                    </span>
                                    <span
                                        v-else-if="item.status === 'returned'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600" />
                                        Returned ({{ item.returned_at }})
                                    </span>
                                    <span
                                        v-else-if="item.status === 'return_requested'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500" />
                                        Pending Return Confirmation
                                    </span>
                                    <span
                                        v-else-if="item.is_overdue"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600" />
                                        Overdue
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-slate-200 bg-slate-100 text-slate-700 text-xs font-medium"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-sky-600" />
                                        Borrowed
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 tabular-nums">
                                    <span
                                        class="text-xs font-semibold"
                                        :class="item.estimated_fine > 0 ? 'text-rose-700' : 'text-slate-500'"
                                    >
                                        {{ formatCurrency(item.estimated_fine) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <button
                                        v-if="item.status === 'borrowed'"
                                        type="button"
                                        class="px-3 py-1.5 rounded-md bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer transition-colors"
                                        @click="openReturnConfirmation(item)"
                                    >
                                        Return Book
                                    </button>
                                    <span
                                        v-else-if="item.status === 'pending'"
                                        class="text-xs text-amber-700 font-medium"
                                    >
                                        Awaiting Approval
                                    </span>
                                    <span
                                        v-else-if="item.status === 'return_requested'"
                                        class="text-xs text-amber-700 font-medium"
                                    >
                                        Requested {{ item.return_requested_at }}
                                    </span>
                                    <span
                                        v-else-if="item.status === 'rejected'"
                                        class="text-xs text-rose-700 font-medium"
                                    >
                                        Declined
                                    </span>
                                    <span v-else class="text-xs text-slate-400">Confirmed</span>
                                </td>
                            </tr>
                            <tr v-if="borrowings.data.length === 0">
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                                    No borrowing records found for this filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="borrowings.links" />
        </div>

        <div
            v-if="selectedBorrowing"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Confirm Book Return</h2>
                    <button
                        type="button"
                        class="text-xs font-medium text-slate-500 hover:text-slate-800 cursor-pointer"
                        @click="closeReturnConfirmation"
                    >
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                        <div class="font-semibold text-sm text-slate-900">{{ selectedBorrowing.book_title }}</div>
                        <div class="text-xs text-slate-600 mt-0.5">
                            {{ selectedBorrowing.book_author }} · ISBN {{ selectedBorrowing.book_isbn }}
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 divide-y divide-slate-200 text-xs">
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Borrowed Date</span>
                            <span class="font-semibold text-slate-900 tabular-nums">{{ selectedBorrowing.borrowed_at }}</span>
                        </div>
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Due Date</span>
                            <span class="font-semibold text-slate-900 tabular-nums">{{ selectedBorrowing.due_at }}</span>
                        </div>
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Estimated Fine</span>
                            <span
                                class="font-semibold tabular-nums"
                                :class="selectedBorrowing.estimated_fine > 0 ? 'text-rose-700' : 'text-emerald-700'"
                            >
                                {{ formatCurrency(selectedBorrowing.estimated_fine) }}
                            </span>
                        </div>
                    </div>

                    <p class="text-xs text-slate-500">
                        Submitting this return will notify the library administrator to verify and confirm receipt of the book.
                    </p>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="closeReturnConfirmation"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            :disabled="returnForm.processing"
                            class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                            @click="confirmReturnRequest"
                        >
                            Confirm Return
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
