<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';

const props = defineProps({
    members: {
        type: Object,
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
const editingMember = ref(null);

const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    member_code: '',
    name: '',
    email: '',
    phone: '',
    address: '',
    status: 'active',
    joined_at: today,
});

const applyFilters = () => {
    router.get(
        '/members',
        {
            search: search.value || undefined,
            status: status.value !== 'all' ? status.value : undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = 'all';
    applyFilters();
};

const openCreateModal = () => {
    editingMember.value = null;
    form.reset();
    form.clearErrors();
    form.status = 'active';
    form.joined_at = today;
    showModal.value = true;
};

const openEditModal = (member) => {
    editingMember.value = member;
    form.clearErrors();
    form.member_code = member.member_code;
    form.name = member.name;
    form.email = member.email;
    form.phone = member.phone ?? '';
    form.address = member.address ?? '';
    form.status = member.status;
    form.joined_at = member.joined_at;
    showModal.value = true;
};

const submitForm = () => {
    if (editingMember.value) {
        form.transform((data) => ({
            status: data.status,
        })).put(`/members/${editingMember.value.id}`, {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.transform((data) => data).post('/members', {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    }
};

const deleteMember = (member) => {
    if (!window.confirm(`Remove member "${member.name}"?`)) {
        return;
    }

    router.delete(`/members/${member.id}`, { preserveScroll: true });
};
</script>

<template>
    <AppLayout
        title="Library Members"
        subtitle="Manage patron registrations, membership codes, and account standing"
    >
        <Head title="Members" />

        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-sm text-slate-600">
                    Showing <span class="font-semibold text-slate-900">{{ members.data.length }}</span> of
                    <span class="font-semibold text-slate-900">{{ members.total }}</span> registered members
                </div>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer shadow-xs transition-colors"
                    @click="openCreateModal"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Register Member
                </button>
            </div>

            <form
                class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 grid grid-cols-1 md:grid-cols-3 gap-3"
                @submit.prevent="applyFilters"
            >
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search name, email, or member code..."
                        class="w-full rounded-lg border border-slate-300 pl-9 pr-3 py-2 text-sm"
                    />
                </div>

                <select
                    v-model="status"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    @change="applyFilters"
                >
                    <option value="all">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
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
                                <th class="px-4 py-3">Member</th>
                                <th class="px-4 py-3">Contact</th>
                                <th class="px-4 py-3">Joined</th>
                                <th class="px-4 py-3">Active Loans</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="member in members.data" :key="member.id" class="hover:bg-slate-50/80">
                                <td class="px-4 py-3">
                                    <Link
                                        :href="`/members/${member.id}`"
                                        class="font-medium text-slate-900 hover:text-sky-700 hover:underline underline-offset-4"
                                    >
                                        {{ member.name }}
                                    </Link>
                                    <div class="font-mono text-xs text-slate-500">{{ member.member_code }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-700">{{ member.email }}</div>
                                    <div class="text-xs text-slate-500">{{ member.phone || 'No phone on file' }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ member.joined_at }}</td>
                                <td class="px-4 py-3 text-slate-700 tabular-nums">{{ member.active_borrowings_count }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded border text-xs font-medium capitalize"
                                        :class="
                                            member.status === 'active'
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                : 'border-rose-200 bg-rose-50 text-rose-800'
                                        "
                                    >
                                        {{ member.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <Link
                                        :href="`/members/${member.id}`"
                                        class="text-sky-700 hover:text-sky-900 text-xs font-semibold uppercase tracking-wide"
                                    >
                                        View
                                    </Link>
                                    <button
                                        type="button"
                                        class="text-slate-700 hover:text-slate-950 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                                        @click="openEditModal(member)"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="text-rose-700 hover:text-rose-900 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                                        @click="deleteMember(member)"
                                    >
                                        Delete
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="members.data.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                    No members found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="members.links" />
        </div>

        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
        >
            <div class="bg-white rounded-lg border border-slate-200 shadow-xl max-w-lg w-full">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <h2 class="text-base font-semibold text-slate-900">
                        {{ editingMember ? 'Edit Member Profile' : 'Register New Member' }}
                    </h2>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                        @click="showModal = false"
                    >
                        Close
                    </button>
                </div>

                <form class="p-6 space-y-4" @submit.prevent="submitForm">
                    <p
                        v-if="editingMember"
                        class="text-xs text-sky-800 bg-sky-50 border border-sky-200 rounded-md px-3 py-2"
                    >
                        Only the member <span class="font-semibold">Status</span> can be edited here. Profile details are read-only.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Full Name *</label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                :disabled="Boolean(editingMember)"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed"
                            />
                            <div v-if="form.errors.name" class="text-xs text-rose-700 mt-1">{{ form.errors.name }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                                Member Code {{ editingMember ? '*' : '(auto if blank)' }}
                            </label>
                            <input
                                v-model="form.member_code"
                                type="text"
                                :required="Boolean(editingMember)"
                                :disabled="Boolean(editingMember)"
                                placeholder="e.g. LIB-1005"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed"
                            />
                            <div v-if="form.errors.member_code" class="text-xs text-rose-700 mt-1">
                                {{ form.errors.member_code }}
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Email *</label>
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                :disabled="Boolean(editingMember)"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed"
                            />
                            <div v-if="form.errors.email" class="text-xs text-rose-700 mt-1">{{ form.errors.email }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Phone</label>
                            <input
                                v-model="form.phone"
                                type="text"
                                :disabled="Boolean(editingMember)"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Status *</label>
                            <select
                                v-model="form.status"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            >
                                <option value="active">Active</option>
                                <option value="suspended">Suspended</option>
                            </select>
                            <div v-if="form.errors.status" class="text-xs text-rose-700 mt-1">{{ form.errors.status }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Joined Date *</label>
                            <input
                                v-model="form.joined_at"
                                type="date"
                                required
                                :disabled="Boolean(editingMember)"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Address</label>
                        <input
                            v-model="form.address"
                            type="text"
                            :disabled="Boolean(editingMember)"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed"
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
                            {{ editingMember ? 'Save Changes' : 'Register Member' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
