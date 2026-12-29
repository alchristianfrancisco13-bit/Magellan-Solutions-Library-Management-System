<script setup>
import { onBeforeUnmount, ref } from 'vue';

const props = defineProps({
    label: {
        type: String,
        default: 'Hold to delete',
    },
    holdingLabel: {
        type: String,
        default: 'Hold to confirm...',
    },
    duration: {
        type: Number,
        default: 850,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    menuItem: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['confirm']);

const progress = ref(0);
const isHolding = ref(false);
let rafId = null;
let startTime = 0;
let triggered = false;

const stopAnimation = () => {
    if (rafId !== null) {
        cancelAnimationFrame(rafId);
        rafId = null;
    }
};

const resetHold = () => {
    stopAnimation();
    isHolding.value = false;
    progress.value = 0;
    triggered = false;
};

const startHold = () => {
    if (props.disabled || isHolding.value) {
        return;
    }

    stopAnimation();
    isHolding.value = true;
    triggered = false;
    startTime = performance.now();

    const tick = (now) => {
        if (!isHolding.value) {
            return;
        }

        const elapsed = now - startTime;
        const pct = Math.min(100, (elapsed / props.duration) * 100);
        progress.value = pct;

        if (pct >= 100) {
            if (!triggered) {
                triggered = true;
                stopAnimation();
                isHolding.value = false;
                progress.value = 0;
                emit('confirm');
            }

            return;
        }

        rafId = requestAnimationFrame(tick);
    };

    rafId = requestAnimationFrame(tick);
};

const cancelHold = () => {
    if (!isHolding.value) {
        return;
    }

    resetHold();
};

onBeforeUnmount(() => {
    stopAnimation();
});
</script>

<template>
    <button
        type="button"
        :disabled="disabled"
        :aria-label="label"
        class="relative overflow-hidden select-none inline-flex items-center gap-1.5 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 border border-rose-200/80 dark:border-rose-400/30 font-semibold text-xs cursor-pointer transition-transform active:scale-[0.98] disabled:opacity-45 disabled:cursor-not-allowed"
        :class="menuItem ? 'w-full justify-start px-3 py-2' : 'justify-center px-4 py-2'"
        @pointerdown="startHold"
        @pointerup="cancelHold"
        @pointerleave="cancelHold"
        @pointercancel="cancelHold"
        @keydown.space.prevent="startHold"
        @keydown.enter.prevent="startHold"
        @keyup.space="cancelHold"
        @keyup.enter="cancelHold"
    >
        <span
            aria-hidden="true"
            class="absolute inset-y-0 left-0 bg-rose-200/85 dark:bg-rose-500/35 pointer-events-none"
            :class="isHolding ? '' : 'transition-[width] duration-150 ease-out'"
            :style="{ width: `${progress}%` }"
        />
        <svg class="relative z-10 w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"
            />
        </svg>
        <span class="relative z-10 truncate">{{ isHolding ? holdingLabel : label }}</span>
    </button>
</template>
