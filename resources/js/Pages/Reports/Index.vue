<script setup>
import { computed, reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

const props = defineProps({
    report: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        required: true,
    },
});

const filters = reactive({
    type: props.report.filters?.type ?? 'borrowings',
    status: props.report.filters?.status ?? 'all',
    from_date: props.report.filters?.from_date ?? '',
    to_date: props.report.filters?.to_date ?? '',
    category_id: props.report.filters?.category_id ?? '',
});

const reportTypes = [
    {
        value: 'borrowings',
        label: 'Borrowings & Returns',
        description: 'Loans, return confirmations, due dates, and fines',
    },
    {
        value: 'overdue',
        label: 'Overdue & Fines',
        description: 'Accruing overdue loans and recorded late fees',
    },
    {
        value: 'inventory',
        label: 'Catalog Inventory',
        description: 'Title counts, shelf locations, and copy stock',
    },
    {
        value: 'members',
        label: 'Library Members',
        description: 'Member standings, active loans, and fine totals',
    },
];

const statusOptions = computed(() => {
    if (filters.type === 'overdue') {
        return [
            { value: 'all', label: 'All Fines' },
            { value: 'accruing', label: 'Accruing Overdue' },
            { value: 'recorded', label: 'Recorded Return Fines' },
        ];
    }

    if (filters.type === 'inventory') {
        return [
            { value: 'all', label: 'All Holdings' },
            { value: 'available', label: 'Available Copies Only' },
            { value: 'out_of_stock', label: 'Out of Stock' },
        ];
    }

    if (filters.type === 'members') {
        return [
            { value: 'all', label: 'All Members' },
            { value: 'active', label: 'Active Only' },
            { value: 'suspended', label: 'Suspended Only' },
        ];
    }

    return [
        { value: 'all', label: 'All Statuses' },
        { value: 'pending', label: 'Pending Approval' },
        { value: 'borrowed', label: 'Borrowed' },
        { value: 'return_requested', label: 'Return Pending' },
        { value: 'overdue', label: 'Overdue' },
        { value: 'returned', label: 'Returned' },
        { value: 'rejected', label: 'Declined' },
    ];
});

const showDateFilters = computed(() => filters.type === 'borrowings' || filters.type === 'overdue');
const showCategoryFilter = computed(() => filters.type !== 'members');

const buildQueryParams = (extra = {}) => {
    const params = {
        type: filters.type,
        status: filters.status !== 'all' ? filters.status : undefined,
        from_date: showDateFilters.value && filters.from_date ? filters.from_date : undefined,
        to_date: showDateFilters.value && filters.to_date ? filters.to_date : undefined,
        category_id: showCategoryFilter.value && filters.category_id ? filters.category_id : undefined,
        ...extra,
    };

    return Object.fromEntries(
        Object.entries(params).filter(([, value]) => value !== undefined && value !== ''),
    );
};

const applyFilters = () => {
    router.get('/reports', buildQueryParams(), {
        preserveState: true,
        replace: true,
    });
};

const selectReportType = (type) => {
    filters.type = type;
    filters.status = 'all';
    if (type !== 'borrowings' && type !== 'overdue') {
        filters.from_date = '';
        filters.to_date = '';
    }
    if (type === 'members') {
        filters.category_id = '';
    }
    applyFilters();
};

const resetFilters = () => {
    filters.status = 'all';
    filters.from_date = '';
    filters.to_date = '';
    filters.category_id = '';
    applyFilters();
};

const pdfUrl = (inline = false) => {
    const query = new URLSearchParams(
        buildQueryParams(inline ? { disposition: 'inline' } : {}),
    ).toString();

    return query ? `/reports/pdf?${query}` : '/reports/pdf';
};

const csvUrl = () => {
    const query = new URLSearchParams(buildQueryParams()).toString();

    return query ? `/reports/csv?${query}` : '/reports/csv';
};
</script>

<template>
    <AppLayout
        title="Admin Reports (PDF)"
        subtitle="Filter library records, preview report tables, and export formatted PDF documents"
    >
        <Head title="Admin Reports" />

        <div class="space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <button
                    v-for="item in reportTypes"
                    :key="item.value"
                    type="button"
                    class="text-left rounded-xl border p-4 cursor-pointer transition-all"
                    :class="
                        filters.type === item.value
                            ? 'bg-[#0B1324] border-[#0B1324] text-white shadow-sm'
                            : 'bg-white border-slate-200/90 text-slate-900 hover:bg-slate-50'
                    "
                    @click="selectReportType(item.value)"
                >
                    <div class="text-sm font-semibold">{{ item.label }}</div>
                    <div
                        class="text-xs mt-1 leading-relaxed"
                        :class="filters.type === item.value ? 'text-slate-200' : 'text-slate-500'"
                    >
                        {{ item.description }}
                    </div>
                </button>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5 space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 flex-1">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1">
                                Filter Status
                            </label>
                            <select
                                v-model="filters.status"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                @change="applyFilters"
                            >
                                <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>

                        <div v-if="showCategoryFilter">
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1">
                                Category
                            </label>
                            <select
                                v-model="filters.category_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                @change="applyFilters"
                            >
                                <option value="">All Categories</option>
                                <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                                    {{ category.name }}
                                </option>
                            </select>
                        </div>

                        <div v-if="showDateFilters">
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1">
                                From Date
                            </label>
                            <input
                                v-model="filters.from_date"
                                type="date"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                @change="applyFilters"
                            />
                        </div>

                        <div v-if="showDateFilters">
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1">
                                To Date
                            </label>
                            <input
                                v-model="filters.to_date"
                                type="date"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                @change="applyFilters"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            type="button"
                            class="px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer transition-colors"
                            @click="resetFilters"
                        >
                            Reset
                        </button>

                        <a
                            :href="csvUrl()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-emerald-200 bg-emerald-50 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition-colors"
                        >
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0 1 12 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125M13.125 12h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125M20.625 12c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5M12 14.625v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 14.625c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m0 1.5v-1.5m0 0c0-.621.504-1.125 1.125-1.125m0 0h7.5" />
                            </svg>
                            <span>Export CSV (Excel)</span>
                        </a>

                        <a
                            :href="pdfUrl(true)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                        >
                            <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <span>Preview PDF</span>
                        </a>

                        <a
                            :href="pdfUrl(false)"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 transition-colors shadow-xs"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            <span>Download PDF</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    v-for="metric in report.metrics"
                    :key="metric.label"
                    class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4"
                >
                    <div class="text-xs font-medium text-slate-500">{{ metric.label }}</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ metric.value }}</div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200/80 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{{ report.title }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5">{{ report.subtitle }}</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 text-[11px] font-semibold text-sky-800 tabular-nums">
                        {{ report.rows.length }} {{ report.rows.length === 1 ? 'row' : 'rows' }} ready for PDF
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th v-for="col in report.columns" :key="col" class="px-5 py-3 whitespace-nowrap">
                                    {{ col }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="row in report.rows" :key="row.id" class="hover:bg-slate-50/70 transition-colors">
                                <td
                                    v-for="(cell, idx) in row.cells"
                                    :key="idx"
                                    class="px-5 py-3 text-xs text-slate-700"
                                    :class="idx === 0 ? 'font-medium text-slate-900' : ''"
                                >
                                    {{ cell }}
                                </td>
                            </tr>
                            <tr v-if="report.rows.length === 0">
                                <td :colspan="report.columns.length" class="px-5 py-10 text-center text-slate-500 text-xs">
                                    No records matched the selected report filters.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
