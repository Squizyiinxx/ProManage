<script setup lang="ts">
import DialogLayout from '@/layouts/DialogLayout.vue';
import { handleFormUpdate } from '@/lib/utils';
import { RoleProps } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Pen } from 'lucide-vue-next';
import { watch } from 'vue';
import FormRole from './FormRole.vue';

const props = defineProps<{
    role: RoleProps;
    title?: string;
}>();

const form = useForm({
    name: '',
});

const syncForm = () => {
    form.name = props.role.name ?? '';
};

watch(() => props.role, syncForm, { immediate: true });
</script>

<template>
    <DialogLayout :title="title || 'Edit Role'" route-name="role.update" method="put" :route-params="props.role.uuid" :form="form" @opened="syncForm">
        <template #trigger>
            <button
                type="button"
                aria-label="Edit Role"
                title="Edit Role"
                class="absolute -top-3 -right-3 cursor-pointer rounded-full bg-amber-400 p-2 text-white shadow-md transition-colors hover:bg-amber-500"
            >
                <Pen class="h-4 w-4" />
            </button>
        </template>
        <template #contentMain="{ form, title, submit }">
            <FormRole
                desc="Edit role name and manage its permissions."
                :form="form"
                @update:form="handleFormUpdate(form, $event)"
                :title="title"
                :submit="submit"
            />
        </template>
    </DialogLayout>
</template>
