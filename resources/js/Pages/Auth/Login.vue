<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import ThemeToggle from '../../Components/ThemeToggle.vue';
import magellanIcon from '../../../images/magellan-icon.png';

const props = defineProps({
    featuredBooks: {
        type: Array,
        default: () => [],
    },
    categories: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({ titles: 0, copies: 0, categories: 0 }),
    },
});

const page = usePage();
const settings = computed(() => page.props.librarySettings ?? {});
const currency = computed(() => settings.value.currency_symbol ?? '₱');
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const showPassword = ref(false);
const signInSectionRef = ref(null);
const emailInputRef = ref(null);

const scrollToSignIn = () => {
    signInSectionRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    setTimeout(() => {
        emailInputRef.value?.focus({ preventScroll: true });
    }, 350);
};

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
    <div class="min-h-screen bg-[#050C18] relative flex flex-col overflow-x-hidden">
        <Head title="Sign In" />

        <div
            class="pointer-events-none fixed inset-0 opacity-25"
            style="background-image: radial-gradient(rgba(56, 189, 248, 0.28) 1px, transparent 1px); background-size: 28px 28px;"
        />
        <div class="pointer-events-none fixed -top-40 -left-32 w-[34rem] h-[34rem] rounded-full bg-sky-500/20 blur-[120px]" />
        <div class="pointer-events-none fixed -bottom-40 -right-32 w-[34rem] h-[34rem] rounded-full bg-cyan-400/15 blur-[120px]" />

        <section
            id="sign-in"
            ref="signInSectionRef"
            class="relative z-10 min-h-screen flex flex-col items-center justify-center p-4 sm:p-6 lg:p-10 gap-6"
        >
            <div class="w-full max-w-5xl rounded-3xl overflow-hidden shadow-[0_30px_90px_rgba(0,0,0,0.55)] ring-1 ring-white/15 grid grid-cols-1 md:grid-cols-12 bg-white">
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
                        <div class="w-12 h-12 rounded-full bg-white logo-surface p-1.5 shadow-[0_0_24px_rgba(56,189,248,0.35)] ring-2 ring-sky-400/50 flex items-center justify-center shrink-0">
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
                                        ref="emailInputRef"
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

                        <div class="pt-3 border-t border-slate-200/80 text-center text-xs text-slate-600">
                            New library member?
                            <Link href="/register" class="font-semibold text-sky-700 hover:text-sky-900 hover:underline underline-offset-4 ml-1 whitespace-nowrap">
                                Create a Client Account
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section
            id="public-catalog"
            class="relative z-10 w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-0 pb-12"
        >
            <div class="rounded-3xl bg-white shadow-[0_24px_70px_rgba(0,0,0,0.45)] ring-1 ring-white/15 overflow-hidden">
                <div class="relative bg-gradient-to-br from-[#060F1D] via-[#0B1E38] to-[#0D2E54] text-white p-7 sm:p-10 overflow-hidden">
                    <img
                        :src="magellanIcon"
                        alt=""
                        aria-hidden="true"
                        class="pointer-events-none select-none absolute -right-12 -bottom-14 w-64 h-64 opacity-[0.08]"
                    />
                    <div class="relative z-10 max-w-2xl space-y-4">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-400/15 border border-sky-400/30 text-[11px] font-semibold uppercase tracking-wider text-sky-300">
                            Public Catalog Showcase
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">
                            Explore {{ stats.titles }} Book Titles Across {{ stats.categories }} Categories
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                            Open {{ settings.library_hours }}. Borrow up to {{ settings.max_active_borrowings ?? 3 }} books at a time,
                            track loan schedules on the calendar, and receive automated due-date &amp; waitlist alerts.
                        </p>
                        <div class="flex flex-wrap gap-3 pt-1 text-xs">
                            <Link
                                href="/register"
                                class="px-5 py-2.5 rounded-full bg-sky-400 text-slate-950 font-bold hover:bg-sky-300 transition-colors"
                            >
                                Register as Library Member
                            </Link>
                            <button
                                type="button"
                                class="px-5 py-2.5 rounded-full bg-white/10 border border-white/15 text-white font-semibold hover:bg-white/15 transition-colors cursor-pointer"
                                @click="scrollToSignIn"
                            >
                                Back to Sign In &uarr;
                            </button>
                        </div>
                    </div>
                </div>

                <div class="p-6 sm:p-8 space-y-7">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-slate-50/70 rounded-xl border border-slate-200/90 p-5">
                            <div class="text-xs font-medium text-slate-500">Catalog Holdings</div>
                            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.copies }} Copies</div>
                            <div class="text-xs text-slate-500 mt-1">{{ stats.titles }} unique book titles</div>
                        </div>
                        <div class="bg-slate-50/70 rounded-xl border border-slate-200/90 p-5">
                            <div class="text-xs font-medium text-slate-500">Standard Borrow Limit</div>
                            <div class="mt-1.5 text-2xl font-bold text-sky-700 tabular-nums">{{ settings.max_active_borrowings ?? 3 }} Books</div>
                            <div class="text-xs text-slate-500 mt-1">{{ settings.default_loan_days ?? 3 }}-day default loan (max 3 days)</div>
                        </div>
                        <div class="bg-slate-50/70 rounded-xl border border-slate-200/90 p-5">
                            <div class="text-xs font-medium text-slate-500">Overdue Rate</div>
                            <div class="mt-1.5 text-2xl font-bold text-amber-700 tabular-nums">
                                {{ currency }}{{ Number(settings.daily_fine_rate ?? 1).toFixed(2) }} / day
                            </div>
                            <div class="text-xs text-slate-500 mt-1">Hours: {{ settings.library_hours }}</div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-lg font-bold text-slate-900">Featured Catalog Preview</h3>
                            <button
                                type="button"
                                class="text-xs font-semibold text-sky-700 hover:underline cursor-pointer"
                                @click="scrollToSignIn"
                            >
                                Sign in to borrow &uarr;
                            </button>
                        </div>

                        <div v-if="props.featuredBooks.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div
                                v-for="book in props.featuredBooks"
                                :key="book.id"
                                class="bg-slate-50/60 rounded-xl border border-slate-200/90 p-4 flex gap-3.5 items-start"
                            >
                                <div class="w-16 h-22 p-1 rounded-md border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                                    <img
                                        v-if="book.cover_image_url"
                                        :src="book.cover_image_url"
                                        :alt="book.title"
                                        class="max-w-full max-h-full w-auto h-auto object-contain"
                                    />
                                    <span v-else class="text-[10px] text-slate-400">No Cover</span>
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <span class="inline-block text-[10px] font-medium px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                        {{ book.category_name || 'General' }}
                                    </span>
                                    <h4 class="font-semibold text-sm text-slate-900 line-clamp-2">{{ book.title }}</h4>
                                    <div class="text-xs text-slate-500 truncate">{{ book.author }}</div>
                                    <div
                                        class="text-[11px] font-semibold"
                                        :class="book.available_copies > 0 ? 'text-emerald-700' : 'text-rose-700'"
                                    >
                                        {{ book.available_copies }} / {{ book.total_copies }} available
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-else class="rounded-xl border border-slate-200/80 bg-slate-50/50 py-10 text-center text-xs text-slate-500">
                            No books are currently listed in the public catalog.
                        </div>
                    </div>
                </div>

                <footer class="bg-slate-50/80 border-t border-slate-200/80 py-4 px-6 sm:px-8 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <span>{{ settings.library_name }} · {{ settings.library_address }}</span>
                    <span>{{ settings.library_email }} · {{ settings.library_phone }}</span>
                </footer>
            </div>
        </section>
    </div>
</template>
