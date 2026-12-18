<script setup lang="ts">
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import { ClientForm } from '@/types/client';
import { DialogDescription, DialogTitle } from 'reka-ui';
import InputError from '../InputError.vue';

const props = defineProps<{
    form: ClientForm;
    title?: string;
    desc?: string;
    submit: () => void;
    buttonText?: string;
}>();

const emit = defineEmits<{
    'update:form': [form: ClientForm];
}>();

const updateField = (field: string, value: any) => {
    emit('update:form', { ...props.form, [field]: value });
};

const formatPhoneNumber = (event: Event) => {
    const input = event.target as HTMLInputElement;
    let value = input.value.replace(/\D/g, '');
    if (value.startsWith('62')) {
        value = value.slice(2);
    }
    value = value.replace(/^0+/, '');

    if (value.length > 3 && value.length <= 7) {
        value = value.slice(0, 3) + '-' + value.slice(3);
    } else if (value.length > 7) {
        value = value.slice(0, 3) + '-' + value.slice(3, 7) + '-' + value.slice(7);
    }
    input.value = value;
    updateField('phone', value);
};
</script>

<template>
    <form @submit.prevent="submit" class="w-full">
        <legend>
            <DialogTitle class="text-primary text-lg font-semibold">
                {{ props.title || 'Client' }}
            </DialogTitle>
            <DialogDescription class="text-muted-foreground mt-2 mb-5 text-sm leading-normal">
                {{ props.desc || 'Manage client contact information.' }}
            </DialogDescription>
        </legend>

        <fieldset class="mb-4 grid gap-2">
            <Label for="client_name" class="text-sm">Client Name</Label>
            <Input
                id="client_name"
                :model-value="props.form.name"
                @update:model-value="updateField('name', $event)"
                class="mt-1 block w-full"
                placeholder="Enter client name"
                required
            />
            <InputError :message="props.form.errors?.name" />
        </fieldset>

        <fieldset class="mb-4 grid gap-2">
            <Label for="client_email" class="text-sm">Email Client</Label>
            <Input
                id="client_email"
                type="email"
                :model-value="props.form.email"
                @update:model-value="updateField('email', $event)"
                class="mt-1 block w-full"
                placeholder="client@example.com"
                required
            />
            <InputError :message="props.form.errors?.email" />
        </fieldset>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <fieldset class="mb-4 grid w-full gap-2">
                <Label for="phone" class="text-sm">Phone Number</Label>
                <div class="relative flex items-center">
                    <span class="text-muted-foreground pointer-events-none absolute left-3 text-sm">+62</span>
                    <Input
                        id="phone"
                        type="tel"
                        :model-value="props.form.phone"
                        class="mt-1 block w-full pl-11"
                        placeholder="812-3456-7890"
                        required
                        @input="formatPhoneNumber"
                        maxlength="16"
                    />
                </div>
                <InputError :message="props.form.errors?.phone" />
            </fieldset>

            <fieldset class="mb-4 grid w-full gap-2">
                <Label for="company" class="text-sm">Company</Label>
                <Input
                    id="company"
                    type="text"
                    :model-value="props.form.company"
                    @update:model-value="updateField('company', $event)"
                    class="mt-1 block w-full"
                    placeholder="Enter company"
                    required
                />
                <InputError :message="props.form.errors?.company" />
            </fieldset>
        </div>

        <fieldset class="mb-4 grid w-full gap-2">
            <Label for="address" class="text-sm">Address</Label>
            <Input
                id="address"
                type="text"
                :model-value="props.form.address"
                @update:model-value="updateField('address', $event)"
                class="mt-1 block w-full"
                placeholder="Enter address"
                required
            />
            <InputError :message="props.form.errors?.address" />
        </fieldset>

        <div class="mt-6 flex justify-end">
            <button
                type="submit"
                :disabled="props.form.processing"
                class="bg-primary text-primary-foreground hover:bg-primary/90 inline-flex h-9 cursor-pointer items-center justify-center rounded-lg px-4 text-sm font-semibold transition-colors disabled:opacity-50"
            >
                {{ props.form.processing ? 'Saving...' : buttonText || 'Save changes' }}
            </button>
        </div>
    </form>
</template>
