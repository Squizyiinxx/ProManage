<script setup lang="ts">
import RelatedLayout from '@/layouts/RelatedLayout.vue';
import { Task } from '@/types';
import { Link } from '@inertiajs/vue3';
import { CheckCircle, PencilLine, Timer, TimerResetIcon } from 'lucide-vue-next';
import CardList from '../../CardList.vue';

defineProps<{
    tasks?: Task[];
    projectName?: string;
    title: string;
}>();
</script>

<template>
    <RelatedLayout
        :title="title"
        :data="tasks"
        :view-all-route="`/tasks?search=${encodeURIComponent(projectName ?? '')}&sortBy=created_at&sortOrder=desc`"
    >
        <template #icon>
            <PencilLine class="text-primary mr-2 h-5 w-5" />
        </template>
        <template #main>
            <div v-if="!tasks || tasks.length === 0" class="text-muted-foreground text-center text-sm">
                <p>No related tasks available.</p>
            </div>
            <CardList v-else v-for="task in tasks" :key="task.id" class="flex items-center justify-between text-sm">
                <div class="flex items-center gap-2.5">
                    <span
                        :class="[
                            'h-3 w-3 shrink-0 rounded-full',
                            task.priority === 'medium' ? 'bg-amber-400' : task.priority === 'low' ? 'bg-emerald-400' : 'bg-rose-500',
                        ]"
                    />
                    <Link :href="route('tasks.show', task.id)" class="hover:text-primary capitalize hover:underline">
                        {{ task.title }}
                    </Link>
                </div>
                <span class="shrink-0">
                    <CheckCircle v-if="task.status === 'completed'" class="h-4 w-4 text-emerald-500" />
                    <Timer v-else-if="task.status === 'pending'" class="text-muted-foreground h-4 w-4" />
                    <TimerResetIcon v-else class="h-4 w-4 text-blue-500" />
                </span>
            </CardList>
        </template>
    </RelatedLayout>
</template>
