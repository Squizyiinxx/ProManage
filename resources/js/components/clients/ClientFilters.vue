<script setup lang="ts">
import { useFilterSync } from '@/composables/useFilterProject';
import { columnClient, presets } from '@/constants';
import { useClientStore } from '@/stores/ClientStore';
import { storeToRefs } from 'pinia';
import { computed } from 'vue';
import TableFilter from '../table/TableFilter.vue';

const store = useClientStore();
const { search, showTrashed, showFilters, datePreset } = storeToRefs(store);
useFilterSync([search, showTrashed], store.updateFilters);

const activeFilterCount = computed(() => Number(Boolean(datePreset.value)) + Number(showTrashed.value));
</script>

<template>
    <TableFilter
        v-model:search="search"
        v-model:showTrashed="showTrashed"
        :showFilters="showFilters"
        :active-filter-count="activeFilterCount"
        trashed-label="Show deleted clients"
        :toggleFilters="store.toggleFilters"
        :resetFilters="store.resetFilters"
        routeNameImport="clients.import"
        routeNameExport="clients.export"
        :columnLabels="columnClient"
    >
        <template #filters>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="preset in presets"
                    :key="preset.key"
                    type="button"
                    @click="
                        () => {
                            store.datePreset = preset.key;
                            store.updateFilters();
                        }
                    "
                    :class="[
                        'cursor-pointer rounded-md px-3 py-1 text-sm font-medium transition-colors',
                        datePreset === preset.key
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-background text-foreground border-border hover:bg-muted border',
                    ]"
                >
                    {{ preset.label }}
                </button>
            </div>
        </template>
    </TableFilter>
</template>
