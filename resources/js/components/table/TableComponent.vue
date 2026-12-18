<script setup lang="ts">
import { SlidersHorizontal } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        datas: any[];
        emptyTitle?: string;
        emptyDescription?: string;
    }>(),
    {
        emptyTitle: 'No records found',
        emptyDescription: 'Try creating a new record or adjusting your filters.',
    },
);
</script>

<template>
    <div class="bg-card border-border overflow-hidden rounded-lg border shadow-sm">
        <div class="overflow-x-auto">
            <table class="divide-border min-w-full divide-y text-sm">
                <thead class="bg-muted/50 text-muted-foreground">
                    <tr>
                        <slot name="header" />
                    </tr>
                </thead>

                <tbody class="divide-border bg-card divide-y">
                    <tr v-if="!datas || !datas.length">
                        <td colspan="100" class="text-muted-foreground px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <SlidersHorizontal class="text-muted-foreground/50 mb-4 h-12 w-12" />
                                <p class="text-foreground text-lg font-medium">{{ emptyTitle }}</p>
                                <p class="text-muted-foreground mt-1 text-sm">{{ emptyDescription }}</p>
                            </div>
                        </td>
                    </tr>

                    <tr v-else v-for="(data, index) in datas" :key="data.id || index" class="hover:bg-muted/40 transition-colors">
                        <slot name="row" :row="data" />
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
