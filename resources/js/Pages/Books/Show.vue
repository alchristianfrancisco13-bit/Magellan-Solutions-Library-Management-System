<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import QrCode from '../../Components/QrCode.vue';
import ImagePreviewModal from '../../Components/ImagePreviewModal.vue';
import { useCurrency } from '../../composables/useCurrency';

const props = defineProps({
    book: {
        type: Object,
        required: true,
    },
    borrowings: {
        type: Array,
        required: true,
    },
    categories: {
        type: Array,
        required: true,
    },
    reviews: {
        type: Array,
        default: () => [],
    },
    ratingSummary: {
        type: Object,
        default: () => ({ average: null, count: 0 }),
    },
    waitingReservationsCount: {
        type: Number,
        default: 0,
    },
});

const showEditModal = ref(false);
const previewUrl = ref(null);
const fileInput = ref(null);
const modalImage = ref(null);

const openProofModal = (item) => {
    modalImage.value = {
        src: item.return_proof_url,
        title: 'Proof of Return Photo',
        subtitle: `${item.member_name} · ${props.book.title}`,
        notes: item.return_notes || '',
    };
};

const form = useForm({
    category_id: props.book.category_id ?? '',
    isbn: props.book.isbn,
    title: props.book.title,
    author: props.book.author,
    publisher: props.book.publisher ?? '',
    published_year: props.book.published_year ?? '',
    shelf_location: props.book.shelf_location ?? '',
    total_copies: props.book.total_copies,
    description: props.book.description ?? '',
    cover_image: null,
    remove_cover_image: false,
});

const clearPreview = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }

    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const openEditModal = () => {
    clearPreview();
    form.clearErrors();
    form.category_id = props.book.category_id ?? '';
    form.isbn = props.book.isbn;
    form.title = props.book.title;
    form.author = props.book.author;
    form.publisher = props.book.publisher ?? '';
    form.published_year = props.book.published_year ?? '';
    form.shelf_location = props.book.shelf_location ?? '';
    form.total_copies = props.book.total_copies;
    form.description = props.book.description ?? '';
    form.cover_image = null;
    form.remove_cover_image = false;
    showEditModal.value = true;
};

const handleFileChange = (event) => {
    const file = event.target.files?.[0] ?? null;

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }

    form.cover_image = file;

    if (file) {
        form.remove_cover_image = false;
        previewUrl.value = URL.createObjectURL(file);
    }
};

onBeforeUnmount(() => {
    clearPreview();
});

const submitEdit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'put',
        category_id: data.category_id === '' ? '' : Number(data.category_id),
        published_year: data.published_year === '' ? '' : Number(data.published_year),
        total_copies: Number(data.total_copies),
        remove_cover_image: data.remove_cover_image ? 1 : 0,
    })).post(`/books/${props.book.id}`, {
        forceFormData: true,
        onSuccess: () => {
            clearPreview();
            showEditModal.value = false;
        },
    });
};

const deleteBook = () => {
    if (!window.confirm(`Delete "${props.book.title}" from the catalog?`)) {
        return;
    }

    router.delete(`/books/${props.book.id}`);
};

const confirmBorrow = (borrowingId) => {
    router.patch(`/borrowings/${borrowingId}/confirm-borrow`, {}, { preserveScroll: true });
};

const returnBook = (borrowingId) => {
    router.patch(`/borrowings/${borrowingId}/return`, {}, { preserveScroll: true });
};

const { formatCurrency } = useCurrency();
</script>

<template>
    <AppLayout
        :title="book.title"
        :subtitle="`Catalog Record · ISBN ${book.isbn}`"
    >
        <Head :title="book.title" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/books"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-md border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-950 shadow-xs transition-colors"
                >
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Back to View Books</span>
                </Link>

                <div class="flex flex-wrap gap-2">
                    <Link
                        href="/books/create"
                        class="px-4 py-2 rounded-md border border-slate-300 bg-white text-xs font-semibold uppercase tracking-wide text-slate-700 hover:bg-slate-50"
                    >
                        + Add Another Book
                    </Link>
                    <button
                        type="button"
                        class="px-4 py-2 rounded-md bg-slate-900 text-white text-xs font-semibold uppercase tracking-wide hover:bg-slate-800 cursor-pointer"
                        @click="openEditModal"
                    >
                        Edit Book
                    </button>
                    <button
                        type="button"
                        class="px-4 py-2 rounded-md border border-rose-200 bg-rose-50 text-rose-800 text-xs font-semibold uppercase tracking-wide hover:bg-rose-100 cursor-pointer"
                        @click="deleteBook"
                    >
                        Delete Book
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-lg border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-900">
                            Bibliographic Details
                        </h2>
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
                    </div>

                    <dl class="divide-y divide-slate-200 text-sm">
                        <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Title</dt>
                            <dd class="sm:col-span-2 font-medium text-slate-900">{{ book.title }}</dd>
                        </div>
                        <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Author</dt>
                            <dd class="sm:col-span-2 text-slate-800">{{ book.author }}</dd>
                        </div>
                        <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">ISBN</dt>
                            <dd class="sm:col-span-2 font-mono text-slate-700">{{ book.isbn }}</dd>
                        </div>
                        <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Category</dt>
                            <dd class="sm:col-span-2 text-slate-800">{{ book.category_name || 'Uncategorized' }}</dd>
                        </div>
                        <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Publisher &amp; Year</dt>
                            <dd class="sm:col-span-2 text-slate-800">
                                {{ book.publisher || '—' }}
                                <span v-if="book.published_year"> ({{ book.published_year }})</span>
                            </dd>
                        </div>
                        <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Shelf Location</dt>
                            <dd class="sm:col-span-2 font-mono text-slate-700">{{ book.shelf_location || '—' }}</dd>
                        </div>
                        <div class="px-6 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Description</dt>
                            <dd class="sm:col-span-2 text-slate-600">
                                {{ book.description || 'No description provided.' }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="space-y-6">
                    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-900">Cover Image</h2>
                        </div>
                        <div class="p-6 flex items-center justify-center bg-slate-50/40">
                            <div
                                v-if="book.cover_image_url"
                                class="w-full max-w-64 h-76 rounded-lg border border-slate-200 bg-white p-2 flex items-center justify-center shadow-xs"
                            >
                                <img
                                    :src="book.cover_image_url"
                                    :alt="book.title"
                                    class="max-w-full max-h-full w-auto h-auto object-contain rounded"
                                />
                            </div>
                            <div
                                v-else
                                class="w-full max-w-60 h-72 rounded-md border border-dashed border-slate-300 bg-slate-50 flex flex-col items-center justify-center text-slate-400 text-xs"
                            >
                                <svg class="w-8 h-8 mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                </svg>
                                <span>No cover uploaded</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-900">Inventory Summary</h2>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-600">Total Copies</span>
                                <span class="font-bold text-slate-900 tabular-nums">{{ book.total_copies }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-600">Available Copies</span>
                                <span class="font-bold text-emerald-700 tabular-nums">{{ book.available_copies }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-600">Currently Borrowed</span>
                                <span class="font-bold text-slate-900 tabular-nums">{{ book.borrowed_copies }}</span>
                            </div>
                            <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                                <span>Waitlist Queue</span>
                                <span class="font-semibold text-slate-800 tabular-nums">{{ waitingReservationsCount }} waiting</span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-500">
                                <span>Added to Catalog</span>
                                <span class="tabular-nums">{{ book.created_at || '—' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-900">Catalog QR Label</h2>
                        </div>
                        <div class="p-5 flex justify-center">
                            <QrCode
                                :value="book.isbn"
                                :size="116"
                                :label="`ISBN ${book.isbn}`"
                                :download-name="`book-${book.isbn}-qr.png`"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-900">
                        Circulation History for This Book
                    </h2>
                    <Link
                        href="/borrowings"
                        class="text-xs font-semibold text-slate-700 hover:text-slate-950 underline underline-offset-4"
                    >
                        Manage All Borrowings
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Member</th>
                                <th class="px-4 py-3">Borrowed</th>
                                <th class="px-4 py-3">Due Date</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Fine</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="item in borrowings" :key="item.id" class="hover:bg-slate-50/80">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ item.member_name }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ item.member_code }}</div>
                                    <div
                                        v-if="item.notes"
                                        class="mt-1 text-xs text-amber-950 dark:text-amber-100 bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-400/35 rounded px-2 py-0.5 inline-block break-words max-w-xs"
                                    >
                                        Message: "{{ item.notes }}"
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ item.borrowed_at }}</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ item.due_at }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        v-if="item.status === 'pending'"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        Pending Borrow
                                    </span>
                                    <span
                                        v-else-if="item.status === 'rejected'"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium"
                                    >
                                        Declined
                                    </span>
                                    <span
                                        v-else-if="item.status === 'returned'"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium"
                                    >
                                        Returned ({{ item.returned_at }})
                                    </span>
                                    <span
                                        v-else-if="item.status === 'return_requested'"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        Return Pending
                                    </span>
                                    <span
                                        v-else-if="item.is_overdue"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium"
                                    >
                                        Overdue
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center px-2.5 py-0.5 rounded border border-slate-200 bg-slate-100 text-slate-700 text-xs font-medium"
                                    >
                                        Borrowed
                                    </span>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-xs font-semibold">
                                    <span :class="item.estimated_fine > 0 ? 'text-rose-700' : 'text-slate-500'">
                                        {{ formatCurrency(item.estimated_fine) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <button
                                        v-if="item.return_proof_url"
                                        type="button"
                                        class="text-xs font-semibold text-sky-700 hover:underline cursor-pointer"
                                        @click="openProofModal(item)"
                                    >
                                        View Proof
                                    </button>
                                    <button
                                        v-if="item.status === 'pending'"
                                        type="button"
                                        class="px-3 py-1 rounded-md bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer"
                                        @click="confirmBorrow(item.id)"
                                    >
                                        Confirm Borrow
                                    </button>
                                    <button
                                        v-else-if="item.status === 'return_requested'"
                                        type="button"
                                        class="px-3 py-1 rounded-md bg-emerald-700 text-white text-xs font-medium hover:bg-emerald-800 cursor-pointer"
                                        @click="returnBook(item.id)"
                                    >
                                        Confirm Return
                                    </button>
                                    <span v-else-if="item.status === 'borrowed'" class="text-xs text-slate-500">
                                        Awaiting Client Return
                                    </span>
                                    <span v-else-if="item.status === 'rejected'" class="text-xs text-rose-600">
                                        Declined
                                    </span>
                                    <span v-else class="text-xs text-slate-400">Confirmed</span>
                                </td>
                            </tr>
                            <tr v-if="borrowings.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                    This book has not been borrowed yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-900">
                        Member Ratings &amp; Reviews
                    </h2>
                    <span class="text-xs font-semibold text-amber-700">
                        {{ ratingSummary.average ? `★ ${ratingSummary.average} / 5 (${ratingSummary.count})` : 'No ratings yet' }}
                    </span>
                </div>
                <div class="divide-y divide-slate-200">
                    <div v-for="review in reviews" :key="review.id" class="px-6 py-4 space-y-1">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <div>
                                <span class="font-semibold text-slate-900">{{ review.member_name }}</span>
                                <span class="font-mono text-slate-500 ml-1.5">{{ review.member_code }}</span>
                                <span class="ml-2 text-amber-500 font-semibold">
                                    {{ '★'.repeat(review.rating) }}{{ '☆'.repeat(5 - review.rating) }}
                                </span>
                            </div>
                            <span class="text-slate-400">{{ review.created_at }}</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ review.comment || 'No written comment.' }}</p>
                    </div>
                    <div v-if="reviews.length === 0" class="px-6 py-6 text-center text-xs text-slate-500">
                        No client reviews have been submitted for this book yet.
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="showEditModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
        >
            <div class="bg-white rounded-lg border border-slate-200 shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <h2 class="text-base font-semibold text-slate-900">Edit Catalog Record</h2>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                        @click="showEditModal = false"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="submitEdit">
                    <div class="flex items-start gap-4 pb-4 border-b border-slate-200">
                        <div class="w-20 h-28 p-1 rounded border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                            <img
                                v-if="previewUrl || (book.cover_image_url && !form.remove_cover_image)"
                                :src="previewUrl || book.cover_image_url"
                                alt="Cover preview"
                                class="max-w-full max-h-full w-auto h-auto object-contain"
                            />
                            <span v-else class="text-[11px] text-slate-400">No Cover</span>
                        </div>

                        <div class="flex-1 space-y-2">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Cover Image
                            </label>
                            <input
                                ref="fileInput"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-50 cursor-pointer"
                                @change="handleFileChange"
                            />
                            <label
                                v-if="book.cover_image_url && !previewUrl"
                                class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer"
                            >
                                <input
                                    v-model="form.remove_cover_image"
                                    type="checkbox"
                                    class="rounded border-slate-300 text-slate-900"
                                />
                                <span>Remove current cover image</span>
                            </label>
                            <div v-if="form.errors.cover_image" class="text-xs text-rose-700">
                                {{ form.errors.cover_image }}
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Title *</label>
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <div v-if="form.errors.title" class="text-xs text-rose-700 mt-1">{{ form.errors.title }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Author *</label>
                            <input
                                v-model="form.author"
                                type="text"
                                required
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                            <div v-if="form.errors.author" class="text-xs text-rose-700 mt-1">{{ form.errors.author }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">ISBN *</label>
                            <input
                                v-model="form.isbn"
                                type="text"
                                required
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                            <div v-if="form.errors.isbn" class="text-xs text-rose-700 mt-1">{{ form.errors.isbn }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Category</label>
                            <select
                                v-model="form.category_id"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            >
                                <option value="">Uncategorized</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">
                                    {{ category.name }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Total Copies *</label>
                            <input
                                v-model="form.total_copies"
                                type="number"
                                min="1"
                                required
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                            <div v-if="form.errors.total_copies" class="text-xs text-rose-700 mt-1">
                                {{ form.errors.total_copies }}
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Publisher</label>
                            <input
                                v-model="form.publisher"
                                type="text"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Year</label>
                            <input
                                v-model="form.published_year"
                                type="number"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Shelf</label>
                            <input
                                v-model="form.shelf_location"
                                type="text"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Description</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-md border border-slate-300 bg-white text-xs font-semibold uppercase tracking-wide text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="showEditModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 rounded-md bg-slate-900 text-white text-xs font-semibold uppercase tracking-wide hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                        >
                            Save Record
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
