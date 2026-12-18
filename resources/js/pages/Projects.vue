<script setup lang="ts">
import CreateProject from '@/components/project/CreateProject.vue';
import ProjectFilters from '@/components/project/ProjectFilters.vue';
import ProjectTable from '@/components/project/ProjectTable.vue';
import PaginationTable from '@/components/table/PaginationTable.vue';
import usePermission from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import { useProjectStore } from '@/stores/projectStore';
import { BreadcrumbItem, Client, ExportFile, RoleProps, User } from '@/types';
import { FiltersProject, Pagination } from '@/types/project';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, DownloadCloud } from 'lucide-vue-next';
import { watch } from 'vue';

interface Props {
    projects: Pagination;
    filters: FiltersProject;
    clients: Client[];
    managers: User<RoleProps>[];
    file?: ExportFile | null;
}

const props = defineProps<Props>();
const store = useProjectStore();
const { has } = usePermission();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Projects',
        href: '/projects',
    },
];

store.setFilters(props.filters ?? {});

watch(
    () => props.projects,
    (newProjects) => {
        store.setProjects(newProjects);
    },
    { immediate: true },
);

watch(
    () => props.clients,
    (newClients) => {
        store.setClient(newClients);
    },
    { immediate: true },
);

watch(
    () => props.managers,
    (newManagers) => {
        store.setManager(newManagers);
    },
    { immediate: true },
);
</script>

<template>
    <Head title="Projects" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="container mx-auto p-4 md:p-8">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <h1 class="text-primary text-2xl font-bold">Projects</h1>
                    <p class="text-muted-foreground mt-1 text-sm">Manage and track your ongoing projects</p>
                </div>
                <CreateProject v-if="has('project.create')" title="New Project" />
            </div>

            <div v-if="has('audit.view')" class="my-3 flex items-center justify-end">
                <Link
                    :href="route('projects.history')"
                    class="text-primary group flex items-center gap-x-2 text-sm font-medium hover:underline"
                    aria-label="View project history"
                >
                    View History
                    <ArrowRight class="h-4 w-4 duration-300 ease-in-out group-hover:translate-x-1" />
                </Link>
            </div>

            <ProjectFilters />
            <ProjectTable :access="has" />

            <div class="my-6 flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <PaginationTable :pagination="store.projects" :only="['projects', 'filters']" />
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
