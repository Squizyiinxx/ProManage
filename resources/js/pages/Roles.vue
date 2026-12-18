<script setup lang="ts">
import CardRoles from '@/components/roles/CardRoles.vue';
import CreateRole from '@/components/roles/CreateRole.vue';
import PaginationTable from '@/components/table/PaginationTable.vue';
import usePermission from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import { useRoleStore } from '@/stores/RoleStore';
import { BreadcrumbItem, Pagination, permissionProps, RoleProps } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, KeyRound } from 'lucide-vue-next';
import { watch } from 'vue';

interface Props {
    roles: Pagination<RoleProps>;
    permissions: permissionProps[];
}

const { has } = usePermission();
const props = defineProps<Props>();
const store = useRoleStore();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Roles',
        href: '/roles',
    },
];

watch(
    () => props.roles,
    (updated) => {
        store.setRole(updated);
    },
    { immediate: true },
);

watch(
    () => props.permissions,
    (updated) => {
        store.setPermission(updated);
    },
    { immediate: true },
);
</script>

<template>
    <Head title="Roles" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <section class="container mx-auto space-y-6 px-4 py-6 md:px-8">
            <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <h1 class="text-primary text-2xl font-bold">Role Management</h1>
                    <p class="text-muted-foreground mt-1 text-sm">Manage access by assigning permissions to roles.</p>
                </div>
                <CreateRole v-if="has('role.create')" title="New Role" />
            </div>

            <div v-if="has('audit.view')" class="my-3 flex items-center justify-end">
                <Link
                    :href="route('roles.history')"
                    class="text-primary group flex items-center gap-x-2 text-sm font-medium hover:underline"
                    aria-label="View role history"
                >
                    View History
                    <ArrowRight class="h-4 w-4 duration-300 ease-in-out group-hover:translate-x-1" />
                </Link>
            </div>

            <div
                v-if="store.roles?.data?.length"
                class="grid w-full grid-cols-1 items-stretch justify-items-center gap-6 md:grid-cols-2 xl:grid-cols-3"
            >
                <CardRoles
                    v-for="role in store.roles.data"
                    :key="role.uuid"
                    :role="role"
                    :title="`Role: ${role.name}`"
                    :access="has"
                />
            </div>

            <div
                v-else
                class="bg-card border-border text-muted-foreground flex flex-col items-center justify-center rounded-xl border p-12 text-center"
            >
                <KeyRound class="mb-3 h-10 w-10 opacity-40" />
                <p class="text-foreground text-base font-medium">No roles found</p>
                <p class="mt-1 text-sm">Create a role to start assigning permissions.</p>
            </div>

            <PaginationTable :pagination="store.roles" :only="['roles', 'filters']" />
        </section>
    </AppLayout>
</template>
