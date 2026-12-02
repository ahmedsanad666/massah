<script setup lang="ts">
import { inputClass } from '@/Components/Admin/Settings/fieldClasses';

defineProps<{
    id: string;
    icon: string;
    placeholder?: string;
    type?: 'text' | 'email' | 'url';
    error?: string;
}>();

const model = defineModel<string>({ required: true });
</script>

<template>
    <!-- WHY: URLs and emails are left-to-right, so the whole control is ltr and the icon sits on the left. -->
    <div class="relative" dir="ltr">
        <span
            class="material-symbols-outlined pointer-events-none absolute start-3.5 top-3 text-[20px] text-ink-muted"
            aria-hidden="true"
            >{{ icon }}</span
        >
        <input
            :id="id"
            v-model="model"
            :type="type ?? 'text'"
            :placeholder="placeholder"
            autocomplete="off"
            :class="[inputClass(error), 'ps-11']"
        />
    </div>
</template>
