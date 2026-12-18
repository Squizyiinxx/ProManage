<script setup lang="ts">
import { RoleProps } from '@/types';
import { router } from '@inertiajs/vue3';
import { DialogDescription, DialogTitle } from 'reka-ui';
import { ref } from 'vue';
import ModalDialog from '../ModalDialog.vue';
import { Button } from '../ui/button';

const props = defineProps<{
    role: RoleProps;
    title?: string;
}>();

const isOpen = ref(false);
const processing = ref(false);

const submit = () => {
    processing.value = true;
    router.delete(route('role.destroy', props.role.uuid), {
        preserveScroll: true,
        onSuccess: () => {
            isOpen.value = false;
        },
        onFinish: () => {
            processing.value = false;
        },
    });
};
</script>

<template>
    <ModalDialog v-model:open="isOpen">
        <template #trigger>
            <button
                type="button"
                aria-label="Delete Role"
                class="border-destructive text-destructive hover:bg-destructive hover:text-destructive-foreground cursor-pointer rounded-lg border px-4 py-2 text-sm font-medium transition"
            >
                Delete
            </button>
        </template>
        <template #contentMain>
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <DialogTitle class="text-primary text-lg font-semibold">Delete {{ props.title || 'Role' }}</DialogTitle>
                    <DialogDescription class="text-muted-foreground mt-1 text-sm text-pretty">
                        Are you sure you want to delete the role "{{ props.role.name }}"?
                    </DialogDescription>
                </div>
                <div class="flex w-full justify-end gap-3">
                    <Button type="button" variant="outline" @click="isOpen = false" :disabled="processing">Cancel</Button>
                    <Button type="submit" variant="destructive" :disabled="processing">
                        {{ processing ? 'Deleting...' : 'Delete' }}
                    </Button>
                </div>
            </form>
        </template>
    </ModalDialog>
</template>
