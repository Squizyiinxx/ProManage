import { Filters, Pagination as BasePagination, Project } from '.';

export type Pagination = BasePagination<Project>;

export interface FiltersProject extends Filters {
    status?: StatusKey;
    client_id?: string;
    manager_id?: string;
}

export type SortFieldProject = 'name' | 'created_at' | 'started_at' | 'deadline' | 'status';
export type StatusKey = 'planned' | 'in_progress' | 'completed';

export type FilterParams = {
    [key: string]: string | number | boolean | null | undefined;
} & Filters & {
        page?: number;
    };

export interface ProjectForm {
    name: string;
    description: string;
    client_id: string;
    manager_id: string;
    status?: StatusKey | string;
    started_at: string;
    deadline: string;
    processing?: boolean;
    errors: Partial<Record<'name' | 'description' | 'client_id' | 'manager_id' | 'status' | 'started_at' | 'deadline', string>>;
    post: (url: string) => void;
}
