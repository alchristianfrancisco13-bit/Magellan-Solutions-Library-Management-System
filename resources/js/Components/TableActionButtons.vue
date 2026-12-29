<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import HoldToDeleteButton from './HoldToDeleteButton.vue';

const props = defineProps({
    viewHref: {
        type: String,
        required: true,
    },
    viewLabel: {
        type: String,
        default: 'View',
    },
    editLabel: {
        type: String,
        default: 'Edit',
    },
    deleteLabel: {
        type: String,
        default: 'Delete',
    },
});

const emit = defineEmits(['edit', 'delete']);

const isOpen = ref(false);
const triggerRef = ref(null);
const menuRef = ref(null);
const menuStyle = ref({
    top: '0px',
    left: '0px',
});

const updatePosition = () => {
    if (!triggerRef.value || !menuRef.value) {
        return;
    }

    const triggerRect = triggerRef.value.getBoundingClientRect();
    const menuRect = menuRef.value.getBoundingClientRect();
    const margin = 8;
    const gap = 6;

    let left = triggerRect.right - menuRect.width;
    left = Math.max(margin, Math.min(left, window.innerWidth - menuRect.width - margin));

    let top = triggerRect.bottom + gap;
    if (top + menuRect.height > window.innerHeight - margin) {
        top = Math.max(margin, triggerRect.top - menuRect.height - gap);
    }

    menuStyle.value = {
        top: `${Math.round(top)}px`,
        left: `${Math.round(left)}px`,
    };
};

const closeMenu = () => {
    isOpen.value = false;
};

const toggleMenu = () => {
    if (isOpen.value) {
        closeMenu();

        return;
    }

    isOpen.value = true;
    nextTick(updatePosition);
};

const handleEdit = () => {
    closeMenu();
    emit('edit');
};

const handleDeleteConfirm = () => {
    closeMenu();
    emit('delete');
};

const handleDocumentClick = (event) => {
    if (!isOpen.value) {
        return;
    }

    const target = event.target;
    if (triggerRef.value?.contains(target) || menuRef.value?.contains(target)) {
        return;
    }

    closeMenu();
};

const handleKeydown = (event) => {
    if (event.key === 'Escape' && isOpen.value) {
        closeMenu();
    }
};

const handleViewportChange = () => {
    if (isOpen.value) {
        closeMenu();
    }
};

onMounted(() => {
    document.addEventListener('pointerdown', handleDocumentClick);
    document.addEventListener('keydown', handleKeydown);
    window.addEventListener('scroll', handleViewportChange, true);
    window.addEventListener('resize', handleViewportChange);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', handleDocumentClick);
    document.removeEventListener('keydown', handleKeydown);
    window.removeEventListener('scroll', handleViewportChange, true);
    window.removeEventListener('resize', handleViewportChange);
});
</script>

<template>
    <div class="inline-flex items-center justify-end">
        <button
            ref="triggerRef"
            type="button"
            aria-haspopup="menu"
            :aria-expanded="isOpen"
            aria-label="More actions"
            class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-slate-100/90 hover:bg-slate-200/80 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer active:scale-[0.96]"
            @click="toggleMenu"
        >
            <svg class="w-4.5 h-4.5" fill="currentColor" viewBox="0 0 24 24">
                <circle cx="6" cy="12" r="1.75" />
                <circle cx="12" cy="12" r="1.75" />
                <circle cx="18" cy="12" r="1.75" />
            </svg>
        </button>

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-if="isOpen"
                    ref="menuRef"
                    role="menu"
                    :style="menuStyle"
                    class="fixed z-[70] w-44 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 shadow-[0_12px_32px_rgba(15,23,42,0.12)] p-1.5 space-y-0.5 origin-top-right"
                >
                    <Link
                        :href="viewHref"
                        role="menuitem"
                        class="flex items-center gap-2 w-full px-3 py-2 rounded-xl text-xs font-medium text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        @click="closeMenu"
                    >
                        <svg class="w-3.5 h-3.5 text-sky-600 dark:text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"
                            />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <span class="truncate">{{ viewLabel }}</span>
                    </Link>

                    <button
                        type="button"
                        role="menuitem"
                        class="flex items-center gap-2 w-full px-3 py-2 rounded-xl text-xs font-medium text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer text-left"
                        @click="handleEdit"
                    >
                        <svg class="w-3.5 h-3.5 text-slate-600 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"
                            />
                        </svg>
                        <span class="truncate">{{ editLabel }}</span>
                    </button>

                    <div class="my-1 border-t border-slate-100 dark:border-slate-800" />

                    <HoldToDeleteButton
                        menu-item
                        label="Hold to delete"
                        holding-label="Keep holding..."
                        @confirm="handleDeleteConfirm"
                    />
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
