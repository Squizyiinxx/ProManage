<script setup lang="ts">
import type { AttachmentItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { File, Trash2, UploadCloud, XIcon } from 'lucide-vue-next';
import { ref } from 'vue';

const inputRef = ref<HTMLInputElement | null>(null);
const props = withDefaults(
    defineProps<{
        dataId: string;
        attachment?: AttachmentItem[] | null;
        routeName: string;
        downloadRouteName?: string;
        deleteRouteName?: string;
        canUpload?: boolean;
        canDelete?: boolean;
    }>(),
    {
        attachment: () => [],
        canUpload: true,
        canDelete: false,
    },
);

const form = useForm({
    attachment: null as File | null,
});

function handleFileChange(event: Event) {
    const file = (event.target as HTMLInputElement)?.files?.[0];
    if (!file) return;

    form.clearErrors();

    const isPdfMime = file.type === 'application/pdf';
    const isPdfExtension = file.name.toLowerCase().endsWith('.pdf');
    if (!isPdfMime && !isPdfExtension) {
        form.setError('attachment', 'Invalid file format. Please upload a PDF file.');
        return;
    }

    const sizeKB = file.size / 1024;
    if (sizeKB > 5120) {
        form.setError('attachment', 'File size must not exceed 5 MB.');
        return;
    }

    form.attachment = file;
}

function resetFile() {
    form.attachment = null;
    form.clearErrors();
    if (inputRef.value) inputRef.value.value = '';
}

function submitAttachment() {
    form.post(route(props.routeName, props.dataId), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            resetFile();
        },
    });
}

function getDownloadUrl(item: AttachmentItem, index: number): string {
    if (props.downloadRouteName) {
        return route(props.downloadRouteName, [props.dataId, index]);
    }
    return item.url;
}

function removeAttachment(index: number) {
    if (!props.deleteRouteName) return;
    router.delete(route(props.deleteRouteName, [props.dataId, index]), {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="w-full space-y-3">
        <h3 class="text-foreground text-base font-semibold">PDF Attachments</h3>

        <label
            v-if="canUpload"
            class="relative flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed px-6 py-8 transition-all duration-200"
            :class="form.errors.attachment ? 'border-destructive' : 'border-border hover:border-primary'"
        >
            <input
                ref="inputRef"
                type="file"
                accept=".pdf,application/pdf"
                class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                @change="handleFileChange"
            />
            <UploadCloud class="text-primary mb-2 h-8 w-8" />
            <span class="text-primary text-sm font-medium">Click to select a PDF file</span>
            <span class="text-muted-foreground mt-1 text-xs">Maximum size: 5 MB</span>
        </label>

        <div v-if="form.attachment" class="border-border bg-muted/40 flex flex-wrap items-center justify-between gap-2 rounded-md border px-3 py-2 text-sm">
            <span class="text-card-foreground flex items-center gap-2 truncate">
                <File class="h-4 w-4 shrink-0" />
                <span class="truncate">{{ form.attachment.name }}</span>
            </span>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    :disabled="form.processing"
                    @click="submitAttachment"
                    class="bg-primary text-primary-foreground hover:bg-primary/90 cursor-pointer rounded-md px-3 py-1.5 text-xs font-medium shadow-xs disabled:opacity-50"
                >
                    {{ form.processing ? 'Uploading...' : 'Save File' }}
                </button>
                <button
                    type="button"
                    :disabled="form.processing"
                    @click="resetFile"
                    class="bg-destructive text-destructive-foreground cursor-pointer rounded-md px-3 py-1.5 text-xs font-medium shadow-xs disabled:opacity-50"
                >
                    Reset
                </button>
            </div>
        </div>

        <span v-if="form.errors.attachment" class="text-destructive flex items-center gap-1.5 px-1 text-sm">
            <XIcon class="h-4 w-4 shrink-0" /> {{ form.errors.attachment }}
        </span>

        <div v-if="props.attachment && props.attachment.length > 0" class="space-y-2 pt-1">
            <div
                v-for="(item, index) in props.attachment"
                :key="item.path || index"
                class="border-border bg-muted/30 flex items-center justify-between gap-3 rounded-md border px-3 py-2 text-sm"
            >
                <div class="flex min-w-0 items-center gap-2">
                    <File class="text-primary h-4 w-4 shrink-0" />
                    <a
                        :href="getDownloadUrl(item, index)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-foreground hover:text-primary truncate font-medium underline"
                    >
                        {{ item.original_name }}
                    </a>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <span class="text-muted-foreground hidden text-xs sm:inline">{{ item.uploaded_at }}</span>
                    <button
                        v-if="canDelete && deleteRouteName"
                        type="button"
                        @click="removeAttachment(index)"
                        aria-label="Delete attachment"
                        class="text-destructive hover:bg-destructive/10 cursor-pointer rounded p-1 transition"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>

        <p v-else-if="!canUpload" class="text-muted-foreground text-sm">No attachments uploaded yet.</p>
    </div>
</template>
