<script setup lang="ts">
import DialogLayout from '@/layouts/DialogLayout.vue';
import { handleFormUpdate, toDateTimeLocal } from '@/lib/utils';
import { Task } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Pen } from 'lucide-vue-next';
import { watch } from 'vue';
import FormTask from './FormTask.vue';

const props = defineProps<{
    task: Task;
    title: string;
}>();

const form = useForm({
    title: '',
    description: '',
    project_id: '',
    assigned_to: '',
    status: 'pending',
    priority: 'low',
    due_date: '',
});

const syncForm = () => {
    form.title = props.task.title ?? '';
    form.description = props.task.description ?? '';
    form.project_id = props.task.project_id ?? '';
    form.assigned_to = props.task.assigned_to ?? '';
    form.status = props.task.status ?? 'pending';
    form.priority = props.task.priority ?? 'low';
    form.due_date = toDateTimeLocal(props.task.due_date);
};

watch(() => props.task, syncForm, { immediate: true });
</script>

<template>
    <DialogLayout :title="title" route-name="task.update" method="put" :route-params="props.task.id" :form="form" @opened="syncForm">
        <template #trigger>
            <button
                type="button"
                aria-label="Edit Task"
                title="Edit Task"
                class="cursor-pointer rounded-full p-1 text-amber-500 transition hover:bg-muted hover:text-amber-600"
            >
                <Pen class="h-4 w-4" />
            </button>
        </template>
        <template #contentMain="{ form, title, submit }">
            <FormTask desc="Edit task details and status" :form="form" @update:form="handleFormUpdate(form, $event)" :title="title" :submit="submit" />
        </template>
    </DialogLayout>
</template>
