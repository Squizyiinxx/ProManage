import { Filters } from '.';

export interface FiltersClient extends Filters {
    datePreset?: string;
}

export interface ClientForm {
    name: string;
    email: string;
    phone: string;
    company: string;
    address: string;
    is_active?: boolean | number;
    processing?: boolean;
    errors: Partial<Record<'name' | 'email' | 'phone' | 'company' | 'address' | 'is_active', string>>;
    post: (url: string) => void;
}
