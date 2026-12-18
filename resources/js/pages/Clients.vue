<script setup lang="ts">
import ClientFilters from '@/components/clients/ClientFilters.vue';
import ClientTable from '@/components/clients/ClientTable.vue';
import CreateClient from '@/components/clients/CreateClient.vue';
import PaginationTable from '@/components/table/PaginationTable.vue';
import usePermission from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import { useClientStore } from '@/stores/ClientStore';
import { BreadcrumbItem, Client, ExportFile, Pagination } from '@/types';
import { FiltersClient } from '@/types/client';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, DownloadCloud } from 'lucide-vue-next';
import { watch } from 'vue';

interface Props {
    clients: Pagination<Client>;
    filters: FiltersClient;
    file?: ExportFile | null;
}

const props = defineProps<Props>();
const store = useClientStore();
const { has } = usePermission();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Clients',
        href: '/clients',
    },
];

store.setFilters(props.filters ?? {});

watch(
    () => props.clients,
    (newClients) => {
        store.setClient(newClients);
    },
    { immediate: true },
);
</script>

<template>
    <Head title="Clients" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="container mx-auto p-4 md:p-8">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <h1 class="text-primary text-2xl font-bold">Clients</h1>
                    <p class="text-muted-foreground mt-1 text-sm">Manage and track your clients</p>
                </div>
                <CreateClient v-if="has('client.create')" title="Add Client" />
            </div>

            <div v-if="has('audit.view')" class="my-3 flex items-center justify-end">
                <Link
                    :href="route('clients.history')"
                    class="text-primary group flex items-center gap-x-2 text-sm font-medium hover:underline"
                    aria-label="View client history"
                >
                    View History <ArrowRight class="h-4 w-4 duration-300 ease-in-out group-hover:translate-x-1" />
                </Link>
            </div>

            <ClientFilters />
            <ClientTable />

            <div class="my-6 flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <PaginationTable :pagination="store.clients" :only="['clients', 'filters']" />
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
