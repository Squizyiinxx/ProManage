import { Filters } from '.';

export interface TaskForm {
    title: string;
    description?: string;
    project_id: string;
    assigned_to: string;
    status: string;
    priority: string;
    due_date: string;
    processing?: boolean;
    errors: Partial<Record<'title' | 'description' | 'project_id' | 'assigned_to' | 'status' | 'priority' | 'due_date', string>>;
    post: (url: string) => void;
}

export interface TaskFilters extends Filters {
    status?: string;
    priority?: string;
    assigned_to?: string;
    project_id?: string;
}
