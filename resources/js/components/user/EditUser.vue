<script setup lang="ts">
import DialogLayout from '@/layouts/DialogLayout.vue';
import { handleFormUpdate } from '@/lib/utils';
import { RoleProps, User } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Pen } from 'lucide-vue-next';
import { watch } from 'vue';
import FormUser from './FormUser.vue';

const props = defineProps<{
    user: User<RoleProps>;
    title: string;
}>();

const form = useForm({
    name: '',
    email: '',
    role: '',
    is_active: 1,
    password: '',
    password_confirmation: '',
});

const syncForm = () => {
    form.name = props.user.name ?? '';
    form.email = props.user.email ?? '';
    form.role = props.user.role?.uuid ?? '';
    form.is_active = props.user.is_active ? 1 : 0;
    form.password = '';
    form.password_confirmation = '';
};

watch(() => props.user, syncForm, { immediate: true });
</script>

<template>
    <DialogLayout
        :title="title"
        route-name="user.update"
        method="put"
        :route-params="props.user.id"
        :form="form"
        @opened="syncForm"
        @closed="syncForm"
    >
        <template #trigger>
            <button
                type="button"
                aria-label="Edit User"
                title="Edit User"
                class="cursor-pointer rounded-full p-1 text-amber-500 transition hover:bg-muted hover:text-amber-600"
            >
                <Pen class="h-4 w-4" />
            </button>
        </template>
        <template #contentMain="{ form, title, submit }">
            <FormUser
                desc="Edit user profile, role assignment, or optionally set a new password."
                :form="form"
                :is-edit="true"
                @update:form="handleFormUpdate(form, $event)"
                :title="title"
                :submit="submit"
            />
        </template>
    </DialogLayout>
</template>
