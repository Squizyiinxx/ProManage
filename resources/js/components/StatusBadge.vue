<script setup lang="ts">
import { getPriorityMeta, getStatusMeta } from '@/lib/utils';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        status?: string | null;
        variant?: 'status' | 'priority';
    }>(),
    {
        status: '',
        variant: 'status',
    },
);

const meta = computed(() => (props.variant === 'priority' ? getPriorityMeta(props.status) : getStatusMeta(props.status)));
</script>

<template>
    <span :class="['inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap', meta.class]">
        {{ meta.label }}
    </span>
</template>
