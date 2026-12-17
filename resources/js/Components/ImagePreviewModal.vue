<script setup>
import { onBeforeUnmount, onMounted } from 'vue';

const props = defineProps({
    src: {
        type: String,
        default: null,
    },
    title: {
        type: String,
        default: 'Image Preview',
    },
    subtitle: {
        type: String,
        default: '',
    },
    notes: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['close']);

const handleKeydown = (event) => {
    if (event.key === 'Escape' && props.src) {
        emit('close');
    }
};

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div
        v-if="src"
        data-modal-open="true"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4"
        @click.self="emit('close')"
    >
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-3xl w-full overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 bg-slate-50">
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base font-semibold text-slate-900 truncate">{{ title }}</h2>
                    <p v-if="subtitle" class="text-xs text-slate-500 truncate mt-0.5">{{ subtitle }}</p>
                </div>
                <button
                    type="button"
                    class="text-slate-500 hover:text-slate-800 text-xs font-semibold uppercase tracking-wide shrink-0 cursor-pointer"
                    @click="emit('close')"
                >
                    Close
                </button>
            </div>

            <div class="p-5 space-y-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 flex items-center justify-center max-h-[72vh] overflow-auto">
                    <img
                        :src="src"
                        :alt="title"
                        class="max-h-[66vh] w-auto max-w-full object-contain rounded"
                    />
                </div>

                <div
                    v-if="notes"
                    class="rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-xs text-slate-700"
                >
                    <span class="font-semibold">Note:</span> {{ notes }}
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                    <a
                        :href="src"
                        download
                        class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Download Image
                    </a>
                    <button
                        type="button"
                        class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 cursor-pointer"
                        @click="emit('close')"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
