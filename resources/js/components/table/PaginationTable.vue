<script setup lang="ts">
import { Pagination } from '@/types';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    pagination?: Pagination<any> | null;
    only?: string[];
}>();

const visibleLinks = computed(() => {
    return (
        props.pagination?.links?.filter(
            (link) => link.url && !['previous', 'next'].some((keyword) => link.label.toLowerCase().includes(keyword)),
        ) || []
    );
});
</script>

<template>
    <div v-if="pagination && pagination.total > 0" class="my-4 flex flex-wrap items-center justify-between gap-4">
        <p class="text-muted-foreground text-sm">
            Showing {{ pagination.from ?? 0 }}–{{ pagination.to ?? 0 }} of {{ pagination.total }}
        </p>

        <div v-if="pagination.total > pagination.per_page" class="pagination flex flex-wrap items-center gap-2">
            <Link
                v-if="pagination.prev_page_url"
                :href="pagination.prev_page_url"
                :only="only"
                preserve-scroll
                preserve-state
                class="bg-card text-foreground border-border hover:bg-muted rounded-md border px-3 py-1.5 text-sm font-medium shadow-xs"
            >
                Prev
            </Link>
            <Link
                v-for="(link, index) in visibleLinks"
                :aria-current="link.active ? 'page' : null"
                :aria-label="`Go to page ${link.label}`"
                :key="index"
                :href="link.url ?? ''"
                :only="only"
                preserve-scroll
                preserve-state
                :class="[
                    'rounded-md border px-3 py-1.5 text-sm font-medium shadow-xs',
                    link.active
                        ? 'bg-primary text-primary-foreground border-primary'
                        : 'bg-card text-foreground border-border hover:bg-muted',
                ]"
            >
                {{ link.label }}
            </Link>
            <Link
                v-if="pagination.next_page_url"
                :href="pagination.next_page_url"
                :only="only"
                preserve-scroll
                preserve-state
                class="bg-card text-foreground border-border hover:bg-muted rounded-md border px-3 py-1.5 text-sm font-medium shadow-xs"
            >
                Next
            </Link>
        </div>
    </div>
</template>

<style scoped>
.pagination a {
    transition: background-color 0.2s;
}
</style>
