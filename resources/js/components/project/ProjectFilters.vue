<script setup lang="ts">
import { useFilterSync } from '@/composables/useFilterProject';
import { columnProject } from '@/constants';
import { useProjectStore } from '@/stores/projectStore';
import { StatusKey } from '@/types/project';
import { objectEntries } from '@vueuse/core';
import { storeToRefs } from 'pinia';
import { computed } from 'vue';
import TableFilter from '../table/TableFilter.vue';

const store = useProjectStore();
const { search, showTrashed, showFilters, statusLabels, status } = storeToRefs(store);
useFilterSync([search, status, showTrashed], store.updateFilters);

const activeFilterCount = computed(() => Number(Boolean(status.value)) + Number(showTrashed.value));
</script>

<template>
    <TableFilter
        v-model:search="search"
        v-model:showTrashed="showTrashed"
        :showFilters="showFilters"
        :active-filter-count="activeFilterCount"
        trashed-label="Show deleted projects"
        :toggleFilters="store.toggleFilters"
        :resetFilters="store.resetFilters"
        routeNameImport="projects.import"
        routeNameExport="projects.export"
        :columnLabels="columnProject"
    >
        <template #filters>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="[key, label] in objectEntries(statusLabels)"
                    :key="key"
                    type="button"
                    @click="store.setStatusFilter(key as StatusKey)"
                    :class="[
                        'cursor-pointer rounded-md px-3 py-1 text-sm font-medium transition-colors',
                        status === key
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-background text-foreground border-border hover:bg-muted border',
                    ]"
                >
                    {{ label }}
                </button>
            </div>
        </template>
    </TableFilter>
</template>
