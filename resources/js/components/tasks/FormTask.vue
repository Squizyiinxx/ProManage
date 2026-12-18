<script setup lang="ts">
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import { priority, statusTask } from '@/constants';
import { useTaskStore } from '@/stores/TasksStore';
import { TaskForm } from '@/types/task';
import { storeToRefs } from 'pinia';
import { DialogDescription, DialogTitle } from 'reka-ui';
import InputError from '../InputError.vue';
import Select from '../Select.vue';

const { projects, tim } = storeToRefs(useTaskStore());

const props = defineProps<{
    form: TaskForm;
    title?: string;
    desc?: string;
    submit: () => void;
    buttonText?: string;
}>();

const emit = defineEmits<{
    'update:form': [form: TaskForm];
}>();

const updateField = (field: string, value: any) => {
    emit('update:form', { ...props.form, [field]: value });
};
</script>

<template>
    <form @submit.prevent="submit" class="w-full">
        <legend>
            <DialogTitle class="text-primary text-lg font-semibold">
                {{ props.title || 'Task' }}
            </DialogTitle>
            <DialogDescription class="text-muted-foreground mt-2 mb-5 text-sm leading-normal">
                {{ props.desc || 'Manage task details, assignee, and deadline.' }}
            </DialogDescription>
        </legend>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <fieldset class="mb-4 grid w-full gap-2">
                <Label for="title" class="text-sm">Title</Label>
                <Input
                    id="title"
                    :tabindex="1"
                    :model-value="props.form.title"
                    @update:model-value="updateField('title', $event)"
                    class="mt-1 block w-full"
                    placeholder="Enter task title"
                    required
                />
                <InputError :message="props.form.errors?.title" />
            </fieldset>

            <fieldset class="mb-4 grid w-full gap-2">
                <Label class="text-sm">Assigned To</Label>
                <InputError v-if="!tim || tim.length === 0" message="No active team members available." />
                <Select
                    v-else
                    :model-value="props.form.assigned_to"
                    @update:model-value="updateField('assigned_to', $event)"
                    title="Assignee"
                    :options="tim"
                />
                <InputError :message="props.form.errors?.assigned_to" />
            </fieldset>
        </div>

        <fieldset class="mb-4 grid w-full gap-2">
            <Label for="description" class="text-sm">Description</Label>
            <textarea
                id="description"
                rows="3"
                :value="props.form.description"
                @input="updateField('description', ($event.target as HTMLTextAreaElement).value)"
                class="border-input bg-background text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 mt-1 block w-full rounded-md border px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                placeholder="Enter description (optional)"
            />
            <InputError :message="props.form.errors?.description" />
        </fieldset>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <fieldset class="mb-4 grid w-full gap-2">
                <Label>Project</Label>
                <InputError v-if="!projects || projects.length === 0" message="No projects available. Create a project first." />
                <Select
                    v-else
                    :model-value="props.form.project_id"
                    @update:model-value="updateField('project_id', $event)"
                    title="Project"
                    :options="projects"
                />
                <InputError :message="form.errors?.project_id" />
            </fieldset>

            <fieldset class="mb-4 grid w-full gap-2">
                <Label>Status</Label>
                <Select
                    :model-value="props.form.status"
                    @update:model-value="updateField('status', $event)"
                    title="Status"
                    :options="statusTask"
                />
                <InputError :message="form.errors?.status" />
            </fieldset>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <fieldset class="mb-4 grid w-full gap-2">
                <Label class="text-sm">Priority</Label>
                <Select
                    :model-value="props.form.priority"
                    @update:model-value="updateField('priority', $event)"
                    title="Priority"
                    :options="priority"
                />
                <InputError :message="props.form.errors?.priority" />
            </fieldset>

            <fieldset class="mb-4 grid w-full gap-2">
                <Label for="due_date" class="text-sm">Due Date</Label>
                <Input
                    id="due_date"
                    type="datetime-local"
                    :model-value="props.form.due_date"
                    @update:model-value="updateField('due_date', $event)"
                    class="mt-1 block w-full"
                    required
                />
                <InputError :message="props.form.errors?.due_date" />
            </fieldset>
        </div>

        <div class="mt-6 flex justify-end">
            <button
                type="submit"
                :disabled="props.form.processing"
                class="bg-primary text-primary-foreground hover:bg-primary/90 inline-flex h-9 cursor-pointer items-center justify-center rounded-lg px-4 text-sm font-semibold transition-colors disabled:opacity-50"
            >
                {{ props.form.processing ? 'Saving...' : buttonText || 'Save changes' }}
            </button>
        </div>
    </form>
</template>
