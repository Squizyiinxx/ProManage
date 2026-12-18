<script setup lang="ts">
import CardList from '@/components/CardList.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import RelatedLayout from '@/layouts/RelatedLayout.vue';
import { Project } from '@/types';
import { Link } from '@inertiajs/vue3';
import { PencilLine } from 'lucide-vue-next';

defineProps<{
    projects?: Project[];
    taskName: string;
    title: string;
}>();
</script>

<template>
    <RelatedLayout
        :title="title"
        :data="projects"
        :view-all-route="`/projects?search=${encodeURIComponent(taskName)}&sortBy=created_at&sortOrder=desc`"
    >
        <template #icon>
            <PencilLine class="text-primary mr-2 h-5 w-5" />
        </template>
        <template #main>
            <div v-if="!projects || projects.length === 0" class="text-muted-foreground text-center text-sm">
                <p>No related projects available.</p>
            </div>
            <CardList v-else v-for="project in projects" :key="project.id" class="flex items-center justify-between text-sm">
                <div class="flex items-center gap-2.5">
                    <span class="bg-primary h-2 w-2 shrink-0 rounded-full" />
                    <Link :href="route('projects.show', project.id)" class="hover:text-primary capitalize hover:underline">
                        {{ project.name }}
                    </Link>
                </div>
                <StatusBadge :status="project.status" />
            </CardList>
        </template>
    </RelatedLayout>
</template>
