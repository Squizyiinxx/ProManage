import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export default function usePermission() {
    const page = usePage<SharedData>();
    const can = computed(() => page.props.auth?.can || {});

    const has = (permission: string): boolean => {
        return !!can.value[permission];
    };

    const any = (...permissions: string[]): boolean => {
        return permissions.some((permission) => has(permission));
    };

    const all = (...permissions: string[]): boolean => {
        return permissions.every((permission) => has(permission));
    };

    return { can, has, any, all };
}
