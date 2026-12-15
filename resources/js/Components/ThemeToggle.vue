<script setup>
import { useTheme } from '../composables/useTheme';

defineProps({
    compact: {
        type: Boolean,
        default: false,
    },
});

const { isDark, toggleTheme } = useTheme();
</script>

<template>
    <button
        type="button"
        class="inline-flex items-center gap-1.5 border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 cursor-pointer transition-colors font-semibold"
        :class="
            compact
                ? 'px-2.5 py-1.5 rounded-full text-[11px]'
                : 'px-2.5 py-2 rounded-lg text-xs font-medium'
        "
        :aria-label="isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
        :title="isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
        @click="toggleTheme"
    >
        <svg
            v-if="isDark"
            class="text-amber-400 shrink-0"
            :class="compact ? 'w-3.5 h-3.5' : 'w-4 h-4'"
            fill="none"
            stroke="currentColor"
            stroke-width="1.75"
            viewBox="0 0 24 24"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
        </svg>
        <svg
            v-else
            class="text-slate-600 shrink-0"
            :class="compact ? 'w-3.5 h-3.5' : 'w-4 h-4'"
            fill="none"
            stroke="currentColor"
            stroke-width="1.75"
            viewBox="0 0 24 24"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
        </svg>
        <span :class="compact ? '' : 'hidden md:inline'">{{ isDark ? 'Light' : 'Dark' }}</span>
    </button>
</template>
