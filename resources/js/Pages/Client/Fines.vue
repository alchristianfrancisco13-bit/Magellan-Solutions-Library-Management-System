<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import { useCurrency } from '../../composables/useCurrency';

const props = defineProps({
    fines: {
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

const setStatusFilter = (value) => {
    status.value = value;
    router.get(
        '/client/fines',
        { status: value !== 'all' ? value : undefined },
        { preserveState: true, replace: true },
    );
};

const { formatCurrency } = useCurrency();
</script>

<template>
    <AppLayout
        title="My Fines"
        subtitle="Review accruing overdue balances, unpaid penalties, and paid receipts"
    >
        <Head title="My Fines" />

        <div class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Unpaid Fines Balance</div>
                    <div
                        class="mt-2 text-2xl font-bold tabular-nums"
                        :class="summary.unpaidTotal > 0 ? 'text-rose-700' : 'text-emerald-700'"
                    >
                        {{ formatCurrency(summary.unpaidTotal) }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1">Must be settled before borrowing</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Accruing (Overdue)</div>
                    <div
                        class="mt-2 text-2xl font-bold tabular-nums"
                        :class="summary.accruingTotal > 0 ? 'text-rose-700' : 'text-slate-900'"
                    >
                        {{ formatCurrency(summary.accruingTotal) }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                        {{ summary.accruingCount }} {{ summary.accruingCount === 1 ? 'active overdue item' : 'active overdue items' }}
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Paid Fines</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">
                        {{ formatCurrency(summary.paidTotal) }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1">Total settled payments</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Daily Penalty Rate</div>
                    <div class="mt-2 text-2xl font-bold text-sky-700 tabular-nums">
                        {{ formatCurrency(summary.dailyFineRate) }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1">Per overdue day after due date</div>
                </div>
            </div>

            <div class="bg-sky-50/70 border border-sky-200/80 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-slate-700 leading-relaxed">
                    <span class="font-semibold text-slate-900">Fine Payment Policy:</span>
                    Unpaid fines temporarily block new borrow requests until confirmed as Paid by a library administrator.
                    Once marked paid, you can download your official PDF receipt below.
                </div>
                <Link
                    href="/client/faqs"
                    class="shrink-0 inline-flex items-center justify-center px-3.5 py-2 rounded-lg border border-sky-200 bg-white text-xs font-semibold text-sky-800 hover:bg-sky-50 transition-colors"
                >
                    Read Fine FAQs
                </Link>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 flex flex-wrap gap-1.5">
                <button
                    v-for="tab in [
                        { label: 'All Fines', value: 'all' },
                        { label: 'Unpaid', value: 'unpaid' },
                        { label: 'Paid', value: 'paid' },
                        { label: 'Accruing (Overdue)', value: 'accruing' },
                        { label: 'Recorded (Returned)', value: 'recorded' },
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
                                <th class="px-5 py-3">Book</th>
                                <th class="px-5 py-3">Due Date</th>
                                <th class="px-5 py-3">Return Info</th>
                                <th class="px-5 py-3">Days Late</th>
                                <th class="px-5 py-3">Payment Status</th>
                                <th class="px-5 py-3">Fine Amount</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="item in fines.data" :key="item.id" class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3.5">
                                    <Link
                                        :href="`/client/books/${item.book_id}`"
                                        class="font-medium text-slate-900 hover:text-sky-700 transition-colors"
                                    >
                                        {{ item.book_title }}
                                    </Link>
                                    <div class="text-xs text-slate-500">
                                        {{ item.book_author }} · {{ item.book_isbn }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 tabular-nums text-xs">{{ item.due_at }}</td>
                                <td class="px-5 py-3.5 text-slate-600 tabular-nums text-xs">
                                    <span v-if="item.returned_at">Returned {{ item.returned_at }}</span>
                                    <span v-else-if="item.return_requested_at">Requested {{ item.return_requested_at }}</span>
                                    <span v-else class="text-slate-400">Still checked out</span>
                                </td>
                                <td class="px-5 py-3.5 tabular-nums text-xs font-medium text-slate-700">
                                    {{ item.overdue_days }} {{ item.overdue_days === 1 ? 'day' : 'days' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div v-if="item.fine_paid" class="space-y-0.5">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium">
                                            Paid ({{ item.fine_payment_method || 'Cash' }})
                                        </span>
                                        <div class="font-mono text-[11px] text-slate-500">
                                            {{ item.fine_receipt_number }}
                                        </div>
                                    </div>
                                    <span
                                        v-else-if="item.status === 'borrowed' || item.status === 'return_requested'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        Accruing Overdue
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium"
                                    >
                                        Unpaid
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 tabular-nums">
                                    <span
                                        class="text-sm font-bold"
                                        :class="item.fine_paid ? 'text-emerald-700' : 'text-rose-700'"
                                    >
                                        {{ formatCurrency(item.fine_amount) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a
                                        v-if="item.fine_paid"
                                        :href="`/borrowings/${item.id}/receipt`"
                                        class="inline-flex items-center px-3 py-1.5 rounded-md border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-semibold hover:bg-emerald-100 transition-colors"
                                    >
                                        Receipt PDF
                                    </a>
                                    <Link
                                        v-else-if="item.status === 'borrowed'"
                                        href="/client/borrowings?status=overdue"
                                        class="inline-flex items-center px-3 py-1.5 rounded-md bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 transition-colors"
                                    >
                                        Return Book
                                    </Link>
                                    <Link
                                        v-else
                                        :href="`/client/books/${item.book_id}`"
                                        class="text-xs font-medium text-slate-600 hover:text-slate-900 hover:underline"
                                    >
                                        View Book
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="fines.data.length === 0">
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <div class="text-sm font-medium text-slate-700">No overdue fines found</div>
                                    <p class="text-xs text-slate-500 mt-1">
                                        You currently have no overdue loans or penalties matching this filter.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="fines.links" />
        </div>
    </AppLayout>
</template>
