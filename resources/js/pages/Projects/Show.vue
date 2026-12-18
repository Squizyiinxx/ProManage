<script setup lang="ts">
import AuditTrailSection from '@/components/project/projectShow/AuditTrailSection.vue';
import InfoSection from '@/components/project/projectShow/InfoSection.vue';
import RelatedTasks from '@/components/project/projectShow/RelatedTaskSection.vue';
import { Button } from '@/components/ui/button';
import usePermission from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import { BreadcrumbItem, Project } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    project: Project;
    auditTrail: any;
}>();

const { has } = usePermission();
const isCompleting = ref(false);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: 'Projects',
        href: '/projects',
    },
    {
        title: props.project.name,
        href: route('projects.show', props.project.id),
    },
]);

const markAsCompleted = () => {
    isCompleting.value = true;
    router.post(
        route('projects.mark-as-completed', props.project.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isCompleting.value = false;
            },
        },
    );
};
</script>

<template>
    <Head :title="project.name" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="container mx-auto space-y-6 px-4 py-6 md:px-8">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-primary text-2xl font-bold">{{ project.name }}</h1>
                <Button v-if="has('project.update') && project.status !== 'completed'" :disabled="isCompleting" @click="markAsCompleted">
                    {{ isCompleting ? 'Updating...' : 'Mark as Completed' }}
                </Button>
            </div>
            <InfoSection :project="project" title="Project Info" />
            <RelatedTasks :tasks="project?.tasks" :project-name="project?.name" title="Related Tasks" />
            <AuditTrailSection :audit-trail="auditTrail" title="Audit Trail" />
        </div>
    </AppLayout>
</template>
