<script setup lang="ts">
import { cn } from '@/lib/utils';

defineProps<{
    label?: string | number | null;
    classProps?: string;
}>();
</script>

<template>
    <td class="text-foreground px-6 py-4 align-middle font-medium">
        <div v-if="label !== undefined && label !== null" :class="cn([classProps])">{{ label }}</div>
        <slot name="label" />
    </td>
</template>
