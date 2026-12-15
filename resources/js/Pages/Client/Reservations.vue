<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

defineProps({
    reservations: {
        type: Array,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
});

const cancelReservation = (id) => {
    if (!window.confirm('Cancel this waitlist reservation?')) {
        return;
    }

    router.delete(`/client/reservations/${id}`, { preserveScroll: true });
};
</script>

<template>
    <AppLayout
        title="Waitlist & Reservations"
        subtitle="Track unavailable books you reserved and get notified when a copy returns"
    >
        <Head title="Reservations" />

        <div class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Waiting in Queue</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">{{ summary.waitingCount }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Ready to Borrow</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ summary.notifiedCount }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4">
                    <div class="text-xs font-medium text-slate-500">Fulfilled Reservations</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ summary.fulfilledCount }}</div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Book</th>
                                <th class="px-5 py-3">Reserved On</th>
                                <th class="px-5 py-3">Queue</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="item in reservations" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <Link
                                        :href="`/client/books/${item.book_id}`"
                                        class="font-medium text-slate-900 hover:text-sky-700 hover:underline"
                                    >
                                        {{ item.book_title }}
                                    </Link>
                                    <div class="text-xs text-slate-500">{{ item.book_author }} · {{ item.book_isbn }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 tabular-nums">{{ item.created_at }}</td>
                                <td class="px-5 py-3.5 text-xs font-semibold text-slate-700 tabular-nums">
                                    {{ item.queue_position ? `#${item.queue_position}` : '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span
                                        v-if="item.status === 'notified'"
                                        class="px-2.5 py-0.5 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs font-medium"
                                    >
                                        Available Now
                                    </span>
                                    <span
                                        v-else-if="item.status === 'waiting'"
                                        class="px-2.5 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-800 text-xs font-medium"
                                    >
                                        Waiting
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
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    <Link
                                        v-if="item.status === 'notified'"
                                        :href="`/client/books/${item.book_id}`"
                                        class="inline-flex px-3 py-1.5 rounded-md bg-[#0B1324] text-white text-xs font-medium hover:bg-slate-800"
                                    >
                                        Borrow Now
                                    </Link>
                                    <button
                                        v-if="item.status === 'waiting' || item.status === 'notified'"
                                        type="button"
                                        class="px-3 py-1.5 rounded-md border border-rose-200 bg-rose-50 text-rose-700 text-xs font-medium hover:bg-rose-100 cursor-pointer"
                                        @click="cancelReservation(item.id)"
                                    >
                                        Cancel
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="reservations.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500 text-xs">
                                    You have no book reservations yet. Reserve any out-of-stock book from the catalog!
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
