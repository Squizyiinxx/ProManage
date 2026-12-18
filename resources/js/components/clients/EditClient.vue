<script setup lang="ts">
import DialogLayout from '@/layouts/DialogLayout.vue';
import { handleFormUpdate, stripPhonePrefix } from '@/lib/utils';
import { Client } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Pen } from 'lucide-vue-next';
import { watch } from 'vue';
import FormClient from './FormClient.vue';

const props = defineProps<{
    client: Client;
    title: string;
}>();

const form = useForm({
    name: '',
    email: '',
    phone: '',
    company: '',
    address: '',
});

const syncForm = () => {
    form.name = props.client.name ?? '';
    form.email = props.client.email ?? '';
    form.phone = stripPhonePrefix(props.client.phone);
    form.company = props.client.company ?? '';
    form.address = props.client.address ?? '';
};

watch(() => props.client, syncForm, { immediate: true });
</script>

<template>
    <DialogLayout :title="title" route-name="clients.update" method="put" :route-params="props.client.id" :form="form" @opened="syncForm">
        <template #trigger>
            <button
                type="button"
                aria-label="Edit Client"
                title="Edit Client"
                class="cursor-pointer rounded-full p-1 text-amber-500 transition hover:bg-muted hover:text-amber-600"
            >
                <Pen class="h-4 w-4" />
            </button>
        </template>
        <template #contentMain="{ form, title, submit }">
            <FormClient
                desc="Edit client contact information and company profile."
                :form="form"
                @update:form="handleFormUpdate(form, $event)"
                :title="title"
                :submit="submit"
            />
        </template>
    </DialogLayout>
</template>
