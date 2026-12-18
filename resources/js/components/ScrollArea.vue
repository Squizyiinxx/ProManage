<script setup lang="ts">
import { ScrollAreaRoot, ScrollAreaScrollbar, ScrollAreaThumb, ScrollAreaViewport } from 'reka-ui';

defineProps<{
    title?: string;
}>();
</script>

<template>
    <ScrollAreaRoot class="border-border relative h-[300px] w-full overflow-hidden rounded-lg border shadow-sm" style="--scrollbar-size: 10px">
        <ScrollAreaViewport class="h-full w-full rounded">
            <div class="px-5 py-4">
                <div v-if="title" class="text-muted-foreground mb-2 text-sm leading-tight font-semibold">
                    {{ title }}
                </div>
                <slot />
            </div>
        </ScrollAreaViewport>
        <ScrollAreaScrollbar
            class="bg-muted hover:bg-muted/80 group z-20 flex touch-none p-0.5 transition-colors duration-200 ease-out select-none data-[orientation=horizontal]:h-2.5 data-[orientation=horizontal]:flex-col data-[orientation=vertical]:w-2.5"
            orientation="vertical"
        >
            <ScrollAreaThumb
                class="bg-primary/60 group-hover:bg-primary relative flex-1 rounded-[10px] before:absolute before:top-1/2 before:left-1/2 before:h-full before:min-h-[44px] before:w-full before:min-w-[44px] before:-translate-x-1/2 before:-translate-y-1/2 before:content-['']"
            />
        </ScrollAreaScrollbar>
        <ScrollAreaScrollbar
            class="bg-muted hover:bg-muted/80 flex touch-none p-0.5 transition-colors duration-[160ms] ease-out select-none data-[orientation=horizontal]:h-2.5 data-[orientation=horizontal]:flex-col data-[orientation=vertical]:w-2.5"
            orientation="horizontal"
        >
            <ScrollAreaThumb
                class="bg-primary/60 relative flex-1 rounded-[10px] before:absolute before:top-1/2 before:left-1/2 before:h-full before:min-h-[44px] before:w-full before:min-w-[44px] before:-translate-x-1/2 before:-translate-y-1/2 before:content-['']"
            />
        </ScrollAreaScrollbar>
    </ScrollAreaRoot>
</template>
