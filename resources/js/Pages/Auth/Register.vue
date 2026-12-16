<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import ThemeToggle from '../../Components/ThemeToggle.vue';
import magellanIcon from '../../../images/magellan-icon.png';

const showPassword = ref(false);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    address: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <div class="min-h-screen bg-[#050C18] relative flex items-center justify-center p-4 sm:p-6 lg:p-10 overflow-hidden">
        <Head title="Client Sign Up" />

        <div
            class="pointer-events-none fixed inset-0 opacity-25"
            style="background-image: radial-gradient(rgba(56, 189, 248, 0.28) 1px, transparent 1px); background-size: 28px 28px;"
        />
        <div class="pointer-events-none fixed -top-40 -left-32 w-[34rem] h-[34rem] rounded-full bg-sky-500/20 blur-[120px]" />
        <div class="pointer-events-none fixed -bottom-40 -right-32 w-[34rem] h-[34rem] rounded-full bg-cyan-400/15 blur-[120px]" />

        <div class="relative z-10 w-full max-w-5xl rounded-3xl overflow-hidden shadow-[0_30px_90px_rgba(0,0,0,0.55)] ring-1 ring-white/15 grid grid-cols-1 md:grid-cols-12 bg-white">
            <div class="md:col-span-5 bg-gradient-to-br from-[#071426] via-[#0C2342] to-[#08172E] text-white p-7 sm:p-9 flex flex-col justify-between relative overflow-hidden">
                <div class="pointer-events-none absolute -right-24 -bottom-24 w-80 h-80 rounded-full border border-sky-400/15" />
                <div class="pointer-events-none absolute -right-14 -bottom-14 w-60 h-60 rounded-full border border-cyan-300/15" />
                <img
                    :src="magellanIcon"
                    alt=""
                    aria-hidden="true"
                    class="pointer-events-none select-none absolute -right-16 -bottom-16 w-72 h-72 opacity-[0.11]"
                />

                <div class="relative z-10 flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-full bg-white p-1.5 shadow-[0_0_24px_rgba(56,189,248,0.35)] ring-2 ring-sky-400/50 flex items-center justify-center shrink-0">
                        <img
                            :src="magellanIcon"
                            alt="Magellan Solutions"
                            class="w-full h-full object-contain"
                        />
                    </div>
                    <div>
                        <div class="text-base font-bold tracking-tight">
                            <span class="text-sky-400">magellan</span> <span class="text-white">solutions</span>
                        </div>
                        <div class="text-[11px] text-slate-300/80 italic">See The Future Your Way</div>
                    </div>
                </div>

                <div class="relative z-10 my-8 md:my-0 space-y-5">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-400/10 border border-emerald-400/30 text-[11px] font-semibold tracking-wide uppercase text-emerald-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" />
                        Client Membership
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight leading-tight">
                        <span class="bg-gradient-to-r from-white via-sky-100 to-cyan-300 bg-clip-text text-transparent">
                            Join the Magellan Solutions Library Portal.
                        </span>
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-300/90 leading-relaxed">
                        Register once to receive your official member ID, browse books with cover previews, and schedule loans directly online.
                    </p>
                </div>

                <div class="relative z-10 text-[11px] text-slate-400 flex items-center justify-between border-t border-white/10 pt-4">
                    <span>Magellan Solutions</span>
                    <span>Client Onboarding</span>
                </div>
            </div>

            <div class="md:col-span-7 bg-white p-7 sm:p-10 flex flex-col justify-center">
                <div class="max-w-lg w-full mx-auto space-y-5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full whitespace-nowrap">
                            New Member
                        </span>
                        <ThemeToggle compact />
                    </div>

                    <div class="grid grid-cols-2 p-1 rounded-xl bg-slate-100 border border-slate-200/80 text-xs font-semibold">
                        <Link
                            href="/login"
                            class="py-2.5 text-center rounded-lg text-slate-500 hover:text-slate-900 transition-colors"
                        >
                            Sign In
                        </Link>
                        <span class="py-2.5 text-center rounded-lg bg-white text-slate-900 shadow-xs">
                            Client Sign Up
                        </span>
                    </div>

                    <div>
                        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Create Client Account</h2>
                        <p class="text-xs text-slate-500 mt-1">
                            Complete your member registration, then sign in on the next step.
                        </p>
                    </div>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Full Name *
                            </label>
                            <div class="relative">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <input
                                    id="name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    autofocus
                                    placeholder="e.g. Maria Clara"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-50/50 pl-10 pr-3.5 py-2.5 text-sm focus:bg-white"
                                />
                            </div>
                            <div v-if="form.errors.name" class="text-xs text-rose-700 mt-1">{{ form.errors.name }}</div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Email Address *
                                </label>
                                <div class="relative">
                                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                    </svg>
                                    <input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        required
                                        placeholder="name@example.com"
                                        class="w-full rounded-xl border border-slate-300 bg-slate-50/50 pl-10 pr-3.5 py-2.5 text-sm focus:bg-white"
                                    />
                                </div>
                                <div v-if="form.errors.email" class="text-xs text-rose-700 mt-1">{{ form.errors.email }}</div>
                            </div>

                            <div>
                                <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Phone Number
                                </label>
                                <div class="relative">
                                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                                    </svg>
                                    <input
                                        id="phone"
                                        v-model="form.phone"
                                        type="text"
                                        placeholder="0917-000-0000"
                                        class="w-full rounded-xl border border-slate-300 bg-slate-50/50 pl-10 pr-3.5 py-2.5 text-sm focus:bg-white"
                                    />
                                </div>
                                <div v-if="form.errors.phone" class="text-xs text-rose-700 mt-1">{{ form.errors.phone }}</div>
                            </div>
                        </div>

                        <div>
                            <label for="address" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Address
                            </label>
                            <div class="relative">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                </svg>
                                <input
                                    id="address"
                                    v-model="form.address"
                                    type="text"
                                    placeholder="Street, City"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-50/50 pl-10 pr-3.5 py-2.5 text-sm focus:bg-white"
                                />
                            </div>
                            <div v-if="form.errors.address" class="text-xs text-rose-700 mt-1">{{ form.errors.address }}</div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Password *
                                </label>
                                <div class="relative">
                                    <input
                                        id="password"
                                        v-model="form.password"
                                        :type="showPassword ? 'text' : 'password'"
                                        required
                                        autocomplete="new-password"
                                        placeholder="Min. 8 characters"
                                        class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-3.5 py-2.5 pr-12 text-sm focus:bg-white"
                                    />
                                    <button
                                        type="button"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-sky-700 hover:text-sky-900 cursor-pointer"
                                        @click="showPassword = !showPassword"
                                    >
                                        {{ showPassword ? 'Hide' : 'Show' }}
                                    </button>
                                </div>
                                <div v-if="form.errors.password" class="text-xs text-rose-700 mt-1">{{ form.errors.password }}</div>
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Confirm Password *
                                </label>
                                <input
                                    id="password_confirmation"
                                    v-model="form.password_confirmation"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Repeat password"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-3.5 py-2.5 text-sm focus:bg-white"
                                />
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full mt-2 px-4 py-3 rounded-xl bg-gradient-to-r from-[#0A1628] via-[#0F2A4D] to-sky-700 text-white text-sm font-semibold hover:brightness-110 disabled:opacity-50 cursor-pointer transition-all shadow-[0_8px_22px_rgba(12,74,110,0.32)]"
                        >
                            Create Client Account
                        </button>
                    </form>

                    <div class="pt-3 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-xs text-slate-600">
                        <div>
                            Already registered?
                            <Link href="/login" class="font-semibold text-sky-700 hover:text-sky-900 hover:underline underline-offset-4 ml-1 whitespace-nowrap">
                                Sign In Instead
                            </Link>
                        </div>
                        <Link href="/explore" class="font-semibold text-slate-600 hover:text-sky-700 hover:underline underline-offset-4 whitespace-nowrap">
                            Browse Public Catalog
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
