import type { PageProps } from '@inertiajs/core';
import type { LucideIcon } from 'lucide-vue-next';
import type { Config } from 'ziggy-js';

export interface Auth {
    user: User<RoleProps | null> | null;
    role: RoleProps | null;
    can: Record<string, boolean>;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
    permission?: string;
}

export interface RoleProps {
    uuid: string;
    name: string;
    guard_name?: string;
    permissions?: permissionProps[];
    users_count?: number;
}

export interface permissionProps {
    uuid: string;
    name: string;
}

export interface SharedData extends PageProps {
    name: string;
    supportEmail?: string | null;
    canResetPassword?: boolean;
    quote: { message: string; author: string };
    auth: Auth;
    ziggy: Config & { location: string };
    sidebarOpen: boolean;
    flash: {
        success?: string;
        error?: string;
        info?: string;
        warning?: string;
    };
}

export interface AttachmentItem {
    path: string;
    url: string;
    uploaded_at: string;
    original_name: string;
}

export interface ExportFile {
    id: string;
    file_path?: string;
    created_at?: string;
}

export interface Task {
    id: string;
    title: string;
    description?: string | null;
    created_by: string;
    project_id: string;
    assigned_to?: string | null;
    status: string;
    priority?: string | null;
    due_date?: string | null;
    attachments?: AttachmentItem[] | null;
    creator?: User | null;
    project?: Project | null;
    assigned?: User | null;
    created_at?: string;
    updated_at?: string;
    deleted_at?: string | null;
}

export interface User<T = RoleProps | null> {
    id: string;
    name: string;
    email: string;
    avatar?: string;
    role?: T;
    roles?: RoleProps[];
    is_active?: boolean | number;
    password?: string;
    password_confirmation?: string;
    preferences?: Record<string, any> | string | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    deleted_at?: string | null;
}

export interface Client {
    id: string;
    name: string;
    email: string;
    phone?: string | null;
    company?: string | null;
    projects?: Project[];
    address?: string | null;
    is_active: boolean;
    created_at?: string;
    updated_at?: string;
    deleted_at?: string | null;
}

export type ProjectStatus = 'planned' | 'in_progress' | 'completed';

export interface Project {
    id: string;
    name: string;
    description?: string | null;
    client_id?: string;
    manager_id?: string;
    client?: Client | null;
    tasks?: Task[];
    manager?: User | null;
    status: ProjectStatus;
    started_at: string | null;
    deadline: string | null;
    is_active?: boolean;
    attachments?: AttachmentItem[] | null;
    created_at?: string;
    updated_at?: string;
    deleted_at?: string | null;
}

export type BreadcrumbItemType = BreadcrumbItem;
export type SortOrder = 'asc' | 'desc';

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Pagination<T> {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    from: number | null;
    last_page: number;
    path: string;
    per_page: number;
    to: number | null;
    total: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

export interface Filters {
    search?: string;
    sortBy?: string;
    sortOrder?: SortOrder;
    trashed?: boolean;
}
