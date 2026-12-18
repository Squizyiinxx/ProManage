<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { DialogDescription, DialogTitle } from 'reka-ui';
import { computed, ref } from 'vue';
import ModalDialog from '../ModalDialog.vue';
import ScrollArea from '../ScrollArea.vue';
import Label from '../ui/label/Label.vue';

const props = defineProps<{
    title: string;
    routeName: string;
    columnLabels: [string, string][];
}>();

const availableColumns = computed(() => props.columnLabels ?? []);
const selectedFields = ref<string[]>([]);
const validationError = ref('');
const isSubmitting = ref(false);
const isOpen = ref(false);

const toggleSelect = (field: string) => {
    validationError.value = '';
    const index = selectedFields.value.indexOf(field);
    if (index > -1) {
        selectedFields.value.splice(index, 1);
    } else {
        selectedFields.value.push(field);
    }
};

const selectAll = () => {
    validationError.value = '';
    if (selectedFields.value.length === availableColumns.value.length) {
        selectedFields.value = [];
    } else {
        selectedFields.value = availableColumns.value.map(([key]) => key);
    }
};

const saveChanges = () => {
    if (selectedFields.value.length === 0) {
        validationError.value = 'Please select at least one column to export.';
        return;
    }

    isSubmitting.value = true;
    router.post(
        route(props.routeName),
        { fields: selectedFields.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                isOpen.value = false;
                validationError.value = '';
            },
            onFinish: () => {
                isSubmitting.value = false;
            },
        },
    );
};
</script>

<template>
    <ModalDialog v-model:open="isOpen">
        <template #trigger>
            <button
                type="button"
                aria-label="Export Data"
                class="text-primary border-primary hover:bg-primary hover:text-primary-foreground cursor-pointer rounded-md border px-3 py-2 text-sm font-medium transition"
            >
                Export
            </button>
        </template>

        <template #contentMain>
            <div class="mb-4 flex items-center justify-between pr-8">
                <div>
                    <DialogTitle class="text-foreground text-xl font-semibold">{{ title }}</DialogTitle>
                    <DialogDescription class="text-muted-foreground mt-1 text-sm">
                        Choose the columns you want to include in the Excel export.
                    </DialogDescription>
                </div>
                <button
                    type="button"
                    @click="selectAll"
                    class="text-primary hover:underline cursor-pointer text-xs font-medium"
                >
                    {{ selectedFields.length === availableColumns.length ? 'Clear all' : 'Select all' }}
                </button>
            </div>

            <ScrollArea class="max-h-64 pr-2">
                <div class="space-y-1">
                    <Label
                        v-for="[key, label] in availableColumns"
                        :key="key"
                        :for="`field-${key}`"
                        class="border-border flex w-full cursor-pointer items-center justify-between border-b py-2.5 last:border-b-0"
                    >
                        <span class="text-foreground text-sm">{{ label }}</span>
                        <input
                            :id="`field-${key}`"
                            type="checkbox"
                            class="accent-primary border-input h-4 w-4 cursor-pointer rounded"
                            :checked="selectedFields.includes(key)"
                            @change="() => toggleSelect(key)"
                        />
                    </Label>
                </div>
            </ScrollArea>

            <p v-if="validationError" class="text-destructive mt-3 text-sm font-medium">{{ validationError }}</p>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    @click="isOpen = false"
                    class="border-border text-muted-foreground hover:bg-muted cursor-pointer rounded-md border px-4 py-2 text-sm transition"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="isSubmitting"
                    @click="saveChanges"
                    class="bg-primary text-primary-foreground hover:bg-primary/90 cursor-pointer rounded-md px-4 py-2 text-sm font-medium transition disabled:opacity-50"
                >
                    {{ isSubmitting ? 'Exporting...' : 'Export' }}
                </button>
            </div>
        </template>
    </ModalDialog>
</template>
