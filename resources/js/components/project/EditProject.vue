<script setup lang="ts">
import DialogLayout from '@/layouts/DialogLayout.vue';
import { handleFormUpdate, toDateTimeLocal } from '@/lib/utils';
import { Project } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Pen } from 'lucide-vue-next';
import { watch } from 'vue';
import FormProject from './FormProject.vue';

const props = defineProps<{
    project: Project;
    title: string;
}>();

const form = useForm({
    name: '',
    description: '',
    client_id: '',
    manager_id: '',
    status: 'planned',
    started_at: '',
    deadline: '',
});

const syncForm = () => {
    form.name = props.project.name ?? '';
    form.description = props.project.description ?? '';
    form.client_id = props.project.client?.id ?? props.project.client_id ?? '';
    form.manager_id = props.project.manager?.id ?? props.project.manager_id ?? '';
    form.status = props.project.status ?? 'planned';
    form.started_at = toDateTimeLocal(props.project.started_at);
    form.deadline = toDateTimeLocal(props.project.deadline);
};

watch(() => props.project, syncForm, { immediate: true });
</script>

<template>
    <DialogLayout :title="title" route-name="projects.update" method="put" :route-params="props.project.id" :form="form" @opened="syncForm">
        <template #trigger>
            <button
                type="button"
                aria-label="Edit Project"
                title="Edit Project"
                class="cursor-pointer rounded-full p-1 text-amber-500 transition hover:bg-muted hover:text-amber-600"
            >
                <Pen class="h-4 w-4" />
            </button>
        </template>
        <template #contentMain="{ form, title, submit }">
            <FormProject
                :form="form"
                @update:form="handleFormUpdate(form, $event)"
                desc="Edit project details and manage its timeline."
                :title="title"
                :submit="submit"
            />
        </template>
    </DialogLayout>
</template>
