<script setup lang="ts">
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import { DialogDescription, DialogTitle } from 'reka-ui';
import InputError from '../InputError.vue';

interface FormRoleProps {
    name: string | number;
    processing?: boolean;
    errors?: {
        name?: string;
    };
}

const props = defineProps<{
    form: FormRoleProps;
    title?: string;
    desc?: string;
    submit: () => void;
    buttonText?: string;
}>();

const emit = defineEmits<{
    'update:form': [form: FormRoleProps];
}>();

const updateField = (field: string, value: any) => {
    emit('update:form', { ...props.form, [field]: value });
};
</script>

<template>
    <form @submit.prevent="submit" class="w-full">
        <legend>
            <DialogTitle class="text-primary text-lg font-semibold">
                {{ props.title || 'Role' }}
            </DialogTitle>
            <DialogDescription class="text-muted-foreground mt-2 mb-5 text-sm leading-normal">
                {{ props.desc || 'Create or rename a role.' }}
            </DialogDescription>
        </legend>

        <fieldset class="mb-4 grid w-full gap-2">
            <Label for="role-name" class="text-sm">Role Name</Label>
            <Input
                id="role-name"
                :tabindex="1"
                :model-value="props.form.name"
                @update:model-value="updateField('name', $event)"
                class="mt-1 block w-full"
                placeholder="Enter role name"
                required
            />
            <InputError :message="props.form.errors?.name" />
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
