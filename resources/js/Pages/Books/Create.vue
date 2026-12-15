<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

defineProps({
    categories: {
        type: Array,
        required: true,
    },
});

const previewUrl = ref(null);
const fileInput = ref(null);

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
});

const handleFileChange = (event) => {
    const file = event.target.files?.[0] ?? null;

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }

    form.cover_image = file;

    if (file) {
        previewUrl.value = URL.createObjectURL(file);
    }
};

const clearImage = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }

    form.cover_image = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

onBeforeUnmount(() => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});

const submitForm = () => {
    form.transform((data) => ({
        ...data,
        category_id: data.category_id === '' ? '' : Number(data.category_id),
        published_year: data.published_year === '' ? '' : Number(data.published_year),
        total_copies: Number(data.total_copies),
    })).post('/books', {
        forceFormData: true,
    });
};
</script>

<template>
    <AppLayout
        title="Add Book"
        subtitle="Register a new bibliographic record into the library catalog"
    >
        <Head title="Add Book" />

        <div class="max-w-3xl space-y-5">
            <div class="flex items-center justify-between">
                <Link
                    href="/books"
                    class="text-xs font-semibold uppercase tracking-wide text-slate-600 hover:text-slate-950 underline underline-offset-4"
                >
                    &larr; Back to View Books
                </Link>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/60">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Book Information
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Upload an optional cover image and complete the bibliographic record.</p>
                </div>

                <form class="p-6 space-y-5" @submit.prevent="submitForm">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-5 pb-5 border-b border-slate-200">
                        <div class="w-28 h-38 p-1 rounded-md border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                            <img
                                v-if="previewUrl"
                                :src="previewUrl"
                                alt="Cover preview"
                                class="max-w-full max-h-full w-auto h-auto object-contain"
                            />
                            <div v-else class="text-center px-2 text-slate-400">
                                <svg class="w-7 h-7 mx-auto mb-1" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                </svg>
                                <span class="text-[11px]">No Cover</span>
                            </div>
                        </div>

                        <div class="flex-1 space-y-2">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Book Cover Image
                            </label>
                            <input
                                ref="fileInput"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-md file:border file:border-slate-300 file:text-xs file:font-semibold file:uppercase file:tracking-wide file:bg-white file:text-slate-700 hover:file:bg-slate-50 cursor-pointer"
                                @change="handleFileChange"
                            />
                            <p class="text-xs text-slate-500">
                                Optional. Accepted formats: JPG, PNG, or WEBP (max 2MB).
                            </p>
                            <button
                                v-if="previewUrl"
                                type="button"
                                class="text-xs font-semibold uppercase tracking-wide text-rose-700 hover:text-rose-900 cursor-pointer"
                                @click="clearImage"
                            >
                                Remove selected image
                            </button>
                            <div v-if="form.errors.cover_image" class="text-xs text-rose-700">
                                {{ form.errors.cover_image }}
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                            Title *
                        </label>
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            autofocus
                            placeholder="e.g. Introduction to Algorithms"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <div v-if="form.errors.title" class="text-xs text-rose-700 mt-1">{{ form.errors.title }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                                Author *
                            </label>
                            <input
                                v-model="form.author"
                                type="text"
                                required
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                            <div v-if="form.errors.author" class="text-xs text-rose-700 mt-1">{{ form.errors.author }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                                ISBN *
                            </label>
                            <input
                                v-model="form.isbn"
                                type="text"
                                required
                                placeholder="e.g. 9780262046305"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                            <div v-if="form.errors.isbn" class="text-xs text-rose-700 mt-1">{{ form.errors.isbn }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                                Category
                            </label>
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
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                                Total Copies *
                            </label>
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

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                                Publisher
                            </label>
                            <input
                                v-model="form.publisher"
                                type="text"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                            <div v-if="form.errors.publisher" class="text-xs text-rose-700 mt-1">
                                {{ form.errors.publisher }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                                Published Year
                            </label>
                            <input
                                v-model="form.published_year"
                                type="number"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                            <div v-if="form.errors.published_year" class="text-xs text-rose-700 mt-1">
                                {{ form.errors.published_year }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                                Shelf Location
                            </label>
                            <input
                                v-model="form.shelf_location"
                                type="text"
                                placeholder="e.g. CS-101"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                            <div v-if="form.errors.shelf_location" class="text-xs text-rose-700 mt-1">
                                {{ form.errors.shelf_location }}
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                            Description
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="4"
                            placeholder="Brief summary of the book..."
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <div v-if="form.errors.description" class="text-xs text-rose-700 mt-1">
                            {{ form.errors.description }}
                        </div>
                    </div>

                    <div class="flex justify-end gap-2.5 pt-4 border-t border-slate-200">
                        <Link
                            href="/books"
                            class="px-4 py-2 rounded-md border border-slate-300 bg-white text-xs font-semibold uppercase tracking-wide text-slate-700 hover:bg-slate-50"
                        >
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2 rounded-md bg-slate-900 text-white text-xs font-semibold uppercase tracking-wide hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                        >
                            Save Book
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
