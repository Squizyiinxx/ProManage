<script setup lang="ts">
import { cn } from '@/lib/utils';

defineProps<{
    title?: string;
    classProps?: string;
}>();
</script>

<template>
    <section :id="title" :class="cn(['bg-card text-card-foreground border-border rounded-lg border shadow-sm', classProps])">
        <div class="border-border flex w-full items-center justify-between border-b p-3">
            <h2 class="flex items-center px-3 py-1.5 text-lg font-semibold">
                <slot name="icon" />
                {{ title || 'Details' }}
            </h2>
            <slot name="headerAction" />
        </div>
        <div class="space-y-4 px-5 py-5">
            <slot name="main" />
        </div>
    </section>
</template>
