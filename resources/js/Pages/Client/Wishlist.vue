<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

defineProps({
    items: {
        type: Array,
        required: true,
    },
    borrowEligibility: {
        type: Object,
        required: true,
    },
});

const removeWishlist = (bookId) => {
    router.post(`/client/books/${bookId}/wishlist`, {}, { preserveScroll: true });
};

const reserveBook = (bookId) => {
    router.post(`/client/books/${bookId}/reserve`, {}, { preserveScroll: true });
};
</script>

<template>
    <AppLayout
        title="My Wishlist"
        subtitle="Books saved for future borrowing"
    >
        <Head title="My Wishlist" />

        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-slate-600">
                    Active Loan Quota:
                    <span class="font-semibold text-slate-900 tabular-nums">
                        {{ borrowEligibility.activeLoansCount }} / {{ borrowEligibility.maxActiveLoans }} books
                    </span>
                </div>
                <Link
                    href="/client"
                    class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 transition-colors"
                >
                    Browse Catalog
                </Link>
            </div>

            <div v-if="items.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="item in items"
                    :key="item.id"
                    class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 flex flex-col justify-between gap-4"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600">
                                {{ item.category_name || 'General' }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-medium tabular-nums"
                                :class="
                                    item.can_borrow
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                        : item.reserved_by_others
                                            ? 'border-amber-200 bg-amber-50 text-amber-800'
                                            : 'border-rose-200 bg-rose-50 text-rose-800'
                                "
                            >
                                {{
                                    item.can_borrow
                                        ? item.unreserved_available_copies > 0
                                            ? `${item.unreserved_available_copies} / ${item.total_copies} available`
                                            : 'Reserved for You'
                                        : item.reserved_by_others
                                            ? 'Reserved'
                                            : `0 / ${item.total_copies} available`
                                }}
                            </span>
                        </div>

                        <div class="flex gap-3.5">
                            <Link
                                :href="`/client/books/${item.book_id}`"
                                class="w-20 h-28 p-1 rounded-md border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0"
                            >
                                <img
                                    v-if="item.cover_image_url"
                                    :src="item.cover_image_url"
                                    :alt="item.title"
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
                                    :href="`/client/books/${item.book_id}`"
                                    class="font-semibold text-slate-900 hover:text-sky-700 transition-colors block"
                                >
                                    {{ item.title }}
                                </Link>
                                <div class="text-xs text-slate-600">{{ item.author }}</div>
                                <div v-if="item.average_rating" class="text-xs font-medium text-amber-700">
                                    ★ {{ item.average_rating }} ({{ item.reviews_count }})
                                </div>
                                <div class="text-[11px] text-slate-400">Saved {{ item.saved_at }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <button
                            type="button"
                            class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-xs font-medium hover:bg-rose-100 cursor-pointer"
                            @click="removeWishlist(item.book_id)"
                        >
                            Remove
                        </button>

                        <div class="flex items-center gap-2">
                            <Link
                                :href="`/client/books/${item.book_id}`"
                                class="px-3 py-1.5 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 transition-colors"
                            >
                                {{ item.can_borrow ? 'View & Borrow' : 'View Details' }}
                            </Link>
                            <button
                                v-if="!item.can_borrow && !item.existing_loan_status && !item.is_reserved"
                                type="button"
                                class="px-3 py-1.5 rounded-lg border border-sky-200 bg-sky-50 text-sky-800 text-xs font-semibold hover:bg-sky-100 cursor-pointer"
                                @click="reserveBook(item.book_id)"
                            >
                                Reserve
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="bg-white rounded-xl border border-slate-200/90 p-12 text-center">
                <div class="text-sm font-medium text-slate-700">Your wishlist is empty</div>
                <p class="text-xs text-slate-500 mt-1">
                    Save favorite books from the catalog so you can find and borrow them quickly later.
                </p>
                <Link
                    href="/client"
                    class="inline-flex mt-4 px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 transition-colors"
                >
                    Explore Catalog
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
