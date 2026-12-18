<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, Info, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const page = usePage<SharedData>();
const dismissed = ref(false);
let dismissTimer: ReturnType<typeof setTimeout> | null = null;

const flashState = computed(() => {
    const flash = page.props.flash;
    if (!flash) return null;
    if (flash.error) return { type: 'error' as const, message: flash.error };
    if (flash.success) return { type: 'success' as const, message: flash.success };
    if (flash.info) return { type: 'info' as const, message: flash.info };
    if (flash.warning) return { type: 'warning' as const, message: flash.warning };
    return null;
});

watch(
    flashState,
    (next) => {
        dismissed.value = false;
        if (dismissTimer) {
            clearTimeout(dismissTimer);
            dismissTimer = null;
        }
        if (next) {
            dismissTimer = setTimeout(() => {
                dismissed.value = true;
            }, 5000);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    if (dismissTimer) {
        clearTimeout(dismissTimer);
    }
});

const styleClasses = computed(() => {
    switch (flashState.value?.type) {
        case 'error':
            return 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/70 dark:text-rose-200';
        case 'warning':
            return 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/70 dark:text-amber-200';
        case 'info':
            return 'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-900 dark:bg-blue-950/70 dark:text-blue-200';
        default:
            return 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/70 dark:text-emerald-200';
    }
});
</script>

<template>
    <div v-if="flashState && !dismissed" class="px-4 pt-4 md:px-8">
        <div
            :role="flashState.type === 'error' ? 'alert' : 'status'"
            :class="['flex items-center justify-between gap-3 rounded-lg border px-4 py-3 text-sm shadow-sm', styleClasses]"
        >
            <div class="flex items-center gap-2.5">
                <AlertCircle v-if="flashState.type === 'error' || flashState.type === 'warning'" class="h-4 w-4 shrink-0" />
                <Info v-else-if="flashState.type === 'info'" class="h-4 w-4 shrink-0" />
                <CheckCircle2 v-else class="h-4 w-4 shrink-0" />
                <span class="font-medium">{{ flashState.message }}</span>
            </div>
            <button
                type="button"
                @click="dismissed = true"
                aria-label="Dismiss notification"
                class="rounded p-1 opacity-70 transition hover:opacity-100"
            >
                <X class="h-4 w-4" />
            </button>
        </div>
    </div>
</template>
