<script setup lang="ts">
import PaginationTable from '@/components/table/PaginationTable.vue';
import CreateUser from '@/components/user/CreateUser.vue';
import UserFilters from '@/components/user/UserFilters.vue';
import UserTable from '@/components/user/UserTable.vue';
import usePermission from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import { useUserStore } from '@/stores/UserStore';
import { BreadcrumbItem, ExportFile, Filters, Pagination, RoleProps, User } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, DownloadCloud } from 'lucide-vue-next';
import { watch } from 'vue';

interface Props {
    users: Pagination<User<RoleProps>>;
    role: RoleProps[];
    filters: Filters;
    file?: ExportFile | null;
}

const props = defineProps<Props>();
const store = useUserStore();
const { has } = usePermission();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Users',
        href: '/users',
    },
];

store.setFilters(props.filters ?? {});

watch(
    () => props.users,
    (newUsers) => {
        store.setUser(newUsers);
    },
    { immediate: true },
);

watch(
    () => props.role,
    (newRoles) => {
        store.setRole(newRoles);
    },
    { immediate: true },
);
</script>

<template>
    <Head title="Users" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="container mx-auto p-4 md:p-8">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <h1 class="text-primary text-2xl font-bold">User Management</h1>
                    <p class="text-muted-foreground mt-1 text-sm">Manage and track team accounts and roles</p>
                </div>
                <CreateUser v-if="has('user.create')" title="Add User" />
            </div>

            <div v-if="has('audit.view')" class="my-3 flex items-center justify-end">
                <Link
                    :href="route('users.history')"
                    class="text-primary group flex items-center gap-x-2 text-sm font-medium hover:underline"
                    aria-label="View user history"
                >
                    View History <ArrowRight class="h-4 w-4 duration-300 ease-in-out group-hover:translate-x-1" />
                </Link>
            </div>

            <UserFilters />
            <UserTable />

            <div class="my-6 flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <PaginationTable :pagination="store.users" :only="['users', 'filters']" />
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
