<script setup lang="ts">
import { FileSpreadsheet, History, MoonStar, ShieldCheck } from 'lucide-vue-next';

const highlights = [
    { label: 'RBAC & Izin Granular', icon: ShieldCheck },
    { label: 'Audit Trail Lengkap', icon: History },
    { label: 'Import & Export Excel', icon: FileSpreadsheet },
    { label: 'Mode Terang & Gelap', icon: MoonStar },
];
</script>

<template>
    <div class="pt-4">
        <p class="text-muted-foreground text-sm font-medium">Kapabilitas inti siap pakai:</p>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <div
                v-for="item in highlights"
                :key="item.label"
                class="bg-card border-border text-foreground flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-medium shadow-xs"
            >
                <component :is="item.icon" class="text-primary h-4 w-4 shrink-0" />
                <span>{{ item.label }}</span>
            </div>
        </div>
    </div>
</template>
