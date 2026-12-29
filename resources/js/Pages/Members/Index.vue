<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import MemberAccountModals from '../../Components/MemberAccountModals.vue';
import UserAvatar from '../../Components/UserAvatar.vue';
import QrCode from '../../Components/QrCode.vue';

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
const profileMember = ref(null);
const passwordMember = ref(null);
const activationMember = ref(null);
const deletingMember = ref(null);
const activeMenuMember = ref(null);
const activeMenuTriggerEl = ref(null);
const memberMenuRef = ref(null);
const memberMenuStyle = ref({
    top: '0px',
    left: '0px',
});

const closeMemberMenu = () => {
    activeMenuMember.value = null;
    activeMenuTriggerEl.value = null;
};

const positionMemberMenu = () => {
    if (!activeMenuTriggerEl.value || !memberMenuRef.value) {
        return;
    }

    const triggerRect = activeMenuTriggerEl.value.getBoundingClientRect();
    const menuRect = memberMenuRef.value.getBoundingClientRect();
    const margin = 8;
    const gap = 6;

    let left = triggerRect.right - menuRect.width;
    left = Math.max(margin, Math.min(left, window.innerWidth - menuRect.width - margin));

    let top = triggerRect.bottom + gap;
    if (top + menuRect.height > window.innerHeight - margin) {
        top = Math.max(margin, triggerRect.top - menuRect.height - gap);
    }

    memberMenuStyle.value = {
        top: `${Math.round(top)}px`,
        left: `${Math.round(left)}px`,
    };
};

const toggleMemberMenu = (member, event) => {
    if (activeMenuMember.value?.id === member.id) {
        closeMemberMenu();

        return;
    }

    activeMenuMember.value = member;
    activeMenuTriggerEl.value = event.currentTarget;
    nextTick(positionMemberMenu);
};

const handleMemberMenuOutsideClick = (event) => {
    if (!activeMenuMember.value) {
        return;
    }

    const target = event.target;
    if (activeMenuTriggerEl.value?.contains(target) || memberMenuRef.value?.contains(target)) {
        return;
    }

    closeMemberMenu();
};

const handleMemberMenuKeydown = (event) => {
    if (event.key === 'Escape' && activeMenuMember.value) {
        closeMemberMenu();
    }
};

const handleMemberMenuViewportChange = () => {
    if (activeMenuMember.value) {
        closeMemberMenu();
    }
};

onMounted(() => {
    document.addEventListener('pointerdown', handleMemberMenuOutsideClick);
    document.addEventListener('keydown', handleMemberMenuKeydown);
    window.addEventListener('scroll', handleMemberMenuViewportChange, true);
    window.addEventListener('resize', handleMemberMenuViewportChange);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', handleMemberMenuOutsideClick);
    document.removeEventListener('keydown', handleMemberMenuKeydown);
    window.removeEventListener('scroll', handleMemberMenuViewportChange, true);
    window.removeEventListener('resize', handleMemberMenuViewportChange);
});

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

const openProfileModal = (member) => {
    profileMember.value = member;
};

const openPasswordModal = (member) => {
    passwordMember.value = member;
};

const openActivationModal = (member) => {
    activationMember.value = member;
};

const openDeleteModal = (member) => {
    deletingMember.value = member;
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
                    <option value="deactivated">Deactivated</option>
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
                                    <div class="flex items-center gap-3">
                                        <button
                                            type="button"
                                            title="View Member Profile"
                                            class="shrink-0 rounded-full hover:ring-2 hover:ring-sky-500/40 transition-all cursor-pointer"
                                            @click="openProfileModal(member)"
                                        >
                                            <UserAvatar :src="member.avatar_url" :name="member.name" size="md" />
                                        </button>

                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <Link
                                                    :href="`/members/${member.id}`"
                                                    class="font-medium text-slate-900 hover:text-sky-700 hover:underline underline-offset-4"
                                                >
                                                    {{ member.name }}
                                                </Link>
                                                <button
                                                    type="button"
                                                    class="px-1.5 py-0.5 rounded border border-slate-200 bg-slate-50 text-[10px] font-semibold uppercase tracking-wide text-slate-600 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 transition-colors cursor-pointer"
                                                    @click="openProfileModal(member)"
                                                >
                                                    Profile
                                                </button>
                                            </div>
                                            <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                                <span class="font-mono">{{ member.member_code }}</span>
                                                <span
                                                    v-if="member.has_account"
                                                    class="inline-flex items-center gap-1 text-[10px] font-medium px-1.5 py-0.2 rounded bg-sky-50 text-sky-700 border border-sky-200/80"
                                                >
                                                    Portal Account
                                                </span>
                                                <span
                                                    v-else
                                                    class="inline-flex items-center text-[10px] font-medium px-1.5 py-0.2 rounded bg-slate-100 text-slate-500"
                                                >
                                                    Directory Only
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-700">{{ member.email }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ member.phone || 'No phone on file' }}
                                    </div>
                                    <div class="text-xs text-slate-400 truncate max-w-[240px]" :title="member.address || ''">
                                        {{ member.address || 'No address on file' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ member.joined_at }}</td>
                                <td class="px-4 py-3 text-slate-700 tabular-nums">{{ member.active_borrowings_count }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded border text-xs font-medium capitalize"
                                        :class="
                                            member.status === 'active'
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                : member.status === 'suspended'
                                                    ? 'border-amber-200 bg-amber-50 text-amber-800'
                                                    : 'border-rose-200 bg-rose-50 text-rose-800'
                                        "
                                    >
                                        {{ member.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        aria-haspopup="menu"
                                        :aria-expanded="activeMenuMember?.id === member.id"
                                        aria-label="Member actions"
                                        class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-slate-100/90 hover:bg-slate-200/80 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer active:scale-[0.96]"
                                        @click="toggleMemberMenu(member, $event)"
                                    >
                                        <svg class="w-4.5 h-4.5" fill="currentColor" viewBox="0 0 24 24">
                                            <circle cx="6" cy="12" r="1.75" />
                                            <circle cx="12" cy="12" r="1.75" />
                                            <circle cx="18" cy="12" r="1.75" />
                                        </svg>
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
                                <option value="deactivated">Deactivated</option>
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

        <div
            v-if="profileMember"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-2xl w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Member Profile</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Patron identity, contact information, and account standing
                        </p>
                    </div>
                    <button
                        type="button"
                        class="text-slate-500 hover:text-slate-800 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                        @click="profileMember = null"
                    >
                        Close
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-200">
                        <div class="flex items-center gap-4">
                            <UserAvatar :src="profileMember.avatar_url" :name="profileMember.name" size="lg" />
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-bold text-slate-900">{{ profileMember.name }}</h3>
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-semibold capitalize"
                                        :class="
                                            profileMember.status === 'active'
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                : profileMember.status === 'suspended'
                                                    ? 'border-amber-200 bg-amber-50 text-amber-800'
                                                    : 'border-rose-200 bg-rose-50 text-rose-800'
                                        "
                                    >
                                        {{ profileMember.status }}
                                    </span>
                                </div>
                                <div class="text-xs font-mono text-slate-500 mt-1">
                                    {{ profileMember.member_code }} · Joined {{ profileMember.joined_at }}
                                </div>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px]">
                                    <span
                                        class="px-2 py-0.5 rounded border font-medium"
                                        :class="
                                            profileMember.has_account
                                                ? 'border-sky-200 bg-sky-50 text-sky-700'
                                                : 'border-slate-200 bg-slate-100 text-slate-600'
                                        "
                                    >
                                        {{ profileMember.has_account ? 'Registered Portal Account' : 'No Portal Login Linked' }}
                                    </span>
                                    <span
                                        v-if="profileMember.has_account"
                                        class="px-2 py-0.5 rounded border font-medium"
                                        :class="
                                            profileMember.email_verified
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                : 'border-amber-200 bg-amber-50 text-amber-700'
                                        "
                                    >
                                        {{ profileMember.email_verified ? 'Email Verified' : 'Email Pending' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0 self-start sm:self-center">
                            <QrCode
                                :value="profileMember.member_code"
                                :size="84"
                                :label="profileMember.member_code"
                                :download-name="`member-${profileMember.member_code}-qr.png`"
                            />
                        </div>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Email Address</dt>
                            <dd class="mt-1 font-medium text-slate-900 break-all">{{ profileMember.email }}</dd>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Phone Number</dt>
                            <dd class="mt-1 font-medium text-slate-900">{{ profileMember.phone || 'Not provided' }}</dd>
                        </div>
                        <div class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Address</dt>
                            <dd class="mt-1 font-medium text-slate-900">{{ profileMember.address || 'Not provided' }}</dd>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Active Loans</dt>
                            <dd class="mt-1 text-lg font-bold text-sky-700 tabular-nums">{{ profileMember.active_borrowings_count }}</dd>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Loan History</dt>
                            <dd class="mt-1 text-lg font-bold text-slate-900 tabular-nums">{{ profileMember.total_borrowings_count ?? 0 }}</dd>
                        </div>
                    </dl>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-200">
                        <div class="flex flex-wrap gap-2">
                            <template v-if="!profileMember.is_admin_account">
                                <button
                                    type="button"
                                    class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100 cursor-pointer"
                                    @click="openPasswordModal(profileMember); profileMember = null"
                                >
                                    Change Password
                                </button>
                                <button
                                    type="button"
                                    class="px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer"
                                    :class="
                                        profileMember.is_deactivated
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                            : 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100'
                                    "
                                    @click="openActivationModal(profileMember); profileMember = null"
                                >
                                    {{ profileMember.is_deactivated ? 'Reactivate Account' : 'Deactivate Account' }}
                                </button>
                            </template>
                        </div>

                        <div class="flex items-center gap-2">
                            <Link
                                :href="`/members/${profileMember.id}`"
                                class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 transition-colors"
                            >
                                View Borrowing History
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <MemberAccountModals
            :password-member="passwordMember"
            :activation-member="activationMember"
            :delete-member="deletingMember"
            @close-password="passwordMember = null"
            @close-activation="activationMember = null"
            @close-delete="deletingMember = null"
        />
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-if="activeMenuMember"
                    ref="memberMenuRef"
                    role="menu"
                    :style="memberMenuStyle"
                    class="fixed z-[70] w-52 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 shadow-[0_12px_32px_rgba(15,23,42,0.12)] p-1.5 space-y-0.5 origin-top-right"
                >
                    <Link
                        :href="`/members/${activeMenuMember.id}`"
                        role="menuitem"
                        class="flex items-center gap-2.5 w-full px-3 py-2 rounded-xl text-xs font-medium text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        @click="closeMemberMenu"
                    >
                        <svg class="w-3.5 h-3.5 text-sky-600 dark:text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <span>View Member</span>
                    </Link>

                    <button
                        type="button"
                        role="menuitem"
                        class="flex items-center gap-2.5 w-full px-3 py-2 rounded-xl text-xs font-medium text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer text-left"
                        @click="openEditModal(activeMenuMember); closeMemberMenu();"
                    >
                        <svg class="w-3.5 h-3.5 text-slate-600 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                        </svg>
                        <span>Edit Status</span>
                    </button>

                    <button
                        type="button"
                        role="menuitem"
                        :disabled="activeMenuMember.is_admin_account"
                        :title="activeMenuMember.is_admin_account ? 'Administrator account password cannot be changed here' : 'Change Password'"
                        class="flex items-center gap-2.5 w-full px-3 py-2 rounded-xl text-xs font-medium text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer text-left disabled:opacity-40 disabled:cursor-not-allowed"
                        @click="openPasswordModal(activeMenuMember); closeMemberMenu();"
                    >
                        <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                        </svg>
                        <span>Change Password</span>
                    </button>

                    <button
                        type="button"
                        role="menuitem"
                        :disabled="activeMenuMember.is_admin_account"
                        :title="
                            activeMenuMember.is_admin_account
                                ? 'Administrator accounts cannot be deactivated here'
                                : activeMenuMember.is_deactivated
                                    ? 'Reactivate Account'
                                    : 'Deactivate Account'
                        "
                        class="flex items-center gap-2.5 w-full px-3 py-2 rounded-xl text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer text-left disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="activeMenuMember.is_deactivated ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'"
                        @click="openActivationModal(activeMenuMember); closeMemberMenu();"
                    >
                        <svg
                            v-if="!activeMenuMember.is_deactivated"
                            class="w-3.5 h-3.5 shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                        <svg
                            v-else
                            class="w-3.5 h-3.5 shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>{{ activeMenuMember.is_deactivated ? 'Reactivate Account' : 'Deactivate Account' }}</span>
                    </button>

                    <div class="my-1 border-t border-slate-100 dark:border-slate-800" />

                    <button
                        type="button"
                        role="menuitem"
                        :disabled="activeMenuMember.is_admin_account"
                        :title="activeMenuMember.is_admin_account ? 'Administrator accounts cannot be deleted here' : 'Delete Account'"
                        class="flex items-center gap-2.5 w-full px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition-colors cursor-pointer text-left disabled:opacity-40 disabled:cursor-not-allowed"
                        @click="openDeleteModal(activeMenuMember); closeMemberMenu();"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                        <span>Delete Account</span>
                    </button>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
