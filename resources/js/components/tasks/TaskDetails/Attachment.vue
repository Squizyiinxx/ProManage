<script setup lang="ts">
import FileUploadPDF from '@/components/FileUploadPDF.vue';
import Card from '@/layouts/Card.vue';
import type { AttachmentItem } from '@/types';

defineProps<{
    attachment?: AttachmentItem[] | null;
    taskId: string;
    canUpload?: boolean;
    canDelete?: boolean;
}>();
</script>

<template>
    <Card title="Attachments">
        <template #main>
            <FileUploadPDF
                route-name="task.upload-attachment"
                download-route-name="task.download-attachment"
                delete-route-name="task.delete-attachment"
                :can-upload="canUpload"
                :can-delete="canDelete"
                :attachment="attachment"
                :data-id="taskId"
            />
        </template>
    </Card>
</template>
