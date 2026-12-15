import { computed, onMounted, ref } from 'vue';

const STORAGE_KEY = 'magellan-theme';
const theme = ref('light');
let initialized = false;

const applyTheme = (mode) => {
    const resolved = mode === 'dark' ? 'dark' : 'light';
    theme.value = resolved;

    if (typeof document !== 'undefined') {
        const root = document.documentElement;
        root.classList.toggle('dark', resolved === 'dark');
        root.dataset.theme = resolved;
        root.style.colorScheme = resolved;
    }

    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(STORAGE_KEY, resolved);
        } catch {
            // Ignore storage errors in restricted browsing contexts.
        }
    }
};

const syncFromDomOrStorage = () => {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        if (saved === 'dark' || saved === 'light') {
            applyTheme(saved);

            return;
        }
    } catch {
        // Ignore storage read errors.
    }

    const prefersDark = document.documentElement.classList.contains('dark');
    applyTheme(prefersDark ? 'dark' : 'light');
};

export function useTheme() {
    onMounted(() => {
        if (!initialized) {
            initialized = true;
            syncFromDomOrStorage();
        }
    });

    if (typeof document !== 'undefined' && !initialized) {
        syncFromDomOrStorage();
    }

    const isDark = computed(() => theme.value === 'dark');

    const toggleTheme = () => {
        applyTheme(theme.value === 'dark' ? 'light' : 'dark');
    };

    const setTheme = (mode) => {
        applyTheme(mode);
    };

    return {
        theme,
        isDark,
        toggleTheme,
        setTheme,
    };
}
