<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import DateCalendar from '../../Components/DateCalendar.vue';

const props = defineProps({
    book: {
        type: Object,
        required: true,
    },
    existingLoanStatus: {
        type: String,
        default: null,
    },
    dailyFineRate: {
        type: Number,
        required: true,
    },
});

const today = new Date().toISOString().slice(0, 10);
const defaultDueDate = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10);

const showBorrowModal = ref(false);
const borrowForm = useForm({
    book_id: props.book.id,
    borrowed_at: today,
    due_at: defaultDueDate,
    notes: '',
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
    borrowForm.due_at = defaultDueDate;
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

const formatCurrency = (amount) => `$${Number(amount ?? 0).toFixed(2)}`;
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
                    v-else-if="book.available_copies > 0"
                    type="button"
                    class="px-5 py-2.5 rounded-lg bg-[#0A1628] text-white text-xs font-semibold uppercase tracking-wide hover:bg-slate-800 cursor-pointer shadow-xs transition-colors"
                    @click="openBorrowModal"
                >
                    Borrow Book
                </button>
                <span
                    v-else
                    class="px-4 py-2 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-xs font-semibold"
                >
                    Currently Unavailable
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden h-fit">
                    <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900">Book Cover</h2>
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-medium tabular-nums"
                            :class="
                                book.available_copies > 0
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                    : 'border-rose-200 bg-rose-50 text-rose-800'
                            "
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full"
                                :class="book.available_copies > 0 ? 'bg-emerald-600' : 'bg-rose-600'"
                            />
                            {{ book.available_copies }} / {{ book.total_copies }} available
                        </span>
                    </div>

                    <div class="p-6 flex items-center justify-center bg-slate-50/40">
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
                    </div>
                </div>

                <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70">
                        <h2 class="text-sm font-semibold text-slate-900">Book Details</h2>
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
                        />
                    </div>

                    <div class="rounded-lg border border-slate-200 divide-y divide-slate-200 text-xs">
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Borrow Date</span>
                            <span class="font-semibold text-slate-900 tabular-nums">{{ borrowForm.borrowed_at }}</span>
                        </div>
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Return / Due Date</span>
                            <span class="font-semibold text-slate-900 tabular-nums">
                                {{ borrowForm.due_at }} ({{ selectedDays }} {{ selectedDays === 1 ? 'day' : 'days' }})
                            </span>
                        </div>
                        <div class="px-3.5 py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Overdue Penalty Rate</span>
                            <span class="font-semibold text-amber-700 tabular-nums">{{ formatCurrency(dailyFineRate) }} / day</span>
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
