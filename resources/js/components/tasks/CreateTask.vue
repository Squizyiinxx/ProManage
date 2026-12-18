<script setup lang="ts">
import DialogLayout from '@/layouts/DialogLayout.vue';
import { handleFormUpdate } from '@/lib/utils';
import { useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import FormTask from './FormTask.vue';

const form = useForm({
    title: '',
    description: '',
    assigned_to: '',
    project_id: '',
    status: 'pending',
    priority: 'low',
    due_date: '',
});

defineProps<{
    title: string;
}>();
</script>

<template>
    <DialogLayout :title="title" route-name="task.store" :form="form">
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
            <FormTask
                :form="form"
                @update:form="handleFormUpdate(form, $event)"
                :title="title"
                desc="Create a new task and assign it to a team member."
                button-text="Create Task"
                :submit="submit"
            />
        </template>
    </DialogLayout>
</template>
