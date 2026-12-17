<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import QrCode from '../../Components/QrCode.vue';
import MemberAccountModals from '../../Components/MemberAccountModals.vue';
import UserAvatar from '../../Components/UserAvatar.vue';
import { useCurrency } from '../../composables/useCurrency';

defineProps({
    member: {
        type: Object,
        required: true,
    },
    borrowings: {
        type: Array,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
});

const { formatCurrency } = useCurrency();
const passwordMember = ref(null);
const activationMember = ref(null);
const deletingMember = ref(null);
</script>

<template>
    <AppLayout
        :title="member.name"
        :subtitle="`Member ${member.member_code} · Borrowed Books & History`"
    >
        <Head :title="`${member.name} · Borrowings`" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    <Link
                        href="/borrowers"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-md border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-950 shadow-xs transition-colors"
                    >
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                        <span>Back to Book Borrowers</span>
                    </Link>

                    <Link
                        href="/members"
                        class="inline-flex items-center px-4 py-2 rounded-md border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        All Members
                    </Link>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <template v-if="!member.is_admin_account">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100 cursor-pointer transition-colors"
                            @click="passwordMember = member"
                        >
                            Change Password
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer transition-colors"
                            :class="
                                member.is_deactivated
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                    : 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100'
                            "
                            @click="activationMember = member"
                        >
                            {{ member.is_deactivated ? 'Reactivate Account' : 'Deactivate Account' }}
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer transition-colors"
                            @click="deletingMember = member"
                        >
                            Delete Account
                        </button>
                    </template>

                    <span
                        class="inline-flex items-center px-3 py-1 rounded-full border text-xs font-semibold capitalize"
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
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Total Loans</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ summary.totalLoans }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Currently Borrowed</div>
                    <div class="mt-2 text-2xl font-bold text-sky-700 tabular-nums">{{ summary.activeLoans }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Overdue Books</div>
                    <div
                        class="mt-2 text-2xl font-bold tabular-nums"
                        :class="summary.overdueLoans > 0 ? 'text-rose-700' : 'text-slate-900'"
                    >
                        {{ summary.overdueLoans }}
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Total Fines</div>
                    <div
                        class="mt-2 text-2xl font-bold tabular-nums"
                        :class="summary.totalFines > 0 ? 'text-rose-700' : 'text-slate-900'"
                    >
                        {{ formatCurrency(summary.totalFines) }}
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70">
                    <h2 class="text-sm font-semibold text-slate-900">Member Profile &amp; Library Pass</h2>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-12">
                    <div class="lg:col-span-9 divide-y divide-slate-200/80">
                        <div class="px-6 py-4 flex items-center gap-4">
                            <UserAvatar :src="member.avatar_url" :name="member.name" size="lg" />
                            <div>
                                <div class="text-base font-bold text-slate-900">{{ member.name }}</div>
                                <div class="text-xs font-mono text-slate-500 mt-0.5">{{ member.member_code }}</div>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px]">
                                    <span
                                        class="px-2 py-0.5 rounded border font-medium"
                                        :class="
                                            member.has_account
                                                ? 'border-sky-200 bg-sky-50 text-sky-700'
                                                : 'border-slate-200 bg-slate-100 text-slate-600'
                                        "
                                    >
                                        {{ member.has_account ? 'Portal Account Linked' : 'Directory Only' }}
                                    </span>
                                    <span
                                        v-if="member.has_account"
                                        class="px-2 py-0.5 rounded border font-medium"
                                        :class="
                                            member.email_verified
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                : 'border-amber-200 bg-amber-50 text-amber-700'
                                        "
                                    >
                                        {{ member.email_verified ? 'Email Verified' : 'Email Pending' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <dl class="divide-y divide-slate-200/80 text-sm grid grid-cols-1 md:grid-cols-2">
                            <div class="px-6 py-3.5">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email &amp; Phone</dt>
                                <dd class="mt-1 text-slate-700">{{ member.email }} · {{ member.phone || 'No phone on file' }}</dd>
                            </div>
                            <div class="px-6 py-3.5">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Joined &amp; Address</dt>
                                <dd class="mt-1 text-slate-700">{{ member.joined_at }} · {{ member.address || 'No address on file' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="lg:col-span-3 border-t lg:border-t-0 lg:border-l border-slate-200/80 p-4 flex items-center justify-center bg-slate-50/40">
                        <QrCode
                            :value="member.member_code"
                            :size="96"
                            :label="member.member_code"
                            :download-name="`member-${member.member_code}-qr.png`"
                        />
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Borrowed Books History</h2>
                    <Link
                        href="/borrowings"
                        class="text-xs font-semibold text-sky-700 hover:underline"
                    >
                        Manage in Borrowings &amp; Returns &rarr;
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Book</th>
                                <th class="px-5 py-3">Borrowed</th>
                                <th class="px-5 py-3">Due Date</th>
                                <th class="px-5 py-3">Returned</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Fine</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="item in borrowings" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <Link
                                        :href="`/books/${item.book_id}`"
                                        class="font-medium text-slate-900 hover:text-sky-700 hover:underline"
                                    >
                                        {{ item.book_title }}
                                    </Link>
                                    <div class="text-xs text-slate-500">
                                        {{ item.book_author }} · {{ item.book_isbn }}
                                    </div>
                                    <div
                                        v-if="item.notes"
                                        class="mt-1 text-xs text-amber-950 dark:text-amber-100 bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-400/35 rounded px-2 py-0.5 inline-block break-words max-w-xs"
                                    >
                                        Message: "{{ item.notes }}"
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 tabular-nums">{{ item.borrowed_at }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 tabular-nums">{{ item.due_at }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 tabular-nums">
                                    {{ item.returned_at || (item.return_requested_at ? `Requested ${item.return_requested_at}` : '—') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        v-if="item.status === 'pending'"
                                        class="px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        Pending Approval
                                    </span>
                                    <span
                                        v-else-if="item.status === 'return_requested'"
                                        class="px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        Return Pending
                                    </span>
                                    <span
                                        v-else-if="item.status === 'returned'"
                                        class="px-2.5 py-0.5 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium"
                                    >
                                        Returned
                                    </span>
                                    <span
                                        v-else-if="item.status === 'rejected'"
                                        class="px-2.5 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium"
                                    >
                                        Declined
                                    </span>
                                    <span
                                        v-else-if="item.is_overdue"
                                        class="px-2.5 py-0.5 rounded-full border border-rose-200 bg-rose-50 text-rose-800 text-xs font-medium"
                                    >
                                        Overdue
                                    </span>
                                    <span
                                        v-else
                                        class="px-2.5 py-0.5 rounded-full border border-sky-200 bg-sky-50 text-sky-800 text-xs font-medium"
                                    >
                                        Borrowed
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right tabular-nums">
                                    <span
                                        class="text-xs font-semibold"
                                        :class="item.fine > 0 ? 'text-rose-700' : 'text-slate-500'"
                                    >
                                        {{ formatCurrency(item.fine) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="borrowings.length === 0">
                                <td colspan="6" class="px-5 py-8 text-center text-slate-500 text-xs">
                                    This member has no borrowing records yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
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
    </AppLayout>
</template>
