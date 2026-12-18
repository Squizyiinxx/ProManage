<script setup lang="ts">
import ModalDialog from '@/components/ModalDialog.vue';
import { ref, watch } from 'vue';

interface DialogLayoutProps {
    title: string;
    form: any;
    routeName: string;
    routeParams?: string | number;
    method?: 'post' | 'put' | 'patch' | 'delete';
}

const props = defineProps<DialogLayoutProps>();
const emit = defineEmits<{
    opened: [];
    closed: [];
}>();

const isOpen = ref(false);

watch(isOpen, (open) => {
    if (open) {
        emit('opened');
    } else {
        props.form.clearErrors?.();
        emit('closed');
    }
});

const submit = () => {
    const method = props.method ?? 'post';

    if (typeof props.form.transform === 'function') {
        props.form.transform((data: any) => {
            if ('is_active' in data) {
                return {
                    ...data,
                    is_active: Boolean(Number(data.is_active)),
                };
            }

            return data;
        });
    }

    const inertiaOptions = {
        preserveScroll: true,
        onSuccess: () => {
            isOpen.value = false;
            if (method === 'post' && typeof props.form.reset === 'function') {
                props.form.reset();
                props.form.clearErrors?.();
            }
        },
    };

    const targetUrl = props.routeParams !== undefined ? route(props.routeName, props.routeParams) : route(props.routeName);

    if (method === 'put') {
        props.form.put(targetUrl, inertiaOptions);
    } else if (method === 'patch') {
        props.form.patch(targetUrl, inertiaOptions);
    } else if (method === 'delete') {
        props.form.delete(targetUrl, inertiaOptions);
    } else {
        props.form.post(targetUrl, inertiaOptions);
    }
};
</script>

<template>
    <ModalDialog v-model:open="isOpen">
        <template #trigger>
            <slot name="trigger" />
        </template>
        <template #contentMain>
            <slot name="contentMain" :form="form" :title="title" :submit="submit" />
        </template>
    </ModalDialog>
</template>
