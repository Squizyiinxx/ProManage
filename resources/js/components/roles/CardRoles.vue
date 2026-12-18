<script setup lang="ts">
import { useRoleStore } from '@/stores/RoleStore';
import { RoleProps } from '@/types';
import { LockKeyhole, Users } from 'lucide-vue-next';
import { storeToRefs } from 'pinia';
import { computed } from 'vue';
import ScrollArea from '../ScrollArea.vue';
import DestroyRole from './DestroyRole.vue';
import EditRole from './EditRole.vue';
import ManagePermission from './ManagePermission.vue';

const props = defineProps<{
    role: RoleProps;
    title?: string;
    access: (permission: string) => boolean;
}>();

const { permissions } = storeToRefs(useRoleStore());

const isProtectedRole = computed(() => ['admin', 'manager', 'tim'].includes(props.role.name));
</script>

<template>
    <div
        class="bg-card text-card-foreground border-border relative flex w-full max-w-md flex-col justify-between rounded-2xl border p-6 shadow-sm transition hover:shadow-md"
    >
        <EditRole v-if="!isProtectedRole && access('role.update')" :role="role" :title="title" />

        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h2 class="text-foreground text-xl font-semibold capitalize">{{ role.name }}</h2>
                <p class="text-muted-foreground mt-1 flex items-center gap-1.5 text-xs">
                    <Users class="h-3.5 w-3.5" />
                    {{ role.users_count ?? 0 }} {{ (role.users_count ?? 0) === 1 ? 'user' : 'users' }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span v-if="isProtectedRole" title="System Role" class="bg-muted text-muted-foreground rounded-full p-2">
                    <LockKeyhole class="h-4 w-4" />
                </span>
                <span class="bg-muted text-muted-foreground rounded-full px-2.5 py-1 text-xs font-medium">
                    {{ role.permissions?.length ?? 0 }} Permissions
                </span>
            </div>
        </div>

        <div class="mb-4 flex-1">
            <h3 class="text-muted-foreground mb-2 text-xs font-medium tracking-wider uppercase">Assigned Permissions</h3>
            <ScrollArea class="w-full">
                <div class="grid w-full grid-cols-2 gap-2 sm:grid-cols-3">
                    <span
                        v-for="permission in role.permissions"
                        :key="permission.uuid"
                        class="border-border bg-muted/50 text-foreground truncate rounded-md border px-2 py-1.5 text-center text-xs font-medium"
                        :title="permission.name"
                    >
                        {{ permission.name }}
                    </span>
                    <p v-if="!role.permissions?.length" class="text-muted-foreground col-span-full py-4 text-center text-xs">
                        No permissions assigned.
                    </p>
                </div>
            </ScrollArea>
        </div>

        <div class="mt-4 flex items-center justify-between gap-3">
            <ManagePermission
                v-if="access('manage.permissions')"
                :role="role"
                :permissions="permissions ?? []"
                title="Manage Permissions"
            />
            <DestroyRole v-if="!isProtectedRole && access('role.delete')" title="Role" :role="role" />
        </div>
    </div>
</template>
