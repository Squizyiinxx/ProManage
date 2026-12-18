<script setup lang="ts">
import DialogLayout from '@/layouts/DialogLayout.vue';
import { handleFormUpdate } from '@/lib/utils';
import { useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import FormClient from './FormClient.vue';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    company: '',
    address: '',
});

defineProps<{
    title: string;
}>();
</script>

<template>
    <DialogLayout :title="title" route-name="clients.store" :form="form">
        <template #trigger>
            <button
                type="button"
                class="inline-flex cursor-pointer items-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none"
            >
                <Plus class="mr-2 h-4 w-4" />
                {{ title }}
            </button>
        </template>

        <template #contentMain="{ form, title, submit }">
            <FormClient
                :form="form"
                @update:form="handleFormUpdate(form, $event)"
                :title="title"
                desc="Add a new client to associate with your projects."
                button-text="Add Client"
                :submit="submit"
            />
        </template>
    </DialogLayout>
</template>
