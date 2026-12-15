<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const search = ref(props.filters.search ?? '');
const subjectType = ref(props.filters.subject_type ?? 'all');
const action = ref(props.filters.action ?? 'all');

const applyFilters = () => {
    router.get(
        '/activity-logs',
        {
            search: search.value || undefined,
            subject_type: subjectType.value !== 'all' ? subjectType.value : undefined,
            action: action.value !== 'all' ? action.value : undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    subjectType.value = 'all';
    action.value = 'all';
    applyFilters();
};
</script>

<template>
    <AppLayout
        title="Activity & Audit Log"
        subtitle="Audit trail of books, members, categories, renewals, and fine payments"
    >
        <Head title="Activity Log" />

        <div class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Total Audit Events</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ summary.totalLogs }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Today's Events</div>
                    <div class="mt-2 text-2xl font-bold text-sky-700 tabular-nums">{{ summary.todayLogs }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Book Changes</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ summary.bookLogs }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Member Changes</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">{{ summary.memberLogs }}</div>
                </div>
            </div>

            <form
                class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 grid grid-cols-1 md:grid-cols-4 gap-3"
                @submit.prevent="applyFilters"
            >
                <input
                    v-model="search"
                    type="text"
                    placeholder="Search actor, subject, or details..."
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                />

                <select
                    v-model="subjectType"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    @change="applyFilters"
                >
                    <option value="all">All Subjects</option>
                    <option value="Book">Books</option>
                    <option value="Member">Members</option>
                    <option value="Borrowing">Borrowings &amp; Fines</option>
                    <option value="Category">Categories</option>
                </select>

                <select
                    v-model="action"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    @change="applyFilters"
                >
                    <option value="all">All Actions</option>
                    <option value="created">Created / Added</option>
                    <option value="updated">Updated / Edited</option>
                    <option value="deleted">Deleted</option>
                    <option value="status_updated">Member Status Updated</option>
                    <option value="fine_paid">Fine Marked Paid</option>
                    <option value="renewal_approved">Renewal Approved</option>
                </select>

                <div class="flex gap-2">
                    <button
                        type="submit"
                        class="flex-1 px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer"
                    >
                        Filter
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
                        <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Timestamp</th>
                                <th class="px-5 py-3">Actor</th>
                                <th class="px-5 py-3">Action</th>
                                <th class="px-5 py-3">Subject</th>
                                <th class="px-5 py-3">Description</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                    <div>{{ log.created_at }}</div>
                                    <div class="text-[11px] text-slate-400">{{ log.created_ago }}</div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="text-xs font-semibold text-slate-900">{{ log.actor_name }}</div>
                                    <div class="text-[11px] text-slate-500 capitalize">{{ log.actor_role }}</div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full border text-[11px] font-semibold uppercase tracking-wide"
                                        :class="
                                            log.action === 'deleted'
                                                ? 'border-rose-200 bg-rose-50 text-rose-800'
                                                : log.action === 'created' || log.action === 'fine_paid' || log.action === 'renewal_approved'
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                    : 'border-sky-200 bg-sky-50 text-sky-800'
                                        "
                                    >
                                        {{ log.action.replace('_', ' ') }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                    <div class="font-semibold text-slate-800">{{ log.subject_label }}</div>
                                    <div class="text-[11px] text-slate-500">{{ log.subject_type }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-700 leading-relaxed">
                                    {{ log.description }}
                                </td>
                            </tr>
                            <tr v-if="logs.data.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500 text-xs">
                                    No activity log entries recorded yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="logs.links" />
        </div>
    </AppLayout>
</template>
