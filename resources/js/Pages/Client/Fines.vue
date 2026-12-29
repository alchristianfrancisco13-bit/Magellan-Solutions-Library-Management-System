<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import ImagePreviewModal from '../../Components/ImagePreviewModal.vue';
import GlideTabBar from '../../Components/GlideTabBar.vue';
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
const payingItem = ref(null);
const receiptPreviewUrl = ref(null);
const receiptFileInput = ref(null);
const modalImage = ref(null);

const openImageModal = (item) => {
    modalImage.value = {
        src: item.fine_payment_proof_url,
        title: 'Uploaded Payment Receipt',
        subtitle: `${item.book_title}${item.fine_payment_reference ? ` · Ref: ${item.fine_payment_reference}` : ''}`,
    };
};

const payForm = useForm({
    payment_method: 'GCash',
    reference_number: '',
    payment_receipt_image: null,
});

const isCashPayment = computed(() => payForm.payment_method === 'Cash');

const clearReceiptPreview = () => {
    if (receiptPreviewUrl.value) {
        URL.revokeObjectURL(receiptPreviewUrl.value);
        receiptPreviewUrl.value = null;
    }

    if (receiptFileInput.value) {
        receiptFileInput.value.value = '';
    }
};

const handleReceiptFileChange = (event) => {
    const file = event.target.files?.[0] ?? null;

    if (receiptPreviewUrl.value) {
        URL.revokeObjectURL(receiptPreviewUrl.value);
        receiptPreviewUrl.value = null;
    }

    payForm.payment_receipt_image = file;

    if (file) {
        receiptPreviewUrl.value = URL.createObjectURL(file);
    }
};

onBeforeUnmount(() => {
    clearReceiptPreview();
});

const openPayModal = (item) => {
    clearReceiptPreview();
    payForm.reset();
    payForm.clearErrors();
    payForm.payment_method = item.fine_payment_method || 'GCash';
    payForm.reference_number = item.fine_payment_reference || '';
    payingItem.value = item;
};

const closePayModal = () => {
    clearReceiptPreview();
    payingItem.value = null;
    payForm.reset();
    payForm.clearErrors();
};

const submitFinePayment = () => {
    if (!payingItem.value) {
        return;
    }

    payForm.post(`/client/fines/${payingItem.value.id}/pay`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            closePayModal();
        },
    });
};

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

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                <GlideTabBar
                    :model-value="status"
                    :tabs="[
                        { label: 'All Fines', value: 'all' },
                        { label: 'Unpaid', value: 'unpaid' },
                        {
                            label: 'Pending Verification',
                            value: 'pending_verification',
                            count: summary.pendingVerificationCount,
                        },
                        { label: 'Paid', value: 'paid' },
                        { label: 'Accruing (Overdue)', value: 'accruing' },
                        { label: 'Recorded (Returned)', value: 'recorded' },
                    ]"
                    @update:model-value="setStatusFilter"
                />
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
                                    <div
                                        v-if="item.fine_decline_reason && !item.fine_paid"
                                        class="mt-1.5 text-xs text-rose-800 dark:text-rose-200 bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-400/35 rounded px-2.5 py-1 inline-block break-words max-w-xs"
                                    >
                                        <span class="font-semibold">Payment Declined:</span> "{{ item.fine_decline_reason }}"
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
                                        <button
                                            v-if="item.fine_payment_proof_url"
                                            type="button"
                                            class="inline-block text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                            @click="openImageModal(item)"
                                        >
                                            Uploaded Receipt
                                        </button>
                                    </div>
                                    <div v-else-if="item.fine_payment_pending" class="space-y-0.5">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium">
                                            Pending Verification ({{ item.fine_payment_method }})
                                        </span>
                                        <div v-if="item.fine_payment_reference" class="font-mono text-[11px] text-slate-500">
                                            Ref: {{ item.fine_payment_reference }}
                                        </div>
                                        <button
                                            v-if="item.fine_payment_proof_url"
                                            type="button"
                                            class="inline-block text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                            @click="openImageModal(item)"
                                        >
                                            View Uploaded Receipt
                                        </button>
                                        <div v-else class="text-[11px] text-slate-500">
                                            Pay at library desk for confirmation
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
                                        class="btn-pill-soft inline-flex items-center gap-1 px-3 py-1.5 border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-semibold hover:bg-emerald-100"
                                    >
                                        <span>Receipt PDF</span>
                                        <svg class="btn-icon-ne w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17 17 7m0 0H8m9 0v9" />
                                        </svg>
                                    </a>
                                    <button
                                        v-else-if="item.status === 'returned' && item.fine_payment_pending"
                                        type="button"
                                        class="inline-flex items-center px-3 py-1.5 rounded-md border border-amber-200 bg-amber-50 text-amber-800 text-xs font-semibold hover:bg-amber-100 cursor-pointer transition-colors"
                                        @click="openPayModal(item)"
                                    >
                                        {{ item.fine_payment_proof_url ? 'Update Receipt' : 'Update Payment' }}
                                    </button>
                                    <button
                                        v-else-if="item.status === 'returned'"
                                        type="button"
                                        class="inline-flex items-center px-3 py-1.5 rounded-md bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800 cursor-pointer transition-colors"
                                        @click="openPayModal(item)"
                                    >
                                        Pay Fine
                                    </button>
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

        <div
            v-if="payingItem"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">
                        {{ isCashPayment ? 'Pay Overdue Fine (Cash)' : 'Pay Overdue Fine & Upload Receipt' }}
                    </h2>
                    <button
                        type="button"
                        class="text-xs font-medium text-slate-500 hover:text-slate-800 cursor-pointer"
                        @click="closePayModal"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="submitFinePayment">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60 text-xs space-y-1">
                        <div class="font-semibold text-sm text-slate-900">{{ payingItem.book_title }}</div>
                        <div class="text-slate-600">
                            {{ payingItem.overdue_days }} {{ payingItem.overdue_days === 1 ? 'day' : 'days' }} overdue · Returned {{ payingItem.returned_at }}
                        </div>
                        <div class="font-bold text-rose-700 text-sm pt-1">
                            Amount Due: {{ formatCurrency(payingItem.fine_amount) }}
                        </div>
                    </div>

                    <div
                        v-if="payingItem.fine_decline_reason"
                        class="rounded-lg border border-rose-200 bg-rose-50/80 dark:bg-rose-500/15 px-3.5 py-2.5 text-xs text-rose-800 dark:text-rose-200"
                    >
                        <span class="font-semibold">Previous payment declined:</span>
                        "{{ payingItem.fine_decline_reason }}".
                        {{ isCashPayment ? 'Please confirm or settle your fine at the library desk.' : 'Please upload a valid receipt photo.' }}
                    </div>

                    <div
                        v-if="isCashPayment"
                        class="rounded-lg border border-sky-200 bg-sky-50/80 px-3.5 py-2.5 text-xs text-slate-700"
                    >
                        No receipt photo is needed for <span class="font-semibold text-slate-900">Cash</span>. Submit this notice, then pay at the library desk for administrator confirmation.
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Payment Method *
                            </label>
                            <select
                                v-model="payForm.payment_method"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                            >
                                <option value="GCash">GCash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cash">Cash</option>
                                <option value="Card">Card</option>
                            </select>
                            <div v-if="payForm.errors.payment_method" class="text-xs text-rose-700 mt-1">
                                {{ payForm.errors.payment_method }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Reference # (Optional)
                            </label>
                            <input
                                v-model="payForm.reference_number"
                                type="text"
                                :placeholder="isCashPayment ? 'Optional desk/OR note' : 'e.g. GCASH-902184'"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                            />
                            <div v-if="payForm.errors.reference_number" class="text-xs text-rose-700 mt-1">
                                {{ payForm.errors.reference_number }}
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-slate-700">
                            {{
                                isCashPayment
                                    ? 'Payment Receipt Photo (Optional for Cash · JPG, PNG, WEBP up to 4MB)'
                                    : 'Payment Receipt Screenshot / Photo * (JPG, PNG, WEBP up to 4MB)'
                            }}
                        </label>
                        <input
                            ref="receiptFileInput"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            :required="!isCashPayment"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-50 cursor-pointer"
                            @change="handleReceiptFileChange"
                        />
                        <div v-if="payForm.errors.payment_receipt_image" class="text-xs text-rose-700">
                            {{ payForm.errors.payment_receipt_image }}
                        </div>

                        <div
                            v-if="receiptPreviewUrl"
                            class="mt-2 rounded-lg border border-slate-200 bg-slate-50 p-2 flex items-center justify-center overflow-hidden"
                        >
                            <img
                                :src="receiptPreviewUrl"
                                alt="Payment receipt preview"
                                class="max-h-48 w-auto object-contain rounded"
                            />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="closePayModal"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="payForm.processing || (!isCashPayment && !payForm.payment_receipt_image)"
                            class="btn-pill-dark inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold disabled:opacity-50 cursor-pointer"
                        >
                            <span>
                                {{
                                    payForm.processing
                                        ? isCashPayment && !payForm.payment_receipt_image
                                            ? 'Submitting...'
                                            : 'Uploading Receipt...'
                                        : isCashPayment && !payForm.payment_receipt_image
                                          ? 'Submit Cash Payment'
                                          : 'Submit Payment Receipt'
                                }}
                            </span>
                            <svg
                                v-if="!isCashPayment || payForm.payment_receipt_image"
                                class="btn-icon-up w-3.5 h-3.5"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0-5 5m5-5 5 5" />
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <ImagePreviewModal
            :src="modalImage?.src ?? null"
            :title="modalImage?.title ?? 'Uploaded Payment Receipt'"
            :subtitle="modalImage?.subtitle ?? ''"
            @close="modalImage = null"
        />
    </AppLayout>
</template>
