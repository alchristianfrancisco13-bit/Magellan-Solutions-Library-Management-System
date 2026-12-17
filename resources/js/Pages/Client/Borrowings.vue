<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import ImagePreviewModal from '../../Components/ImagePreviewModal.vue';
import { useCurrency } from '../../composables/useCurrency';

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
const cancellingBorrowing = ref(null);
const renewingBorrowing = ref(null);
const proofPreviewUrl = ref(null);
const proofFileInput = ref(null);
const modalImage = ref(null);

const openImageModal = (item) => {
    modalImage.value = {
        src: item.return_proof_url,
        title: 'Proof of Return Photo',
        subtitle: item.book_title,
        notes: item.return_notes || '',
    };
};
const returnForm = useForm({
    return_proof_image: null,
    return_notes: '',
});
const cancelForm = useForm({});
const renewForm = useForm({
    due_at: '',
    reason: '',
});

const openRenewModal = (borrowing) => {
    renewingBorrowing.value = borrowing;
    renewForm.clearErrors();
    const base = new Date(`${borrowing.due_at}T00:00:00`);
    const days = props.summary?.defaultRenewalDays ?? 7;
    base.setDate(base.getDate() + days);
    renewForm.due_at = base.toISOString().slice(0, 10);
    renewForm.reason = '';
};

const closeRenewModal = () => {
    renewingBorrowing.value = null;
    renewForm.reset();
};

const submitRenewal = () => {
    if (!renewingBorrowing.value) {
        return;
    }

    renewForm.patch(`/client/borrowings/${renewingBorrowing.value.id}/renew`, {
        preserveScroll: true,
        onSuccess: () => {
            closeRenewModal();
        },
    });
};

const setStatusFilter = (value) => {
    status.value = value;
    router.get(
        '/client/borrowings',
        { status: value !== 'all' ? value : undefined },
        { preserveState: true, replace: true },
    );
};

const clearProofPreview = () => {
    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }

    if (proofFileInput.value) {
        proofFileInput.value.value = '';
    }
};

const handleProofFileChange = (event) => {
    const file = event.target.files?.[0] ?? null;

    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }

    returnForm.return_proof_image = file;

    if (file) {
        proofPreviewUrl.value = URL.createObjectURL(file);
    }
};

onBeforeUnmount(() => {
    clearProofPreview();
});

const openReturnConfirmation = (borrowing) => {
    clearProofPreview();
    returnForm.reset();
    returnForm.clearErrors();
    selectedBorrowing.value = borrowing;
};

const closeReturnConfirmation = () => {
    clearProofPreview();
    selectedBorrowing.value = null;
    returnForm.reset();
    returnForm.clearErrors();
};

const confirmReturnRequest = () => {
    if (!selectedBorrowing.value) {
        return;
    }

    returnForm
        .transform((data) => ({
            ...data,
            _method: 'patch',
        }))
        .post(`/client/borrowings/${selectedBorrowing.value.id}/return`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                closeReturnConfirmation();
            },
        });
};

const openCancelConfirmation = (borrowing) => {
    cancellingBorrowing.value = borrowing;
};

const closeCancelConfirmation = () => {
    cancellingBorrowing.value = null;
};

const confirmCancelRequest = () => {
    if (!cancellingBorrowing.value) {
        return;
    }

    cancelForm.patch(`/client/borrowings/${cancellingBorrowing.value.id}/cancel`, {
        preserveScroll: true,
        onSuccess: () => {
            closeCancelConfirmation();
        },
    });
};

const { formatCurrency } = useCurrency();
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
                        { label: 'Renewal Pending', value: 'renewal_requested' },
                        { label: 'Return Pending', value: 'return_requested' },
                        { label: 'Overdue', value: 'overdue' },
                        { label: 'Returned', value: 'returned' },
                        { label: 'Cancelled', value: 'cancelled' },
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
                                    <div
                                        v-if="item.decline_reason"
                                        class="mt-1.5 text-xs text-rose-800 dark:text-rose-200 bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-400/35 rounded px-2.5 py-1 inline-block break-words max-w-xs sm:max-w-sm"
                                    >
                                        <span class="font-semibold">
                                            {{ item.status === 'rejected' ? 'Declined Reason:' : 'Return Proof Declined:' }}
                                        </span>
                                        "{{ item.decline_reason }}"
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ item.shelf_location || '—' }}</td>
                                <td class="px-5 py-3.5 text-slate-600 tabular-nums text-xs">{{ item.borrowed_at }}</td>
                                <td class="px-5 py-3.5 text-slate-600 tabular-nums text-xs">
                                    <div>{{ item.due_at }}</div>
                                    <div v-if="item.renewal_status === 'requested'" class="text-[11px] text-amber-700 font-medium mt-0.5">
                                        Ext. requested: {{ item.renewal_requested_due_at }}
                                    </div>
                                    <div v-else-if="item.renewal_status === 'approved'" class="text-[11px] text-emerald-700 mt-0.5">
                                        Renewed ({{ item.renewal_count }}/{{ item.max_renewals }})
                                    </div>
                                    <div v-else-if="item.renewal_status === 'rejected'" class="text-[11px] text-rose-700 mt-0.5 space-y-0.5">
                                        <div class="font-medium">Renewal declined</div>
                                        <div v-if="item.renewal_decline_reason" class="text-rose-700/90 break-words max-w-[180px]">
                                            Reason: "{{ item.renewal_decline_reason }}"
                                        </div>
                                    </div>
                                </td>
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
                                        v-else-if="item.status === 'cancelled'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-slate-200 bg-slate-100 text-slate-600 text-xs font-medium"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400" />
                                        Cancelled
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
                                    <div
                                        class="text-xs font-semibold"
                                        :class="item.estimated_fine > 0 ? 'text-rose-700' : 'text-slate-500'"
                                    >
                                        {{ formatCurrency(item.estimated_fine) }}
                                    </div>
                                    <div v-if="item.estimated_fine > 0 && item.status === 'returned'" class="text-[10px] mt-0.5">
                                        <span v-if="item.fine_paid" class="text-emerald-700 font-semibold">Paid</span>
                                        <span v-else class="text-rose-700 font-semibold">Unpaid</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    <button
                                        v-if="item.can_renew"
                                        type="button"
                                        class="px-3 py-1.5 rounded-md border border-sky-200 bg-sky-50 text-sky-800 text-xs font-medium hover:bg-sky-100 cursor-pointer transition-colors"
                                        @click="openRenewModal(item)"
                                    >
                                        Renew
                                    </button>
                                    <button
                                        v-if="item.status === 'borrowed'"
                                        type="button"
                                        class="px-3 py-1.5 rounded-md bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer transition-colors"
                                        @click="openReturnConfirmation(item)"
                                    >
                                        Return Book
                                    </button>
                                    <a
                                        v-else-if="item.fine_paid && item.fine_receipt_number"
                                        :href="`/borrowings/${item.id}/receipt`"
                                        class="inline-flex px-2.5 py-1 rounded-md border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium hover:bg-emerald-100"
                                    >
                                        Receipt PDF
                                    </a>
                                    <div
                                        v-else-if="item.status === 'pending'"
                                        class="inline-flex items-center gap-2"
                                    >
                                        <span class="text-xs text-amber-700 font-medium">Awaiting Approval</span>
                                        <button
                                            type="button"
                                            class="px-2.5 py-1 rounded-md border border-rose-200 bg-rose-50 text-rose-700 text-xs font-medium hover:bg-rose-100 cursor-pointer transition-colors"
                                            @click="openCancelConfirmation(item)"
                                        >
                                            Cancel
                                        </button>
                                    </div>
                                    <div
                                        v-else-if="item.status === 'return_requested'"
                                        class="inline-flex flex-col items-end gap-1"
                                    >
                                        <span class="text-xs text-amber-700 font-medium">
                                            Requested {{ item.return_requested_at }}
                                        </span>
                                        <button
                                            v-if="item.return_proof_url"
                                            type="button"
                                            class="text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                            @click="openImageModal(item)"
                                        >
                                            View Proof Photo
                                        </button>
                                    </div>
                                    <span
                                        v-else-if="item.status === 'cancelled'"
                                        class="text-xs text-slate-500 font-medium"
                                    >
                                        Cancelled
                                    </span>
                                    <span
                                        v-else-if="item.status === 'rejected'"
                                        class="text-xs text-rose-700 font-medium"
                                    >
                                        Declined
                                    </span>
                                    <div v-else class="inline-flex flex-col items-end gap-1">
                                        <span class="text-xs text-slate-400">Confirmed</span>
                                        <button
                                            v-if="item.return_proof_url"
                                            type="button"
                                            class="text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                            @click="openImageModal(item)"
                                        >
                                            View Proof
                                        </button>
                                    </div>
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
            v-if="cancellingBorrowing"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Cancel Borrow Request</h2>
                    <button
                        type="button"
                        class="text-xs font-medium text-slate-500 hover:text-slate-800 cursor-pointer"
                        @click="closeCancelConfirmation"
                    >
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                        <div class="font-semibold text-sm text-slate-900">{{ cancellingBorrowing.book_title }}</div>
                        <div class="text-xs text-slate-600 mt-0.5">
                            {{ cancellingBorrowing.book_author }} · ISBN {{ cancellingBorrowing.book_isbn }}
                        </div>
                    </div>

                    <p class="text-xs text-slate-500">
                        Withdrawing this request will cancel it before administrator approval and free up your loan quota.
                    </p>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="closeCancelConfirmation"
                        >
                            Keep Request
                        </button>
                        <button
                            type="button"
                            :disabled="cancelForm.processing"
                            class="px-4 py-2 rounded-lg bg-rose-600 text-white text-xs font-medium hover:bg-rose-700 disabled:opacity-50 cursor-pointer"
                            @click="confirmCancelRequest"
                        >
                            Yes, Cancel Request
                        </button>
                    </div>
                </div>
            </div>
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

                    <div
                        v-if="selectedBorrowing.decline_reason"
                        class="rounded-lg border border-rose-200 bg-rose-50/80 dark:bg-rose-500/15 px-3.5 py-2.5 text-xs text-rose-800 dark:text-rose-200"
                    >
                        <span class="font-semibold">Previous return proof declined:</span>
                        "{{ selectedBorrowing.decline_reason }}". Please upload a clearer photo below.
                    </div>

                    <p class="text-xs text-slate-500">
                        Upload a clear photo showing the returned book as proof before the administrator confirms receipt.
                    </p>

                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-slate-700">
                            Proof of Return Photo * (JPG, PNG, WEBP up to 4MB)
                        </label>
                        <input
                            ref="proofFileInput"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            required
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-50 cursor-pointer"
                            @change="handleProofFileChange"
                        />
                        <div v-if="returnForm.errors.return_proof_image" class="text-xs text-rose-700">
                            {{ returnForm.errors.return_proof_image }}
                        </div>

                        <div
                            v-if="proofPreviewUrl"
                            class="mt-2 rounded-lg border border-slate-200 bg-slate-50 p-2 flex items-center justify-center overflow-hidden"
                        >
                            <img
                                :src="proofPreviewUrl"
                                alt="Return proof preview"
                                class="max-h-48 w-auto object-contain rounded"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Return Note / Book Condition (Optional)
                        </label>
                        <textarea
                            v-model="returnForm.return_notes"
                            rows="2"
                            placeholder="e.g. Placed in the front return box, cover intact."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                        />
                        <div v-if="returnForm.errors.return_notes" class="text-xs text-rose-700 mt-1">
                            {{ returnForm.errors.return_notes }}
                        </div>
                    </div>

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
                            :disabled="returnForm.processing || !returnForm.return_proof_image"
                            class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                            @click="confirmReturnRequest"
                        >
                            {{ returnForm.processing ? 'Uploading Proof...' : 'Submit Return & Proof' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="renewingBorrowing"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Request Loan Extension</h2>
                    <button
                        type="button"
                        class="text-xs font-medium text-slate-500 hover:text-slate-800 cursor-pointer"
                        @click="closeRenewModal"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="submitRenewal">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60 text-xs space-y-1">
                        <div class="font-semibold text-sm text-slate-900">{{ renewingBorrowing.book_title }}</div>
                        <div class="text-slate-600">Current due date: {{ renewingBorrowing.due_at }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Requested New Due Date *
                        </label>
                        <input
                            v-model="renewForm.due_at"
                            type="date"
                            :min="renewingBorrowing.due_at"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        <div v-if="renewForm.errors.due_at" class="text-xs text-rose-700 mt-1">
                            {{ renewForm.errors.due_at }}
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Reason (optional)
                        </label>
                        <textarea
                            v-model="renewForm.reason"
                            rows="2"
                            placeholder="e.g. Need a few more days to finish reading..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="closeRenewModal"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="renewForm.processing"
                            class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                        >
                            Submit Renewal Request
                        </button>
                    </div>
                </form>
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
