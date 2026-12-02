<script setup lang="ts">
import { ref, watch } from 'vue';
import { controlClass } from '@/Components/Admin/Settings/fieldClasses';

defineProps<{
    id: string;
    placeholder?: string;
    error?: string;
}>();

// The stored value is one international number such as +201001234567 (see UpdateSettingsRequest::PHONE_REGEX).
const model = defineModel<string>({ required: true });

const dialCodes: { code: string; label: string }[] = [
    { code: '+20', label: 'EG +20' },
    { code: '+966', label: 'SA +966' },
    { code: '+971', label: 'AE +971' },
    { code: '+965', label: 'KW +965' },
    { code: '+974', label: 'QA +974' },
    { code: '+973', label: 'BH +973' },
    { code: '+968', label: 'OM +968' },
    { code: '+962', label: 'JO +962' },
    { code: '+218', label: 'LY +218' },
    { code: '+249', label: 'SD +249' },
    { code: '+90', label: 'TR +90' },
];

const DEFAULT_DIAL = '+20';

function parse(value: string): { dial: string; digits: string } {
    // Longest code first, so +966 is never read as a shorter code.
    const match = [...dialCodes]
        .sort((a, b) => b.code.length - a.code.length)
        .find((entry) => value.startsWith(entry.code));

    if (!match) {
        return { dial: DEFAULT_DIAL, digits: value.replace(/\D/g, '') };
    }

    return { dial: match.code, digits: value.slice(match.code.length) };
}

const initial = parse(model.value);
const dial = ref(initial.dial);
const digits = ref(initial.digits);

function compose(): string {
    return digits.value ? `${dial.value}${digits.value}` : '';
}

function update(): void {
    // Keep digits only and drop leading zeros: 0100... becomes 100... after the country code.
    digits.value = digits.value.replace(/\D/g, '').replace(/^0+/, '');
    model.value = compose();
}

// The page resets the form after a save, so follow outside changes too.
watch(model, (value) => {
    if (value === compose()) {
        return;
    }

    const next = parse(value);
    dial.value = next.dial;
    digits.value = next.digits;
});
</script>

<template>
    <!-- WHY: Numbers read left to right, so the code select stays on the left in an RTL page. -->
    <div class="flex" dir="ltr">
        <select
            :id="`${id}-dial`"
            v-model="dial"
            aria-label="رمز الدولة"
            :class="[
                controlClass(error),
                'w-32 shrink-0 rounded-e-none border-e-0',
            ]"
            @change="update"
        >
            <option
                v-for="entry in dialCodes"
                :key="entry.code"
                :value="entry.code"
            >
                {{ entry.label }}
            </option>
        </select>
        <input
            :id="id"
            v-model="digits"
            type="tel"
            inputmode="tel"
            autocomplete="off"
            :placeholder="placeholder"
            :class="[controlClass(error), 'min-w-0 flex-1 rounded-s-none']"
            @input="update"
        />
    </div>
</template>
