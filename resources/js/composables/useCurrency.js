import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function useCurrency() {
    const page = usePage();
    const currencySymbol = computed(() => page.props.librarySettings?.currency_symbol ?? '₱');

    const formatCurrency = (amount) => `${currencySymbol.value}${Number(amount ?? 0).toFixed(2)}`;

    return {
        currencySymbol,
        formatCurrency,
    };
}
