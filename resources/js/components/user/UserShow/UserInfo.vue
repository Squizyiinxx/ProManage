<script setup lang="ts">
import CardList from '@/components/CardList.vue';
import Card from '@/layouts/Card.vue';
import { RoleProps, User } from '@/types';
import { CheckCircle, Folder, Mail, Shield, Workflow, XCircle } from 'lucide-vue-next';

defineProps<{
    user: User<RoleProps>;
    title?: string;
}>();
</script>

<template>
    <Card :title="title || 'User Info'">
        <template #icon>
            <Folder class="text-primary mr-2 h-5 w-5" />
        </template>
        <template #main>
            <div class="mb-2 space-y-3">
                <CardList title="User ID">
                    <span class="font-mono text-sm">{{ user.id }}</span>
                </CardList>
                <CardList title="User Name">
                    <Workflow class="h-4 w-4 text-blue-500" />
                    <span>{{ user.name }}</span>
                </CardList>
                <CardList title="Email">
                    <Mail class="h-4 w-4 text-amber-500" />
                    <span>{{ user.email }}</span>
                </CardList>
                <CardList title="Role">
                    <Shield class="text-primary h-4 w-4" />
                    <span class="bg-muted text-foreground rounded-full px-2.5 py-0.5 text-xs font-medium capitalize">
                        {{ user.roles?.[0]?.name || user.role?.name || 'No role' }}
                    </span>
                </CardList>
                <CardList title="Active">
                    <component
                        :is="user.is_active ? CheckCircle : XCircle"
                        :class="['h-4 w-4', user.is_active ? 'text-emerald-500' : 'text-rose-500']"
                    />
                    <span>{{ user.is_active ? 'Active' : 'Inactive' }}</span>
                </CardList>
            </div>
        </template>
    </Card>
</template>
