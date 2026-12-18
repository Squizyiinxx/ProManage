<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, Upload, X } from 'lucide-vue-next';
import { DialogDescription, DialogTitle } from 'reka-ui';
import { computed, ref, useId, watch } from 'vue';
import ModalDialog from '../ModalDialog.vue';
import Button from '../ui/button/Button.vue';

export type ImportTemplateType = 'projects' | 'tasks' | 'clients' | 'users';

interface TemplateMeta {
    required: string[];
    optional: string[];
    hint: string;
}

const templateMetaMap: Record<ImportTemplateType, TemplateMeta> = {
    clients: {
        required: ['name', 'email'],
        optional: ['phone', 'company', 'address', 'is_active'],
        hint: 'Use 1/0 (or true/false) for is_active. Replace the sample row with your data.',
    },
    projects: {
        required: ['name', 'client_id', 'manager_id', 'status'],
        optional: ['started_at', 'deadline', 'description'],
        hint: 'Use existing UUIDs for client_id and manager_id. Status: planned, in_progress, or completed.',
    },
    tasks: {
        required: ['title', 'project_id', 'status'],
        optional: ['description', 'assigned_to', 'priority', 'due_date'],
        hint: 'Use existing UUIDs for project_id and assigned_to. Status: pending, in_progress, completed. Priority: low, medium, high.',
    },
    users: {
        required: ['name', 'email', 'password'],
        optional: ['is_active'],
        hint: 'Password must be at least 8 characters. Use 1/0 for is_active. Replace the sample row with your data.',
    },
};

const inputId = useId();
const fileInputRef = ref<HTMLInputElement | null>(null);
const isOpen = ref(false);
const isDragging = ref(false);
const clientError = ref('');

const props = defineProps<{
    title: string;
    routeName: string;
    templateType?: ImportTemplateType;
}>();

const templateMeta = computed(() => (props.templateType ? templateMetaMap[props.templateType] : null));
const templateHref = computed(() => (props.templateType ? route('import.template', props.templateType) : null));

const form = useForm({
    file: null as File | null,
});

const clearFileInput = () => {
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
};

const removeFile = () => {
    form.file = null;
    clientError.value = '';
    form.clearErrors();
    clearFileInput();
};

watch(isOpen, (value) => {
    if (!value) {
        isDragging.value = false;
        removeFile();
    }
});

const allowedTypes = [
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'text/csv',
    'application/csv',
    'text/plain',
];
const allowedExtensions = ['.xlsx', '.xls', '.csv'];
const maxFileSizeBytes = 10 * 1024 * 1024;

const selectFile = (file: File | undefined) => {
    if (!file) return;

    const lowerName = file.name.toLowerCase();
    const hasValidExtension = allowedExtensions.some((ext) => lowerName.endsWith(ext));
    const hasValidMime = !file.type || allowedTypes.includes(file.type);

    if (!hasValidExtension || !hasValidMime) {
        form.file = null;
        clientError.value = 'Please upload a valid Excel (.xlsx, .xls) or CSV (.csv) file.';
        clearFileInput();
        return;
    }

    if (file.size > maxFileSizeBytes) {
        form.file = null;
        clientError.value = 'File size must not exceed 10 MB.';
        clearFileInput();
        return;
    }

    clientError.value = '';
    form.clearErrors();
    form.file = file;
};

const handleImport = (event: Event) => {
    const input = event.target as HTMLInputElement;
    selectFile(input.files?.[0]);
};

const handleDrop = (event: DragEvent) => {
    isDragging.value = false;
    selectFile(event.dataTransfer?.files?.[0]);
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const submit = () => {
    if (!form.file) {
        clientError.value = 'Please choose a file to import.';
        return;
    }

    form.post(route(props.routeName), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            isOpen.value = false;
        },
    });
};
</script>

<template>
    <ModalDialog v-model:open="isOpen">
        <template #trigger>
            <button
                type="button"
                aria-label="Import Data"
                class="border-border bg-secondary/15 text-foreground hover:bg-secondary/25 inline-flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium shadow-xs transition"
            >
                <FileSpreadsheet class="h-4 w-4" />
                <span>Import</span>
            </button>
        </template>

        <template #contentMain>
            <form @submit.prevent="submit" class="space-y-4">
                <div class="pr-8">
                    <DialogTitle class="text-foreground text-xl font-semibold">{{ title }}</DialogTitle>
                    <DialogDescription class="text-muted-foreground mt-1 text-sm">
                        Upload an Excel (.xlsx, .xls) or CSV (.csv) file containing your records.
                    </DialogDescription>
                </div>

                <div v-if="templateMeta && templateHref" class="border-border bg-muted/40 space-y-2.5 rounded-lg border p-3.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-foreground font-medium">Need a sample format?</span>
                        <a
                            :href="templateHref"
                            download
                            class="text-primary border-primary/40 hover:bg-primary/10 inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 font-medium transition"
                        >
                            <Download class="h-3.5 w-3.5" />
                            Download CSV Template
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-muted-foreground">Required:</span>
                        <code
                            v-for="col in templateMeta.required"
                            :key="col"
                            class="bg-background border-border text-foreground rounded border px-1.5 py-0.5 font-mono text-[11px]"
                        >
                            {{ col }}
                        </code>
                    </div>

                    <p v-if="templateMeta.optional.length > 0" class="text-muted-foreground">
                        Optional:
                        <span class="font-mono text-[11px]">{{ templateMeta.optional.join(', ') }}</span>
                    </p>

                    <p class="text-muted-foreground leading-relaxed">{{ templateMeta.hint }}</p>
                </div>

                <div>
                    <input
                        :id="inputId"
                        ref="fileInputRef"
                        type="file"
                        accept=".xlsx,.xls,.csv"
                        class="hidden"
                        :disabled="form.processing"
                        @change="handleImport"
                    />

                    <div
                        v-if="form.file"
                        class="border-border bg-muted/30 flex items-center justify-between gap-3 rounded-lg border px-4 py-3"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <FileSpreadsheet class="text-primary h-5 w-5 shrink-0" />
                            <div class="min-w-0">
                                <p class="text-foreground truncate text-sm font-medium">{{ form.file.name }}</p>
                                <p class="text-muted-foreground text-xs">{{ formatFileSize(form.file.size) }}</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            aria-label="Remove selected file"
                            class="text-muted-foreground hover:text-destructive hover:bg-muted cursor-pointer rounded-md p-1 transition"
                            :disabled="form.processing"
                            @click="removeFile"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <label
                        v-else
                        :for="inputId"
                        :class="[
                            'flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed px-4 py-7 text-center transition',
                            isDragging ? 'border-primary bg-primary/5' : 'border-border hover:border-primary/50 hover:bg-muted/30',
                        ]"
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleDrop"
                    >
                        <Upload class="text-muted-foreground h-6 w-6" />
                        <span class="text-foreground text-sm font-medium">Click to choose a file or drag and drop</span>
                        <span class="text-muted-foreground text-xs">.xlsx, .xls, or .csv (max 10 MB)</span>
                    </label>
                </div>

                <p v-if="clientError || form.errors.file" class="text-destructive text-sm font-medium">
                    {{ clientError || form.errors.file }}
                </p>

                <div class="flex justify-end gap-3 pt-1">
                    <Button type="button" variant="outline" :disabled="form.processing" @click="isOpen = false">Cancel</Button>
                    <Button type="submit" variant="default" :disabled="!form.file || form.processing">
                        {{ form.processing ? 'Importing...' : 'Import' }}
                    </Button>
                </div>
            </form>
        </template>
    </ModalDialog>
</template>
