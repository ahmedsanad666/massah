// MODULE: Core (frontend shared helpers)
// WHY: One place decides how numbers and dates look, so every page stays consistent
// and a future format change is a one-file edit instead of a hunt through components.

// "-u-nu-latn" keeps Arabic wording (month names, AM/PM) but forces Latin digits (0-9).
const LOCALE = 'ar-EG-u-nu-latn';

const numberFormatter = new Intl.NumberFormat(LOCALE);
const dayMonthFormatter = new Intl.DateTimeFormat(LOCALE, {
    day: 'numeric',
    month: 'long',
});
const dayMonthYearFormatter = new Intl.DateTimeFormat(LOCALE, {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});
const timeFormatter = new Intl.DateTimeFormat(LOCALE, {
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
});

export interface FormatDateOptions {
    /** Append the time, e.g. "3 نوفمبر، 2:30 م". Default: false. */
    withTime?: boolean;
    /** Append the year, e.g. "3 نوفمبر 2026". Default: false. */
    withYear?: boolean;
}

/** Keeps digits only and turns Arabic-Indic digits typed by the user into Latin ones. */
export function toLatinDigits(value: string): string {
    return value
        .replace(/[\u0660-\u0669]/g, (digit) =>
            String(digit.charCodeAt(0) - 0x0660),
        )
        .replace(/\D/g, '');
}

/** Formats a number with Latin digits: 12345 -> "12,345". */
export function formatNumber(value: number): string {
    return numberFormatter.format(value);
}

/**
 * Formats a date as "3 نوفمبر" / "1 أبريل" (Latin digits).
 * Returns "—" for empty or invalid input so templates never show "Invalid Date".
 */
export function formatDate(
    value: string | number | Date | null | undefined,
    { withTime = false, withYear = false }: FormatDateOptions = {},
): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const date = value instanceof Date ? value : new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    const day = (withYear ? dayMonthYearFormatter : dayMonthFormatter).format(
        date,
    );

    return withTime ? `${day}، ${timeFormatter.format(date)}` : day;
}
