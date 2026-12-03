<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AppDrawer from '@/Components/Shared/AppDrawer.vue';
import type { PermissionGroup, RoleFormData, RoleListItem } from '@/types';

const props = defineProps<{
    open: boolean;
    role: RoleListItem | null;
    permissionGroups: PermissionGroup[];
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm<RoleFormData>({
    name: '',
    permissions: [],
});

const isLocked = computed(() => props.role?.is_locked === true);
const title = computed(() => {
    if (isLocked.value) {
        return 'دور المشرف الأعلى';
    }

    return props.role ? 'تعديل الدور' : 'إضافة دور';
});

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        form.defaults({
            name: props.role?.name ?? '',
            permissions: props.role?.permissions
                ? [...props.role.permissions]
                : [],
        });
        form.reset();
        form.clearErrors();
    },
);

function toggle(name: string): void {
    if (isLocked.value) {
        return;
    }

    form.permissions = form.permissions.includes(name)
        ? form.permissions.filter((permission) => permission !== name)
        : [...form.permissions, name];
}

function submit(): void {
    if (isLocked.value) {
        return;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    };

    if (props.role) {
        form.put(
            `/admin/roles/${encodeURIComponent(props.role.name)}`,
            options,
        );

        return;
    }

    form.post('/admin/roles', options);
}

const inputClasses =
    'h-12 w-full rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none';
const labelClasses = 'text-body-sm font-semibold text-on-surface';
</script>

<template>
    <AppDrawer :open="open" :title="title" @close="emit('close')">
        <form
            id="role-form"
            class="flex flex-col gap-space-md"
            novalidate
            @submit.prevent="submit"
        >
            <div class="flex flex-col gap-1.5">
                <label for="role-name" :class="labelClasses">اسم الدور</label>
                <input
                    id="role-name"
                    v-model="form.name"
                    type="text"
                    :disabled="isLocked"
                    :class="[
                        inputClasses,
                        form.errors.name ? 'border-error' : 'border-sand-tint',
                        isLocked ? 'opacity-70' : '',
                    ]"
                />
                <p v-if="isLocked" class="text-body-sm text-ink-muted">
                    هذا الدور يمر من كل الصلاحيات ولا يمكن تعديل اسمه أو قائمة
                    صلاحياته.
                </p>
                <p
                    v-if="form.errors.name"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.name }}
                </p>
            </div>

            <fieldset class="flex flex-col gap-space-md">
                <legend :class="labelClasses">الصلاحيات</legend>
                <div
                    v-for="group in permissionGroups"
                    :key="group.key"
                    class="flex flex-col gap-2"
                >
                    <p
                        class="text-label-code-lg font-bold tracking-wider text-ink-muted uppercase"
                    >
                        {{ group.label }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="permission in group.permissions"
                            :key="permission.name"
                            class="flex items-center gap-2 rounded-full border border-sand-tint px-3 py-1.5 text-body-sm"
                            :class="isLocked ? 'opacity-70' : 'cursor-pointer'"
                        >
                            <input
                                type="checkbox"
                                class="h-4 w-4 accent-survey-orange"
                                :checked="
                                    isLocked ||
                                    form.permissions.includes(permission.name)
                                "
                                :disabled="isLocked"
                                @change="toggle(permission.name)"
                            />
                            <span>{{ permission.label }}</span>
                        </label>
                    </div>
                </div>
                <p
                    v-if="form.errors.permissions"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.permissions }}
                </p>
            </fieldset>
        </form>

        <template #footer>
            <button
                type="button"
                class="h-11 rounded px-5 text-body-sm font-semibold text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                @click="emit('close')"
            >
                {{ isLocked ? 'إغلاق' : 'إلغاء' }}
            </button>
            <button
                v-if="!isLocked"
                type="submit"
                form="role-form"
                class="h-11 min-w-28 rounded bg-survey-orange px-5 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'جارٍ الحفظ...' : 'حفظ' }}
            </button>
        </template>
    </AppDrawer>
</template>
