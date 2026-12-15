<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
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
const search = ref(props.filters.search ?? '');
const payingItem = ref(null);
const payForm = useForm({
    payment_method: 'Cash',
});

const applyFilters = () => {
    router.get(
        '/fines',
        {
            status: status.value !== 'all' ? status.value : undefined,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const setStatus = (val) => {
    status.value = val;
    applyFilters();
};

const openPayModal = (item) => {
    payingItem.value = item;
    payForm.payment_method = 'Cash';
};

const submitMarkPaid = () => {
    if (!payingItem.value) {
        return;
    }

    payForm.patch(`/borrowings/${payingItem.value.id}/pay-fine`, {
        preserveScroll: true,
        onSuccess: () => {
            payingItem.value = null;
        },
    });
};

const markUnpaid = (id) => {
    if (!window.confirm('Revert this fine payment status back to Unpaid?')) {
        return;
    }

    router.patch(`/borrowings/${id}/unpay-fine`, {}, { preserveScroll: true });
};

const { formatCurrency } = useCurrency();
</script>

<template>
    <AppLayout
        title="Fines & Payments"
        subtitle="Track unpaid overdue penalties, settle member payments, and issue PDF receipts"
    >
        <Head title="Fines & Payments" />

        <div class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Unpaid Returned Fines</div>
                    <div class="mt-2 text-2xl font-bold text-rose-700 tabular-nums">{{ formatCurrency(summary.unpaidRecordedTotal) }}</div>
                    <div class="text-xs text-slate-500 mt-1">Ready for payment settlement</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Accruing (Still Out)</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">{{ formatCurrency(summary.accruingTotal) }}</div>
                    <div class="text-xs text-slate-500 mt-1">Active overdue loans</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Collected Fines</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ formatCurrency(summary.paidTotal) }}</div>
                    <div class="text-xs text-slate-500 mt-1">{{ summary.paidCount }} paid receipt{{ summary.paidCount === 1 ? '' : 's' }}</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Export Overdue Report</div>
                    <div class="mt-2">
                        <a
                            href="/reports/pdf?type=overdue"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 transition-colors"
                        >
                            Download PDF Report
                        </a>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="tab in [
                            { label: 'All Fines', value: 'all' },
                            { label: 'Unpaid (Returned)', value: 'unpaid' },
                            { label: 'Paid History', value: 'paid' },
                            { label: 'Accruing Overdue', value: 'accruing' },
                        ]"
                        :key="tab.value"
                        type="button"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-medium cursor-pointer transition-colors border"
                        :class="
                            status === tab.value
                                ? 'bg-[#0B1324] border-[#0B1324] text-white'
                                : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                        "
                        @click="setStatus(tab.value)"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <form class="flex gap-2 w-full lg:w-80" @submit.prevent="applyFilters">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search member, book, or receipt #..."
                        class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                    />
                    <button
                        type="submit"
                        class="px-3.5 py-1.5 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer"
                    >
                        Search
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Member &amp; Book</th>
                                <th class="px-5 py-3">Due / Returned</th>
                                <th class="px-5 py-3">Days Late</th>
                                <th class="px-5 py-3">Fine</th>
                                <th class="px-5 py-3">Payment / Receipt</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="item in fines.data" :key="item.id" class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3.5">
                                    <Link
                                        :href="`/members/${item.member_id}`"
                                        class="font-semibold text-slate-900 hover:text-sky-700 hover:underline"
                                    >
                                        {{ item.member_name }}
                                    </Link>
                                    <span class="font-mono text-xs text-slate-500 ml-1.5">{{ item.member_code }}</span>
                                    <div class="text-xs text-slate-600 mt-0.5">{{ item.book_title }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 tabular-nums">
                                    <div>Due: {{ item.due_at }}</div>
                                    <div class="text-slate-500">
                                        {{ item.returned_at ? `Returned: ${item.returned_at}` : 'Not returned yet' }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-xs font-semibold text-slate-700 tabular-nums">
                                    {{ item.overdue_days }} {{ item.overdue_days === 1 ? 'day' : 'days' }}
                                </td>
                                <td class="px-5 py-3.5 tabular-nums font-bold text-sm" :class="item.fine_paid ? 'text-emerald-700' : 'text-rose-700'">
                                    {{ formatCurrency(item.fine_amount) }}
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    <div v-if="item.fine_paid" class="space-y-0.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 font-semibold">
                                            Paid · {{ item.fine_payment_method }}
                                        </span>
                                        <div class="font-mono text-[11px] text-slate-500">
                                            {{ item.fine_receipt_number }} · {{ item.fine_paid_at }}
                                        </div>
                                        <div v-if="item.recorded_by" class="text-[11px] text-slate-400">
                                            By {{ item.recorded_by }}
                                        </div>
                                    </div>
                                    <span
                                        v-else-if="item.status !== 'returned'"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 font-semibold"
                                    >
                                        Accruing (Return first)
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 font-semibold"
                                    >
                                        Unpaid
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    <template v-if="item.fine_paid">
                                        <a
                                            :href="`/borrowings/${item.id}/receipt?disposition=inline`"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex px-3 py-1.5 rounded-md border border-sky-200 bg-sky-50 text-sky-800 text-xs font-semibold hover:bg-sky-100"
                                        >
                                            Receipt PDF
                                        </a>
                                        <button
                                            type="button"
                                            class="px-2.5 py-1.5 rounded-md border border-slate-200 bg-white text-slate-600 text-xs font-medium hover:bg-slate-50 cursor-pointer"
                                            @click="markUnpaid(item.id)"
                                        >
                                            Mark Unpaid
                                        </button>
                                    </template>
                                    <button
                                        v-else-if="item.status === 'returned'"
                                        type="button"
                                        class="px-3 py-1.5 rounded-md bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800 cursor-pointer"
                                        @click="openPayModal(item)"
                                    >
                                        Mark Paid
                                    </button>
                                    <Link
                                        v-else
                                        href="/borrowings"
                                        class="text-xs font-semibold text-sky-700 hover:underline"
                                    >
                                        Manage Loan
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="fines.data.length === 0">
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500 text-xs">
                                    No fine records matched this filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="fines.links" />
        </div>

        <div
            v-if="payingItem"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Record Fine Payment</h2>
                    <button
                        type="button"
                        class="text-xs font-medium text-slate-500 hover:text-slate-800 cursor-pointer"
                        @click="payingItem = null"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="submitMarkPaid">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60 text-xs space-y-1">
                        <div class="font-semibold text-sm text-slate-900">{{ payingItem.member_name }} ({{ payingItem.member_code }})</div>
                        <div class="text-slate-600">Book: {{ payingItem.book_title }}</div>
                        <div class="font-bold text-rose-700 text-sm pt-1">Amount Due: {{ formatCurrency(payingItem.fine_amount) }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Payment Method *
                        </label>
                        <select
                            v-model="payForm.payment_method"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="Cash">Cash</option>
                            <option value="GCash">GCash</option>
                            <option value="Card">Card</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="payingItem = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="payForm.processing"
                            class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800 disabled:opacity-50 cursor-pointer"
                        >
                            Confirm Payment &amp; Issue Receipt
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
