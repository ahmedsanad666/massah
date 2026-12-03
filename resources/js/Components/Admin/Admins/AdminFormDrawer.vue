<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AppDrawer from '@/Components/Shared/AppDrawer.vue';
import type { AdminFormData, AdminListItem, AdminRoleOption } from '@/types';

const props = defineProps<{
    open: boolean;
    admin: AdminListItem | null;
    roleOptions: AdminRoleOption[];
    actorIsSuperAdmin: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm<AdminFormData>({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    is_active: true,
    roles: [],
});

const isEditing = computed(() => props.admin !== null);
const title = computed(() => (props.admin ? 'تعديل المشرف' : 'إضافة مشرف'));

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        form.defaults({
            name: props.admin?.name ?? '',
            email: props.admin?.email ?? '',
            password: '',
            password_confirmation: '',
            is_active: props.admin?.is_active ?? true,
            roles: props.admin?.roles ? [...props.admin.roles] : [],
        });
        form.reset();
        form.clearErrors();
    },
);

function roleLocked(role: AdminRoleOption): boolean {
    return role.is_locked && !props.actorIsSuperAdmin;
}

function toggleRole(role: AdminRoleOption): void {
    if (roleLocked(role)) {
        return;
    }

    form.roles = form.roles.includes(role.name)
        ? form.roles.filter((name) => name !== role.name)
        : [...form.roles, role.name];
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    };

    if (props.admin) {
        form.put(`/admin/admins/${props.admin.public_id}`, options);

        return;
    }

    form.post('/admin/admins', options);
}

const inputClasses =
    'h-12 w-full rounded border-[1.5px] bg-surface-container-low px-3.5 text-start text-body-md text-on-surface transition-colors placeholder:text-secondary/45 focus:border-survey-orange focus:bg-surface-container-lowest focus:ring-1 focus:ring-survey-orange focus:outline-none';
const labelClasses = 'text-body-sm font-semibold text-on-surface';
</script>

<template>
    <AppDrawer :open="open" :title="title" @close="emit('close')">
        <form
            id="admin-form"
            class="flex flex-col gap-space-md"
            novalidate
            @submit.prevent="submit"
        >
            <div class="flex flex-col gap-1.5">
                <label for="admin-name" :class="labelClasses">الاسم</label>
                <input
                    id="admin-name"
                    v-model="form.name"
                    type="text"
                    :class="[
                        inputClasses,
                        form.errors.name ? 'border-error' : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.name"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.name }}
                </p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="admin-email" :class="labelClasses">
                    البريد الإلكتروني
                </label>
                <input
                    id="admin-email"
                    v-model="form.email"
                    type="email"
                    dir="ltr"
                    :class="[
                        inputClasses,
                        form.errors.email ? 'border-error' : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.email"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.email }}
                </p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="admin-password" :class="labelClasses">
                    كلمة المرور
                </label>
                <input
                    id="admin-password"
                    v-model="form.password"
                    type="password"
                    dir="ltr"
                    autocomplete="new-password"
                    :placeholder="
                        isEditing ? 'اتركها فارغة للإبقاء على الحالية' : ''
                    "
                    :class="[
                        inputClasses,
                        form.errors.password
                            ? 'border-error'
                            : 'border-sand-tint',
                    ]"
                />
                <p
                    v-if="form.errors.password"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.password }}
                </p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="admin-password-confirmation" :class="labelClasses">
                    تأكيد كلمة المرور
                </label>
                <input
                    id="admin-password-confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    dir="ltr"
                    autocomplete="new-password"
                    :class="[inputClasses, 'border-sand-tint']"
                />
            </div>

            <fieldset class="flex flex-col gap-2">
                <legend :class="labelClasses">الأدوار</legend>
                <label
                    v-for="role in roleOptions"
                    :key="role.name"
                    class="flex items-center justify-between gap-3 rounded-md border-[1.5px] border-sand-tint px-3 py-2"
                    :class="roleLocked(role) ? 'opacity-70' : 'cursor-pointer'"
                >
                    <span class="text-body-sm text-ink">{{ role.name }}</span>
                    <input
                        type="checkbox"
                        class="h-4 w-4 accent-survey-orange"
                        :checked="form.roles.includes(role.name)"
                        :disabled="roleLocked(role)"
                        @change="toggleRole(role)"
                    />
                </label>
                <p
                    v-if="form.errors.roles"
                    role="alert"
                    class="text-body-sm text-error"
                >
                    {{ form.errors.roles }}
                </p>
            </fieldset>

            <div
                class="flex items-center justify-between rounded-md border-[1.5px] border-sand-tint bg-surface-container-low px-space-md py-3"
            >
                <div class="flex flex-col">
                    <span :class="labelClasses">مفعّل</span>
                    <span class="text-body-sm text-ink-muted">
                        المشرف الموقوف لا يستطيع تسجيل الدخول
                    </span>
                </div>
                <button
                    type="button"
                    role="switch"
                    :aria-checked="form.is_active"
                    aria-label="تفعيل المشرف"
                    class="relative h-6 w-11 shrink-0 rounded-full transition-colors"
                    :class="
                        form.is_active
                            ? 'bg-survey-orange'
                            : 'bg-outline-variant'
                    "
                    @click="form.is_active = !form.is_active"
                >
                    <span
                        class="absolute start-0.5 top-0.5 h-5 w-5 rounded-full bg-surface-container-lowest shadow-xs transition-transform"
                        :class="
                            form.is_active
                                ? 'ltr:translate-x-5 rtl:-translate-x-5'
                                : ''
                        "
                    />
                </button>
            </div>
        </form>

        <template #footer>
            <button
                type="button"
                class="h-11 rounded px-5 text-body-sm font-semibold text-ink-muted transition-colors hover:bg-surface-container hover:text-ink"
                @click="emit('close')"
            >
                إلغاء
            </button>
            <button
                type="submit"
                form="admin-form"
                class="h-11 min-w-28 rounded bg-survey-orange px-5 text-body-sm font-semibold text-white transition-colors hover:bg-survey-orange-hover disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'جارٍ الحفظ...' : 'حفظ' }}
            </button>
        </template>
    </AppDrawer>
</template>
