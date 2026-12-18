export interface UserForm {
    name: string;
    email: string;
    role: string;
    is_active: number | boolean;
    password?: string;
    password_confirmation?: string;
    processing?: boolean;
    errors: Partial<Record<'name' | 'email' | 'role' | 'is_active' | 'password' | 'password_confirmation', string>>;
    post: (url: string) => void;
}
