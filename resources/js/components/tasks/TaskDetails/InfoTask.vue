<script setup lang="ts">
import CardList from '@/components/CardList.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import Card from '@/layouts/Card.vue';
import { formatDate } from '@/lib/utils';
import type { Task } from '@/types';
import { Link } from '@inertiajs/vue3';
import { Folder } from 'lucide-vue-next';

defineProps<{
    task: Task;
    title?: string;
}>();
</script>

<template>
    <Card :title="title || 'Task Info'">
        <template #icon>
            <Folder class="text-primary mr-2 h-5 w-5" />
        </template>
        <template #main>
            <CardList title="Task ID">
                <span class="font-mono text-sm">{{ task.id }}</span>
            </CardList>
            <CardList title="Title">
                <span class="capitalize">{{ task.title }}</span>
            </CardList>
            <CardList title="Created By">
                <span class="capitalize">{{ task.creator?.name || '-' }}</span>
            </CardList>
            <CardList title="Assigned To">
                <span class="capitalize">{{ task.assigned?.name || 'Unassigned' }}</span>
            </CardList>
            <CardList title="Project">
                <Link
                    v-if="task.project"
                    :href="route('projects.show', task.project.id)"
                    class="text-primary capitalize hover:underline"
                >
                    {{ task.project.name }}
                </Link>
                <span v-else>-</span>
            </CardList>
            <CardList title="Description">
                <span class="text-muted-foreground font-normal">{{ task.description || '-' }}</span>
            </CardList>
            <CardList title="Priority">
                <StatusBadge :status="task.priority" variant="priority" />
            </CardList>
            <CardList title="Due Date">
                <span class="font-mono text-sm">{{ formatDate(task.due_date) }}</span>
            </CardList>
        </template>
    </Card>
</template>
