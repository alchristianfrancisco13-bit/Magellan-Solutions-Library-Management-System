<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import ImagePreviewModal from '../../Components/ImagePreviewModal.vue';
import { useCurrency } from '../../composables/useCurrency';
import { addDaysIso, todayIso } from '../../utils/date';

const props = defineProps({
    borrowings: {
        type: Object,
        required: true,
    },
    availableBooks: {
        type: Array,
        required: true,
    },
    activeMembers: {
        type: Array,
        required: true,
    },
    pendingBorrowsCount: {
        type: Number,
        required: true,
    },
    pendingReturnsCount: {
        type: Number,
        required: true,
    },
    pendingRenewalsCount: {
        type: Number,
        default: 0,
    },
    dailyFineRate: {
        type: Number,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? 'all');
const showModal = ref(false);
const reviewingBorrow = ref(null);
const confirmingReturn = ref(null);
const decliningRenewal = ref(null);
const modalImage = ref(null);

const openProofImageModal = (item) => {
    modalImage.value = {
        src: item.return_proof_url,
        title: 'Client Proof of Return',
        subtitle: `${item.book_title} · ${item.member_name}`,
        notes: item.return_notes || '',
    };
};
const declineBorrowError = ref('');
const declineReturnError = ref('');
const declineRenewalError = ref('');

const actionForm = useForm({});
const rejectBorrowForm = useForm({
    reason: '',
});
const rejectReturnForm = useForm({
    reason: '',
});
const rejectRenewalForm = useForm({
    reason: '',
});

const MAX_BORROW_DAYS = 3;
const today = todayIso();
const defaultDue = addDaysIso(today, MAX_BORROW_DAYS);

const form = useForm({
    book_id: '',
    member_id: '',
    borrowed_at: today,
    due_at: defaultDue,
    notes: '',
});

const maxIssueDueDate = computed(() => addDaysIso(form.borrowed_at, MAX_BORROW_DAYS));

watch(
    () => form.borrowed_at,
    (nextBorrowDate) => {
        if (!nextBorrowDate) {
            return;
        }
        const limitIso = addDaysIso(nextBorrowDate, MAX_BORROW_DAYS);
        if (!form.due_at || form.due_at < nextBorrowDate || form.due_at > limitIso) {
            form.due_at = limitIso;
        }
    },
);

const applyFilters = () => {
    router.get(
        '/borrowings',
        {
            search: search.value || undefined,
            status: status.value !== 'all' ? status.value : undefined,
        },
        { preserveState: true, replace: true },
    );
};

const setStatusFilter = (value) => {
    status.value = value;
    applyFilters();
};

const openBorrowModal = () => {
    form.reset();
    form.clearErrors();
    form.borrowed_at = today;
    form.due_at = defaultDue;
    showModal.value = true;
};

const submitBorrow = () => {
    form.transform((data) => ({
        ...data,
        book_id: Number(data.book_id),
        member_id: Number(data.member_id),
    })).post('/borrowings', {
        onSuccess: () => {
            showModal.value = false;
        },
    });
};

const openReviewBorrowModal = (borrowing) => {
    rejectBorrowForm.reset();
    rejectBorrowForm.clearErrors();
    declineBorrowError.value = '';
    reviewingBorrow.value = borrowing;
};

const submitConfirmBorrow = () => {
    if (!reviewingBorrow.value) {
        return;
    }

    actionForm.patch(`/borrowings/${reviewingBorrow.value.id}/confirm-borrow`, {
        preserveScroll: true,
        onSuccess: () => {
            reviewingBorrow.value = null;
        },
    });
};

const submitRejectBorrow = () => {
    if (!reviewingBorrow.value) {
        return;
    }

    if (!rejectBorrowForm.reason.trim()) {
        declineBorrowError.value = 'Please enter the reason for declining so the client can see it.';

        return;
    }

    declineBorrowError.value = '';
    rejectBorrowForm.patch(`/borrowings/${reviewingBorrow.value.id}/reject-borrow`, {
        preserveScroll: true,
        onSuccess: () => {
            reviewingBorrow.value = null;
        },
    });
};

const openConfirmReturnModal = (borrowing) => {
    rejectReturnForm.reset();
    rejectReturnForm.clearErrors();
    declineReturnError.value = '';
    confirmingReturn.value = borrowing;
};

const submitConfirmReturn = () => {
    if (!confirmingReturn.value) {
        return;
    }

    actionForm.patch(`/borrowings/${confirmingReturn.value.id}/return`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmingReturn.value = null;
        },
    });
};

const submitRejectReturn = () => {
    if (!confirmingReturn.value) {
        return;
    }

    if (!rejectReturnForm.reason.trim()) {
        declineReturnError.value = 'Please enter the reason why this return proof is declined.';

        return;
    }

    declineReturnError.value = '';
    rejectReturnForm.patch(`/borrowings/${confirmingReturn.value.id}/reject-return`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmingReturn.value = null;
        },
    });
};

const approveRenewal = (id) => {
    actionForm.patch(`/borrowings/${id}/approve-renewal`, { preserveScroll: true });
};

const openRejectRenewalModal = (borrowing) => {
    rejectRenewalForm.reset();
    rejectRenewalForm.clearErrors();
    declineRenewalError.value = '';
    decliningRenewal.value = borrowing;
};

const submitRejectRenewal = () => {
    if (!decliningRenewal.value) {
        return;
    }

    if (!rejectRenewalForm.reason.trim()) {
        declineRenewalError.value = 'Please enter a reason for declining this loan extension.';

        return;
    }

    declineRenewalError.value = '';
    rejectRenewalForm.patch(`/borrowings/${decliningRenewal.value.id}/reject-renewal`, {
        preserveScroll: true,
        onSuccess: () => {
            decliningRenewal.value = null;
        },
    });
};

const markPaidQuick = (id) => {
    router.patch(`/borrowings/${id}/pay-fine`, {}, { preserveScroll: true });
};

const { formatCurrency } = useCurrency();
</script>

<template>
    <AppLayout
        title="Borrowings & Returns"
        :subtitle="`Approve borrow requests, confirm client returns, and manage loans (overdue penalty: ${formatCurrency(dailyFineRate)}/day)`"
    >
        <Head title="Borrowings" />

        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-sm text-slate-600">
                    Showing <span class="font-semibold text-slate-900">{{ borrowings.data.length }}</span> of
                    <span class="font-semibold text-slate-900">{{ borrowings.total }}</span> circulation records
                </div>

                <div class="flex flex-wrap gap-2">
                    <Link
                        href="/fines"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors"
                    >
                        Fines &amp; Payments
                    </Link>
                    <Link
                        href="/calendar"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors"
                    >
                        Loan Calendar
                    </Link>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer shadow-xs transition-colors"
                        @click="openBorrowModal"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Issue Book
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="tab in [
                            { label: 'All', value: 'all' },
                            { label: 'Pending Borrow', value: 'pending', count: pendingBorrowsCount },
                            { label: 'Return Pending', value: 'return_requested', count: pendingReturnsCount },
                            { label: 'Renewals', value: 'renewal_requested', count: pendingRenewalsCount },
                            { label: 'Borrowed', value: 'borrowed' },
                            { label: 'Overdue', value: 'overdue' },
                            { label: 'Unpaid Fines', value: 'unpaid_fines' },
                            { label: 'Returned', value: 'returned' },
                            { label: 'Declined', value: 'rejected' },
                        ]"
                        :key="tab.value"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium cursor-pointer transition-colors border"
                        :class="
                            status === tab.value
                                ? 'bg-[#0B1324] border-[#0B1324] text-white'
                                : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                        "
                        @click="setStatusFilter(tab.value)"
                    >
                        <span>{{ tab.label }}</span>
                        <span
                            v-if="tab.count > 0"
                            class="px-1.5 py-0.2 rounded-full text-[10px] font-semibold tabular-nums"
                            :class="status === tab.value ? 'bg-amber-400 text-slate-900' : 'bg-amber-100 text-amber-800'"
                        >
                            {{ tab.count }}
                        </span>
                    </button>
                </div>

                <form class="flex gap-2 w-full lg:w-72" @submit.prevent="applyFilters">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search book or member..."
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
                                <th class="px-5 py-3">Book &amp; Client Message</th>
                                <th class="px-5 py-3">Member</th>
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
                                    <div class="font-mono text-xs text-slate-500">{{ item.book_isbn }}</div>
                                    <div
                                        v-if="item.notes"
                                        class="mt-1.5 text-xs text-amber-950 dark:text-amber-100 bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-400/35 rounded px-2.5 py-1 inline-block break-words max-w-xs sm:max-w-sm"
                                    >
                                        <span class="font-semibold">Client message:</span> "{{ item.notes }}"
                                    </div>
                                    <div
                                        v-if="item.decline_reason"
                                        class="mt-1.5 text-xs text-rose-800 dark:text-rose-200 bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-400/35 rounded px-2.5 py-1 inline-block break-words max-w-xs sm:max-w-sm"
                                    >
                                        <span class="font-semibold">Decline reason:</span> "{{ item.decline_reason }}"
                                    </div>
                                    <div v-if="item.return_proof_url" class="mt-1.5 flex items-center gap-2">
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                            @click="openProofImageModal(item)"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                            </svg>
                                            <span>View Return Proof</span>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="text-slate-800 font-medium">{{ item.member_name }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ item.member_code }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 tabular-nums text-xs">
                                    <div>{{ item.due_at }}</div>
                                    <div v-if="item.renewal_status === 'requested'" class="text-[11px] text-amber-700 font-medium mt-0.5">
                                        Renewal &rarr; {{ item.renewal_requested_due_at }}
                                        <span v-if="item.renewal_reason" class="block text-slate-500 font-normal">
                                            "{{ item.renewal_reason }}"
                                        </span>
                                    </div>
                                    <div v-else-if="item.renewal_status === 'approved'" class="text-[11px] text-emerald-700 mt-0.5">
                                        Renewed ({{ item.renewal_count }}x)
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        v-if="item.status === 'pending'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500" />
                                        Pending Borrow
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
                                        Return Pending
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
                                        :class="item.estimated_fine > 0 ? (item.fine_paid ? 'text-emerald-700' : 'text-rose-700') : 'text-slate-500'"
                                    >
                                        {{ formatCurrency(item.estimated_fine) }}
                                    </div>
                                    <div v-if="item.status === 'returned' && item.fine_amount > 0" class="text-[10px] mt-0.5">
                                        <span v-if="item.fine_paid" class="text-emerald-700 font-semibold">Paid</span>
                                        <span v-else-if="item.fine_payment_pending" class="text-amber-700 font-semibold">
                                            Pending ({{ item.fine_payment_method }})
                                        </span>
                                        <span v-else class="text-rose-700 font-semibold">Unpaid</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                    <button
                                        v-if="item.status === 'pending'"
                                        type="button"
                                        class="px-3 py-1.5 rounded-md bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer transition-colors"
                                        @click="openReviewBorrowModal(item)"
                                    >
                                        Review Borrow
                                    </button>
                                    <button
                                        v-else-if="item.status === 'return_requested'"
                                        type="button"
                                        class="px-3 py-1.5 rounded-md bg-emerald-700 text-white text-xs font-medium hover:bg-emerald-800 cursor-pointer transition-colors"
                                        @click="openConfirmReturnModal(item)"
                                    >
                                        Confirm Return
                                    </button>
                                    <template v-else-if="item.status === 'borrowed' && item.renewal_status === 'requested'">
                                        <button
                                            type="button"
                                            class="px-2.5 py-1.5 rounded-md bg-sky-700 text-white text-xs font-medium hover:bg-sky-800 cursor-pointer"
                                            @click="approveRenewal(item.id)"
                                        >
                                            Approve Ext.
                                        </button>
                                        <button
                                            type="button"
                                            class="px-2.5 py-1.5 rounded-md border border-rose-200 bg-rose-50 text-rose-700 text-xs font-medium hover:bg-rose-100 cursor-pointer"
                                            @click="openRejectRenewalModal(item)"
                                        >
                                            Decline
                                        </button>
                                    </template>
                                    <span v-else-if="item.status === 'borrowed'" class="text-xs text-slate-500">
                                        Awaiting Client Return
                                    </span>
                                    <span v-else-if="item.status === 'rejected'" class="text-xs text-rose-600">
                                        Declined
                                    </span>
                                    <template v-else-if="item.status === 'returned' && item.fine_amount > 0">
                                        <a
                                            v-if="item.fine_paid"
                                            :href="`/borrowings/${item.id}/receipt?disposition=inline`"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex px-2.5 py-1 rounded-md border border-sky-200 bg-sky-50 text-sky-800 text-xs font-medium hover:bg-sky-100"
                                        >
                                            Receipt PDF
                                        </a>
                                        <button
                                            v-else-if="item.fine_payment_pending"
                                            type="button"
                                            class="px-2.5 py-1 rounded-md bg-emerald-700 text-white text-xs font-medium hover:bg-emerald-800 cursor-pointer"
                                            @click="markPaidQuick(item.id)"
                                        >
                                            Mark Paid
                                        </button>
                                        <span v-else class="text-xs text-slate-500">
                                            Awaiting Payment
                                        </span>
                                    </template>
                                    <span v-else class="text-xs text-slate-400">Confirmed</span>
                                </td>
                            </tr>
                            <tr v-if="borrowings.data.length === 0">
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">
                                    No borrowing records match this filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="borrowings.links" />
        </div>

        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-lg w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                    <h2 class="text-base font-semibold text-slate-900">Issue Book Loan</h2>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-medium cursor-pointer"
                        @click="showModal = false"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="submitBorrow">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Book *</label>
                        <select
                            v-model="form.book_id"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="" disabled>Select an available book...</option>
                            <option v-for="book in availableBooks" :key="book.id" :value="book.id">
                                {{ book.title }} ({{ book.available_copies }} avail.)
                            </option>
                        </select>
                        <div v-if="form.errors.book_id" class="text-xs text-rose-700 mt-1">{{ form.errors.book_id }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Member *</label>
                        <select
                            v-model="form.member_id"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="" disabled>Select an active member...</option>
                            <option v-for="member in activeMembers" :key="member.id" :value="member.id">
                                {{ member.name }} ({{ member.member_code }})
                            </option>
                        </select>
                        <div v-if="form.errors.member_id" class="text-xs text-rose-700 mt-1">
                            {{ form.errors.member_id }}
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Borrow Date *</label>
                            <input
                                v-model="form.borrowed_at"
                                type="date"
                                required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            />
                            <div v-if="form.errors.borrowed_at" class="text-xs text-rose-700 mt-1">
                                {{ form.errors.borrowed_at }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Due Date * (Max 3 days)</label>
                            <input
                                v-model="form.due_at"
                                type="date"
                                :min="form.borrowed_at"
                                :max="maxIssueDueDate"
                                required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            />
                            <div v-if="form.errors.due_at" class="text-xs text-rose-700 mt-1">{{ form.errors.due_at }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Notes</label>
                        <textarea
                            v-model="form.notes"
                            rows="2"
                            placeholder="Optional loan notes..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="showModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                        >
                            Confirm Issue
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div
            v-if="reviewingBorrow"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                    <h2 class="text-base font-semibold text-slate-900">Review Borrow Request</h2>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-medium cursor-pointer"
                        @click="reviewingBorrow = null"
                    >
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                        <div class="font-semibold text-sm text-slate-900">{{ reviewingBorrow.book_title }}</div>
                        <div class="text-xs text-slate-600 mt-0.5">
                            Requested by {{ reviewingBorrow.member_name }} ({{ reviewingBorrow.member_code }})
                        </div>
                    </div>

                    <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-3.5">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-amber-800">
                            Client Optional Message
                        </div>
                        <p class="text-xs text-slate-800 mt-1">
                            {{ reviewingBorrow.notes || 'No optional message provided.' }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-slate-200 divide-y divide-slate-200 text-xs">
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Requested Borrow Date</span>
                            <span class="font-semibold text-slate-900 tabular-nums">{{ reviewingBorrow.borrowed_at }}</span>
                        </div>
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Requested Return Date</span>
                            <span class="font-semibold text-slate-900 tabular-nums">{{ reviewingBorrow.due_at }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                            Decline Reason (required if declining — shown to client)
                        </label>
                        <textarea
                            v-model="rejectBorrowForm.reason"
                            rows="2"
                            placeholder="Explain to the client why this borrow request is declined..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"
                        />
                        <div v-if="declineBorrowError || rejectBorrowForm.errors.reason" class="text-xs text-rose-700 mt-1">
                            {{ declineBorrowError || rejectBorrowForm.errors.reason }}
                        </div>
                    </div>

                    <div class="flex justify-between gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            :disabled="actionForm.processing || rejectBorrowForm.processing"
                            class="px-3.5 py-2 rounded-lg border border-rose-200 bg-rose-50 text-xs font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-50 cursor-pointer"
                            @click="submitRejectBorrow"
                        >
                            Decline
                        </button>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                @click="reviewingBorrow = null"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                :disabled="actionForm.processing || rejectBorrowForm.processing"
                                class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                                @click="submitConfirmBorrow"
                            >
                                Confirm Borrow
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="confirmingReturn"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                    <h2 class="text-base font-semibold text-slate-900">Confirm Return Receipt</h2>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-medium cursor-pointer"
                        @click="confirmingReturn = null"
                    >
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                        <div class="font-semibold text-sm text-slate-900">{{ confirmingReturn.book_title }}</div>
                        <div class="text-xs text-slate-600 mt-0.5">
                            Returned by {{ confirmingReturn.member_name }} ({{ confirmingReturn.member_code }})
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 divide-y divide-slate-200 text-xs">
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Due Date</span>
                            <span class="font-semibold text-slate-900 tabular-nums">{{ confirmingReturn.due_at }}</span>
                        </div>
                        <div v-if="confirmingReturn.return_requested_at" class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Client Requested Return</span>
                            <span class="font-semibold text-amber-700 tabular-nums">{{ confirmingReturn.return_requested_at }}</span>
                        </div>
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Fine to Record</span>
                            <span
                                class="font-semibold tabular-nums"
                                :class="confirmingReturn.estimated_fine > 0 ? 'text-rose-700' : 'text-emerald-700'"
                            >
                                {{ formatCurrency(confirmingReturn.estimated_fine) }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700">Client Proof of Return</span>
                            <button
                                v-if="confirmingReturn.return_proof_url"
                                type="button"
                                class="text-[11px] font-semibold text-sky-700 hover:underline cursor-pointer"
                                @click="openProofImageModal(confirmingReturn)"
                            >
                                View Enlarged Photo
                            </button>
                        </div>

                        <div
                            v-if="confirmingReturn.return_proof_url"
                            class="rounded-lg border border-slate-200 bg-slate-50 p-2 flex items-center justify-center overflow-hidden"
                        >
                            <img
                                :src="confirmingReturn.return_proof_url"
                                alt="Proof of return"
                                class="max-h-56 w-auto object-contain rounded"
                            />
                        </div>
                        <div
                            v-else
                            class="rounded-lg border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-xs text-amber-800"
                        >
                            No proof photo was attached to this return request.
                        </div>

                        <div
                            v-if="confirmingReturn.return_notes"
                            class="rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-700"
                        >
                            <span class="font-semibold">Return Note:</span> "{{ confirmingReturn.return_notes }}"
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                            Decline Reason (required if declining proof — shown to client)
                        </label>
                        <input
                            v-model="rejectReturnForm.reason"
                            type="text"
                            placeholder="Explain why the return proof photo is rejected..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"
                        />
                        <div v-if="declineReturnError || rejectReturnForm.errors.reason" class="text-xs text-rose-700 mt-1">
                            {{ declineReturnError || rejectReturnForm.errors.reason }}
                        </div>
                    </div>

                    <div class="flex justify-between gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            :disabled="rejectReturnForm.processing || actionForm.processing"
                            class="px-3 py-2 rounded-lg border border-rose-200 bg-rose-50 text-xs font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-50 cursor-pointer"
                            @click="submitRejectReturn"
                        >
                            Decline Proof
                        </button>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                @click="confirmingReturn = null"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                :disabled="actionForm.processing || rejectReturnForm.processing"
                                class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-medium hover:bg-emerald-800 disabled:opacity-50 cursor-pointer"
                                @click="submitConfirmReturn"
                            >
                                Confirm Return
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="decliningRenewal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                    <h2 class="text-base font-semibold text-slate-900">Decline Loan Extension</h2>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-medium cursor-pointer"
                        @click="decliningRenewal = null"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="submitRejectRenewal">
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/60 text-xs space-y-1">
                        <div class="font-semibold text-sm text-slate-900">{{ decliningRenewal.book_title }}</div>
                        <div class="text-slate-600">
                            {{ decliningRenewal.member_name }} · Requested due date: {{ decliningRenewal.renewal_requested_due_at }}
                        </div>
                        <div v-if="decliningRenewal.renewal_reason" class="text-slate-600 italic">
                            Client note: "{{ decliningRenewal.renewal_reason }}"
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Reason for Declining Extension *
                        </label>
                        <textarea
                            v-model="rejectRenewalForm.reason"
                            rows="3"
                            required
                            placeholder="Explain to the client why this extension cannot be granted..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                        />
                        <div v-if="declineRenewalError || rejectRenewalForm.errors.reason" class="text-xs text-rose-700 mt-1">
                            {{ declineRenewalError || rejectRenewalForm.errors.reason }}
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="decliningRenewal = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="rejectRenewalForm.processing"
                            class="px-4 py-2 rounded-lg bg-rose-600 text-white text-xs font-medium hover:bg-rose-700 disabled:opacity-50 cursor-pointer"
                        >
                            Confirm Decline
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <ImagePreviewModal
            :src="modalImage?.src ?? null"
            :title="modalImage?.title ?? 'Client Proof of Return'"
            :subtitle="modalImage?.subtitle ?? ''"
            :notes="modalImage?.notes ?? ''"
            @close="modalImage = null"
        />
    </AppLayout>
</template>
