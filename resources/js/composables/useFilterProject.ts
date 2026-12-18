import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { watch, type Ref } from 'vue';

export function useFilterSync(filters: Ref<any>[], callback: () => void, delay = 300) {
    const debouncedCallback = useDebounceFn(callback, delay);
    filters.forEach((filterRef) => watch(filterRef, () => debouncedCallback()));
}

export function useFilterHandler(routeName: string, delay = 300, only?: string[]) {
    return useDebounceFn((params: Record<string, any>) => {
        const filteredParams = Object.fromEntries(
            Object.entries(params).filter(([, v]) => v !== '' && v !== null && v !== undefined && v !== false),
        );

        router.get(route(routeName), filteredParams, {
            preserveState: true,
            replace: true,
            preserveScroll: true,
            ...(only ? { only } : {}),
            onError: (errors) => console.error(errors),
        });
    }, delay);
}
