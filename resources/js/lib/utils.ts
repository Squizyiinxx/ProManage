import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function formatDate(input: any): string {
    if (!input) return '-';
    const date = new Date(input);
    if (Number.isNaN(date.getTime())) return '-';

    const day = String(date.getDate()).padStart(2, '0');
    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const month = monthNames[date.getMonth()];
    const year = date.getFullYear();

    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');

    return `${day} ${month} ${year} ${hours}:${minutes}`;
}

export function toDateTimeLocal(input?: string | null): string {
    if (!input) return '';
    const date = new Date(input);
    if (Number.isNaN(date.getTime())) {
        return String(input).replace(' ', 'T').slice(0, 16);
    }

    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export function stripPhonePrefix(phone?: string | null): string {
    if (!phone) return '';
    let digits = phone.replace(/\D/g, '');
    if (digits.startsWith('62')) {
        digits = digits.slice(2);
    }
    digits = digits.replace(/^0+/, '');

    if (digits.length > 7) {
        return `${digits.slice(0, 3)}-${digits.slice(3, 7)}-${digits.slice(7)}`;
    }
    if (digits.length > 3) {
        return `${digits.slice(0, 3)}-${digits.slice(3)}`;
    }

    return digits;
}

export function getStatusMeta(status?: string | null): { label: string; class: string } {
    switch (status) {
        case 'planned':
            return {
                label: 'Planned',
                class: 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
            };
        case 'pending':
            return {
                label: 'Pending',
                class: 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
            };
        case 'in_progress':
            return {
                label: 'In Progress',
                class: 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800',
            };
        case 'completed':
            return {
                label: 'Completed',
                class: 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800',
            };
        default:
            return {
                label: status || 'Unknown',
                class: 'bg-muted text-muted-foreground border-border',
            };
    }
}

export function getPriorityMeta(priority?: string | null): { label: string; class: string } {
    switch (priority) {
        case 'low':
            return {
                label: 'Low',
                class: 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800',
            };
        case 'medium':
            return {
                label: 'Medium',
                class: 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
            };
        case 'high':
            return {
                label: 'High',
                class: 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800',
            };
        default:
            return {
                label: priority || 'Normal',
                class: 'bg-muted text-muted-foreground border-border',
            };
    }
}

export function isOverdue(dueDate?: string | null, status?: string | null): boolean {
    if (!dueDate || status === 'completed') return false;
    const date = new Date(dueDate);
    if (Number.isNaN(date.getTime())) return false;
    return date.getTime() < Date.now();
}

export function handleFormUpdate(form: any, newForm: any) {
    Object.assign(form, newForm);
}
