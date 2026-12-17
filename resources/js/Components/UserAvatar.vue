<script setup>
import { computed } from 'vue';

const props = defineProps({
    src: {
        type: String,
        default: null,
    },
    name: {
        type: String,
        default: 'User',
    },
    size: {
        type: String,
        default: 'md',
    },
});

const initials = computed(() => {
    const parts = (props.name || 'U').trim().split(/\s+/);

    return parts
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('') || 'U';
});

const sizeClasses = computed(() => {
    if (props.size === 'lg') {
        return 'w-16 h-16 text-lg';
    }
    if (props.size === 'sm') {
        return 'w-8 h-8 text-[11px]';
    }

    return 'w-10 h-10 text-xs';
});
</script>

<template>
    <div
        class="rounded-full border border-slate-200 bg-sky-500/15 text-sky-700 font-semibold flex items-center justify-center shrink-0 overflow-hidden select-none"
        :class="sizeClasses"
    >
        <img
            v-if="src"
            :src="src"
            :alt="name"
            class="w-full h-full object-cover"
        />
        <span v-else>{{ initials }}</span>
    </div>
</template>
