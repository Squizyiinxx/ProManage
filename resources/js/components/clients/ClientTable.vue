<script setup lang="ts">
import usePermission from '@/composables/usePermission';
import { useClientStore } from '@/stores/ClientStore';
import { Link, router } from '@inertiajs/vue3';
import { CheckCircle, EyeIcon, RotateCcw, XCircle } from 'lucide-vue-next';
import TableComponent from '../table/TableComponent.vue';
import TdComponent from '../table/TdComponent.vue';
import ThComponent from '../table/ThComponent.vue';
import DestroyClient from './DestroyClient.vue';
import EditClient from './EditClient.vue';

const store = useClientStore();
const { has } = usePermission();

const restoreClient = (id: string) => {
    router.post(route('clients.restore', id), {}, { preserveScroll: true });
};
</script>

<template>
    <TableComponent
        :datas="store.clients?.data || []"
        empty-title="No clients found"
        empty-description="Add a new client or adjust your search and filters."
    >
        <template #header>
            <ThComponent
                field="name"
                title="Client Name"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('name')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent field="email" title="Email" />
            <ThComponent field="phone" title="Phone" />
            <ThComponent
                field="company"
                title="Company"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('company')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent
                field="is_active"
                title="Status"
                :sortBy="store.sortBy"
                :sortDirection="store.sortOrder"
                @click="store.toggleSort('is_active')"
                classProps="cursor-pointer hover:text-primary hover:bg-muted"
            />
            <ThComponent field="address" title="Address" />
            <ThComponent field="actions" title="Actions" classProps="text-right" />
        </template>

        <template #row="{ row }">
            <TdComponent :label="row.name" />
            <TdComponent :label="row.email" />
            <TdComponent :label="row.phone || '-'" />
            <TdComponent :label="row.company || '-'" />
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
                        <CheckCircle v-if="row.is_active" class="h-3.5 w-3.5" />
                        <XCircle v-else class="h-3.5 w-3.5" />
                        {{ row.is_active ? 'Active' : 'Inactive' }}
                    </span>
                </template>
            </TdComponent>
            <TdComponent :label="row.address || '-'" class-props="line-clamp-2 max-w-xs text-muted-foreground" />
            <TdComponent>
                <template #label>
                    <div class="flex items-center justify-end gap-2 text-sm whitespace-nowrap">
                        <template v-if="row.deleted_at">
                            <button
                                v-if="has('client.delete')"
                                type="button"
                                @click="restoreClient(row.id)"
                                aria-label="Restore Client"
                                title="Restore Client"
                                class="text-primary hover:bg-primary/10 inline-flex cursor-pointer items-center gap-1 rounded-md px-2 py-1 text-xs font-medium transition"
                            >
                                <RotateCcw class="h-4 w-4" />
                                Restore
                            </button>
                        </template>
                        <template v-else>
                            <Link
                                :href="route('clients.show', row.id)"
                                aria-label="View Client"
                                title="View Client"
                                class="text-muted-foreground hover:text-primary inline-flex cursor-pointer items-center rounded-full p-1 transition"
                            >
                                <EyeIcon class="h-5 w-5" />
                            </Link>
                            <EditClient v-if="has('client.update')" title="Edit Client" :client="row" />
                            <DestroyClient v-if="has('client.delete')" title="Client" :client="row" />
                        </template>
                    </div>
                </template>
            </TdComponent>
        </template>
    </TableComponent>
</template>

<style lang="css" scoped>
.line-clamp-2 {
    display: -webkit-box;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
