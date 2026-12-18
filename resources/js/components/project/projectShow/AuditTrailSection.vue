<script setup lang="ts">
import CardList from '@/components/CardList.vue';
import Card from '@/layouts/Card.vue';
import { formatDate } from '@/lib/utils';
import { ClockIcon, UserIcon } from 'lucide-vue-next';

defineProps<{
    auditTrail?: {
        createdBy?: string | null;
        createdAt?: string | null;
        updatedBy?: string | null;
        updatedAt?: string | null;
    } | null;
    title?: string;
}>();
</script>

<template>
    <Card :title="title || 'Audit Trail'" class-props="w-full">
        <template #icon>
            <ClockIcon class="text-primary mr-2 h-5 w-5" />
        </template>
        <template #main>
            <div class="mb-2 space-y-3">
                <CardList title="Created By">
                    <UserIcon class="text-muted-foreground h-4 w-4" />
                    <span>{{ auditTrail?.createdBy || 'System' }}</span>
                </CardList>
                <CardList title="Created At">
                    <ClockIcon class="text-muted-foreground h-4 w-4" />
                    <span>{{ formatDate(auditTrail?.createdAt) }}</span>
                </CardList>
                <CardList title="Updated By">
                    <UserIcon class="text-muted-foreground h-4 w-4" />
                    <span>{{ auditTrail?.updatedBy || '-' }}</span>
                </CardList>
                <CardList title="Updated At">
                    <ClockIcon class="text-muted-foreground h-4 w-4" />
                    <span>{{ formatDate(auditTrail?.updatedAt) }}</span>
                </CardList>
            </div>
        </template>
    </Card>
</template>
