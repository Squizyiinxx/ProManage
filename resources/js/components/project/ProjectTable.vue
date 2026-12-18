<script setup lang="ts">
import usePermission from '@/composables/usePermission';
import { formatDate } from '@/lib/utils';
import { useProjectStore } from '@/stores/projectStore';
import { Link, router } from '@inertiajs/vue3';
import { EyeIcon, RotateCcw } from 'lucide-vue-next';
import StatusBadge from '../StatusBadge.vue';
import TableComponent from '../table/TableComponent.vue';
import TdComponent from '../table/TdComponent.vue';
import ThComponent from '../table/ThComponent.vue';
import DestroyProject from './DestroyProject.vue';
import EditProject from './EditProject.vue';

const props = defineProps<{
    access?: (permission: string) => boolean;
}>();

const store = useProjectStore();
const { has } = usePermission();
const can = (permission: string) => (props.access ? props.access(permission) : has(permission));

const restoreProject = (id: string) => {
    router.post(route('projects.restore', id), {}, { preserveScroll: true });
};
</script>

<template>
    <TableComponent
        :datas="store.projects?.data || []"
        empty-title="No projects found"
        empty-description="Create a new project or adjust your search and filters."
    >
        <template #header>
            <ThComponent
                field="name"
                title="Project Name"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('name')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent field="description" title="Description" />
            <ThComponent field="client" title="Client" />
            <ThComponent field="manager" title="Manager" />
            <ThComponent
                field="deadline"
                title="Deadline"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('deadline')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent
                field="status"
                title="Status"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('status')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent field="actions" title="Actions" classProps="text-right" />
        </template>

        <template #row="{ row }">
            <TdComponent :label="row.name" />
            <TdComponent :label="row.description || '-'" class-props="line-clamp-2 max-w-xs text-muted-foreground" />
            <TdComponent :label="row.client?.name || '-'" />
            <TdComponent :label="row.manager?.name || '-'" />
            <TdComponent :label="formatDate(row.deadline)" />
            <TdComponent>
                <template #label>
                    <StatusBadge :status="row.status" />
                </template>
            </TdComponent>
            <TdComponent>
                <template #label>
                    <div class="flex items-center justify-end gap-2 text-sm whitespace-nowrap">
                        <template v-if="row.deleted_at">
                            <button
                                v-if="can('project.delete')"
                                type="button"
                                @click="restoreProject(row.id)"
                                aria-label="Restore Project"
                                title="Restore Project"
                                class="text-primary hover:bg-primary/10 inline-flex cursor-pointer items-center gap-1 rounded-md px-2 py-1 text-xs font-medium transition"
                            >
                                <RotateCcw class="h-4 w-4" />
                                Restore
                            </button>
                        </template>
                        <template v-else>
                            <Link
                                :href="route('projects.show', row.id)"
                                aria-label="View Project"
                                title="View Project"
                                class="text-muted-foreground hover:text-primary inline-flex cursor-pointer items-center rounded-full p-1 transition"
                            >
                                <EyeIcon class="h-5 w-5" />
                            </Link>
                            <EditProject v-if="can('project.update')" title="Edit Project" :project="row" />
                            <DestroyProject v-if="can('project.delete')" :project="row" />
                        </template>
                    </div>
                </template>
            </TdComponent>
        </template>
    </TableComponent>
</template>

<style lang="css" scoped>
.line-clamp-2 {
    display: -webkit-box;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
