<script setup lang="ts">
import { useFilterSync } from '@/composables/useFilterProject';
import { columnTask, priority as priorityOptions, statusTask } from '@/constants';
import { useTaskStore } from '@/stores/TasksStore';
import { storeToRefs } from 'pinia';
import { computed } from 'vue';
import TableFilter from '../table/TableFilter.vue';

const store = useTaskStore();
const { search, showTrashed, showFilters, status, priority, assigned_to, project_id, projects, tim } = storeToRefs(store);
useFilterSync([search, status, priority, assigned_to, project_id, showTrashed], store.updateFilters);

const activeFilterCount = computed(
    () =>
        Number(Boolean(status.value)) +
        Number(Boolean(priority.value)) +
        Number(Boolean(project_id.value)) +
        Number(Boolean(assigned_to.value)) +
        Number(showTrashed.value),
);
</script>

<template>
    <TableFilter
        v-model:search="search"
        v-model:showTrashed="showTrashed"
        :showFilters="showFilters"
        :active-filter-count="activeFilterCount"
        trashed-label="Show deleted tasks"
        :toggleFilters="store.toggleFilters"
        :resetFilters="store.resetFilters"
        routeNameImport="tasks.import"
        routeNameExport="tasks.export"
        :columnLabels="columnTask"
    >
        <template #filters>
            <div class="flex flex-wrap items-center gap-3">
                <select
                    v-model="status"
                    aria-label="Filter by status"
                    class="border-input bg-background text-foreground h-9 rounded-md border px-3 text-sm"
                >
                    <option value="">All Statuses</option>
                    <option v-for="item in statusTask" :key="item.id" :value="item.id">{{ item.name }}</option>
                </select>

                <select
                    v-model="priority"
                    aria-label="Filter by priority"
                    class="border-input bg-background text-foreground h-9 rounded-md border px-3 text-sm"
                >
                    <option value="">All Priorities</option>
                    <option v-for="item in priorityOptions" :key="item.id" :value="item.id">{{ item.name }}</option>
                </select>

                <select
                    v-model="project_id"
                    aria-label="Filter by project"
                    class="border-input bg-background text-foreground h-9 max-w-[200px] rounded-md border px-3 text-sm"
                >
                    <option value="">All Projects</option>
                    <option v-for="proj in projects || []" :key="proj.id" :value="proj.id">{{ proj.name }}</option>
                </select>

                <select
                    v-model="assigned_to"
                    aria-label="Filter by assignee"
                    class="border-input bg-background text-foreground h-9 max-w-[200px] rounded-md border px-3 text-sm"
                >
                    <option value="">All Assignees</option>
                    <option v-for="member in tim || []" :key="member.id" :value="member.id">{{ member.name }}</option>
                </select>
            </div>
        </template>
    </TableFilter>
</template>
