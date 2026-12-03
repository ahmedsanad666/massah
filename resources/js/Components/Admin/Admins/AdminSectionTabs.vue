<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { usePermissions } from '@/Composables/usePermissions';

defineProps<{
    current: 'admins' | 'roles';
}>();

const { can } = usePermissions();

const tabClasses = (active: boolean): string =>
    active
        ? 'border-survey-orange text-survey-orange'
        : 'border-transparent text-ink-muted hover:text-ink';
</script>

<template>
    <nav
        class="flex gap-1 border-b border-sand-tint"
        aria-label="أقسام المشرفين"
    >
        <Link
            v-if="can('admins.view')"
            href="/admin/admins"
            class="border-b-2 px-4 py-2.5 text-body-sm font-semibold transition-colors"
            :class="tabClasses(current === 'admins')"
        >
            المشرفون
        </Link>
        <Link
            v-if="can('roles.manage')"
            href="/admin/roles"
            class="border-b-2 px-4 py-2.5 text-body-sm font-semibold transition-colors"
            :class="tabClasses(current === 'roles')"
        >
            الأدوار
        </Link>
    </nav>
</template>
