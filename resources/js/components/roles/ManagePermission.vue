<script setup lang="ts">
import { RoleProps, permissionProps } from '@/types';
import { router } from '@inertiajs/vue3';
import { DialogDescription, DialogTitle } from 'reka-ui';
import { computed, ref, watch } from 'vue';
import ModalDialog from '../ModalDialog.vue';
import ScrollArea from '../ScrollArea.vue';
import { Label } from '../ui/label';

const props = defineProps<{
    role: RoleProps;
    permissions: permissionProps[];
    title: string;
}>();

const isOpen = ref(false);
const isSaving = ref(false);
const assigned = ref<string[]>([]);

const syncAssigned = () => {
    assigned.value = props.role.permissions ? props.role.permissions.map((p) => p.uuid) : [];
};

watch(() => props.role.permissions, syncAssigned, { immediate: true });
watch(isOpen, (open) => {
    if (open) syncAssigned();
});

const groupedPermissions = computed(() => {
    const groups: Record<string, permissionProps[]> = {};
    for (const perm of props.permissions) {
        const prefix = perm.name.split('.')[0] || 'general';
        if (!groups[prefix]) groups[prefix] = [];
        groups[prefix].push(perm);
    }
    return Object.entries(groups).sort(([a], [b]) => a.localeCompare(b));
});

const isAssigned = (perm: permissionProps) => assigned.value.includes(perm.uuid);

const togglePermission = (perm: permissionProps) => {
    if (isAssigned(perm)) {
        assigned.value = assigned.value.filter((uuid) => uuid !== perm.uuid);
    } else {
        assigned.value.push(perm.uuid);
    }
};

const selectAll = () => {
    if (assigned.value.length === props.permissions.length) {
        assigned.value = [];
    } else {
        assigned.value = props.permissions.map((p) => p.uuid);
    }
};

const saveChanges = () => {
    isSaving.value = true;
    router.post(
        route('roles.sync-permissions', props.role.uuid),
        {
            permissions: assigned.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                isOpen.value = false;
            },
            onFinish: () => {
                isSaving.value = false;
            },
        },
    );
};
</script>

<template>
    <ModalDialog v-model:open="isOpen">
        <template #trigger>
            <button
                type="button"
                aria-label="Manage Permissions"
                class="text-primary border-primary hover:bg-primary hover:text-primary-foreground cursor-pointer rounded-lg border px-4 py-2 text-sm font-medium transition duration-200"
            >
                Manage Permissions
            </button>
        </template>
        <template #contentMain>
            <div class="mb-4 flex items-start justify-between gap-4 pr-8">
                <div>
                    <DialogTitle class="text-foreground text-xl font-semibold">Manage Permissions for "{{ role.name }}"</DialogTitle>
                    <DialogDescription class="text-muted-foreground mt-1 text-sm">
                        Select which permissions belong to this role ({{ assigned.length }} selected).
                    </DialogDescription>
                </div>
                <button type="button" @click="selectAll" class="text-primary shrink-0 cursor-pointer text-xs font-medium hover:underline">
                    {{ assigned.length === permissions.length ? 'Clear all' : 'Select all' }}
                </button>
            </div>

            <ScrollArea>
                <div class="space-y-4">
                    <div v-for="[group, perms] in groupedPermissions" :key="group" class="space-y-1">
                        <p class="text-muted-foreground text-xs font-semibold tracking-wider uppercase">{{ group }}</p>
                        <Label
                            v-for="perm in perms"
                            :key="perm.uuid"
                            :for="`permissions-${role.uuid}-${perm.uuid}`"
                            class="border-border flex w-full cursor-pointer items-center justify-between border-b py-2 last:border-b-0"
                        >
                            <span class="text-foreground text-sm font-normal">{{ perm.name }}</span>
                            <input
                                :id="`permissions-${role.uuid}-${perm.uuid}`"
                                type="checkbox"
                                :checked="isAssigned(perm)"
                                @change="() => togglePermission(perm)"
                                class="accent-primary border-input h-4 w-4 cursor-pointer rounded"
                            />
                        </Label>
                    </div>
                </div>
            </ScrollArea>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    @click="isOpen = false"
                    :disabled="isSaving"
                    class="border-border text-muted-foreground hover:bg-muted cursor-pointer rounded-md border px-4 py-2 text-sm transition"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="saveChanges"
                    :disabled="isSaving"
                    class="bg-primary text-primary-foreground hover:bg-primary/90 cursor-pointer rounded-md px-4 py-2 text-sm font-medium transition disabled:opacity-50"
                >
                    {{ isSaving ? 'Saving...' : 'Save Changes' }}
                </button>
            </div>
        </template>
    </ModalDialog>
</template>
