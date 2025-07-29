<script setup lang="ts">
import Card from '@/layouts/Card.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { BreadcrumbItem, Pagination, Project, Task, User, Client, RoleProps } from '@/types';
import { Head } from '@inertiajs/vue3';
import { onMounted, computed } from 'vue';
import { useProjectStore } from '@/stores/projectStore';
import { useTaskStore } from '@/stores/TasksStore';
import { useUserStore } from '@/stores/UserStore';
import { useClientStore } from '@/stores/ClientStore';
import { Briefcase, ListTodo, Users, CalendarCheck, Clock } from 'lucide-vue-next';

interface DashboardProps {
    projects: Pagination<Project[]>;
    tasks: Pagination<Task[]>;
    users: Pagination<User<RoleProps>[]>; 
    clients: Pagination<Client[]>;
}

const props = defineProps<DashboardProps>();

const projectStore = useProjectStore();
const taskStore = useTaskStore();
const userStore = useUserStore();
const clientStore = useClientStore();

onMounted(() => {
    projectStore.setProjects(props.projects);
    taskStore.setTask(props.tasks);
    userStore.setUser(props.users);
    clientStore.setClient(props.clients);
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

const totalProjects = computed(() => projectStore.projects?.total || 0);
const totalTasks = computed(() => taskStore.tasks?.total || 0);
const totalUsers = computed(() => userStore.users?.total || 0);


const projectsByStatus = computed(() => {
    const statuses: Record<string, number> = {
        planned: 0,
        in_progress: 0,
        completed: 0,
        pending: 0,
    };
    projectStore.projects?.data.forEach((project: Project) => {
        if (statuses.hasOwnProperty(project.status)) {
            statuses[project.status]++;
        }
    });
    return statuses;
});

const tasksByPriority = computed(() => {
    const priorities: Record<string, number> = {
        low: 0,
        medium: 0,
        high: 0,
    };
    taskStore.tasks?.data.forEach((task: Task) => {
        if (priorities.hasOwnProperty(task.priority)) {
            priorities[task.priority]++;
        }
    });
    return priorities;
});

const getProjectStatusDisplay = (status: string) => {
    switch (status) {
        case 'planned': return { label: 'Planned', class: 'bg-yellow-100 text-yellow-800' };
        case 'in_progress': return { label: 'In Progress', class: 'bg-blue-100 text-blue-800' };
        case 'completed': return { label: 'Completed', class: 'bg-green-100 text-green-800' };
        case 'pending': return { label: 'Pending', class: 'bg-orange-100 text-orange-800' };
        default: return { label: 'Unknown', class: 'bg-gray-100 text-gray-800' };
    }
};

const getTaskStatusDisplay = (status: string) => {
    switch (status) {
        case 'pending': return { label: 'To Do', class: 'bg-gray-100 text-gray-800' };
        case 'in_progress': return { label: 'In Progress', class: 'bg-blue-100 text-blue-800' };
        case 'completed': return { label: 'Done', class: 'bg-green-100 text-green-800' };
        default: return { label: 'Unknown', class: 'bg-gray-100 text-gray-800' };
    }
};
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="container mx-auto p-4 md:p-8">
            <h1 class="text-primary mb-6 text-3xl font-bold">Project Overview</h1>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3 mb-8">
                <Card title="Total Projects" class-props="shadow-lg">
                    <template #icon>
                        <Briefcase class="text-blue-500 mr-2 h-5 w-5" />
                    </template>
                    <template #main>
                        <p class="text-4xl font-semibold">{{ totalProjects }}</p>
                    </template>
                </Card>
                <Card title="Total Tasks" class-props="shadow-lg">
                    <template #icon>
                        <ListTodo class="text-orange-500 mr-2 h-5 w-5" />
                    </template>
                    <template #main>
                        <p class="text-4xl font-semibold">{{ totalTasks }}</p>
                    </template>
                </Card>
                <Card title="Total Users" class-props="shadow-lg">
                    <template #icon>
                        <Users class="text-purple-500 mr-2 h-5 w-5" />
                    </template>
                    <template #main>
                        <p class="text-4xl font-semibold">{{ totalUsers }}</p>
                    </template>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 mb-8">
                <Card title="Projects by Status" class-props="shadow-lg">
                    <template #icon>
                        <Briefcase class="text-blue-500 mr-2 h-5 w-5" />
                    </template>
                    <template #main>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-medium">Planned:</span>
                                <span :class="[getProjectStatusDisplay('planned').class, 'rounded-full px-2 py-0.5 text-sm']">{{ projectsByStatus.planned }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-medium">In Progress:</span>
                                <span :class="[getProjectStatusDisplay('in_progress').class, 'rounded-full px-2 py-0.5 text-sm']">{{ projectsByStatus.in_progress }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-medium">Completed:</span>
                                <span :class="[getProjectStatusDisplay('completed').class, 'rounded-full px-2 py-0.5 text-sm']">{{ projectsByStatus.completed }}</span>
                            </div>
                        </div>
                    </template>
                </Card>

                <Card title="Tasks by Priority" class-props="shadow-lg">
                    <template #icon>
                        <ListTodo class="text-orange-500 mr-2 h-5 w-5" />
                    </template>
                    <template #main>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-medium">Low Priority:</span>
                                <span :class="[getTaskStatusDisplay('low').class, 'rounded-full px-2 py-0.5 text-sm']">{{ tasksByPriority.low }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-medium">Medium Priority:</span>
                                <span :class="[getTaskStatusDisplay('medium').class, 'rounded-full px-2 py-0.5 text-sm']">{{ tasksByPriority.medium }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-medium">High Priority:</span>
                                <span :class="[getTaskStatusDisplay('high').class, 'rounded-full px-2 py-0.5 text-sm']">{{ tasksByPriority.high }}</span>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                 <Card title="Recent Projects" class-props="shadow-lg">
                    <template #icon>
                        <Clock class="text-gray-500 mr-2 h-5 w-5" />
                    </template>
                    <template #main>
                        <ul class="space-y-2">
                            <li v-for="project in projectStore.projects?.data.slice(0, 5)" :key="project.id" class="flex items-center justify-between text-sm">
                                <span class="capitalize">{{ project.name }}</span>
                                <span :class="[getProjectStatusDisplay(project.status).class, 'rounded-md px-2 py-1 text-xs font-medium capitalize']">{{ getProjectStatusDisplay(project.status).label }}</span>
                            </li>
                            <li v-if="!projectStore.projects?.data.length" class="text-muted-foreground text-sm text-center">No recent projects.</li>
                        </ul>
                    </template>
                </Card>
                 <Card title="Recent Tasks" class-props="shadow-lg">
                    <template #icon>
                        <CalendarCheck class="text-gray-500 mr-2 h-5 w-5" />
                    </template>
                    <template #main>
                        <ul class="space-y-2">
                            <li v-for="task in taskStore.tasks?.data.slice(0, 5)" :key="task.id" class="flex items-center justify-between text-sm">
                                <span class="capitalize">{{ task.title }}</span>
                                <span :class="[getTaskStatusDisplay(task.status).class, 'rounded-md px-2 py-1 text-xs font-medium capitalize']">{{ getTaskStatusDisplay(task.status).label }}</span>
                            </li>
                             <li v-if="!taskStore.tasks?.data.length" class="text-muted-foreground text-sm text-center">No recent tasks.</li>
                        </ul>
                    </template>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>