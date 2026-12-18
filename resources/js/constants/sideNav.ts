import { NavItem } from '@/types';
import { LayoutGrid, LucideCheckSquare, LucideFolderArchive, LucideKeyRound, LucideUsers, UserCircle2Icon } from 'lucide-vue-next';

export const navItems: NavItem[] = [
    { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
    { title: 'Projects', href: '/projects', icon: LucideFolderArchive, permission: 'project.view' },
    { title: 'Tasks', href: '/tasks', icon: LucideCheckSquare, permission: 'task.view' },
    { title: 'Clients', href: '/clients', icon: UserCircle2Icon, permission: 'client.view' },
    { title: 'Users', href: '/users', icon: LucideUsers, permission: 'user.view' },
    { title: 'Roles', href: '/roles', icon: LucideKeyRound, permission: 'role.view' },
];

export const defaultNavItems = navItems.filter((item) => !item.permission);
