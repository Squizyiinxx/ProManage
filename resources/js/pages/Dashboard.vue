<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import usePermission from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import Card from '@/layouts/Card.vue';
import { formatDate, getPriorityMeta, getStatusMeta, isOverdue } from '@/lib/utils';
import { BreadcrumbItem, Project, Task } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Activity, AlertTriangle, ArrowRight, Briefcase, CalendarCheck, Clock, ListTodo, UserCircle2, Users } from 'lucide-vue-next';
import { computed } from 'vue';

interface DashboardStats {
    totalProjects: number | null;
    totalTasks: number | null;
    overdueTasks: number | null;
    totalClients: number | null;
    totalUsers: number | null;
    activeUsers: number | null;
    projectsByStatus: { planned: number; in_progress: number; completed: number } | null;
    tasksByStatus: { pending: number; in_progress: number; completed: number } | null;
    tasksByPriority: { low: number; medium: number; high: number } | null;
}

interface RecentActivityItem {
    id: string;
    event: string;
    description: string;
    user: string;
    date: string | null;
}

const props = defineProps<{
    stats: DashboardStats;
    recentProjects: Project[];
    recentTasks: Task[];
    recentActivities: RecentActivityItem[];
}>();

const { has } = usePermission();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

const hasAnySection = computed(
    () =>
        props.stats.totalProjects !== null ||
        props.stats.totalTasks !== null ||
        props.stats.totalClients !== null ||
        props.stats.totalUsers !== null,
);

const projectCompletionRate = computed(() => {
    const total = props.stats.totalProjects ?? 0;
    const completed = props.stats.projectsByStatus?.completed ?? 0;
    return total > 0 ? Math.round((completed / total) * 100) : 0;
});

const taskCompletionRate = computed(() => {
    const total = props.stats.totalTasks ?? 0;
    const completed = props.stats.tasksByStatus?.completed ?? 0;
    return total > 0 ? Math.round((completed / total) * 100) : 0;
});

const pct = (part: number, total: number | null) => {
    if (!total || total <= 0) return '0%';
    return `${Math.round((part / total) * 100)}%`;
};
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="container mx-auto space-y-8 p-4 md:p-8">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-primary text-3xl font-bold">Project Overview</h1>
                    <p class="text-muted-foreground mt-1 text-sm">Real-time summary of projects, tasks, and team activity.</p>
                </div>
            </div>

            <div v-if="!hasAnySection" class="bg-card border-border rounded-xl border p-8 text-center shadow-sm">
                <h2 class="text-foreground text-lg font-semibold">Welcome to ProManage</h2>
                <p class="text-muted-foreground mx-auto mt-2 max-w-md text-sm">
                    Your account currently does not have module permissions assigned. Please contact an administrator to assign a role.
                </p>
            </div>

            <template v-else>
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <Link
                        v-if="stats.totalProjects !== null"
                        :href="route('projects')"
                        class="block transition-transform hover:-translate-y-0.5"
                    >
                        <Card title="Total Projects" class-props="h-full">
                            <template #icon>
                                <Briefcase class="mr-2 h-5 w-5 text-blue-500" />
                            </template>
                            <template #main>
                                <p class="text-4xl font-semibold">{{ stats.totalProjects }}</p>
                                <p class="text-muted-foreground text-xs">{{ projectCompletionRate }}% completed</p>
                            </template>
                        </Card>
                    </Link>

                    <Link v-if="stats.totalTasks !== null" :href="route('tasks')" class="block transition-transform hover:-translate-y-0.5">
                        <Card title="Total Tasks" class-props="h-full">
                            <template #icon>
                                <ListTodo class="mr-2 h-5 w-5 text-amber-500" />
                            </template>
                            <template #main>
                                <p class="text-4xl font-semibold">{{ stats.totalTasks }}</p>
                                <p
                                    v-if="(stats.overdueTasks ?? 0) > 0"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-rose-600 dark:text-rose-400"
                                >
                                    <AlertTriangle class="h-3.5 w-3.5" /> {{ stats.overdueTasks }} overdue
                                </p>
                                <p v-else class="text-muted-foreground text-xs">{{ taskCompletionRate }}% completed</p>
                            </template>
                        </Card>
                    </Link>

                    <Link v-if="stats.totalClients !== null" :href="route('clients')" class="block transition-transform hover:-translate-y-0.5">
                        <Card title="Total Clients" class-props="h-full">
                            <template #icon>
                                <UserCircle2 class="mr-2 h-5 w-5 text-emerald-500" />
                            </template>
                            <template #main>
                                <p class="text-4xl font-semibold">{{ stats.totalClients }}</p>
                                <p class="text-muted-foreground text-xs">Registered client accounts</p>
                            </template>
                        </Card>
                    </Link>

                    <Link v-if="stats.totalUsers !== null" :href="route('users')" class="block transition-transform hover:-translate-y-0.5">
                        <Card title="Total Users" class-props="h-full">
                            <template #icon>
                                <Users class="mr-2 h-5 w-5 text-purple-500" />
                            </template>
                            <template #main>
                                <p class="text-4xl font-semibold">{{ stats.totalUsers }}</p>
                                <p class="text-muted-foreground text-xs">{{ stats.activeUsers ?? 0 }} active accounts</p>
                            </template>
                        </Card>
                    </Link>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <Card v-if="stats.projectsByStatus" title="Projects by Status">
                        <template #icon>
                            <Briefcase class="mr-2 h-5 w-5 text-blue-500" />
                        </template>
                        <template #main>
                            <div class="space-y-3">
                                <div v-for="key in (['planned', 'in_progress', 'completed'] as const)" :key="key" class="space-y-1">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-medium">{{ getStatusMeta(key).label }}</span>
                                        <span :class="[getStatusMeta(key).class, 'rounded-full border px-2 py-0.5 text-xs font-medium']">
                                            {{ stats.projectsByStatus[key] }}
                                        </span>
                                    </div>
                                    <div class="bg-muted h-1.5 w-full overflow-hidden rounded-full">
                                        <div
                                            class="bg-primary h-full rounded-full transition-all"
                                            :style="{ width: pct(stats.projectsByStatus[key], stats.totalProjects) }"
                                        />
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <Card v-if="stats.tasksByStatus" title="Tasks by Status">
                        <template #icon>
                            <CalendarCheck class="mr-2 h-5 w-5 text-emerald-500" />
                        </template>
                        <template #main>
                            <div class="space-y-3">
                                <div v-for="key in (['pending', 'in_progress', 'completed'] as const)" :key="key" class="space-y-1">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-medium">{{ getStatusMeta(key).label }}</span>
                                        <span :class="[getStatusMeta(key).class, 'rounded-full border px-2 py-0.5 text-xs font-medium']">
                                            {{ stats.tasksByStatus[key] }}
                                        </span>
                                    </div>
                                    <div class="bg-muted h-1.5 w-full overflow-hidden rounded-full">
                                        <div
                                            class="bg-secondary h-full rounded-full transition-all"
                                            :style="{ width: pct(stats.tasksByStatus[key], stats.totalTasks) }"
                                        />
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Card>

                    <Card v-if="stats.tasksByPriority" title="Tasks by Priority">
                        <template #icon>
                            <ListTodo class="mr-2 h-5 w-5 text-amber-500" />
                        </template>
                        <template #main>
                            <div class="space-y-3">
                                <div v-for="key in (['low', 'medium', 'high'] as const)" :key="key" class="space-y-1">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-medium">{{ getPriorityMeta(key).label }} Priority</span>
                                        <span :class="[getPriorityMeta(key).class, 'rounded-full border px-2 py-0.5 text-xs font-medium']">
                                            {{ stats.tasksByPriority[key] }}
                                        </span>
                                    </div>
                                    <div class="bg-muted h-1.5 w-full overflow-hidden rounded-full">
                                        <div
                                            class="bg-primary h-full rounded-full transition-all"
                                            :style="{ width: pct(stats.tasksByPriority[key], stats.totalTasks) }"
                                        />
                                    </div>
                                </div>
                            </div>
                        </template>
                    </Card>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <Card v-if="stats.totalProjects !== null" title="Recent Projects">
                        <template #icon>
                            <Clock class="text-muted-foreground mr-2 h-5 w-5" />
                        </template>
                        <template #headerAction>
                            <Link :href="route('projects')" class="text-primary inline-flex items-center gap-1 text-xs font-medium hover:underline">
                                View all <ArrowRight class="h-3.5 w-3.5" />
                            </Link>
                        </template>
                        <template #main>
                            <ul class="space-y-3">
                                <li
                                    v-for="project in recentProjects"
                                    :key="project.id"
                                    class="border-border flex items-center justify-between gap-3 border-b pb-2.5 text-sm last:border-b-0 last:pb-0"
                                >
                                    <div class="min-w-0">
                                        <Link :href="route('projects.show', project.id)" class="text-foreground hover:text-primary block truncate font-medium hover:underline">
                                            {{ project.name }}
                                        </Link>
                                        <span class="text-muted-foreground text-xs">
                                            {{ project.client?.name || 'No client' }} · Deadline {{ formatDate(project.deadline) }}
                                        </span>
                                    </div>
                                    <StatusBadge :status="project.status" />
                                </li>
                                <li v-if="!recentProjects.length" class="text-muted-foreground py-4 text-center text-sm">No recent projects.</li>
                            </ul>
                        </template>
                    </Card>

                    <Card v-if="stats.totalTasks !== null" title="Recent Tasks">
                        <template #icon>
                            <CalendarCheck class="text-muted-foreground mr-2 h-5 w-5" />
                        </template>
                        <template #headerAction>
                            <Link :href="route('tasks')" class="text-primary inline-flex items-center gap-1 text-xs font-medium hover:underline">
                                View all <ArrowRight class="h-3.5 w-3.5" />
                            </Link>
                        </template>
                        <template #main>
                            <ul class="space-y-3">
                                <li
                                    v-for="task in recentTasks"
                                    :key="task.id"
                                    class="border-border flex items-center justify-between gap-3 border-b pb-2.5 text-sm last:border-b-0 last:pb-0"
                                >
                                    <div class="min-w-0">
                                        <Link :href="route('tasks.show', task.id)" class="text-foreground hover:text-primary block truncate font-medium hover:underline">
                                            {{ task.title }}
                                        </Link>
                                        <span
                                            :class="[
                                                'text-xs',
                                                isOverdue(task.due_date, task.status)
                                                    ? 'font-medium text-rose-600 dark:text-rose-400'
                                                    : 'text-muted-foreground',
                                            ]"
                                        >
                                            {{ task.project?.name || 'No project' }} · Due {{ formatDate(task.due_date) }}
                                        </span>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <StatusBadge :status="task.priority" variant="priority" />
                                        <StatusBadge :status="task.status" />
                                    </div>
                                </li>
                                <li v-if="!recentTasks.length" class="text-muted-foreground py-4 text-center text-sm">No recent tasks.</li>
                            </ul>
                        </template>
                    </Card>
                </div>

                <Card v-if="has('audit.view') && recentActivities.length > 0" title="Recent Activity">
                    <template #icon>
                        <Activity class="text-primary mr-2 h-5 w-5" />
                    </template>
                    <template #main>
                        <ul class="space-y-2.5">
                            <li
                                v-for="item in recentActivities"
                                :key="item.id"
                                class="border-border flex flex-wrap items-center justify-between gap-2 border-b pb-2 text-sm last:border-b-0 last:pb-0"
                            >
                                <div>
                                    <span class="text-foreground font-medium">{{ item.event }}</span>
                                    <span v-if="item.description && item.description !== '-'" class="text-muted-foreground ml-2">
                                        — {{ item.description }}
                                    </span>
                                </div>
                                <span class="text-muted-foreground text-xs">{{ item.user }} · {{ formatDate(item.date) }}</span>
                            </li>
                        </ul>
                    </template>
                </Card>
            </template>
        </div>
    </AppLayout>
</template>
