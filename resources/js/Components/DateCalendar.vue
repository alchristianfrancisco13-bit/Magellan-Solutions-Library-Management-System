<script setup>
import { computed, ref, watch } from 'vue';
import { addDaysIso, formatLocalIsoDate, parseLocalIsoDate, todayIso } from '../utils/date';

const props = defineProps({
    borrowedAt: {
        type: String,
        required: true,
    },
    dueAt: {
        type: String,
        required: true,
    },
    minDate: {
        type: String,
        default: () => todayIso(),
    },
    maxDays: {
        type: Number,
        default: 3,
    },
});

const emit = defineEmits(['update:borrowedAt', 'update:dueAt']);

const activeSelection = ref('due');

const initialDate = props.borrowedAt ? parseLocalIsoDate(props.borrowedAt) : new Date();
const viewYear = ref(initialDate.getFullYear());
const viewMonth = ref(initialDate.getMonth());

watch(
    () => props.borrowedAt,
    (newVal) => {
        if (!newVal) {
            return;
        }

        const parsed = parseLocalIsoDate(newVal);
        viewYear.value = parsed.getFullYear();
        viewMonth.value = parsed.getMonth();
    },
);

const monthLabel = computed(() =>
    new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric' }).format(
        new Date(viewYear.value, viewMonth.value, 1),
    ),
);

const weekDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const maxDueDateIso = computed(() => {
    if (!props.maxDays || props.maxDays <= 0 || !props.borrowedAt) {
        return null;
    }

    return addDaysIso(props.borrowedAt, props.maxDays);
});

const durationPresets = computed(() => {
    const limit = props.maxDays > 0 ? props.maxDays : 30;
    const basePresets = limit <= 3 ? [1, 2, 3] : [3, 7, 14, 30];

    return basePresets.filter((days) => days <= limit);
});

const calendarDays = computed(() => {
    const firstDayOfMonth = new Date(viewYear.value, viewMonth.value, 1);
    const startWeekday = firstDayOfMonth.getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();

    const cells = [];

    for (let i = 0; i < startWeekday; i++) {
        cells.push(null);
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const dateObj = new Date(viewYear.value, viewMonth.value, day);
        const iso = formatLocalIsoDate(dateObj);
        const exceedsLimit = activeSelection.value === 'due' && maxDueDateIso.value && iso > maxDueDateIso.value;

        cells.push({
            day,
            iso,
            disabled: iso < props.minDate || Boolean(exceedsLimit),
            isBorrow: iso === props.borrowedAt,
            isDue: iso === props.dueAt,
            inRange: iso > props.borrowedAt && iso < props.dueAt,
            isToday: iso === props.minDate,
        });
    }

    return cells;
});

const prevMonth = () => {
    if (viewMonth.value === 0) {
        viewMonth.value = 11;
        viewYear.value -= 1;
    } else {
        viewMonth.value -= 1;
    }
};

const nextMonth = () => {
    if (viewMonth.value === 11) {
        viewMonth.value = 0;
        viewYear.value += 1;
    } else {
        viewMonth.value += 1;
    }
};

const selectDay = (cell) => {
    if (!cell || cell.disabled) {
        return;
    }

    if (activeSelection.value === 'borrow') {
        emit('update:borrowedAt', cell.iso);
        const limit = props.maxDays > 0 ? props.maxDays : 3;
        const maxAllowedIso = addDaysIso(cell.iso, limit);

        if (props.dueAt < cell.iso || (props.maxDays > 0 && props.dueAt > maxAllowedIso)) {
            emit('update:dueAt', maxAllowedIso);
        }
        activeSelection.value = 'due';

        return;
    }

    if (cell.iso < props.borrowedAt) {
        emit('update:borrowedAt', cell.iso);
        emit('update:dueAt', cell.iso);

        return;
    }

    if (maxDueDateIso.value && cell.iso > maxDueDateIso.value) {
        emit('update:dueAt', maxDueDateIso.value);

        return;
    }

    emit('update:dueAt', cell.iso);
};

const applyDurationDays = (days) => {
    const cappedDays = props.maxDays > 0 ? Math.min(days, props.maxDays) : days;
    emit('update:dueAt', addDaysIso(props.borrowedAt || props.minDate, cappedDays));
};
</script>

<template>
    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden">
        <div class="px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div class="flex gap-1">
                <button
                    type="button"
                    class="px-2.5 py-1 rounded text-[11px] font-medium cursor-pointer transition-colors border"
                    :class="
                        activeSelection === 'borrow'
                            ? 'bg-[#0B1324] border-[#0B1324] text-white'
                            : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'
                    "
                    @click="activeSelection = 'borrow'"
                >
                    Pick Borrow Date
                </button>
                <button
                    type="button"
                    class="px-2.5 py-1 rounded text-[11px] font-medium cursor-pointer transition-colors border"
                    :class="
                        activeSelection === 'due'
                            ? 'bg-[#0B1324] border-[#0B1324] text-white'
                            : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'
                    "
                    @click="activeSelection = 'due'"
                >
                    Pick Return Date
                </button>
            </div>

            <div class="flex items-center gap-1">
                <button
                    v-for="days in durationPresets"
                    :key="days"
                    type="button"
                    class="px-2 py-0.5 rounded border border-slate-200 bg-white text-[11px] font-medium text-slate-600 hover:bg-slate-100 cursor-pointer"
                    @click="applyDurationDays(days)"
                >
                    {{ days }}d
                </button>
            </div>
        </div>

        <div class="p-3.5">
            <div class="flex items-center justify-between mb-3">
                <button
                    type="button"
                    class="p-1.5 rounded-md border border-slate-200 text-slate-600 hover:bg-slate-50 cursor-pointer"
                    aria-label="Previous month"
                    @click="prevMonth"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                    </svg>
                </button>

                <div class="text-xs font-semibold text-slate-900">{{ monthLabel }}</div>

                <button
                    type="button"
                    class="p-1.5 rounded-md border border-slate-200 text-slate-600 hover:bg-slate-50 cursor-pointer"
                    aria-label="Next month"
                    @click="nextMonth"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            </div>

            <div class="grid grid-cols-7 gap-1 text-center mb-1">
                <div v-for="dayName in weekDays" :key="dayName" class="text-[10px] font-semibold uppercase text-slate-400 py-1">
                    {{ dayName }}
                </div>
            </div>

            <div class="grid grid-cols-7 gap-1">
                <template v-for="(cell, idx) in calendarDays" :key="idx">
                    <div v-if="!cell" class="h-8" />
                    <button
                        v-else
                        type="button"
                        :disabled="cell.disabled"
                        class="h-8 rounded-md text-xs font-medium transition-colors tabular-nums flex items-center justify-center relative"
                        :class="[
                            cell.disabled
                                ? 'text-slate-300 cursor-not-allowed'
                                : cell.isBorrow || cell.isDue
                                    ? 'bg-[#0B1324] text-white font-semibold cursor-pointer shadow-xs'
                                    : cell.inRange
                                        ? 'bg-amber-100/80 text-slate-900 hover:bg-amber-200/70 cursor-pointer'
                                        : cell.isToday
                                            ? 'border border-slate-400 text-slate-900 hover:bg-slate-100 cursor-pointer'
                                            : 'text-slate-700 hover:bg-slate-100 cursor-pointer',
                        ]"
                        @click="selectDay(cell)"
                    >
                        {{ cell.day }}
                    </button>
                </template>
            </div>

            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1">
                        <span class="w-2 h-2 rounded-xs bg-[#0B1324]" />
                        Borrow / Return
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="w-2 h-2 rounded-xs bg-amber-200" />
                        Loan Period
                    </span>
                </div>
                <span>Max {{ maxDays }} {{ maxDays === 1 ? 'day' : 'days' }} loan limit</span>
            </div>
        </div>
    </div>
</template>
