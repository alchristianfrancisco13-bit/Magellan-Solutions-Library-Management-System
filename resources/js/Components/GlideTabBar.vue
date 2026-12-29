<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    tabs: {
        type: Array,
        required: true,
    },
    modelValue: {
        type: String,
        required: true,
    },
});

const emit = defineEmits(['update:modelValue']);

const containerRef = ref(null);
const buttonRefs = ref({});
const pillStyle = ref({
    opacity: 0,
    width: '0px',
    height: '0px',
    transform: 'translate3d(0px, 0px, 0px)',
});

const setButtonRef = (value, el) => {
    if (el) {
        buttonRefs.value[value] = el;
    } else {
        delete buttonRefs.value[value];
    }
};

const measureActive = () => {
    const activeButton = buttonRefs.value[props.modelValue];
    if (!activeButton || !containerRef.value) {
        pillStyle.value = {
            ...pillStyle.value,
            opacity: 0,
        };

        return;
    }

    pillStyle.value = {
        opacity: 1,
        width: `${activeButton.offsetWidth}px`,
        height: `${activeButton.offsetHeight}px`,
        transform: `translate3d(${activeButton.offsetLeft}px, ${activeButton.offsetTop}px, 0px)`,
    };
};

const selectTab = (value) => {
    emit('update:modelValue', value);
};

watch(
    () => [props.modelValue, props.tabs],
    () => {
        nextTick(measureActive);
    },
    { deep: true },
);

onMounted(() => {
    nextTick(measureActive);
    window.addEventListener('resize', measureActive);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', measureActive);
});
</script>

<template>
    <div
        ref="containerRef"
        role="tablist"
        class="relative inline-flex flex-wrap items-center gap-0.5 p-1 rounded-full bg-slate-100/90 dark:bg-slate-800/90 border border-slate-200/70 dark:border-slate-700/70"
    >
        <div
            aria-hidden="true"
            class="absolute top-0 left-0 rounded-full bg-white dark:bg-slate-900 shadow-[0_1px_3px_rgba(15,23,42,0.12)] pointer-events-none transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
            :style="pillStyle"
        />

        <button
            v-for="tab in tabs"
            :key="tab.value"
            :ref="(el) => setButtonRef(tab.value, el)"
            type="button"
            role="tab"
            :aria-selected="modelValue === tab.value"
            class="relative z-10 inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs cursor-pointer transition-colors"
            :class="
                modelValue === tab.value
                    ? 'text-slate-950 dark:text-white font-semibold'
                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 font-medium'
            "
            @click="selectTab(tab.value)"
        >
            <span>{{ tab.label }}</span>
            <span
                v-if="tab.count > 0"
                class="px-1.5 py-0.2 rounded-full text-[10px] font-semibold tabular-nums"
                :class="
                    modelValue === tab.value
                        ? 'bg-amber-400 text-slate-900'
                        : 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'
                "
            >
                {{ tab.count }}
            </span>
        </button>
    </div>
</template>
