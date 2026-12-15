<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

defineProps({
    categories: {
        type: Array,
        required: true,
    },
});

const editingCategory = ref(null);
const form = useForm({
    name: '',
    description: '',
});

const startEdit = (category) => {
    editingCategory.value = category;
    form.clearErrors();
    form.name = category.name;
    form.description = category.description ?? '';
};

const cancelEdit = () => {
    editingCategory.value = null;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (editingCategory.value) {
        form.put(`/categories/${editingCategory.value.id}`, {
            onSuccess: () => cancelEdit(),
        });
    } else {
        form.post('/categories', {
            onSuccess: () => form.reset(),
        });
    }
};

const deleteCategory = (category) => {
    if (!window.confirm(`Delete category "${category.name}"? Books in this category will become uncategorized.`)) {
        return;
    }

    router.delete(`/categories/${category.id}`, { preserveScroll: true });
};
</script>

<template>
    <AppLayout
        title="Book Categories"
        subtitle="Organize library holdings by formal subject classification"
    >
        <Head title="Categories" />

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden h-fit">
                <div class="px-5 py-4 border-b border-slate-200/80 bg-slate-50/60">
                    <h2 class="text-sm font-semibold text-slate-900">
                        {{ editingCategory ? 'Edit Category' : 'Add Category' }}
                    </h2>
                </div>

                <form class="p-5 space-y-4" @submit.prevent="submitForm">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Name *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="e.g. Literature"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <div v-if="form.errors.name" class="text-xs text-rose-700 mt-1">{{ form.errors.name }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Description</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <div v-if="form.errors.description" class="text-xs text-rose-700 mt-1">
                            {{ form.errors.description }}
                        </div>
                    </div>

                    <div class="flex gap-2 pt-2 border-t border-slate-200">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex-1 px-4 py-2 rounded-md bg-slate-900 text-white text-xs font-semibold uppercase tracking-wide hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                        >
                            {{ editingCategory ? 'Save Category' : 'Create Category' }}
                        </button>
                        <button
                            v-if="editingCategory"
                            type="button"
                            class="px-4 py-2 rounded-md border border-slate-300 bg-white text-xs font-semibold uppercase tracking-wide text-slate-700 hover:bg-slate-50 cursor-pointer"
                            @click="cancelEdit"
                        >
                            Cancel
                        </button>
                    </div>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Category</th>
                                <th class="px-4 py-3">Holdings</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="category in categories" :key="category.id" class="hover:bg-slate-50/80">
                                <td class="px-4 py-3">
                                    <Link
                                        :href="`/categories/${category.id}`"
                                        class="font-medium text-slate-900 hover:text-sky-700 hover:underline underline-offset-4"
                                    >
                                        {{ category.name }}
                                    </Link>
                                    <div class="text-xs text-slate-500">{{ category.description || 'No description' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded border border-slate-200 bg-slate-50 text-xs font-medium text-slate-700 tabular-nums">
                                        {{ category.books_count }} books
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <Link
                                        :href="`/categories/${category.id}`"
                                        class="text-sky-700 hover:text-sky-900 text-xs font-semibold uppercase tracking-wide"
                                    >
                                        View
                                    </Link>
                                    <button
                                        type="button"
                                        class="text-slate-700 hover:text-slate-950 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                                        @click="startEdit(category)"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="text-rose-700 hover:text-rose-900 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                                        @click="deleteCategory(category)"
                                    >
                                        Delete
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="categories.length === 0">
                                <td colspan="3" class="px-4 py-8 text-center text-slate-500">
                                    No categories created yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
