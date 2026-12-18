import { useFilterHandler } from '@/composables/useFilterProject';
import { Client, Pagination, SortOrder } from '@/types';
import { FiltersClient } from '@/types/client';
import { defineStore } from 'pinia';

const doFilter = useFilterHandler('clients', 300, ['clients', 'filters']);

export const useClientStore = defineStore('clients', {
    state: () => ({
        clients: null as Pagination<Client> | null,
        search: '',
        sortBy: 'name' as string,
        sortOrder: 'asc' as SortOrder,
        showTrashed: false,
        showFilters: false,
        datePreset: '' as string,
    }),
    actions: {
        setClient(clientPagination: Pagination<Client>) {
            this.clients = clientPagination;
        },

        setFilters(filters: FiltersClient) {
            this.search = filters.search || '';
            this.sortBy = filters.sortBy && ['name', 'company', 'created_at', 'is_active'].includes(filters.sortBy) ? filters.sortBy : 'name';
            this.sortOrder = filters.sortOrder && ['asc', 'desc'].includes(filters.sortOrder) ? filters.sortOrder : 'asc';
            this.showTrashed = String(filters.trashed) === '1' || filters.trashed === true;
            this.datePreset = filters.datePreset || '';
        },

        toggleSort(column: string) {
            if (this.sortBy === column) {
                this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortBy = column;
                this.sortOrder = 'asc';
            }
            this.updateFilters();
        },

        updateFilters() {
            doFilter({
                search: this.search,
                sortBy: this.sortBy,
                sortOrder: this.sortOrder,
                trashed: this.showTrashed,
                datePreset: this.datePreset || undefined,
            });
        },

        toggleFilters() {
            this.showFilters = !this.showFilters;
        },

        resetFilters() {
            this.search = '';
            this.sortBy = 'name';
            this.sortOrder = 'asc';
            this.showTrashed = false;
            this.datePreset = '';
            this.updateFilters();
        },
    },
});
