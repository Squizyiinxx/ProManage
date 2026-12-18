<script setup lang="ts">
import usePermission from '@/composables/usePermission';
import { Filter, Search } from 'lucide-vue-next';
import { computed } from 'vue';
import ExportExcel from '../project/ExportExcel.vue';
import ImportExcel, { type ImportTemplateType } from '../project/ImportExcel.vue';
import { Input } from '../ui/input';

const props = withDefaults(
    defineProps<{
        search?: string;
        showTrashed?: boolean;
        showFilters: boolean;
        searchActive?: boolean;
        trashedLabel?: string;
        activeFilterCount?: number;
        toggleFilters: () => void;
        resetFilters: () => void;
        routeNameImport?: string;
        routeNameExport?: string;
        columnLabels?: [string, string][];
    }>(),
    {
        searchActive: true,
        trashedLabel: 'Show deleted items',
        activeFilterCount: 0,
    },
);

const emit = defineEmits<{
    (e: 'update:search', value: string): void;
    (e: 'update:showTrashed', value: boolean): void;
}>();

const { has } = usePermission();

const canImport = computed(() => !!props.routeNameImport && has('import.excel'));
const importTemplateMap: Record<string, ImportTemplateType> = {
    'projects.import': 'projects',
    'tasks.import': 'tasks',
    'clients.import': 'clients',
    'users.import': 'users',
};
const importTemplateType = computed<ImportTemplateType | undefined>(() =>
    props.routeNameImport ? importTemplateMap[props.routeNameImport] : undefined,
);
const canExport = computed(
    () =>
        !!props.routeNameExport &&
        (has('export.excel') || (props.routeNameExport === 'projects.export' && has('project.export'))),
);
</script>

<template>
    <div class="bg-card border-border mb-6 rounded-lg border shadow-sm">
        <div class="flex flex-col items-stretch justify-between gap-4 p-4 sm:flex-row sm:items-center">
            <div v-if="searchActive" class="relative w-full flex-1 sm:max-w-md">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                    <Search class="text-muted-foreground h-4 w-4" />
                </div>
                <Input
                    :model-value="search"
                    @update:model-value="(val) => emit('update:search', String(val))"
                    type="text"
                    placeholder="Search..."
                    aria-label="Search records"
                    class="block w-full rounded-md py-2 pr-4 pl-9 text-sm"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <ImportExcel
                    v-if="canImport && routeNameImport"
                    :route-name="routeNameImport"
                    :template-type="importTemplateType"
                    title="Import Data"
                />
                <ExportExcel
                    v-if="canExport && routeNameExport && columnLabels"
                    :column-labels="columnLabels"
                    :route-name="routeNameExport"
                    title="Export Data"
                />
                <button
                    type="button"
                    @click="toggleFilters"
                    class="border-border bg-background text-foreground hover:bg-muted inline-flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium shadow-xs transition"
                >
                    <Filter class="h-4 w-4" />
                    <span>Filters</span>
                    <span
                        v-if="activeFilterCount > 0"
                        class="bg-primary text-primary-foreground rounded-full px-1.5 py-0.5 text-xs leading-none font-semibold"
                    >
                        {{ activeFilterCount }}
                    </span>
                </button>
            </div>
        </div>

        <div v-if="showFilters" class="border-border bg-muted/40 rounded-b-lg border-t p-4">
            <div class="flex flex-wrap items-center gap-4">
                <div v-if="showTrashed !== undefined" class="flex items-center">
                    <input
                        id="showTrashed"
                        type="checkbox"
                        :checked="showTrashed"
                        @change="(e) => emit('update:showTrashed', (e.target as HTMLInputElement).checked)"
                        class="accent-primary border-input h-4 w-4 cursor-pointer rounded"
                    />
                    <label for="showTrashed" class="text-foreground ml-2 cursor-pointer text-sm">{{ trashedLabel }}</label>
                </div>
                <slot name="filters" />
                <button
                    type="button"
                    @click="resetFilters"
                    class="text-muted-foreground hover:text-primary ml-auto cursor-pointer text-sm font-medium transition"
                >
                    Reset filters
                </button>
            </div>
        </div>
    </div>
</template>
