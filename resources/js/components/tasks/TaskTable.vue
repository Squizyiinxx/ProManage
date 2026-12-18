<script setup lang="ts">
import usePermission from '@/composables/usePermission';
import { formatDate, isOverdue } from '@/lib/utils';
import { useTaskStore } from '@/stores/TasksStore';
import { Link, router } from '@inertiajs/vue3';
import { EyeIcon, RotateCcw } from 'lucide-vue-next';
import StatusBadge from '../StatusBadge.vue';
import TableComponent from '../table/TableComponent.vue';
import TdComponent from '../table/TdComponent.vue';
import ThComponent from '../table/ThComponent.vue';
import DestroyTask from './DestroyTask.vue';
import EditTask from './EditTask.vue';

const store = useTaskStore();
const { has } = usePermission();

const restoreTask = (id: string) => {
    router.post(route('task.restore', id), {}, { preserveScroll: true });
};
</script>

<template>
    <TableComponent
        :datas="store.tasks?.data || []"
        empty-title="No tasks found"
        empty-description="Create a new task or adjust your search and filters."
    >
        <template #header>
            <ThComponent
                field="title"
                title="Title"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('title')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent field="project" title="Project" />
            <ThComponent
                field="status"
                title="Status"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('status')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent
                field="priority"
                title="Priority"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('priority')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent
                field="due_date"
                title="Due Date"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('due_date')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent
                field="assigned_to"
                title="Assigned To"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('assigned_to')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent field="actions" title="Actions" classProps="text-right" />
        </template>

        <template #row="{ row }">
            <TdComponent :label="row.title" />
            <TdComponent :label="row.project?.name || '-'" />
            <TdComponent>
                <template #label>
                    <StatusBadge :status="row.status" />
                </template>
            </TdComponent>
            <TdComponent>
                <template #label>
                    <StatusBadge :status="row.priority" variant="priority" />
                </template>
            </TdComponent>
            <TdComponent
                :label="formatDate(row.due_date)"
                :classProps="isOverdue(row.due_date, row.status) ? 'text-rose-600 dark:text-rose-400 font-semibold' : ''"
            />
            <TdComponent :label="row.assigned?.name || 'Unassigned'" />
            <TdComponent>
                <template #label>
                    <div class="flex items-center justify-end gap-2 text-sm whitespace-nowrap">
                        <template v-if="row.deleted_at">
                            <button
                                v-if="has('task.delete')"
                                type="button"
                                @click="restoreTask(row.id)"
                                aria-label="Restore Task"
                                title="Restore Task"
                                class="text-primary hover:bg-primary/10 inline-flex cursor-pointer items-center gap-1 rounded-md px-2 py-1 text-xs font-medium transition"
                            >
                                <RotateCcw class="h-4 w-4" />
                                Restore
                            </button>
                        </template>
                        <template v-else>
                            <Link
                                :href="route('tasks.show', row.id)"
                                aria-label="View Task"
                                title="View Task"
                                class="text-muted-foreground hover:text-primary inline-flex cursor-pointer items-center rounded-full p-1 transition"
                            >
                                <EyeIcon class="h-5 w-5" />
                            </Link>
                            <EditTask v-if="has('task.update')" title="Edit Task" :task="row" />
                            <DestroyTask v-if="has('task.delete')" title="Task" :task="row" />
                        </template>
                    </div>
                </template>
            </TdComponent>
        </template>
    </TableComponent>
</template>
