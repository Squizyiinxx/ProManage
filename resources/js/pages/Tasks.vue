<script setup lang="ts">
import PaginationTable from '@/components/table/PaginationTable.vue';
import CreateTask from '@/components/tasks/CreateTask.vue';
import TaskFilters from '@/components/tasks/TaskFilters.vue';
import TaskTable from '@/components/tasks/TaskTable.vue';
import usePermission from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import { useTaskStore } from '@/stores/TasksStore';
import { BreadcrumbItem, ExportFile, Pagination, Project, RoleProps, Task, User } from '@/types';
import { TaskFilters as TaskFilterParams } from '@/types/task';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, DownloadCloud } from 'lucide-vue-next';
import { watch } from 'vue';

interface Props {
    tasks: Pagination<Task>;
    file?: ExportFile | null;
    tim: User<RoleProps>[];
    projects: Project[];
    filters: TaskFilterParams;
}

const props = defineProps<Props>();
const store = useTaskStore();
const { has } = usePermission();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tasks',
        href: '/tasks',
    },
];

store.setFilters(props.filters ?? {});

watch(
    () => props.tasks,
    (newTasks) => {
        store.setTask(newTasks);
    },
    { immediate: true },
);

watch(
    () => props.tim,
    (newTim) => {
        store.setTim(newTim);
    },
    { immediate: true },
);

watch(
    () => props.projects,
    (newProjects) => {
        store.setProject(newProjects);
    },
    { immediate: true },
);
</script>

<template>
    <Head title="Tasks" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="container mx-auto p-4 md:p-8">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <h1 class="text-primary text-2xl font-bold">Tasks Management</h1>
                    <p class="text-muted-foreground mt-1 text-sm">Manage and track tasks across your projects</p>
                </div>
                <CreateTask v-if="has('task.create')" title="Create Task" />
            </div>

            <div v-if="has('audit.view')" class="my-3 flex items-center justify-end">
                <Link
                    :href="route('tasks.history')"
                    class="text-primary group flex items-center gap-x-2 text-sm font-medium hover:underline"
                    aria-label="View task history"
                >
                    View History <ArrowRight class="h-4 w-4 duration-300 ease-in-out group-hover:translate-x-1" />
                </Link>
            </div>

            <TaskFilters />
            <TaskTable />

            <div class="my-6 flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <PaginationTable :pagination="store.tasks" :only="['tasks', 'filters']" />
                </div>
                <div v-if="file" class="ml-auto">
                    <a
                        target="_blank"
                        rel="noopener noreferrer"
                        :href="route('download.export', file.id)"
                        class="bg-card text-primary border-border hover:bg-accent inline-flex cursor-pointer items-center rounded-lg border px-4 py-2 text-sm font-medium shadow-sm transition-colors"
                    >
                        <DownloadCloud class="mr-2 h-4 w-4" /> Download Export
                    </a>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
