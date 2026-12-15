<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

defineProps({
    category: {
        type: Object,
        required: true,
    },
    books: {
        type: Array,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <AppLayout
        :title="category.name"
        :subtitle="`Subject Category · ${summary.totalTitles} ${summary.totalTitles === 1 ? 'title' : 'titles'}`"
    >
        <Head :title="category.name" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/categories"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-md border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-950 shadow-xs transition-colors"
                >
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Back to Categories</span>
                </Link>

                <div class="flex flex-wrap gap-2">
                    <a
                        :href="`/reports/pdf?type=inventory&category_id=${category.id}`"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-md border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        Export Category PDF
                    </a>
                    <Link
                        href="/books/create"
                        class="inline-flex items-center px-4 py-2 rounded-md bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition-colors"
                    >
                        + Add Book
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Titles in Category</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ summary.totalTitles }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Total Copies</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ summary.totalCopies }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Available Copies</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ summary.availableCopies }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Currently Borrowed</div>
                    <div class="mt-2 text-2xl font-bold text-sky-700 tabular-nums">{{ summary.borrowedCopies }}</div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70">
                    <h2 class="text-sm font-semibold text-slate-900">Category Details</h2>
                </div>
                <dl class="divide-y divide-slate-200/80 text-sm">
                    <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-4 gap-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Name</dt>
                        <dd class="sm:col-span-3 font-semibold text-slate-900">{{ category.name }}</dd>
                    </div>
                    <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-4 gap-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Slug</dt>
                        <dd class="sm:col-span-3 font-mono text-xs text-slate-700">{{ category.slug }}</dd>
                    </div>
                    <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-4 gap-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Description</dt>
                        <dd class="sm:col-span-3 text-slate-700">
                            {{ category.description || 'No description provided.' }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Books in {{ category.name }}</h2>
                    <span class="text-xs text-slate-500 tabular-nums">{{ books.length }} {{ books.length === 1 ? 'book' : 'books' }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Book</th>
                                <th class="px-4 py-3">ISBN</th>
                                <th class="px-4 py-3">Shelf</th>
                                <th class="px-4 py-3">Inventory</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="book in books" :key="book.id" class="hover:bg-slate-50/80">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-16 p-0.5 rounded border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                                            <img
                                                v-if="book.cover_image_url"
                                                :src="book.cover_image_url"
                                                :alt="book.title"
                                                class="max-w-full max-h-full w-auto h-auto object-contain"
                                            />
                                            <svg
                                                v-else
                                                class="w-4 h-4 text-slate-400"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.5"
                                                viewBox="0 0 24 24"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                                            </svg>
                                        </div>
                                        <div>
                                            <Link
                                                :href="`/books/${book.id}`"
                                                class="font-medium text-slate-900 hover:underline underline-offset-4"
                                            >
                                                {{ book.title }}
                                            </Link>
                                            <div class="text-xs text-slate-500">
                                                {{ book.author }}
                                                <span v-if="book.published_year"> · {{ book.published_year }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ book.isbn }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ book.shelf_location || '—' }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded border text-xs font-medium tabular-nums"
                                        :class="
                                            book.available_copies > 0
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                : 'border-rose-200 bg-rose-50 text-rose-800'
                                        "
                                    >
                                        {{ book.available_copies }} / {{ book.total_copies }} available
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <Link
                                        :href="`/books/${book.id}`"
                                        class="text-sky-700 hover:text-sky-900 text-xs font-semibold uppercase tracking-wide"
                                    >
                                        View Book
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="books.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500 text-xs">
                                    No books are currently assigned to this category.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
