<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import QrCode from '../../Components/QrCode.vue';
import magellanIcon from '../../../images/magellan-icon.png';

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
});

const previewUrl = ref(null);
const fileInput = ref(null);

const profileForm = useForm({
    name: props.profile.name,
    email: props.profile.email,
    phone: props.profile.phone ?? '',
    address: props.profile.address ?? '',
    avatar: null,
    remove_avatar: false,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const printLibraryCard = () => {
    window.print();
};

const initials = computed(() => {
    const parts = (profileForm.name || props.profile.name || 'U').trim().split(/\s+/);

    return parts.slice(0, 2).map((part) => part[0]?.toUpperCase() ?? '').join('');
});

const displayedAvatar = computed(() => {
    if (previewUrl.value) {
        return previewUrl.value;
    }

    if (props.profile.avatar_url && !profileForm.remove_avatar) {
        return props.profile.avatar_url;
    }

    return null;
});

const handleFileChange = (event) => {
    const file = event.target.files?.[0] ?? null;

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }

    profileForm.avatar = file;

    if (file) {
        profileForm.remove_avatar = false;
        previewUrl.value = URL.createObjectURL(file);
    }
};

const clearSelectedAvatar = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }

    profileForm.avatar = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

onBeforeUnmount(() => {
    clearSelectedAvatar();
});

const submitProfile = () => {
    profileForm
        .transform((data) => ({
            ...data,
            _method: 'patch',
            remove_avatar: data.remove_avatar ? 1 : 0,
        }))
        .post('/profile', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                clearSelectedAvatar();
            },
        });
};

const submitPassword = () => {
    passwordForm.put('/profile/password', {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
        },
    });
};
</script>

<template>
    <AppLayout
        title="Edit Profile"
        subtitle="Manage your personal details, avatar photo, and account password"
    >
        <Head title="Edit Profile" />

        <div class="space-y-6">
            <div class="relative rounded-2xl bg-gradient-to-r from-[#071120] via-[#0D2240] to-[#0A2E54] text-white p-6 sm:p-8 overflow-hidden shadow-lg border border-slate-800">
                <img
                    :src="magellanIcon"
                    alt=""
                    aria-hidden="true"
                    class="pointer-events-none select-none absolute -right-12 -bottom-16 w-64 h-64 opacity-[0.07]"
                />

                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center gap-5">
                    <div class="w-20 h-20 rounded-2xl border-2 border-sky-400/40 bg-white/10 backdrop-blur-xs overflow-hidden flex items-center justify-center shrink-0 shadow-md">
                        <img
                            v-if="displayedAvatar"
                            :src="displayedAvatar"
                            alt="Profile avatar"
                            class="w-full h-full object-cover"
                        />
                        <span v-else class="text-2xl font-bold text-sky-300">{{ initials }}</span>
                    </div>

                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-xl font-bold tracking-tight text-white truncate">
                                {{ profile.name }}
                            </h2>
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase tracking-wider border"
                                :class="
                                    profile.role === 'admin'
                                        ? 'border-sky-400/40 bg-sky-500/20 text-sky-200'
                                        : 'border-emerald-400/40 bg-emerald-500/20 text-emerald-200'
                                "
                            >
                                <span
                                    class="w-1.5 h-1.5 rounded-full"
                                    :class="profile.role === 'admin' ? 'bg-sky-400' : 'bg-emerald-400'"
                                />
                                {{ profile.role === 'admin' ? 'Administrator' : 'Client Member' }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-300 truncate">{{ profile.email }}</p>
                        <div v-if="profile.has_member_profile" class="flex flex-wrap items-center gap-4 text-xs text-slate-300/90 pt-1">
                            <span class="font-mono bg-white/10 px-2.5 py-0.5 rounded border border-white/10">
                                ID: {{ profile.member_code }}
                            </span>
                            <span class="capitalize">Status: {{ profile.member_status }}</span>
                            <span v-if="profile.joined_at">Member since {{ profile.joined_at }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70">
                        <h3 class="text-sm font-semibold text-slate-900">Profile Information</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Update your display name, email address, and profile photo.
                        </p>
                    </div>

                    <form class="p-6 space-y-5" @submit.prevent="submitProfile">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 pb-5 border-b border-slate-200/80">
                            <div class="w-16 h-16 rounded-xl border border-slate-200 bg-slate-100 overflow-hidden flex items-center justify-center shrink-0">
                                <img
                                    v-if="displayedAvatar"
                                    :src="displayedAvatar"
                                    alt="Avatar preview"
                                    class="w-full h-full object-cover"
                                />
                                <span v-else class="text-base font-bold text-slate-600">{{ initials }}</span>
                            </div>

                            <div class="flex-1 space-y-2">
                                <label class="block text-xs font-semibold text-slate-700">Profile Photo</label>
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-medium file:bg-white file:text-slate-700 hover:file:bg-slate-50 cursor-pointer"
                                    @change="handleFileChange"
                                />
                                <div class="flex flex-wrap items-center gap-4">
                                    <button
                                        v-if="previewUrl"
                                        type="button"
                                        class="text-xs font-medium text-rose-700 hover:text-rose-900 cursor-pointer"
                                        @click="clearSelectedAvatar"
                                    >
                                        Clear selected photo
                                    </button>
                                    <label
                                        v-if="profile.avatar_url && !previewUrl"
                                        class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer"
                                    >
                                        <input
                                            v-model="profileForm.remove_avatar"
                                            type="checkbox"
                                            class="rounded border-slate-300 text-slate-900"
                                        />
                                        <span>Remove current photo</span>
                                    </label>
                                </div>
                                <div v-if="profileForm.errors.avatar" class="text-xs text-rose-700">
                                    {{ profileForm.errors.avatar }}
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name *</label>
                                <input
                                    v-model="profileForm.name"
                                    type="text"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                                />
                                <div v-if="profileForm.errors.name" class="text-xs text-rose-700 mt-1">
                                    {{ profileForm.errors.name }}
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address *</label>
                                <input
                                    v-model="profileForm.email"
                                    type="email"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                                />
                                <div v-if="profileForm.errors.email" class="text-xs text-rose-700 mt-1">
                                    {{ profileForm.errors.email }}
                                </div>
                            </div>
                        </div>

                        <div v-if="profile.has_member_profile" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Phone Number</label>
                                <input
                                    v-model="profileForm.phone"
                                    type="text"
                                    placeholder="0917-000-0000"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                                />
                                <div v-if="profileForm.errors.phone" class="text-xs text-rose-700 mt-1">
                                    {{ profileForm.errors.phone }}
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Address</label>
                                <input
                                    v-model="profileForm.address"
                                    type="text"
                                    placeholder="Street, City"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                                />
                                <div v-if="profileForm.errors.address" class="text-xs text-rose-700 mt-1">
                                    {{ profileForm.errors.address }}
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-200 flex justify-end">
                            <button
                                type="submit"
                                :disabled="profileForm.processing"
                                class="px-5 py-2.5 rounded-lg bg-[#0A1628] text-white text-xs font-semibold uppercase tracking-wide hover:bg-slate-800 disabled:opacity-50 cursor-pointer shadow-xs transition-colors"
                            >
                                Save Profile Changes
                            </button>
                        </div>
                    </form>
                </div>

                <div class="lg:col-span-5 space-y-6">
                    <div
                        v-if="profile.has_member_profile && profile.member_code"
                        class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">Digital Library Card</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Scan QR code at checkout desks</p>
                            </div>
                            <button
                                type="button"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                                @click="printLibraryCard"
                            >
                                Print Card
                            </button>
                        </div>

                        <div class="p-6">
                            <div class="rounded-2xl bg-gradient-to-br from-[#071120] via-[#0D2240] to-[#0A2E54] text-white p-5 border border-slate-800 shadow-lg flex flex-col sm:flex-row items-center justify-between gap-5">
                                <div class="space-y-2 text-center sm:text-left min-w-0 flex-1">
                                    <div class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-sky-300">
                                        Magellan Solutions Library
                                    </div>
                                    <div class="text-base font-bold text-white truncate">{{ profile.name }}</div>
                                    <div class="text-xs text-slate-300 truncate">{{ profile.email }}</div>
                                    <div class="pt-1 flex flex-wrap items-center justify-center sm:justify-start gap-2 text-[11px]">
                                        <span class="font-mono bg-white/10 border border-white/15 px-2.5 py-0.5 rounded text-sky-200">
                                            {{ profile.member_code }}
                                        </span>
                                        <span class="capitalize px-2 py-0.5 rounded bg-emerald-500/20 border border-emerald-400/30 text-emerald-200">
                                            {{ profile.member_status || 'active' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="bg-white rounded-xl p-2 shrink-0">
                                    <QrCode
                                        :value="profile.member_code"
                                        :size="96"
                                        :download-name="`library-card-${profile.member_code}.png`"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_2px_10px_rgba(10,22,40,0.04)] overflow-hidden h-fit">
                        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70">
                            <h3 class="text-sm font-semibold text-slate-900">Security &amp; Password</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Use a strong password to keep your account secure.
                            </p>
                        </div>

                        <form class="p-6 space-y-4" @submit.prevent="submitPassword">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Current Password *</label>
                                <input
                                    v-model="passwordForm.current_password"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                                />
                                <div v-if="passwordForm.errors.current_password" class="text-xs text-rose-700 mt-1">
                                    {{ passwordForm.errors.current_password }}
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">New Password *</label>
                                <input
                                    v-model="passwordForm.password"
                                    type="password"
                                    required
                                    autocomplete="new-password"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                                />
                                <div v-if="passwordForm.errors.password" class="text-xs text-rose-700 mt-1">
                                    {{ passwordForm.errors.password }}
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Confirm New Password *</label>
                                <input
                                    v-model="passwordForm.password_confirmation"
                                    type="password"
                                    required
                                    autocomplete="new-password"
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                                />
                            </div>

                            <div class="pt-3 border-t border-slate-200 flex justify-end">
                                <button
                                    type="submit"
                                    :disabled="passwordForm.processing"
                                    class="px-5 py-2.5 rounded-lg bg-sky-700 text-white text-xs font-semibold uppercase tracking-wide hover:bg-sky-800 disabled:opacity-50 cursor-pointer shadow-xs transition-colors"
                                >
                                    Update Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
