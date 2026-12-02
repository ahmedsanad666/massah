// Shared look for every settings input, so the page and the field components stay identical.
// WHY: width and height are NOT part of the base. A control next to another one (the phone
// code select) sets its own width, and a textarea sets its own height, without fighting utilities.
const base =
    'rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none';

function border(error?: string): string {
    return error ? 'border-error' : 'border-sand-tint';
}

// Single-line control without a width (used inside the phone field).
export function controlClass(error?: string): string[] {
    return ['h-12', base, border(error)];
}

export function inputClass(error?: string): string[] {
    return ['w-full', ...controlClass(error)];
}

export function textareaClass(error?: string): string[] {
    return [
        'w-full',
        'min-h-28 resize-y py-3 leading-relaxed',
        base,
        border(error),
    ];
}
