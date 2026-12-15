<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import magellanIcon from '../../images/magellan-icon.png';

const page = usePage();
const settings = computed(() => page.props.librarySettings ?? {});

defineProps({
    isAdmin: {
        type: Boolean,
        default: false,
    },
});

const currentYear = new Date().getFullYear();

const socialLinks = [
    {
        name: 'Facebook',
        href: 'https://www.facebook.com/magellansolutions',
        icon: 'facebook',
    },
    {
        name: 'Instagram',
        href: 'https://www.instagram.com/magellansolutions',
        icon: 'instagram',
    },
    {
        name: 'LinkedIn',
        href: 'https://www.linkedin.com/company/magellan-solutions',
        icon: 'linkedin',
    },
    {
        name: 'Website',
        href: 'https://www.magellan-solutions.com',
        icon: 'website',
    },
];
</script>

<template>
    <footer class="bg-white/90 border-t border-slate-200/80 mt-auto">
        <div class="px-4 sm:px-8 py-8 max-w-7xl w-full mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-white logo-surface border border-slate-200 p-1 flex items-center justify-center shrink-0">
                            <img :src="magellanIcon" alt="Magellan Solutions" class="w-full h-full object-contain" />
                        </div>
                        <div>
                            <div class="text-sm font-bold text-slate-900 leading-tight">{{ settings.library_name || 'Magellan Solutions' }}</div>
                            <div class="text-[11px] text-sky-700 font-medium">Library Management System</div>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        See The Future Your Way. Modern catalog search, calendar-scheduled borrowing, and digital circulation tracking.
                    </p>
                    <div class="text-[11px] text-slate-500">
                        <span class="font-semibold text-slate-700">Library Hours:</span> {{ settings.library_hours || 'Mon – Fri, 8:00 AM – 6:00 PM' }}
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 mb-3">
                        Quick Links
                    </h3>
                    <ul v-if="isAdmin" class="space-y-2 text-xs text-slate-600">
                        <li>
                            <Link href="/" class="hover:text-sky-700 transition-colors">Executive Dashboard</Link>
                        </li>
                        <li>
                            <Link href="/books" class="hover:text-sky-700 transition-colors">View Books</Link>
                        </li>
                        <li>
                            <Link href="/borrowers" class="hover:text-sky-700 transition-colors">Book Borrowers</Link>
                        </li>
                        <li>
                            <Link href="/reports" class="hover:text-sky-700 transition-colors">Admin Reports (PDF)</Link>
                        </li>
                    </ul>
                    <ul v-else class="space-y-2 text-xs text-slate-600">
                        <li>
                            <Link href="/client" class="hover:text-sky-700 transition-colors">Browse Catalog</Link>
                        </li>
                        <li>
                            <Link href="/client/borrowings" class="hover:text-sky-700 transition-colors">My Borrowings</Link>
                        </li>
                        <li>
                            <Link href="/client/fines" class="hover:text-sky-700 transition-colors">My Fines</Link>
                        </li>
                        <li>
                            <Link href="/client/faqs" class="hover:text-sky-700 transition-colors">Help &amp; FAQs</Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 mb-3">
                        Contact Us
                    </h3>
                    <ul class="space-y-2.5 text-xs text-slate-600">
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-sky-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                            <a :href="`mailto:${settings.library_email || 'library@magellan-solutions.com'}`" class="hover:text-sky-700 transition-colors break-all">
                                {{ settings.library_email || 'library@magellan-solutions.com' }}
                            </a>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-sky-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                            </svg>
                            <span>{{ settings.library_phone || '+63 (02) 8888-5427' }}</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-sky-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                            </svg>
                            <span>{{ settings.library_address || 'Magellan Solutions Library Desk, Manila, Philippines' }}</span>
                        </li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 mb-3">
                        Connect With Us
                    </h3>
                    <p class="text-xs text-slate-500 mb-3">
                        Follow library updates, new book arrivals, and announcements.
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <a
                            v-for="social in socialLinks"
                            :key="social.name"
                            :href="social.href"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="social.name"
                            :title="social.name"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-700 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 transition-colors"
                        >
                            <svg v-if="social.icon === 'facebook'" class="w-3.5 h-3.5 fill-current text-sky-600" viewBox="0 0 24 24">
                                <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12Z" />
                            </svg>

                            <svg v-else-if="social.icon === 'instagram'" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <rect width="18" height="18" x="3" y="3" rx="5" />
                                <circle cx="12" cy="12" r="4" />
                                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
                            </svg>

                            <svg v-else-if="social.icon === 'linkedin'" class="w-3.5 h-3.5 fill-current text-sky-700" viewBox="0 0 24 24">
                                <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z" />
                            </svg>

                            <svg v-else class="w-3.5 h-3.5 text-sky-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
                            </svg>

                            <span>{{ social.name }}</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-7 pt-5 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-500">
                <span>&copy; {{ currentYear }} {{ settings.library_name || 'Magellan Solutions Library Management System' }}. All rights reserved.</span>
                <span>Need help? Email {{ settings.library_email || 'library@magellan-solutions.com' }}</span>
            </div>
        </div>
    </footer>
</template>
