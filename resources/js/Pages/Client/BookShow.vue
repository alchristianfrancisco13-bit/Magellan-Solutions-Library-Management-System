<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import DateCalendar from '../../Components/DateCalendar.vue';
import QrCode from '../../Components/QrCode.vue';
import { useCurrency } from '../../composables/useCurrency';
import { addDaysIso, todayIso } from '../../utils/date';

const props = defineProps({
    book: {
        type: Object,
        required: true,
    },
    existingLoanStatus: {
        type: String,
        default: null,
    },
    isWishlisted: {
        type: Boolean,
        default: false,
    },
    myReservation: {
        type: Object,
        default: null,
    },
    waitlistCount: {
        type: Number,
        default: 0,
    },
    reviews: {
        type: Array,
        default: () => [],
    },
    myReview: {
        type: Object,
        default: null,
    },
    ratingSummary: {
        type: Object,
        default: () => ({ average: null, count: 0 }),
    },
    borrowEligibility: {
        type: Object,
        default: () => ({
            activeLoansCount: 0,
            maxActiveLoans: 3,
            unpaidFinesTotal: 0,
            canBorrow: true,
            blockReason: null,
        }),
    },
    dailyFineRate: {
        type: Number,
        required: true,
    },
    defaultLoanDays: {
        type: Number,
        default: 14,
    },
});

const MAX_BORROW_DAYS = 3;
const page = usePage();
const effectiveDailyFineRate = computed(() => Number(page.props.librarySettings?.daily_fine_rate ?? props.dailyFineRate ?? 1));
const effectiveLoanDays = computed(() => Math.min(MAX_BORROW_DAYS, Math.max(1, Number(page.props.librarySettings?.default_loan_days ?? props.defaultLoanDays ?? MAX_BORROW_DAYS))));

const today = todayIso();
const computeDefaultDueDate = () => addDaysIso(today, effectiveLoanDays.value);

const showBorrowModal = ref(false);
const borrowForm = useForm({
    book_id: props.book.id,
    borrowed_at: today,
    due_at: computeDefaultDueDate(),
    notes: '',
});

const reviewForm = useForm({
    rating: props.myReview?.rating ?? 5,
    comment: props.myReview?.comment ?? '',
});

const selectedDays = computed(() => {
    if (!borrowForm.borrowed_at || !borrowForm.due_at) {
        return 0;
    }

    const start = new Date(`${borrowForm.borrowed_at}T00:00:00`);
    const end = new Date(`${borrowForm.due_at}T00:00:00`);

    return Math.max(0, Math.round((end - start) / 86400000));
});

const openBorrowModal = () => {
    borrowForm.clearErrors();
    borrowForm.book_id = props.book.id;
    borrowForm.borrowed_at = today;
    borrowForm.due_at = computeDefaultDueDate();
    borrowForm.notes = '';
    showBorrowModal.value = true;
};

const confirmBorrow = () => {
    borrowForm.post('/client/borrow', {
        preserveScroll: true,
        onSuccess: () => {
            showBorrowModal.value = false;
        },
    });
};

const toggleWishlist = () => {
    router.post(`/client/books/${props.book.id}/wishlist`, {}, { preserveScroll: true });
};

const reserveBook = () => {
    router.post(`/client/books/${props.book.id}/reserve`, {}, { preserveScroll: true });
};

const cancelReservation = () => {
    if (!props.myReservation) {
        return;
    }

    router.delete(`/client/reservations/${props.myReservation.id}`, { preserveScroll: true });
};

const submitReview = () => {
    reviewForm.post(`/client/books/${props.book.id}/reviews`, {
        preserveScroll: true,
    });
};

const deleteReview = (reviewId) => {
    router.delete(`/client/reviews/${reviewId}`, {
        preserveScroll: true,
        onSuccess: () => {
            reviewForm.rating = 5;
            reviewForm.comment = '';
        },
    });
};

const { formatCurrency } = useCurrency();
</script>

<template>
    <AppLayout
        :title="book.title"
        :subtitle="`By ${book.author} · ISBN ${book.isbn}`"
    >
        <Head :title="book.title" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/client"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-950 shadow-xs transition-colors"
                >
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Back to Catalog</span>
                </Link>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border text-xs font-semibold cursor-pointer transition-colors"
                        :class="
                            isWishlisted
                                ? 'border-rose-200 bg-rose-50 text-rose-700'
                                : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'
                        "
                        @click="toggleWishlist"
                    >
                        <svg class="w-4 h-4" :fill="isWishlisted ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                        </svg>
                        <span>{{ isWishlisted ? 'Saved in Wishlist' : 'Save to Wishlist' }}</span>
                    </button>

                    <span
                        v-if="existingLoanStatus === 'pending'"
                        class="px-4 py-2 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 text-xs font-semibold"
                    >
                        Pending Admin Approval
                    </span>
                    <span
                        v-else-if="existingLoanStatus === 'borrowed' || existingLoanStatus === 'return_requested'"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-slate-100 text-slate-700 text-xs font-semibold"
                    >
                        Active Loan
                    </span>
                    <button
                        v-else-if="book.can_borrow"
                        type="button"
                        :disabled="!borrowEligibility.canBorrow"
                        class="px-5 py-2.5 rounded-lg bg-[#0A1628] text-white text-xs font-semibold uppercase tracking-wide hover:bg-slate-800 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer shadow-xs transition-colors"
                        @click="openBorrowModal"
                    >
                        Borrow Book
                    </button>
                    <div v-else-if="myReservation" class="flex items-center gap-2">
                        <span class="px-4 py-2 rounded-lg border border-sky-200 bg-sky-50 text-sky-800 text-xs font-semibold">
                            {{
                                myReservation.status === 'notified'
                                    ? 'Reserved Copy Ready'
                                    : `Waitlist #${myReservation.queue_position ?? 1}`
                            }}
                        </span>
                        <button
                            type="button"
                            class="px-3.5 py-2 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer"
                            @click="cancelReservation"
                        >
                            Cancel Reserve
                        </button>
                    </div>
                    <button
                        v-else
                        type="button"
                        class="px-5 py-2.5 rounded-lg border border-sky-200 bg-sky-50 text-sky-800 text-xs font-semibold uppercase tracking-wide hover:bg-sky-100 cursor-pointer transition-colors"
                        @click="reserveBook"
                    >
                        Reserve / Join Waitlist
                    </button>
                </div>
            </div>

            <div
                v-if="book.reserved_by_others && !existingLoanStatus"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:text-amber-100 flex flex-wrap items-center justify-between gap-2"
            >
                <span>
                    <span class="font-semibold">Currently Reserved:</span>
                    {{
                        myReservation
                            ? `You are #${myReservation.queue_position ?? 1} on the waitlist. Another client ahead of you holds the current reservation.`
                            : 'All available copies are currently reserved or pending approval for other clients. You may join the waitlist.'
                    }}
                </span>
            </div>

            <div
                v-if="!borrowEligibility.canBorrow && book.can_borrow"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:text-amber-100 flex flex-wrap items-center justify-between gap-2"
            >
                <span>
                    <span class="font-semibold">Borrowing paused:</span> {{ borrowEligibility.blockReason }}
                </span>
                <Link
                    v-if="borrowEligibility.unpaidFinesTotal > 0"
                    href="/client/fines"
                    class="font-semibold text-rose-700 hover:underline"
                >
                    View My Fines &rarr;
                </Link>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden h-fit">
                    <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900">Book Cover</h2>
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-medium tabular-nums"
                            :class="
                                book.can_borrow
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                    : book.reserved_by_others
                                        ? 'border-amber-200 bg-amber-50 text-amber-800'
                                        : 'border-rose-200 bg-rose-50 text-rose-800'
                            "
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full"
                                :class="
                                    book.can_borrow
                                        ? 'bg-emerald-600'
                                        : book.reserved_by_others
                                            ? 'bg-amber-500'
                                            : 'bg-rose-600'
                                "
                            />
                            {{
                                book.can_borrow
                                    ? book.unreserved_available_copies > 0
                                        ? `${book.unreserved_available_copies} / ${book.total_copies} available`
                                        : 'Reserved for You'
                                    : book.reserved_by_others
                                        ? 'Reserved'
                                        : `0 / ${book.total_copies} available`
                            }}
                        </span>
                    </div>

                    <div class="p-6 flex flex-col items-center justify-center bg-slate-50/40 space-y-3">
                        <div
                            v-if="book.cover_image_url"
                            class="w-full max-w-72 h-80 rounded-xl border border-slate-200 bg-white p-2.5 flex items-center justify-center shadow-sm"
                        >
                            <img
                                :src="book.cover_image_url"
                                :alt="book.title"
                                class="max-w-full max-h-full w-auto h-auto object-contain rounded-lg"
                            />
                        </div>
                        <div
                            v-else
                            class="w-full max-w-64 h-80 rounded-xl border border-dashed border-slate-300 bg-slate-50 flex flex-col items-center justify-center text-slate-400 text-xs"
                        >
                            <svg class="w-10 h-10 mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                            <span>No cover available</span>
                        </div>

                        <div v-if="waitlistCount > 0" class="text-xs text-slate-500">
                            Waitlist Queue: <span class="font-semibold text-slate-800">{{ waitlistCount }}</span> waiting
                        </div>

                        <div class="pt-3 border-t border-slate-200/80 w-full flex justify-center">
                            <QrCode
                                :value="book.isbn"
                                :size="108"
                                :label="`ISBN ${book.isbn}`"
                            />
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-8 space-y-6">
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-slate-900">Book Details</h2>
                            <div v-if="ratingSummary.average" class="text-xs font-semibold text-amber-700">
                                ★ {{ ratingSummary.average }} / 5 ({{ ratingSummary.count }} {{ ratingSummary.count === 1 ? 'review' : 'reviews' }})
                            </div>
                        </div>

                        <dl class="divide-y divide-slate-200/80 text-sm">
                            <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Title</dt>
                                <dd class="sm:col-span-2 font-semibold text-slate-900">{{ book.title }}</dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Author</dt>
                                <dd class="sm:col-span-2 text-slate-800">{{ book.author }}</dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Category</dt>
                                <dd class="sm:col-span-2 text-slate-800">{{ book.category_name || 'General' }}</dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">ISBN</dt>
                                <dd class="sm:col-span-2 font-mono text-slate-700">{{ book.isbn }}</dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Publisher &amp; Year</dt>
                                <dd class="sm:col-span-2 text-slate-800">
                                    {{ book.publisher || '—' }}
                                    <span v-if="book.published_year"> ({{ book.published_year }})</span>
                                </dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Shelf Location</dt>
                                <dd class="sm:col-span-2 font-mono text-slate-700">{{ book.shelf_location || '—' }}</dd>
                            </div>
                            <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Description</dt>
                                <dd class="sm:col-span-2 text-slate-600 leading-relaxed">
                                    {{ book.description || 'No description provided for this title.' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">Ratings &amp; Member Reviews</h2>
                                <p class="text-xs text-slate-500">Share your 1–5 star rating and feedback for other readers</p>
                            </div>
                            <span class="text-xs font-semibold text-amber-700">
                                {{ ratingSummary.average ? `★ ${ratingSummary.average} (${ratingSummary.count})` : 'No ratings yet' }}
                            </span>
                        </div>

                        <div class="p-6 space-y-6">
                            <form class="space-y-3 pb-5 border-b border-slate-200/80" @submit.prevent="submitReview">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        {{ myReview ? 'Update Your Rating' : 'Rate This Book' }}
                                    </label>
                                    <div class="flex items-center gap-1">
                                        <button
                                            v-for="star in 5"
                                            :key="star"
                                            type="button"
                                            class="p-1 cursor-pointer transition-transform hover:scale-110"
                                            :aria-label="`Rate ${star} stars`"
                                            @click="reviewForm.rating = star"
                                        >
                                            <svg
                                                class="w-6 h-6"
                                                :class="star <= reviewForm.rating ? 'text-amber-400' : 'text-slate-300'"
                                                fill="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path d="M12 2.25l2.955 6.086 6.704.974-4.85 4.728 1.145 6.678L12 17.562l-5.954 3.154 1.145-6.678L2.341 9.31l6.704-.974L12 2.25Z" />
                                            </svg>
                                        </button>
                                        <span class="ml-2 text-xs font-semibold text-slate-700">{{ reviewForm.rating }} / 5</span>
                                    </div>
                                </div>

                                <textarea
                                    v-model="reviewForm.comment"
                                    rows="2"
                                    placeholder="Write an optional review comment about this book..."
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                />
                                <div v-if="reviewForm.errors.rating" class="text-xs text-rose-700">{{ reviewForm.errors.rating }}</div>

                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                        :disabled="reviewForm.processing"
                                        class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                                    >
                                        {{ myReview ? 'Update Review' : 'Submit Review' }}
                                    </button>
                                </div>
                            </form>

                            <div class="space-y-3">
                                <div
                                    v-for="review in reviews"
                                    :key="review.id"
                                    class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4 space-y-1.5"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-semibold text-slate-900">{{ review.member_name }}</span>
                                            <span class="text-xs text-amber-500 font-semibold">
                                                {{ '★'.repeat(review.rating) }}{{ '☆'.repeat(5 - review.rating) }}
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3 text-[11px] text-slate-500">
                                            <span>{{ review.created_at }}</span>
                                            <button
                                                v-if="review.is_own"
                                                type="button"
                                                class="text-rose-700 hover:underline font-semibold cursor-pointer"
                                                @click="deleteReview(review.id)"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed">
                                        {{ review.comment || 'No written comment.' }}
                                    </p>
                                </div>

                                <div v-if="reviews.length === 0" class="text-center py-6 text-xs text-slate-500">
                                    No reviews yet. Be the first member to rate this title!
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="showBorrowModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-lg w-full max-h-[92vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between sticky top-0 z-10">
                    <h2 class="text-base font-semibold text-slate-900">Confirm Borrow Request</h2>
                    <button
                        type="button"
                        class="text-xs font-medium text-slate-500 hover:text-slate-800 cursor-pointer"
                        @click="showBorrowModal = false"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="confirmBorrow">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Loan Schedule Calendar
                        </label>
                        <DateCalendar
                            v-model:borrowed-at="borrowForm.borrowed_at"
                            v-model:due-at="borrowForm.due_at"
                            :min-date="today"
                            :max-days="MAX_BORROW_DAYS"
                        />
                        <div v-if="borrowForm.errors.borrowed_at" class="text-xs text-rose-700 mt-1">
                            {{ borrowForm.errors.borrowed_at }}
                        </div>
                        <div v-if="borrowForm.errors.due_at" class="text-xs text-rose-700 mt-1">
                            {{ borrowForm.errors.due_at }}
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 divide-y divide-slate-200 text-xs">
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Borrow Date</span>
                            <span class="font-semibold text-slate-900 tabular-nums">{{ borrowForm.borrowed_at }}</span>
                        </div>
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Return / Due Date</span>
                            <span class="font-semibold text-slate-900 tabular-nums">
                                {{ borrowForm.due_at }} ({{ selectedDays }} {{ selectedDays === 1 ? 'day' : 'days' }} · Max {{ MAX_BORROW_DAYS }} days)
                            </span>
                        </div>
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Overdue Penalty Rate</span>
                            <span class="font-semibold text-amber-700 tabular-nums">{{ formatCurrency(effectiveDailyFineRate) }} / day</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Optional Message to Administrator
                        </label>
                        <textarea
                            v-model="borrowForm.notes"
                            rows="2"
                            placeholder="Add an optional note or pickup message for the administrator..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="showBorrowModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="borrowForm.processing"
                            class="px-4 py-2 rounded-lg bg-[#0A1628] text-white text-xs font-medium hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                        >
                            Submit Borrow Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
