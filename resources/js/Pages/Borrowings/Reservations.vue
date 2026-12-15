<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pagination from '../../Components/Pagination.vue';

const props = defineProps({
    reservations: {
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

const status = ref(props.filters.status ?? 'all');
const search = ref(props.filters.search ?? '');

const applyFilters = () => {
    router.get(
        '/reservations',
        {
            status: status.value !== 'all' ? status.value : undefined,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const setStatus = (val) => {
    status.value = val;
    applyFilters();
};

const notifyMember = (id) => {
    router.post(`/reservations/${id}/notify`, {}, { preserveScroll: true });
};

const cancelReservation = (id) => {
    if (!window.confirm('Cancel this waitlist reservation?')) {
        return;
    }

    router.patch(`/reservations/${id}/cancel`, {}, { preserveScroll: true });
};
</script>

<template>
    <AppLayout
        title="Waitlist & Reservations"
        subtitle="Manage client reservations for unavailable books and notify queued members"
    >
        <Head title="Waitlist Queue" />

        <div class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 p-4">
                    <div class="text-xs font-medium text-slate-500">Waiting in Queue</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">{{ summary.waitingCount }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 p-4">
                    <div class="text-xs font-medium text-slate-500">Notified (Ready)</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ summary.notifiedCount }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 p-4">
                    <div class="text-xs font-medium text-slate-500">Fulfilled</div>
                    <div class="mt-2 text-2xl font-bold text-sky-700 tabular-nums">{{ summary.fulfilledCount }}</div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="tab in [
                            { label: 'All', value: 'all' },
                            { label: 'Waiting', value: 'waiting' },
                            { label: 'Notified', value: 'notified' },
                            { label: 'Fulfilled', value: 'fulfilled' },
                            { label: 'Cancelled', value: 'cancelled' },
                        ]"
                        :key="tab.value"
                        type="button"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-medium cursor-pointer transition-colors border"
                        :class="
                            status === tab.value
                                ? 'bg-[#0B1324] border-[#0B1324] text-white'
                                : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                        "
                        @click="setStatus(tab.value)"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <form class="flex gap-2 w-full lg:w-72" @submit.prevent="applyFilters">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search book or member..."
                        class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                    />
                    <button
                        type="submit"
                        class="px-3.5 py-1.5 rounded-lg bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800 cursor-pointer"
                    >
                        Search
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Book</th>
                                <th class="px-5 py-3">Member</th>
                                <th class="px-5 py-3">Availability</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Reserved Date</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="item in reservations.data" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <Link :href="`/books/${item.book_id}`" class="font-medium text-slate-900 hover:text-sky-700 hover:underline">
                                        {{ item.book_title }}
                                    </Link>
                                    <div class="font-mono text-xs text-slate-500">{{ item.book_isbn }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <Link :href="`/members/${item.member_id}`" class="font-medium text-slate-800 hover:underline">
                                        {{ item.member_name }}
                                    </Link>
                                    <div class="font-mono text-xs text-slate-500">{{ item.member_code }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs tabular-nums">
                                    {{ item.available_copies }} / {{ item.total_copies }} available
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        v-if="item.status === 'waiting'"
                                        class="px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        Waiting
                                    </span>
                                    <span
                                        v-else-if="item.status === 'notified'"
                                        class="px-2.5 py-0.5 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium"
                                    >
                                        Notified
                                    </span>
                                    <span
                                        v-else-if="item.status === 'fulfilled'"
                                        class="px-2.5 py-0.5 rounded-full border border-sky-200 bg-sky-50 text-sky-800 text-xs font-medium"
                                    >
                                        Fulfilled
                                    </span>
                                    <span
                                        v-else
                                        class="px-2.5 py-0.5 rounded-full border border-slate-200 bg-slate-100 text-slate-600 text-xs font-medium"
                                    >
                                        Cancelled
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 tabular-nums">{{ item.created_at }}</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    <button
                                        v-if="item.status === 'waiting' && item.available_copies > 0"
                                        type="button"
                                        class="px-3 py-1 rounded-md bg-emerald-700 text-white text-xs font-medium hover:bg-emerald-800 cursor-pointer"
                                        @click="notifyMember(item.id)"
                                    >
                                        Notify Ready
                                    </button>
                                    <button
                                        v-if="item.status === 'waiting' || item.status === 'notified'"
                                        type="button"
                                        class="px-3 py-1 rounded-md border border-rose-200 bg-rose-50 text-rose-700 text-xs font-medium hover:bg-rose-100 cursor-pointer"
                                        @click="cancelReservation(item.id)"
                                    >
                                        Cancel
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="reservations.data.length === 0">
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500 text-xs">
                                    No waitlist reservations found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="reservations.links" />
        </div>
    </AppLayout>
</template>
