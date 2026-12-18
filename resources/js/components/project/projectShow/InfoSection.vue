<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import usePermission from '@/composables/usePermission';
import Card from '@/layouts/Card.vue';
import { formatDate } from '@/lib/utils';
import { Project } from '@/types';
import { Link } from '@inertiajs/vue3';
import { Calendar, CheckCircle, Folder, User2, Workflow, XCircle } from 'lucide-vue-next';
import CardList from '../../CardList.vue';
import FileUploadPDF from '../../FileUploadPDF.vue';

defineProps<{
    project: Project;
    title?: string;
}>();

const { has } = usePermission();
</script>

<template>
    <Card :title="title || 'Project Info'">
        <template #icon>
            <Folder class="text-primary mr-2 h-5 w-5" />
        </template>
        <template #main>
            <div class="mb-6 space-y-3">
                <CardList title="Project ID">
                    <span class="font-mono text-sm">{{ project.id }}</span>
                </CardList>
                <CardList title="Project Name">
                    <Workflow class="h-4 w-4 text-blue-500" />
                    <span>{{ project.name }}</span>
                </CardList>
                <CardList title="Description">
                    <span class="text-muted-foreground font-normal">{{ project.description || '-' }}</span>
                </CardList>
                <CardList title="Client">
                    <User2 class="h-4 w-4 text-blue-500" />
                    <Link
                        v-if="project.client && has('client.view')"
                        :href="route('clients.show', project.client.id)"
                        class="text-primary capitalize hover:underline"
                    >
                        {{ project.client.name }}
                    </Link>
                    <span v-else>{{ project.client?.name || '-' }}</span>
                </CardList>
                <CardList title="Assigned Manager">
                    <User2 class="h-4 w-4 text-blue-500" />
                    <Link
                        v-if="project.manager && has('user.view')"
                        :href="route('users.show', project.manager.id)"
                        class="text-primary capitalize hover:underline"
                    >
                        {{ project.manager.name }}
                    </Link>
                    <span v-else>{{ project.manager?.name || '-' }}</span>
                </CardList>
                <CardList title="Started At">
                    <Calendar class="text-muted-foreground h-4 w-4" />
                    <span>{{ formatDate(project.started_at) }}</span>
                </CardList>
                <CardList title="Deadline">
                    <Calendar class="text-muted-foreground h-4 w-4" />
                    <span>{{ formatDate(project.deadline) }}</span>
                </CardList>
                <CardList title="Status">
                    <StatusBadge :status="project.status" />
                </CardList>
                <CardList title="Active Status">
                    <component
                        :is="project.is_active ? CheckCircle : XCircle"
                        :class="['h-4 w-4', project.is_active ? 'text-emerald-500' : 'text-rose-500']"
                    />
                    <span>{{ project.is_active ? 'Active' : 'Inactive' }}</span>
                </CardList>
            </div>

            <FileUploadPDF
                route-name="projects.upload-attachment"
                download-route-name="projects.download-attachment"
                delete-route-name="projects.delete-attachment"
                :can-upload="has('project.update')"
                :can-delete="has('project.update')"
                :data-id="project.id"
                :attachment="project.attachments"
            />
        </template>
    </Card>
</template>
