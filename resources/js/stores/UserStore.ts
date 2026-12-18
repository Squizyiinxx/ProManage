import { useFilterHandler } from '@/composables/useFilterProject';
import { Filters, Pagination, RoleProps, SortOrder, User } from '@/types';
import { defineStore } from 'pinia';

const doFilter = useFilterHandler('users', 300, ['users', 'filters']);

export const useUserStore = defineStore('users', {
    state: () => ({
        users: null as Pagination<User<RoleProps>> | null,
        role: null as RoleProps[] | null,
        search: '',
        sortBy: 'name' as string,
        sortOrder: 'asc' as SortOrder,
        showTrashed: false,
        showFilters: false,
    }),

    actions: {
        setUser(userPagination: Pagination<User<RoleProps>>) {
            this.users = userPagination;
        },
        setRole(roles: RoleProps[]) {
            this.role = roles;
        },

        setFilters(filters: Filters) {
            this.search = filters.search || '';
            this.sortBy = filters.sortBy && ['name', 'email', 'created_at', 'is_active'].includes(filters.sortBy) ? filters.sortBy : 'name';
            this.sortOrder = filters.sortOrder && ['asc', 'desc'].includes(filters.sortOrder) ? filters.sortOrder : 'asc';
            this.showTrashed = String(filters.trashed) === '1' || filters.trashed === true;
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
            this.updateFilters();
        },
    },
});
