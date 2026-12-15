<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import ThemeToggle from '../../Components/ThemeToggle.vue';
import magellanIcon from '../../../images/magellan-icon.png';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <div class="min-h-screen bg-[#050C18] relative flex items-center justify-center p-4 sm:p-6 overflow-hidden">
        <Head title="Choose New Password" />

        <div class="relative z-10 w-full max-w-md rounded-2xl bg-white border border-slate-200/90 shadow-2xl p-7 sm:p-8 space-y-5">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-white logo-surface border border-slate-200 p-1 flex items-center justify-center">
                        <img :src="magellanIcon" alt="Magellan Solutions" class="w-full h-full object-contain" />
                    </div>
                    <div>
                        <h1 class="text-base font-bold text-slate-900">Set New Password</h1>
                        <p class="text-[11px] text-slate-500">Magellan Solutions Library</p>
                    </div>
                </div>
                <ThemeToggle compact />
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
                    />
                    <div v-if="form.errors.email" class="text-xs text-rose-700 mt-1">{{ form.errors.email }}</div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">New Password</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        required
                        autofocus
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
                    />
                    <div v-if="form.errors.password" class="text-xs text-rose-700 mt-1">{{ form.errors.password }}</div>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password</label>
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full px-4 py-2.5 rounded-xl bg-[#0B1324] text-white text-sm font-semibold hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                >
                    Reset Password
                </button>
            </form>
        </div>
    </div>
</template>
