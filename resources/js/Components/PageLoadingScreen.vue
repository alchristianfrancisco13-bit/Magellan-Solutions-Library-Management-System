<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { isLiveSyncReloading } from '../composables/useLiveSync';
import magellanIcon from '../../images/magellan-icon.png';

const visible = ref(true);
const progress = ref(0);

let activeVisit = false;
let rafId = null;
let trickleTimer = null;
let hideTimer = null;
let safetyTimer = null;
let removeStartListener = null;
let removeProgressListener = null;
let removeFinishListener = null;

const clearTimers = () => {
    if (rafId !== null) {
        cancelAnimationFrame(rafId);
        rafId = null;
    }

    if (trickleTimer !== null) {
        clearInterval(trickleTimer);
        trickleTimer = null;
    }

    if (hideTimer !== null) {
        clearTimeout(hideTimer);
        hideTimer = null;
    }

    if (safetyTimer !== null) {
        clearTimeout(safetyTimer);
        safetyTimer = null;
    }
};

const finishAndHide = (holdMs = 140) => {
    if (trickleTimer !== null) {
        clearInterval(trickleTimer);
        trickleTimer = null;
    }

    if (safetyTimer !== null) {
        clearTimeout(safetyTimer);
        safetyTimer = null;
    }

    progress.value = 100;
    activeVisit = false;

    if (hideTimer !== null) {
        clearTimeout(hideTimer);
    }

    hideTimer = setTimeout(() => {
        visible.value = false;
        hideTimer = null;
    }, holdMs);
};

const runInitialBoot = () => {
    const duration = 450;
    const startTime = performance.now();

    visible.value = true;
    progress.value = 0;

    const step = (now) => {
        if (activeVisit) {
            rafId = null;

            return;
        }

        const elapsed = now - startTime;
        const ratio = Math.min(1, elapsed / duration);
        const eased = 1 - Math.pow(1 - ratio, 3);
        progress.value = Math.min(100, Math.round(eased * 100));

        if (ratio < 1) {
            rafId = requestAnimationFrame(step);
        } else {
            rafId = null;
            finishAndHide(160);
        }
    };

    rafId = requestAnimationFrame(step);
};

const startNavigationLoader = () => {
    clearTimers();
    activeVisit = true;
    visible.value = true;
    progress.value = 8;

    trickleTimer = setInterval(() => {
        if (!activeVisit) {
            return;
        }

        if (progress.value < 88) {
            const remaining = 88 - progress.value;
            const bump = Math.max(1, Math.round(remaining * 0.14));
            progress.value = Math.min(88, progress.value + bump);
        }
    }, 110);

    safetyTimer = setTimeout(() => {
        finishAndHide(120);
    }, 8000);
};

const shouldTrackVisit = (visit) => {
    if (!visit || isLiveSyncReloading.value) {
        return false;
    }

    if (visit.prefetch) {
        return false;
    }

    if (String(visit.method || 'get').toLowerCase() !== 'get') {
        return false;
    }

    if (typeof window === 'undefined' || !visit.url) {
        return false;
    }

    try {
        const target = new URL(String(visit.url), window.location.origin);

        return target.pathname !== window.location.pathname;
    } catch {
        return false;
    }
};

onMounted(() => {
    runInitialBoot();

    removeStartListener = router.on('start', (event) => {
        const visit = event?.detail?.visit;
        if (shouldTrackVisit(visit)) {
            startNavigationLoader();
        }
    });

    removeProgressListener = router.on('progress', (event) => {
        if (!activeVisit) {
            return;
        }

        const pct = event?.detail?.progress?.percentage;
        if (typeof pct === 'number' && Number.isFinite(pct)) {
            progress.value = Math.max(progress.value, Math.min(94, Math.round(pct)));
        }
    });

    removeFinishListener = router.on('finish', () => {
        if (activeVisit) {
            finishAndHide(140);
        }
    });
});

onBeforeUnmount(() => {
    clearTimers();

    if (typeof removeStartListener === 'function') {
        removeStartListener();
    }

    if (typeof removeProgressListener === 'function') {
        removeProgressListener();
    }

    if (typeof removeFinishListener === 'function') {
        removeFinishListener();
    }
});
</script>

<template>
    <Transition
        enter-active-class="transition-opacity duration-150 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity duration-[220ms] ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="visible"
            role="status"
            aria-live="polite"
            aria-label="Loading page"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-white/95 dark:bg-[#060D1A]/95 backdrop-blur-md"
        >
            <div class="w-72 sm:w-80 flex flex-col items-center">
                <div class="w-11 h-11 rounded-2xl bg-white logo-surface border border-slate-200/80 shadow-sm p-2 flex items-center justify-center">
                    <img
                        :src="magellanIcon"
                        alt="Magellan Solutions Library"
                        class="w-full h-full object-contain"
                    />
                </div>

                <div class="mt-3 text-xs font-semibold tracking-tight text-slate-700 dark:text-slate-200">
                    Magellan Solutions Library
                </div>

                <div class="mt-5 w-full h-2 rounded-full bg-slate-200/80 dark:bg-slate-800 overflow-hidden">
                    <div
                        class="h-full rounded-full bg-[#111318] dark:bg-sky-400 transition-[width] duration-150 ease-out"
                        :style="{ width: `${progress}%` }"
                    />
                </div>

                <div class="mt-2 w-full flex justify-end">
                    <span class="text-xs font-medium tabular-nums text-slate-500 dark:text-slate-400">
                        {{ Math.round(progress) }}%
                    </span>
                </div>
            </div>
        </div>
    </Transition>
</template>
