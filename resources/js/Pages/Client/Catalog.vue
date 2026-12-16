<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import DateCalendar from '../../Components/DateCalendar.vue';
import Pagination from '../../Components/Pagination.vue';
import { useCurrency } from '../../composables/useCurrency';
import { addDaysIso, todayIso } from '../../utils/date';
import magellanIcon from '../../../images/magellan-icon.png';

const props = defineProps({
    books: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        required: true,
    },
    pendingBookIds: {
        type: Array,
        required: true,
    },
    activeBookIds: {
        type: Array,
        required: true,
    },
    wishlistBookIds: {
        type: Array,
        default: () => [],
    },
    reservedBookIds: {
        type: Array,
        default: () => [],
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
    filters: {
        type: Object,
        required: true,
    },
});

const search = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? '');
const availability = ref(props.filters.availability ?? 'all');

const MAX_BORROW_DAYS = 3;
const page = usePage();
const effectiveDailyFineRate = computed(() => Number(page.props.librarySettings?.daily_fine_rate ?? props.dailyFineRate ?? 1));
const effectiveLoanDays = computed(() => Math.min(MAX_BORROW_DAYS, Math.max(1, Number(page.props.librarySettings?.default_loan_days ?? props.defaultLoanDays ?? MAX_BORROW_DAYS))));

const today = todayIso();
const computeDefaultDueDate = () => addDaysIso(today, effectiveLoanDays.value);

const selectedBook = ref(null);
const borrowForm = useForm({
    book_id: '',
    borrowed_at: today,
    due_at: computeDefaultDueDate(),
    notes: '',
});

const selectedDays = computed(() => {
    if (!borrowForm.borrowed_at || !borrowForm.due_at) {
        return 0;
    }

    const start = new Date(`${borrowForm.borrowed_at}T00:00:00`);
    const end = new Date(`${borrowForm.due_at}T00:00:00`);
    const diff = Math.round((end - start) / 86400000);

    return Math.max(0, diff);
});

const applyFilters = () => {
    router.get(
        '/client',
        {
            search: search.value || undefined,
            category_id: categoryId.value || undefined,
            availability: availability.value !== 'all' ? availability.value : undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    categoryId.value = '';
    availability.value = 'all';
    applyFilters();
};

const isPendingByMe = (bookId) => props.pendingBookIds.includes(bookId);
const isBorrowedByMe = (bookId) => props.activeBookIds.includes(bookId);
const isWishlisted = (bookId) => props.wishlistBookIds.includes(bookId);
const isReservedByMe = (bookId) => props.reservedBookIds.includes(bookId);

const toggleWishlist = (bookId) => {
    router.post(`/client/books/${bookId}/wishlist`, {}, { preserveScroll: true });
};

const reserveBook = (bookId) => {
    router.post(`/client/books/${bookId}/reserve`, {}, { preserveScroll: true });
};

const openBorrowConfirmation = (book) => {
    selectedBook.value = book;
    borrowForm.clearErrors();
    borrowForm.book_id = book.id;
    borrowForm.borrowed_at = today;
    borrowForm.due_at = computeDefaultDueDate();
    borrowForm.notes = '';
};

const closeBorrowConfirmation = () => {
    selectedBook.value = null;
    borrowForm.reset();
};

const confirmBorrow = () => {
    borrowForm.post('/client/borrow', {
        preserveScroll: true,
        onSuccess: () => {
            closeBorrowConfirmation();
        },
    });
};

const { formatCurrency } = useCurrency();
</script>

<template>
    <AppLayout
        title="Library Catalog"
        subtitle="Browse available holdings and submit a borrow request for administrator approval"
    >
        <Head title="Browse Catalog" />

        <div class="space-y-5">
            <div class="relative rounded-2xl bg-gradient-to-r from-[#071120] via-[#0D2240] to-[#0A2E54] text-white p-6 overflow-hidden shadow-lg border border-slate-800">
                <img
                    :src="magellanIcon"
                    alt=""
                    aria-hidden="true"
                    class="pointer-events-none select-none absolute -right-10 -bottom-14 w-56 h-56 opacity-[0.07]"
                />
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-sky-500/15 border border-sky-400/30 text-[11px] font-medium text-sky-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-400" />
                            Magellan Solutions Catalog
                        </div>
                        <h2 class="text-lg font-bold tracking-tight text-white">Discover &amp; Schedule Book Loans</h2>
                        <p class="text-xs text-slate-300">
                            Choose your borrow and return dates using the loan calendar and track approvals anytime.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            href="/client/borrowings"
                            class="px-4 py-2 rounded-lg bg-sky-500 text-slate-950 text-xs font-semibold hover:bg-sky-400 transition-colors"
                        >
                            My Borrowings
                        </Link>
                        <Link
                            href="/profile"
                            class="px-4 py-2 rounded-lg bg-white/10 border border-white/15 text-white text-xs font-medium hover:bg-white/15 transition-colors"
                        >
                            Edit Profile
                        </Link>
                    </div>
                </div>
            </div>

            <div
                class="rounded-xl border px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs"
                :class="
                    borrowEligibility.canBorrow
                        ? 'bg-white border-slate-200/90 text-slate-600'
                        : 'bg-amber-50 border-amber-200 text-amber-900 dark:text-amber-100'
                "
            >
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-slate-900">
                        Loan Quota: {{ borrowEligibility.activeLoansCount }} / {{ borrowEligibility.maxActiveLoans }} books
                    </span>
                    <span v-if="borrowEligibility.blockReason">· {{ borrowEligibility.blockReason }}</span>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <Link
                        v-if="borrowEligibility.unpaidFinesTotal > 0"
                        href="/client/fines"
                        class="font-semibold text-rose-700 hover:underline"
                    >
                        View Unpaid Fines ({{ formatCurrency(borrowEligibility.unpaidFinesTotal) }})
                    </Link>
                    <Link href="/client/wishlist" class="font-semibold text-sky-700 hover:underline">
                        Wishlist ({{ wishlistBookIds.length }})
                    </Link>
                    <Link href="/client/reservations" class="font-semibold text-sky-700 hover:underline">
                        Waitlist ({{ reservedBookIds.length }})
                    </Link>
                </div>
            </div>

            <form
                class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 grid grid-cols-1 md:grid-cols-4 gap-3"
                @submit.prevent="applyFilters"
            >
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search title, author, or ISBN..."
                        class="w-full rounded-lg border border-slate-300 pl-9 pr-3 py-2 text-sm"
                    />
                </div>

                <select
                    v-model="categoryId"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    @change="applyFilters"
                >
                    <option value="">All Categories</option>
                    <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                        {{ category.name }}
                    </option>
                </select>

                <select
                    v-model="availability"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    @change="applyFilters"
                >
                    <option value="all">All Books</option>
                    <option value="available">Available Now</option>
                </select>

                <div class="flex gap-2">
                    <button
                        type="submit"
                        class="flex-1 px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer transition-colors"
                    >
                        Search
                    </button>
                    <button
                        type="button"
                        class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>
            </form>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="book in books.data"
                    :key="book.id"
                    class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 flex flex-col justify-between gap-4 hover:border-sky-300/80 hover:shadow-[0_8px_20px_rgba(10,22,40,0.06)] transition-all"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                v-if="book.category_name"
                                class="px-2.5 py-0.5 rounded-full border border-slate-200 bg-slate-50 text-[11px] font-medium text-slate-700"
                            >
                                {{ book.category_name }}
                            </span>
                            <span v-else class="text-[11px] text-slate-400">General</span>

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

                            <button
                                type="button"
                                class="p-1.5 rounded-full border transition-colors cursor-pointer"
                                :class="
                                    isWishlisted(book.id)
                                        ? 'border-rose-200 bg-rose-50 text-rose-600'
                                        : 'border-slate-200 bg-white text-slate-400 hover:text-rose-600'
                                "
                                :title="isWishlisted(book.id) ? 'Remove from Wishlist' : 'Save to Wishlist'"
                                @click="toggleWishlist(book.id)"
                            >
                                <svg class="w-3.5 h-3.5" :fill="isWishlisted(book.id) ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                </svg>
                            </button>
                        </div>

                        <div class="flex gap-3.5">
                            <Link
                                :href="`/client/books/${book.id}`"
                                class="w-20 h-28 p-1 rounded-md border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0 hover:ring-2 hover:ring-sky-500/30 transition-all"
                            >
                                <img
                                    v-if="book.cover_image_url"
                                    :src="book.cover_image_url"
                                    :alt="book.title"
                                    class="max-w-full max-h-full w-auto h-auto object-contain"
                                />
                                <svg
                                    v-else
                                    class="w-6 h-6 text-slate-400"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                                </svg>
                            </Link>

                            <div class="min-w-0 flex-1 space-y-1">
                                <Link
                                    :href="`/client/books/${book.id}`"
                                    class="font-semibold text-slate-900 leading-snug hover:text-sky-700 transition-colors block"
                                >
                                    {{ book.title }}
                                </Link>
                                <p class="text-xs text-slate-600">
                                    {{ book.author }}
                                    <span v-if="book.published_year"> · {{ book.published_year }}</span>
                                </p>
                                <div v-if="book.average_rating" class="text-[11px] font-semibold text-amber-700">
                                    ★ {{ book.average_rating }} ({{ book.reviews_count }} {{ book.reviews_count === 1 ? 'review' : 'reviews' }})
                                </div>
                                <p v-if="book.description" class="text-xs text-slate-500 line-clamp-2 pt-0.5">
                                    {{ book.description }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200/80 flex items-center justify-between gap-3">
                        <div class="text-[11px] text-slate-500 font-mono truncate">
                            ISBN {{ book.isbn }}
                            <span v-if="book.shelf_location"> · {{ book.shelf_location }}</span>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <Link
                                :href="`/client/books/${book.id}`"
                                class="px-3 py-1.5 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors"
                            >
                                View
                            </Link>

                            <span
                                v-if="isPendingByMe(book.id)"
                                class="px-3 py-1.5 rounded-md border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                            >
                                Pending Approval
                            </span>
                            <span
                                v-else-if="isBorrowedByMe(book.id)"
                                class="px-3 py-1.5 rounded-md border border-slate-200 bg-slate-100 text-slate-700 text-xs font-medium"
                            >
                                Active Loan
                            </span>
                            <button
                                v-else-if="book.can_borrow"
                                type="button"
                                :disabled="!borrowEligibility.canBorrow"
                                class="px-3.5 py-1.5 rounded-md bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer transition-colors"
                                :title="borrowEligibility.blockReason || 'Borrow Book'"
                                @click="openBorrowConfirmation(book)"
                            >
                                Borrow Book
                            </button>
                            <span
                                v-else-if="isReservedByMe(book.id)"
                                class="px-3 py-1.5 rounded-md border border-sky-200 bg-sky-50 text-sky-800 text-xs font-medium"
                            >
                                Waitlisted
                            </span>
                            <button
                                v-else
                                type="button"
                                class="px-3.5 py-1.5 rounded-md border border-sky-200 bg-sky-50 text-sky-800 text-xs font-semibold hover:bg-sky-100 cursor-pointer transition-colors"
                                @click="reserveBook(book.id)"
                            >
                                Reserve
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-if="books.data.length === 0"
                class="bg-white rounded-xl border border-slate-200/90 p-10 text-center text-sm text-slate-500"
            >
                No books match your search criteria.
            </div>

            <Pagination :links="books.links" />
        </div>

        <div
            v-if="selectedBook"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-lg w-full max-h-[92vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between sticky top-0 z-10">
                    <h2 class="text-base font-semibold text-slate-900">Confirm Borrow Request</h2>
                    <button
                        type="button"
                        class="text-xs font-medium text-slate-500 hover:text-slate-800 cursor-pointer"
                        @click="closeBorrowConfirmation"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="confirmBorrow">
                    <div class="flex gap-3.5 p-3.5 rounded-lg border border-slate-200 bg-slate-50/60">
                        <div class="w-14 h-20 p-1 rounded border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                            <img
                                v-if="selectedBook.cover_image_url"
                                :src="selectedBook.cover_image_url"
                                :alt="selectedBook.title"
                                class="max-w-full max-h-full w-auto h-auto object-contain"
                            />
                            <svg
                                v-else
                                class="w-5 h-5 text-slate-400"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold text-sm text-slate-900">{{ selectedBook.title }}</div>
                            <div class="text-xs text-slate-600">{{ selectedBook.author }}</div>
                            <div class="font-mono text-[11px] text-slate-500 mt-1">
                                ISBN {{ selectedBook.isbn }}
                                <span v-if="selectedBook.shelf_location"> · Shelf {{ selectedBook.shelf_location }}</span>
                            </div>
                        </div>
                    </div>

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
                        <div v-if="borrowForm.errors.notes" class="text-xs text-rose-700 mt-1">
                            {{ borrowForm.errors.notes }}
                        </div>
                    </div>

                    <p class="text-xs text-slate-500">
                        Your request will be reviewed and confirmed by the library administrator before checkout.
                    </p>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="closeBorrowConfirmation"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="borrowForm.processing"
                            class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                        >
                            Submit Borrow Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
