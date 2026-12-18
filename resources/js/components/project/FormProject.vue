<script setup lang="ts">
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import { statusProject } from '@/constants';
import { useProjectStore } from '@/stores/projectStore';
import { ProjectForm } from '@/types/project';
import { storeToRefs } from 'pinia';
import { DialogDescription, DialogTitle } from 'reka-ui';
import InputError from '../InputError.vue';
import Select from '../Select.vue';

const props = defineProps<{
    form: ProjectForm;
    title?: string;
    desc?: string;
    submit: () => void;
}>();

const emit = defineEmits(['update:form']);
const updateField = (field: string, value: any) => {
    emit('update:form', { ...props.form, [field]: value });
};

const { client, manager } = storeToRefs(useProjectStore());
</script>

<template>
    <form @submit.prevent="submit" class="w-full">
        <legend>
            <DialogTitle class="text-primary text-lg font-semibold">
                {{ props.title || 'New Project' }}
            </DialogTitle>
            <DialogDescription class="text-muted-foreground mt-2 mb-5 text-sm leading-normal">
                {{ props.desc || 'Create a new project and manage your tasks efficiently.' }}
            </DialogDescription>
        </legend>

        <fieldset class="mb-4 grid gap-2">
            <Label for="project_name" class="text-sm">Project Name</Label>
            <Input
                id="project_name"
                :model-value="props.form.name"
                @update:model-value="updateField('name', $event)"
                class="mt-1 block w-full"
                placeholder="Enter project name"
                required
            />
            <InputError :message="props.form.errors?.name" />
        </fieldset>

        <fieldset class="mb-4 grid gap-2">
            <Label for="project_description" class="text-sm">Project Description</Label>
            <textarea
                id="project_description"
                rows="3"
                :value="props.form.description"
                @input="updateField('description', ($event.target as HTMLTextAreaElement).value)"
                class="border-input bg-background text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 mt-1 block w-full rounded-md border px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                placeholder="Enter project description (optional)"
            />
            <InputError :message="props.form.errors?.description" />
        </fieldset>

        <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <fieldset class="grid gap-2">
                <Label class="text-sm">Client</Label>
                <InputError v-if="!client || client.length === 0" message="No clients available. Create a client first." />
                <Select
                    v-else
                    :model-value="props.form.client_id"
                    @update:model-value="updateField('client_id', $event)"
                    title="Client"
                    :options="client"
                />
                <InputError :message="props.form.errors?.client_id" />
            </fieldset>

            <fieldset class="grid gap-2">
                <Label class="text-sm">Manager</Label>
                <InputError v-if="!manager || manager.length === 0" message="No active managers available." />
                <Select
                    v-else
                    :model-value="props.form.manager_id"
                    @update:model-value="updateField('manager_id', $event)"
                    title="Manager"
                    :options="manager"
                />
                <InputError :message="props.form.errors?.manager_id" />
            </fieldset>
        </div>

        <fieldset class="mb-4 grid gap-2">
            <Label class="text-sm">Status</Label>
            <Select
                :model-value="props.form.status || 'planned'"
                @update:model-value="updateField('status', $event)"
                title="Status"
                :options="statusProject"
            />
            <InputError :message="props.form.errors?.status" />
        </fieldset>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <fieldset class="mb-4 grid w-full gap-2">
                <Label for="started_at" class="text-sm">Started At</Label>
                <Input
                    id="started_at"
                    type="datetime-local"
                    :model-value="props.form.started_at"
                    @update:model-value="updateField('started_at', $event)"
                    class="mt-1 block w-full"
                    required
                />
                <InputError :message="props.form.errors?.started_at" />
            </fieldset>

            <fieldset class="mb-4 grid w-full gap-2">
                <Label for="deadline" class="text-sm">Deadline</Label>
                <Input
                    id="deadline"
                    type="datetime-local"
                    :model-value="props.form.deadline"
                    @update:model-value="updateField('deadline', $event)"
                    class="mt-1 block w-full"
                />
                <InputError :message="props.form.errors?.deadline" />
            </fieldset>
        </div>

        <div class="mt-6 flex justify-end">
            <button
                type="submit"
                :disabled="props.form.processing"
                class="bg-primary text-primary-foreground hover:bg-primary/90 inline-flex h-9 cursor-pointer items-center justify-center rounded-lg px-4 text-sm font-semibold transition-colors disabled:opacity-50"
            >
                {{ props.form.processing ? 'Saving...' : props.title?.includes('Edit') ? 'Save changes' : 'Create Project' }}
            </button>
        </div>
    </form>
</template>
