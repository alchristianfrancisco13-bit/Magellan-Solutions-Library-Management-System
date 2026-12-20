<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import ImagePreviewModal from '../../Components/ImagePreviewModal.vue';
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
const declinePaymentError = ref('');
const modalImage = ref(null);

const openReceiptImageModal = (item) => {
    modalImage.value = {
        src: item.fine_payment_proof_url,
        title: 'Client Payment Receipt',
        subtitle: `${item.member_name} (${item.member_code}) · ${item.book_title}`,
        notes: item.fine_payment_reference ? `Reference #: ${item.fine_payment_reference}` : '',
    };
};
const payForm = useForm({});
const rejectPaymentForm = useForm({
    reason: '',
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
    declinePaymentError.value = '';
    rejectPaymentForm.reset();
    rejectPaymentForm.clearErrors();
    payingItem.value = item;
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

const submitRejectPayment = () => {
    if (!payingItem.value) {
        return;
    }

    if (!rejectPaymentForm.reason.trim()) {
        declinePaymentError.value = 'Please enter the reason why this payment receipt is declined.';

        return;
    }

    declinePaymentError.value = '';
    rejectPaymentForm.patch(`/borrowings/${payingItem.value.id}/reject-fine-payment`, {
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
                            {
                                label:
                                    summary.pendingVerificationCount > 0
                                        ? `Pending Verification (${summary.pendingVerificationCount})`
                                        : 'Pending Verification',
                                value: 'pending_verification',
                            },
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
                                        <button
                                            v-if="item.fine_payment_proof_url"
                                            type="button"
                                            class="inline-block text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                            @click="openReceiptImageModal(item)"
                                        >
                                            Client Proof
                                        </button>
                                    </div>
                                    <div v-else-if="item.fine_payment_pending" class="space-y-0.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 font-semibold">
                                            {{ item.fine_payment_proof_url ? 'Receipt Submitted' : 'Payment Pending' }} · {{ item.fine_payment_method }}
                                        </span>
                                        <div v-if="item.fine_payment_reference" class="font-mono text-[11px] text-slate-500">
                                            Ref: {{ item.fine_payment_reference }}
                                        </div>
                                        <button
                                            v-if="item.fine_payment_proof_url"
                                            type="button"
                                            class="inline-block text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                            @click="openReceiptImageModal(item)"
                                        >
                                            View Uploaded Receipt
                                        </button>
                                        <div v-else class="text-[11px] text-slate-500">
                                            Pay at desk (no receipt image)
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
                                        v-else-if="item.status === 'returned' && item.fine_payment_pending"
                                        type="button"
                                        class="px-3 py-1.5 rounded-md bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 cursor-pointer"
                                        @click="openPayModal(item)"
                                    >
                                        {{ item.fine_payment_proof_url ? 'Review Receipt' : 'Verify Cash Payment' }}
                                    </button>
                                    <span
                                        v-else-if="item.status === 'returned'"
                                        class="text-xs font-medium text-slate-500"
                                    >
                                        Awaiting Client Payment
                                    </span>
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
                    <h2 class="text-base font-semibold text-slate-900">
                        {{
                            payingItem.fine_payment_pending
                                ? payingItem.fine_payment_proof_url
                                    ? 'Verify Client Payment Receipt'
                                    : 'Verify Cash Fine Payment'
                                : 'Record Fine Payment'
                        }}
                    </h2>
                    <button
                        type="button"
                        class="text-xs font-medium text-slate-500 hover:text-slate-800 cursor-pointer"
                        @click="payingItem = null"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4 max-h-[85vh] overflow-y-auto" @submit.prevent="submitMarkPaid">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60 text-xs space-y-1">
                        <div class="font-semibold text-sm text-slate-900">{{ payingItem.member_name }} ({{ payingItem.member_code }})</div>
                        <div class="text-slate-600">Book: {{ payingItem.book_title }}</div>
                        <div class="font-bold text-rose-700 text-sm pt-1">Amount Due: {{ formatCurrency(payingItem.fine_amount) }}</div>
                    </div>

                    <div v-if="payingItem.fine_payment_proof_url" class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700">Client Uploaded Payment Receipt</span>
                            <button
                                type="button"
                                class="text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                @click="openReceiptImageModal(payingItem)"
                            >
                                View Enlarged Photo
                            </button>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-2 flex items-center justify-center overflow-hidden">
                            <img
                                :src="payingItem.fine_payment_proof_url"
                                alt="Uploaded payment receipt"
                                class="max-h-56 w-auto object-contain rounded"
                            />
                        </div>
                        <div v-if="payingItem.fine_payment_reference" class="text-xs text-slate-600">
                            Reference #: <span class="font-mono font-semibold">{{ payingItem.fine_payment_reference }}</span>
                            <span v-if="payingItem.fine_payment_submitted_at" class="text-slate-400">
                                · Uploaded {{ payingItem.fine_payment_submitted_at }}
                            </span>
                        </div>
                    </div>

                    <div v-else-if="payingItem.fine_payment_pending" class="rounded-lg border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-xs text-amber-900">
                        Client selected <span class="font-semibold">{{ payingItem.fine_payment_method }}</span> payment at the library desk (no receipt photo required). Confirm once payment is received.
                        <div v-if="payingItem.fine_payment_reference" class="mt-1 text-slate-700">
                            Note / Ref: <span class="font-mono font-semibold">{{ payingItem.fine_payment_reference }}</span>
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold text-slate-700 mb-1">
                            Client Payment Method
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 flex items-center justify-between gap-2 text-sm">
                            <span class="font-semibold text-slate-900">
                                {{ payingItem.fine_payment_method || 'Cash (Desk Payment)' }}
                            </span>
                            <span class="text-[11px] font-medium text-slate-500">
                                {{ payingItem.fine_payment_method ? 'Submitted by client' : 'No portal submission yet' }}
                            </span>
                        </div>
                    </div>

                    <div v-if="payingItem.fine_payment_pending">
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                            Decline Reason (required if declining payment — shown to client)
                        </label>
                        <input
                            v-model="rejectPaymentForm.reason"
                            type="text"
                            placeholder="e.g. Receipt image is blurry or amount mismatch..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"
                        />
                        <div v-if="declinePaymentError || rejectPaymentForm.errors.reason" class="text-xs text-rose-700 mt-1">
                            {{ declinePaymentError || rejectPaymentForm.errors.reason }}
                        </div>
                    </div>

                    <div class="flex justify-between gap-2 pt-3 border-t border-slate-200">
                        <button
                            v-if="payingItem.fine_payment_pending"
                            type="button"
                            :disabled="rejectPaymentForm.processing || payForm.processing"
                            class="px-3 py-2 rounded-lg border border-rose-200 bg-rose-50 text-xs font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-50 cursor-pointer"
                            @click="submitRejectPayment"
                        >
                            {{ payingItem.fine_payment_proof_url ? 'Decline Receipt' : 'Decline Payment' }}
                        </button>
                        <div class="flex gap-2 ml-auto">
                            <button
                                type="button"
                                class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                @click="payingItem = null"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="payForm.processing || rejectPaymentForm.processing || !payingItem.fine_payment_pending"
                                class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800 disabled:opacity-50 cursor-pointer"
                            >
                                Confirm Payment &amp; Issue Receipt
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <ImagePreviewModal
            :src="modalImage?.src ?? null"
            :title="modalImage?.title ?? 'Client Payment Receipt'"
            :subtitle="modalImage?.subtitle ?? ''"
            :notes="modalImage?.notes ?? ''"
            @close="modalImage = null"
        />
    </AppLayout>
</template>
