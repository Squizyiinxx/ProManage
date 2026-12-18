<script setup lang="ts">
import usePermission from '@/composables/usePermission';
import { formatDate } from '@/lib/utils';
import { useUserStore } from '@/stores/UserStore';
import type { SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { CheckCircle, EyeIcon, RotateCcw, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';
import TableComponent from '../table/TableComponent.vue';
import TdComponent from '../table/TdComponent.vue';
import ThComponent from '../table/ThComponent.vue';
import DestroyUser from './DestroyUser.vue';
import EditUser from './EditUser.vue';

const store = useUserStore();
const { has } = usePermission();
const page = usePage<SharedData>();
const currentUserId = computed(() => page.props.auth.user?.id);

const restoreUser = (id: string) => {
    router.post(route('user.restore', id), {}, { preserveScroll: true });
};
</script>

<template>
    <TableComponent
        :datas="store.users?.data || []"
        empty-title="No users found"
        empty-description="Add a new user or adjust your search and filters."
    >
        <template #header>
            <ThComponent
                field="name"
                title="Name"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('name')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent
                field="email"
                title="Email"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('email')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent field="roles" title="Role" />
            <ThComponent
                field="is_active"
                title="Status"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('is_active')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent
                field="created_at"
                title="Created"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('created_at')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent field="actions" title="Actions" classProps="text-right" />
        </template>

        <template #row="{ row }">
            <TdComponent :label="row.name" />
            <TdComponent :label="row.email" />
            <TdComponent>
                <template #label>
                    <span class="bg-muted text-foreground inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize">
                        {{ row.role?.name || 'No role' }}
                    </span>
                </template>
            </TdComponent>
            <TdComponent>
                <template #label>
                    <span
                        :class="[
                            'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium',
                            row.is_active
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                        ]"
                    >
                        <CheckCircle class="h-3.5 w-3.5" v-if="row.is_active" />
                        <XCircle class="h-3.5 w-3.5" v-else />
                        {{ row.is_active ? 'Active' : 'Inactive' }}
                    </span>
                </template>
            </TdComponent>
            <TdComponent :label="formatDate(row.created_at)" />
            <TdComponent>
                <template #label>
                    <div class="flex items-center justify-end gap-2 text-sm whitespace-nowrap">
                        <template v-if="row.deleted_at">
                            <button
                                v-if="has('user.delete')"
                                type="button"
                                @click="restoreUser(row.id)"
                                aria-label="Restore User"
                                title="Restore User"
                                class="text-primary hover:bg-primary/10 inline-flex cursor-pointer items-center gap-1 rounded-md px-2 py-1 text-xs font-medium transition"
                            >
                                <RotateCcw class="h-4 w-4" />
                                Restore
                            </button>
                        </template>
                        <template v-else>
                            <Link
                                :href="route('users.show', row.id)"
                                aria-label="View User"
                                title="View User"
                                class="text-muted-foreground hover:text-primary inline-flex cursor-pointer items-center rounded-full p-1 transition"
                            >
                                <EyeIcon class="h-5 w-5" />
                            </Link>
                            <EditUser v-if="has('user.update')" title="Edit User" :user="row" />
                            <DestroyUser v-if="has('user.delete') && row.id !== currentUserId" title="User" :user="row" />
                        </template>
                    </div>
                </template>
            </TdComponent>
        </template>
    </TableComponent>
</template>
