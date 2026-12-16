<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import { useCurrency } from '../../composables/useCurrency';

const props = defineProps({
    dailyFineRate: {
        type: Number,
        required: true,
    },
    defaultLoanDays: {
        type: Number,
        default: 14,
    },
});

const page = usePage();
const search = ref('');
const selectedCategory = ref('all');
const openIds = ref(['borrow-how', 'fines-calculation']);

const { formatCurrency } = useCurrency();
const effectiveDailyFineRate = computed(() => Number(page.props.librarySettings?.daily_fine_rate ?? props.dailyFineRate ?? 1));
const effectiveLoanDays = computed(() => Math.min(3, Math.max(1, Number(page.props.librarySettings?.default_loan_days ?? props.defaultLoanDays ?? 3))));
const formattedRate = computed(() => formatCurrency(effectiveDailyFineRate.value));

const categories = [
    { label: 'All Topics', value: 'all' },
    { label: 'Borrowing & Approval', value: 'borrowing' },
    { label: 'Returning Books', value: 'returning' },
    { label: 'Overdue Fines', value: 'fines' },
    { label: 'Account & Profile', value: 'account' },
];

const faqItems = computed(() => [
    {
        id: 'borrow-how',
        category: 'borrowing',
        categoryLabel: 'Borrowing & Approval',
        question: 'How do I borrow a book from the library catalog?',
        answer: 'Open Browse Catalog, click View to inspect book details or click Borrow Book directly on any available title. Pick your borrow date and target return date on the interactive calendar, optionally add a pickup note for the librarian, and confirm your request.',
    },
    {
        id: 'borrow-approval',
        category: 'borrowing',
        categoryLabel: 'Borrowing & Approval',
        question: 'Why does my request show "Pending Borrow Approval" first?',
        answer: 'Every client borrow request is reviewed by a library administrator before checkout is finalized. Available inventory copies remain unchanged until your request is confirmed. Once approved, you receive an instant notification and the book moves to Active Loans.',
    },
    {
        id: 'borrow-duration',
        category: 'borrowing',
        categoryLabel: 'Borrowing & Approval',
        question: 'What is the standard borrowing period and copy limit?',
        answer: `Books can be borrowed for a maximum of 3 days per loan (defaulting to ${effectiveLoanDays.value} ${effectiveLoanDays.value === 1 ? 'day' : 'days'} on the borrow calendar). Each member may hold one active loan or pending request per book title at a time.`,
    },
    {
        id: 'return-process',
        category: 'returning',
        categoryLabel: 'Returning Books',
        question: 'How do I return a borrowed book?',
        answer: 'Go to My Borrowings and click Return Book next to your active loan, then confirm the return dialog. Your loan transitions to Pending Return Confirmation and notifies the administrator to verify physical receipt and restock inventory.',
    },
    {
        id: 'return-notifications',
        category: 'returning',
        categoryLabel: 'Returning Books',
        question: 'How will I know when the administrator confirms my borrow or return?',
        answer: 'Live notifications appear in the bell icon at the top-right header whenever you submit a request or when an administrator approves, declines, or confirms a return.',
    },
    {
        id: 'fines-calculation',
        category: 'fines',
        categoryLabel: 'Overdue Fines',
        question: 'How are overdue fines calculated?',
        answer: `If a borrowed book stays out past its scheduled due date, an overdue penalty of ${formattedRate.value} per late day is assessed. You can monitor both currently accruing overdue balances and past recorded fines from the My Fines page.`,
    },
    {
        id: 'fines-freeze',
        category: 'fines',
        categoryLabel: 'Overdue Fines',
        question: 'Does submitting a return request stop additional daily fines?',
        answer: 'Yes. When you submit a return request in My Borrowings, the system records your return request date and uses that date when the administrator confirms receipt, preventing extra days waiting for admin confirmation from increasing your fine.',
    },
    {
        id: 'fines-view',
        category: 'fines',
        categoryLabel: 'Overdue Fines',
        question: 'Where can I see a breakdown of my overdue days and penalties?',
        answer: 'Open My Fines from the sidebar to see your Total Fines, active Accruing Overdue items, and previously Recorded Return Fines alongside exact due dates and days overdue.',
    },
    {
        id: 'account-profile',
        category: 'account',
        categoryLabel: 'Account & Profile',
        question: 'How do I update my profile picture, name, or password?',
        answer: 'Click Edit Profile in the sidebar (or Profile at the bottom of the menu) to upload a profile photo, update your name or email address, or change your account password.',
    },
    {
        id: 'account-suspended',
        category: 'account',
        categoryLabel: 'Account & Profile',
        question: 'What happens if my membership status is suspended?',
        answer: 'Suspended accounts cannot submit new borrow requests until reactivated. Please return any overdue books promptly and contact a library administrator for assistance.',
    },
]);

const filteredFaqs = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    return faqItems.value.filter((item) => {
        const matchesCategory = selectedCategory.value === 'all' || item.category === selectedCategory.value;
        const matchesKeyword = !keyword
            || item.question.toLowerCase().includes(keyword)
            || item.answer.toLowerCase().includes(keyword)
            || item.categoryLabel.toLowerCase().includes(keyword);

        return matchesCategory && matchesKeyword;
    });
});

const isOpen = (id) => openIds.value.includes(id);

const toggleItem = (id) => {
    if (isOpen(id)) {
        openIds.value = openIds.value.filter((item) => item !== id);
    } else {
        openIds.value = [...openIds.value, id];
    }
};

const allExpanded = computed(() => (
    filteredFaqs.value.length > 0 && filteredFaqs.value.every((item) => isOpen(item.id))
));

const toggleExpandAll = () => {
    if (allExpanded.value) {
        openIds.value = [];
    } else {
        openIds.value = filteredFaqs.value.map((item) => item.id);
    }
};
</script>

<template>
    <AppLayout
        title="Frequently Asked Questions"
        subtitle="Answers on borrowing requests, book returns, overdue fines, and your member account"
    >
        <Head title="FAQs" />

        <div class="space-y-5">
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="relative flex-1">
                        <svg
                            class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.75"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search questions (e.g. fine, return, approval, calendar)..."
                            class="w-full pl-10 pr-4 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-600"
                        />
                    </div>

                    <button
                        type="button"
                        class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer transition-colors shrink-0"
                        @click="toggleExpandAll"
                    >
                        {{ allExpanded ? 'Collapse All' : 'Expand All' }}
                    </button>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="cat in categories"
                        :key="cat.value"
                        type="button"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-medium cursor-pointer transition-colors border"
                        :class="
                            selectedCategory === cat.value
                                ? 'bg-[#0B1324] border-[#0B1324] text-white'
                                : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                        "
                        @click="selectedCategory = cat.value"
                    >
                        {{ cat.label }}
                    </button>
                </div>
            </div>

            <div class="space-y-3">
                <div
                    v-for="faq in filteredFaqs"
                    :key="faq.id"
                    class="bg-white rounded-xl border transition-colors overflow-hidden"
                    :class="isOpen(faq.id) ? 'border-sky-300 shadow-sm' : 'border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)]'"
                >
                    <button
                        type="button"
                        class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 cursor-pointer hover:bg-slate-50/70 transition-colors"
                        @click="toggleItem(faq.id)"
                    >
                        <div class="space-y-1 min-w-0">
                            <span class="inline-block text-[10px] font-semibold uppercase tracking-wider text-sky-700 bg-sky-50 border border-sky-200 px-2 py-0.5 rounded-full">
                                {{ faq.categoryLabel }}
                            </span>
                            <h3 class="text-sm sm:text-base font-semibold text-slate-900">
                                {{ faq.question }}
                            </h3>
                        </div>

                        <svg
                            class="w-5 h-5 text-slate-400 shrink-0 transition-transform duration-200"
                            :class="isOpen(faq.id) ? 'rotate-180 text-sky-600' : ''"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.75"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>

                    <div
                        v-if="isOpen(faq.id)"
                        class="px-5 pb-4 pt-1 border-t border-slate-100 text-sm text-slate-600 leading-relaxed"
                    >
                        {{ faq.answer }}
                    </div>
                </div>

                <div
                    v-if="filteredFaqs.length === 0"
                    class="bg-white rounded-xl border border-slate-200/90 p-10 text-center"
                >
                    <div class="text-sm font-medium text-slate-700">No matching FAQs found</div>
                    <p class="text-xs text-slate-500 mt-1">
                        Try clearing your search filter or switching to "All Topics".
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Ready to manage your books?</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Jump straight to the catalog, your active loans, or your overdue fine summary.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        href="/client"
                        class="px-3.5 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 transition-colors"
                    >
                        Browse Catalog
                    </Link>
                    <Link
                        href="/client/borrowings"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        My Borrowings
                    </Link>
                    <Link
                        href="/client/fines"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        My Fines
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
