<script setup lang="ts">
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import { is_activeOptions } from '@/constants';
import { useUserStore } from '@/stores/UserStore';
import { UserForm } from '@/types/user';
import { storeToRefs } from 'pinia';
import { DialogDescription, DialogTitle } from 'reka-ui';
import { computed, useId } from 'vue';
import InputError from '../InputError.vue';
import Select from '../Select.vue';

const props = defineProps<{
    form: UserForm;
    title?: string;
    desc?: string;
    isEdit?: boolean;
    submit: () => void;
    buttonText?: string;
}>();

const emit = defineEmits<{
    'update:form': [form: UserForm];
}>();

const updateField = (field: string, value: any) => {
    emit('update:form', { ...props.form, [field]: value });
};

const { role } = storeToRefs(useUserStore());
const isEditMode = computed(() => props.isEdit ?? Boolean(props.title?.includes('Edit')));
const idPrefix = useId();
</script>

<template>
    <form @submit.prevent="submit" class="w-full">
        <legend>
            <DialogTitle class="text-primary text-lg font-semibold">
                {{ props.title || 'User' }}
            </DialogTitle>
            <DialogDescription class="text-muted-foreground mt-2 mb-5 text-sm leading-normal">
                {{ props.desc || 'Manage user account and role.' }}
            </DialogDescription>
        </legend>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <fieldset class="mb-4 grid w-full gap-2">
                <Label :for="`${idPrefix}-username`" class="text-sm">Name</Label>
                <Input
                    :id="`${idPrefix}-username`"
                    :tabindex="1"
                    autocomplete="name"
                    :model-value="props.form.name"
                    @update:model-value="updateField('name', $event)"
                    class="mt-1 block w-full"
                    placeholder="Enter user name"
                    required
                />
                <InputError :message="props.form.errors?.name" />
            </fieldset>

            <fieldset class="mb-4 grid w-full gap-2">
                <Label :for="`${idPrefix}-email`" class="text-sm">Email</Label>
                <Input
                    :id="`${idPrefix}-email`"
                    type="email"
                    :tabindex="2"
                    autocomplete="email"
                    :model-value="props.form.email"
                    @update:model-value="updateField('email', $event)"
                    class="mt-1 block w-full"
                    placeholder="user@example.com"
                    required
                />
                <InputError :message="props.form.errors?.email" />
            </fieldset>
        </div>

        <div v-if="!isEditMode" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <fieldset class="mb-4 grid w-full gap-2">
                <Label :for="`${idPrefix}-password`" class="text-sm">Password</Label>
                <Input
                    :id="`${idPrefix}-password`"
                    type="password"
                    required
                    :tabindex="3"
                    autocomplete="new-password"
                    :model-value="props.form.password ?? ''"
                    @update:model-value="updateField('password', $event)"
                    placeholder="Password"
                />
                <InputError :message="form.errors?.password" />
            </fieldset>

            <fieldset class="mb-4 grid w-full gap-2">
                <Label :for="`${idPrefix}-password-confirmation`" class="text-sm">Confirm Password</Label>
                <Input
                    :id="`${idPrefix}-password-confirmation`"
                    type="password"
                    required
                    :tabindex="4"
                    autocomplete="new-password"
                    :model-value="props.form.password_confirmation ?? ''"
                    @update:model-value="updateField('password_confirmation', $event)"
                    placeholder="Confirm password"
                />
                <InputError :message="form.errors?.password_confirmation" />
            </fieldset>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <fieldset class="mb-4 grid w-full gap-2">
                <Label :for="`${idPrefix}-role`" class="text-sm">Role</Label>
                <Select :model-value="props.form.role" @update:model-value="updateField('role', $event)" title="Role" :options="role" />
                <InputError :message="props.form.errors?.role" />
            </fieldset>

            <fieldset class="mb-4 grid w-full gap-2">
                <Label :for="`${idPrefix}-active`" class="text-sm">Status</Label>
                <Select
                    :id="`${idPrefix}-active`"
                    :model-value="Number(props.form.is_active)"
                    @update:model-value="updateField('is_active', $event)"
                    :options="is_activeOptions"
                    title="Status"
                />
                <InputError :message="props.form.errors?.is_active" />
            </fieldset>
        </div>

        <div v-if="isEditMode" class="border-border mt-2 border-t pt-4">
            <div class="mb-3">
                <h4 class="text-foreground text-sm font-medium">Reset Password (Optional)</h4>
                <p class="text-muted-foreground text-xs">
                    Leave blank to keep the current password. Share the new password with the user after saving.
                </p>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <fieldset class="grid w-full gap-2">
                    <Label :for="`${idPrefix}-new-password`" class="text-sm">New Password</Label>
                    <Input
                        :id="`${idPrefix}-new-password`"
                        type="password"
                        autocomplete="new-password"
                        :model-value="props.form.password ?? ''"
                        @update:model-value="updateField('password', $event)"
                        placeholder="Leave blank to keep current"
                    />
                    <InputError :message="form.errors?.password" />
                </fieldset>

                <fieldset class="grid w-full gap-2">
                    <Label :for="`${idPrefix}-new-password-confirmation`" class="text-sm">Confirm New Password</Label>
                    <Input
                        :id="`${idPrefix}-new-password-confirmation`"
                        type="password"
                        autocomplete="new-password"
                        :model-value="props.form.password_confirmation ?? ''"
                        @update:model-value="updateField('password_confirmation', $event)"
                        placeholder="Confirm new password"
                    />
                    <InputError :message="form.errors?.password_confirmation" />
                </fieldset>
            </div>
        </div>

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
