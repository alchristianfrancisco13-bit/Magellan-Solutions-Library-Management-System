<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import ThemeToggle from '../Components/ThemeToggle.vue';
import magellanIcon from '../../images/magellan-icon.png';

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
const authUser = computed(() => page.props.auth?.user ?? null);
</script>

<template>
    <div class="min-h-screen bg-[#F1F5FF] dark:bg-[#060D1A] text-slate-900 dark:text-slate-100 flex flex-col">
        <Head :title="settings.library_name || 'Magellan Solutions Library'" />

        <header class="bg-white/90 border-b border-slate-200/80 sticky top-0 z-30 backdrop-blur-md">
            <div class="max-w-7xl mx-auto px-4 sm:px-8 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-white logo-surface border border-slate-200 p-1 flex items-center justify-center">
                        <img :src="magellanIcon" alt="Magellan Solutions" class="w-full h-full object-contain" />
                    </div>
                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ settings.library_name || 'Magellan Solutions Library' }}</div>
                        <div class="text-[11px] text-sky-700 font-medium">Public Catalog Showcase</div>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <ThemeToggle compact />
                    <template v-if="authUser">
                        <Link
                            :href="authUser.role === 'admin' ? '/' : '/client'"
                            class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 transition-colors"
                        >
                            Open Portal
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                        >
                            Sign In
                        </Link>
                        <Link
                            href="/register"
                            class="px-3.5 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 transition-colors"
                        >
                            Sign Up
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-8 py-8 space-y-8">
            <section class="relative rounded-3xl bg-gradient-to-br from-[#060F1D] via-[#0B1E38] to-[#0D2E54] text-white p-7 sm:p-10 overflow-hidden shadow-xl">
                <img
                    :src="magellanIcon"
                    alt=""
                    aria-hidden="true"
                    class="pointer-events-none select-none absolute -right-12 -bottom-14 w-64 h-64 opacity-[0.08]"
                />
                <div class="relative z-10 max-w-2xl space-y-4">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-400/15 border border-sky-400/30 text-[11px] font-semibold uppercase tracking-wider text-sky-300">
                        Digital Library Portal
                    </span>
                    <h1 class="text-3xl sm:text-4xl font-bold tracking-tight">
                        Explore {{ stats.titles }} Book Titles Across {{ stats.categories }} Categories
                    </h1>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        Open {{ settings.library_hours }}. Borrow up to {{ settings.max_active_borrowings ?? 3 }} books at a time,
                        track loan schedules on the calendar, and receive automated due-date &amp; waitlist alerts.
                    </p>
                    <div class="flex flex-wrap gap-3 pt-2 text-xs">
                        <Link
                            href="/register"
                            class="px-5 py-2.5 rounded-xl bg-sky-400 text-slate-950 font-bold hover:bg-sky-300 transition-colors"
                        >
                            Register as Library Member
                        </Link>
                        <Link
                            href="/login"
                            class="px-5 py-2.5 rounded-xl bg-white/10 border border-white/15 text-white font-semibold hover:bg-white/15 transition-colors"
                        >
                            Member / Admin Sign In
                        </Link>
                    </div>
                </div>
            </section>

            <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 p-5">
                    <div class="text-xs font-medium text-slate-500">Catalog Holdings</div>
                    <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.copies }} Copies</div>
                    <div class="text-xs text-slate-500 mt-1">{{ stats.titles }} unique book titles</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 p-5">
                    <div class="text-xs font-medium text-slate-500">Standard Borrow Limit</div>
                    <div class="mt-1.5 text-2xl font-bold text-sky-700 tabular-nums">{{ settings.max_active_borrowings ?? 3 }} Books</div>
                    <div class="text-xs text-slate-500 mt-1">{{ settings.default_loan_days ?? 3 }}-day default loan (max 3 days)</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 p-5">
                    <div class="text-xs font-medium text-slate-500">Overdue Rate</div>
                    <div class="mt-1.5 text-2xl font-bold text-amber-700 tabular-nums">
                        {{ currency }}{{ Number(settings.daily_fine_rate ?? 1).toFixed(2) }} / day
                    </div>
                    <div class="text-xs text-slate-500 mt-1">Hours: {{ settings.library_hours }}</div>
                </div>
            </section>

            <section class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Featured Catalog Preview</h2>
                    <Link href="/login" class="text-xs font-semibold text-sky-700 hover:underline">
                        Sign in to borrow &rarr;
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div
                        v-for="book in props.featuredBooks"
                        :key="book.id"
                        class="bg-white rounded-xl border border-slate-200/90 p-5 flex gap-4 items-start"
                    >
                        <div class="w-18 h-24 p-1 rounded-md border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                            <img
                                v-if="book.cover_image_url"
                                :src="book.cover_image_url"
                                :alt="book.title"
                                class="max-w-full max-h-full w-auto h-auto object-contain"
                            />
                            <span v-else class="text-[10px] text-slate-400">No Cover</span>
                        </div>
                        <div class="min-w-0 space-y-1">
                            <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                {{ book.category_name || 'General' }}
                            </span>
                            <h3 class="font-semibold text-sm text-slate-900">{{ book.title }}</h3>
                            <div class="text-xs text-slate-500">{{ book.author }}</div>
                            <div
                                class="text-[11px] font-semibold"
                                :class="book.available_copies > 0 ? 'text-emerald-700' : 'text-rose-700'"
                            >
                                {{ book.available_copies }} / {{ book.total_copies }} available
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="bg-white/90 border-t border-slate-200/80 py-5 px-4 sm:px-8 text-xs text-slate-500">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>{{ settings.library_name }} · {{ settings.library_address }}</span>
                <span>{{ settings.library_email }} · {{ settings.library_phone }}</span>
            </div>
        </footer>
    </div>
</template>
