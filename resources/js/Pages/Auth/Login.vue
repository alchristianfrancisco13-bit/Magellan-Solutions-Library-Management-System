<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import ThemeToggle from '../../Components/ThemeToggle.vue';
import magellanIcon from '../../../images/magellan-icon.png';

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <div class="min-h-screen bg-[#050C18] relative flex items-center justify-center p-4 sm:p-6 lg:p-10 overflow-hidden">
        <Head title="Sign In" />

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
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-400/10 border border-sky-400/30 text-[11px] font-semibold tracking-wide uppercase text-sky-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-400 animate-pulse" />
                        Library Management System
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight leading-tight">
                        <span class="bg-gradient-to-r from-white via-sky-100 to-cyan-300 bg-clip-text text-transparent">
                            Smart catalog, seamless borrowing, total control.
                        </span>
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-300/90 leading-relaxed">
                        Sign in to manage library holdings, schedule custom loan dates on the calendar, and receive instant approval alerts.
                    </p>
                </div>

                <div class="relative z-10 text-[11px] text-slate-400 flex items-center justify-between border-t border-white/10 pt-4">
                    <span>Magellan Solutions</span>
                    <span>Admin &amp; Client Portal</span>
                </div>
            </div>

            <div class="md:col-span-7 bg-white p-7 sm:p-10 flex flex-col justify-center">
                <div class="max-w-md w-full mx-auto space-y-6">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-sky-700 bg-sky-50 border border-sky-200 px-3 py-1 rounded-full whitespace-nowrap">
                            Library Portal
                        </span>
                        <ThemeToggle compact />
                    </div>

                    <div class="grid grid-cols-2 p-1 rounded-xl bg-slate-100 border border-slate-200/80 text-xs font-semibold">
                        <span class="py-2.5 text-center rounded-lg bg-white text-slate-900 shadow-xs">
                            Sign In
                        </span>
                        <Link
                            href="/register"
                            class="py-2.5 text-center rounded-lg text-slate-500 hover:text-slate-900 transition-colors"
                        >
                            Client Sign Up
                        </Link>
                    </div>

                    <div>
                        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Welcome back</h2>
                        <p class="text-xs text-slate-500 mt-1">
                            Enter your credentials below. Client accounts will receive a 6-digit verification code via email.
                        </p>
                    </div>

                    <div
                        v-if="flashSuccess"
                        class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-900 flex items-center gap-2"
                    >
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>{{ flashSuccess }}</span>
                    </div>

                    <div
                        v-if="flashError"
                        class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-900 flex items-center gap-2"
                    >
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>{{ flashError }}</span>
                    </div>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Email Address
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
                                    autofocus
                                    autocomplete="email"
                                    placeholder="name@example.com"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-50/50 pl-10 pr-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white"
                                />
                            </div>
                            <div v-if="form.errors.email" class="text-xs text-rose-700 mt-1.5">{{ form.errors.email }}</div>
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Password
                            </label>
                            <div class="relative">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                </svg>
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-50/50 pl-10 pr-14 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white"
                                />
                                <button
                                    type="button"
                                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-sky-700 hover:text-sky-900 cursor-pointer"
                                    @click="showPassword = !showPassword"
                                >
                                    {{ showPassword ? 'Hide' : 'Show' }}
                                </button>
                            </div>
                            <div v-if="form.errors.password" class="text-xs text-rose-700 mt-1.5">{{ form.errors.password }}</div>
                        </div>

                        <div class="flex items-center justify-between">
                            <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                                <input
                                    v-model="form.remember"
                                    type="checkbox"
                                    class="rounded border-slate-300 text-sky-700"
                                />
                                <span>Keep me signed in</span>
                            </label>
                            <Link href="/forgot-password" class="text-xs font-semibold text-sky-700 hover:underline">
                                Forgot password?
                            </Link>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full px-4 py-3 rounded-xl bg-gradient-to-r from-[#0A1628] via-[#0F2A4D] to-sky-700 text-white text-sm font-semibold hover:brightness-110 disabled:opacity-50 cursor-pointer transition-all shadow-[0_8px_22px_rgba(12,74,110,0.32)]"
                        >
                            Sign In to Portal
                        </button>
                    </form>

                    <div class="pt-3 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-xs text-slate-600">
                        <div>
                            New library member?
                            <Link href="/register" class="font-semibold text-sky-700 hover:text-sky-900 hover:underline underline-offset-4 ml-1 whitespace-nowrap">
                                Create a Client Account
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
