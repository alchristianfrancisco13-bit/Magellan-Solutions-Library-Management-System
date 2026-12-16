<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

const props = defineProps({
    settings: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    library_name: props.settings.library_name ?? 'Magellan Solutions Library',
    library_email: props.settings.library_email ?? 'library@magellan-solutions.com',
    library_phone: props.settings.library_phone ?? '',
    library_address: props.settings.library_address ?? '',
    library_hours: props.settings.library_hours ?? '',
    currency_symbol: props.settings.currency_symbol ?? '₱',
    daily_fine_rate: props.settings.daily_fine_rate ?? 1,
    max_active_borrowings: props.settings.max_active_borrowings ?? 3,
    default_loan_days: props.settings.default_loan_days ?? 3,
    max_renewals: props.settings.max_renewals ?? 2,
    default_renewal_days: props.settings.default_renewal_days ?? 7,
});

const submit = () => {
    form.put('/settings', {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout
        title="System Settings"
        subtitle="Configure borrowing limits, overdue fine rates, currency symbol, and library details"
    >
        <Head title="System Settings" />

        <form class="max-w-4xl space-y-6" @submit.prevent="submit">
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70">
                    <h2 class="text-sm font-semibold text-slate-900">Circulation Rules &amp; Penalties</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Applied immediately across client borrowing, renewals, fines, and PDF reports.</p>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                            Currency Symbol *
                        </label>
                        <select v-model="form.currency_symbol" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="₱">₱ — Philippine Peso (PHP)</option>
                            <option value="$">$ — US Dollar (USD)</option>
                        </select>
                        <div v-if="form.errors.currency_symbol" class="text-xs text-rose-700 mt-1">{{ form.errors.currency_symbol }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                            Daily Overdue Fine ({{ form.currency_symbol }}) *
                        </label>
                        <input
                            v-model.number="form.daily_fine_rate"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        <div v-if="form.errors.daily_fine_rate" class="text-xs text-rose-700 mt-1">{{ form.errors.daily_fine_rate }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                            Max Books per Member *
                        </label>
                        <input
                            v-model.number="form.max_active_borrowings"
                            type="number"
                            min="1"
                            max="20"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        <div v-if="form.errors.max_active_borrowings" class="text-xs text-rose-700 mt-1">{{ form.errors.max_active_borrowings }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                            Default Loan Days * (Max 3)
                        </label>
                        <input
                            v-model.number="form.default_loan_days"
                            type="number"
                            min="1"
                            max="3"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        <div v-if="form.errors.default_loan_days" class="text-xs text-rose-700 mt-1">{{ form.errors.default_loan_days }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                            Max Renewals per Loan *
                        </label>
                        <input
                            v-model.number="form.max_renewals"
                            type="number"
                            min="0"
                            max="10"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        <div v-if="form.errors.max_renewals" class="text-xs text-rose-700 mt-1">{{ form.errors.max_renewals }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                            Default Renewal Days *
                        </label>
                        <input
                            v-model.number="form.default_renewal_days"
                            type="number"
                            min="1"
                            max="30"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        <div v-if="form.errors.default_renewal_days" class="text-xs text-rose-700 mt-1">{{ form.errors.default_renewal_days }}</div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/70">
                    <h2 class="text-sm font-semibold text-slate-900">Library Contact &amp; Hours</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Displayed across the public catalog showcase and site footer.</p>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Library Name *</label>
                        <input v-model="form.library_name" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Contact Email *</label>
                        <input v-model="form.library_email" type="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Phone *</label>
                        <input v-model="form.library_phone" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Operating Hours *</label>
                        <input v-model="form.library_hours" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Address / Location *</label>
                        <input v-model="form.library_address" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="px-5 py-2.5 rounded-lg bg-[#0B1324] text-white text-xs font-semibold uppercase tracking-wide hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                >
                    Save System Settings
                </button>
            </div>
        </form>
    </AppLayout>
</template>
