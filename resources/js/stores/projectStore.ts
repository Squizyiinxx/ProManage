import { useFilterHandler } from '@/composables/useFilterProject';
import { getStatusMeta } from '@/lib/utils';
import { Client, RoleProps, SortOrder, User } from '@/types';
import { FiltersProject, Pagination, SortFieldProject, StatusKey } from '@/types/project';
import { defineStore } from 'pinia';

const doFilter = useFilterHandler('projects', 300, ['projects', 'filters']);

export const useProjectStore = defineStore('projects', {
    state: () => ({
        projects: null as Pagination | null,
        manager: null as User<RoleProps>[] | null,
        client: null as Client[] | null,
        search: '',
        status: '' as StatusKey | '',
        sortBy: 'name' as SortFieldProject,
        sortOrder: 'asc' as SortOrder,
        showTrashed: false,
        showFilters: false,
        statusLabels: {
            planned: 'Planned',
            in_progress: 'In Progress',
            completed: 'Completed',
        } as Record<StatusKey, string>,
    }),

    getters: {
        getStatusClass: () => (status: string) => getStatusMeta(status).class,
        getStatusLabel: () => (status: string) => getStatusMeta(status).label,
    },

    actions: {
        setProjects(projectsPagination: Pagination) {
            this.projects = projectsPagination;
        },
        setManager(manager: User<RoleProps>[]) {
            this.manager = manager;
        },
        setClient(client: Client[]) {
            this.client = client;
        },
        setFilters(filters: FiltersProject) {
            this.search = filters.search || '';
            this.status = filters.status && ['planned', 'in_progress', 'completed'].includes(filters.status) ? filters.status : '';
            this.sortBy =
                filters.sortBy && ['name', 'created_at', 'started_at', 'deadline', 'status'].includes(filters.sortBy)
                    ? (filters.sortBy as SortFieldProject)
                    : 'name';
            this.sortOrder = filters.sortOrder && ['asc', 'desc'].includes(filters.sortOrder) ? filters.sortOrder : 'asc';
            this.showTrashed = String(filters.trashed) === '1' || filters.trashed === true;
        },

        toggleSort(column: SortFieldProject) {
            if (this.sortBy === column) {
                this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortBy = column;
                this.sortOrder = 'asc';
            }
            this.updateFilters();
        },

        setStatusFilter(key: StatusKey | '') {
            this.status = this.status === key ? '' : key;
            this.updateFilters();
        },

        updateFilters() {
            doFilter({
                search: this.search,
                sortBy: this.sortBy,
                sortOrder: this.sortOrder,
                status: this.status || undefined,
                trashed: this.showTrashed,
            });
        },

        toggleFilters() {
            this.showFilters = !this.showFilters;
        },

        resetFilters() {
            this.search = '';
            this.status = '';
            this.sortBy = 'name';
            this.sortOrder = 'asc';
            this.showTrashed = false;
            this.updateFilters();
        },
    },
});
