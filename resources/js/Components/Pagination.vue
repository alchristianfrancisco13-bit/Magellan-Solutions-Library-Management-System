<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <div v-if="links.length > 3" class="flex flex-wrap items-center justify-end gap-1.5 mt-5">
        <template v-for="(link, index) in links" :key="index">
            <span
                v-if="!link.url"
                class="px-3 py-1.5 text-xs font-medium rounded-md border border-slate-200/80 text-slate-400 bg-white"
                v-html="link.label"
            />
            <Link
                v-else
                :href="link.url"
                preserve-scroll
                class="px-3 py-1.5 text-xs font-medium rounded-md border transition-colors shadow-[0_1px_1px_rgba(15,23,42,0.03)]"
                :class="
                    link.active
                        ? 'border-[#0B1324] bg-[#0B1324] text-white'
                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-300'
                "
                v-html="link.label"
            />
        </template>
    </div>
</template>
