/**
 * Format a JavaScript Date in the user's local timezone as YYYY-MM-DD.
 */
export const formatLocalIsoDate = (date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
};

/**
 * Parse a YYYY-MM-DD string as a local midnight Date.
 */
export const parseLocalIsoDate = (iso) => {
    const [year, month, day] = iso.split('-').map(Number);

    return new Date(year, month - 1, day);
};

/**
 * Return today's local date formatted as YYYY-MM-DD.
 */
export const todayIso = () => formatLocalIsoDate(new Date());

/**
 * Add days to a YYYY-MM-DD local date string without UTC timezone shift.
 */
export const addDaysIso = (iso, days) => {
    if (!iso) {
        return '';
    }

    const base = parseLocalIsoDate(iso);
    base.setDate(base.getDate() + days);

    return formatLocalIsoDate(base);
};
