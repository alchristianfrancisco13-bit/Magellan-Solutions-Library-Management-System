<script setup>
import { onMounted, ref, watch } from 'vue';
import QRCode from 'qrcode';

const props = defineProps({
    value: {
        type: String,
        required: true,
    },
    size: {
        type: Number,
        default: 120,
    },
    label: {
        type: String,
        default: '',
    },
    downloadName: {
        type: String,
        default: '',
    },
});

const dataUrl = ref('');

const generate = async () => {
    if (!props.value) {
        dataUrl.value = '';

        return;
    }

    try {
        dataUrl.value = await QRCode.toDataURL(props.value, {
            width: props.size * 2,
            margin: 1,
            color: {
                dark: '#0f172a',
                light: '#ffffff',
            },
        });
    } catch {
        dataUrl.value = '';
    }
};

onMounted(generate);
watch(() => props.value, generate);
</script>

<template>
    <div class="inline-flex flex-col items-center gap-1.5">
        <div class="p-2 rounded-lg border border-slate-200 bg-white logo-surface inline-flex items-center justify-center">
            <img
                v-if="dataUrl"
                :src="dataUrl"
                :alt="label || value"
                :style="{ width: `${size}px`, height: `${size}px` }"
                class="block"
            />
        </div>
        <span v-if="label" class="font-mono text-[11px] text-slate-500">{{ label }}</span>
        <a
            v-if="dataUrl && downloadName"
            :href="dataUrl"
            :download="`${downloadName}.png`"
            class="text-[11px] font-semibold text-sky-700 hover:underline"
        >
            Download QR
        </a>
    </div>
</template>
