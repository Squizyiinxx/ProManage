<script setup lang="ts">
import { Project } from '@/types';
import { router } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { DialogDescription, DialogTitle } from 'reka-ui';
import { ref } from 'vue';
import ModalDialog from '../ModalDialog.vue';
import { Button } from '../ui/button';

const props = defineProps<{
    project: Project;
}>();

const isOpen = ref(false);
const processing = ref(false);

const submit = () => {
    processing.value = true;
    router.delete(route('projects.destroy', props.project.id), {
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
                aria-label="Delete Project"
                title="Delete Project"
                class="cursor-pointer rounded-full p-1 text-rose-600 transition hover:bg-muted hover:text-rose-700"
            >
                <Trash2 class="h-4 w-4" />
            </button>
        </template>
        <template #contentMain>
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <DialogTitle class="text-primary text-lg font-semibold">Delete Project</DialogTitle>
                    <DialogDescription class="text-muted-foreground mt-1 text-sm text-pretty">
                        Are you sure you want to delete the project "{{ props.project.name }}"? You can restore it later from deleted items.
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
