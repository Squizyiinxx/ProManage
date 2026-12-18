<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import usePermission from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import { BreadcrumbItem, Task } from '@/types';
import { Head } from '@inertiajs/vue3';
import { FolderOpen } from 'lucide-vue-next';
import { computed } from 'vue';
import TableAudit from '../../components/TableAudit.vue';
import Attachment from '../../components/tasks/TaskDetails/Attachment.vue';
import InfoTask from '../../components/tasks/TaskDetails/InfoTask.vue';

const props = defineProps<{
    task: Task;
    auditTrail: any[];
}>();

const { has } = usePermission();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: 'Tasks',
        href: '/tasks',
    },
    {
        title: props.task.title,
        href: route('tasks.show', props.task.id),
    },
]);
</script>

<template>
    <Head :title="task.title" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="container mx-auto max-w-6xl px-4 py-6">
            <header class="mb-6 flex flex-col justify-between gap-4 md:flex-row md:items-center">
                <div class="flex flex-wrap items-center gap-3">
                    <FolderOpen class="h-5 w-5 text-amber-500" />
                    <h1 class="text-primary text-2xl font-bold capitalize">
                        {{ task.title }}
                    </h1>
                    <StatusBadge :status="task.status" />
                </div>
            </header>

            <div class="mb-4 grid grid-cols-1 gap-6 lg:grid-cols-2">
                <InfoTask title="Task Info" :task="task" />
                <Attachment
                    title="Attachments"
                    :task-id="task.id"
                    :attachment="task?.attachments"
                    :can-upload="has('task.update')"
                    :can-delete="has('task.update')"
                />
            </div>
            <TableAudit title="Audit Trail" :audit-trail="auditTrail" />
        </div>
    </AppLayout>
</template>
