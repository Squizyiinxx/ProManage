<script setup lang="ts">
import DialogLayout from '@/layouts/DialogLayout.vue';
import { handleFormUpdate } from '@/lib/utils';
import { useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import FormRole from './FormRole.vue';

const form = useForm({
    name: '',
});

defineProps<{
    title: string;
}>();
</script>

<template>
    <DialogLayout :title="title" route-name="role.store" :form="form">
        <template #trigger>
            <button
                type="button"
                class="inline-flex cursor-pointer items-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none"
            >
                <Plus class="mr-2 h-4 w-4" />
                {{ title }}
            </button>
        </template>

        <template #contentMain="{ form, title, submit }">
            <FormRole
                :form="form"
                @update:form="handleFormUpdate(form, $event)"
                :title="title"
                desc="Create a new role for managing access."
                button-text="Create Role"
                :submit="submit"
            />
        </template>
    </DialogLayout>
</template>
