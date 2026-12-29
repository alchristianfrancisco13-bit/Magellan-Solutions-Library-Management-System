<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import TableActionButtons from '../../Components/TableActionButtons.vue';

const props = defineProps({
    books: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const search = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? '');
const availability = ref(props.filters.availability ?? 'all');

const showModal = ref(false);
const editingBook = ref(null);
const previewUrl = ref(null);
const fileInput = ref(null);
const showImportModal = ref(false);
const importFileInput = ref(null);

const importForm = useForm({
    file: null,
});

const openImportModal = () => {
    importForm.reset();
    importForm.clearErrors();
    if (importFileInput.value) {
        importFileInput.value.value = '';
    }
    showImportModal.value = true;
};

const closeImportModal = () => {
    showImportModal.value = false;
    importForm.reset();
};

const handleImportFile = (event) => {
    importForm.file = event.target.files?.[0] ?? null;
};

const submitImport = () => {
    importForm.post('/books/import', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            closeImportModal();
        },
    });
};

const form = useForm({
    category_id: '',
    isbn: '',
    title: '',
    author: '',
    publisher: '',
    published_year: '',
    shelf_location: '',
    total_copies: 1,
    description: '',
    cover_image: null,
    remove_cover_image: false,
});

const applyFilters = () => {
    router.get(
        '/books',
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

const clearPreview = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }

    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const openEditModal = (book) => {
    clearPreview();
    editingBook.value = book;
    form.clearErrors();
    form.category_id = book.category_id ?? '';
    form.isbn = book.isbn;
    form.title = book.title;
    form.author = book.author;
    form.publisher = book.publisher ?? '';
    form.published_year = book.published_year ?? '';
    form.shelf_location = book.shelf_location ?? '';
    form.total_copies = book.total_copies;
    form.description = book.description ?? '';
    form.cover_image = null;
    form.remove_cover_image = false;
    showModal.value = true;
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

const submitForm = () => {
    if (!editingBook.value) {
        return;
    }

    form.transform((data) => ({
        ...data,
        _method: 'put',
        category_id: data.category_id === '' ? '' : Number(data.category_id),
        published_year: data.published_year === '' ? '' : Number(data.published_year),
        total_copies: Number(data.total_copies),
        remove_cover_image: data.remove_cover_image ? 1 : 0,
    })).post(`/books/${editingBook.value.id}`, {
        forceFormData: true,
        onSuccess: () => {
            clearPreview();
            showModal.value = false;
        },
    });
};

const deleteBook = (book) => {
    router.delete(`/books/${book.id}`, { preserveScroll: true });
};
</script>

<template>
    <AppLayout
        title="View Books"
        subtitle="Browse, inspect, edit, and manage catalog records"
    >
        <Head title="View Books" />

        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-sm text-slate-600">
                    Showing <span class="font-semibold text-slate-900">{{ books.data.length }}</span> of
                    <span class="font-semibold text-slate-900">{{ books.total }}</span> catalog records
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="btn-pill-soft group inline-flex items-center gap-1.5 px-4 py-2 border border-slate-300 bg-white text-slate-800 text-xs font-semibold hover:bg-slate-50 cursor-pointer"
                        @click="openImportModal"
                    >
                        <span>Bulk Import Excel / CSV</span>
                        <svg class="btn-icon-up w-3.5 h-3.5 text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0-5 5m5-5 5 5" />
                        </svg>
                    </button>

                    <Link
                        href="/books/create"
                        class="btn-pill-dark inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Add Book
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
                    <option value="all">All Availability</option>
                    <option value="available">Available Only</option>
                    <option value="unavailable">Out of Stock</option>
                </select>

                <div class="flex gap-2">
                    <button
                        type="submit"
                        class="flex-1 px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer transition-colors"
                    >
                        Apply Filter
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

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Book</th>
                                <th class="px-4 py-3">ISBN</th>
                                <th class="px-4 py-3">Category</th>
                                <th class="px-4 py-3">Shelf</th>
                                <th class="px-4 py-3">Inventory</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="book in books.data" :key="book.id" class="hover:bg-slate-50/80">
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
                                <td class="px-4 py-3">
                                    <span
                                        v-if="book.category_name"
                                        class="px-2.5 py-0.5 rounded border border-slate-200 bg-slate-50 text-xs font-medium text-slate-700"
                                    >
                                        {{ book.category_name }}
                                    </span>
                                    <span v-else class="text-xs text-slate-400">Uncategorized</span>
                                </td>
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
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <TableActionButtons
                                        :view-href="`/books/${book.id}`"
                                        view-label="View Book"
                                        edit-label="Edit Book"
                                        delete-label="Delete Book"
                                        @edit="openEditModal(book)"
                                        @delete="deleteBook(book)"
                                    />
                                </td>
                            </tr>
                            <tr v-if="books.data.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                    No books match your search criteria.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="books.links" />
        </div>

        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
        >
            <div class="bg-white rounded-lg border border-slate-200 shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <h2 class="text-base font-semibold text-slate-900">Edit Catalog Record</h2>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                        @click="showModal = false"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="submitForm">
                    <div class="flex items-start gap-4 pb-4 border-b border-slate-200">
                        <div class="w-20 h-28 p-1 rounded border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                            <img
                                v-if="previewUrl || (editingBook?.cover_image_url && !form.remove_cover_image)"
                                :src="previewUrl || editingBook.cover_image_url"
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
                                v-if="editingBook?.cover_image_url && !previewUrl"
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
                            <div v-if="form.errors.category_id" class="text-xs text-rose-700 mt-1">
                                {{ form.errors.category_id }}
                            </div>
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
                                placeholder="e.g. CS-101"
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
                            @click="showModal = false"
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

        <div
            v-if="showImportModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <h2 class="text-base font-semibold text-slate-900">Bulk Import Books (Excel / CSV)</h2>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                        @click="closeImportModal"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="submitImport">
                    <div class="rounded-lg border border-sky-200 bg-sky-50/70 p-3.5 text-xs text-slate-700 space-y-2">
                        <p>
                            Upload a formatted Excel (<span class="font-semibold">.xlsx</span>) or CSV file to create new books. Existing ISBNs are automatically skipped.
                        </p>
                        <div class="font-mono text-[11px] text-slate-600 break-all">
                            Columns: isbn, title, author, category, publisher, published_year, shelf_location, total_copies, description
                        </div>
                        <div class="flex flex-wrap items-center gap-3 pt-0.5">
                            <a
                                href="/books/import-template"
                                class="inline-flex items-center gap-1 text-sky-700 font-semibold hover:underline"
                            >
                                Download Styled Excel Template (.xlsx)
                            </a>
                            <a
                                href="/books/import-template?format=csv"
                                class="inline-flex items-center gap-1 text-slate-500 font-medium hover:text-slate-800 hover:underline"
                            >
                                CSV
                            </a>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">
                            Excel (.xlsx) or CSV File *
                        </label>
                        <input
                            ref="importFileInput"
                            type="file"
                            accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,.txt"
                            required
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-50 cursor-pointer"
                            @change="handleImportFile"
                        />
                        <p v-if="importForm.errors.file" class="text-xs text-rose-600 mt-1">
                            {{ importForm.errors.file }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            class="btn-pill-soft px-4 py-2 border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="closeImportModal"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="importForm.processing || !importForm.file"
                            class="btn-pill-dark inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold disabled:opacity-50 cursor-pointer"
                        >
                            <span>{{ importForm.processing ? 'Importing...' : 'Upload & Import' }}</span>
                            <svg class="btn-icon-up w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0-5 5m5-5 5 5" />
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
