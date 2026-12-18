<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { DialogClose, DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, DialogTrigger } from 'reka-ui';

const props = defineProps<{
    open?: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const handleClose = () => {
    emit('update:open', false);
};
</script>

<template>
    <DialogRoot :open="props.open" @update:open="emit('update:open', $event)">
        <DialogTrigger v-if="$slots.trigger" as-child>
            <slot name="trigger" />
        </DialogTrigger>
        <DialogPortal>
            <DialogOverlay class="data-[state=open]:overlayShow fixed inset-0 z-30 bg-neutral-900/50 backdrop-blur-sm" />
            <DialogContent
                class="data-[state=open]:contentShow bg-card text-card-foreground border-border fixed top-[50%] left-[50%] z-[100] max-h-[85vh] w-[calc(100%-2rem)] max-w-2xl translate-x-[-50%] translate-y-[-50%] overflow-y-auto rounded-[12px] border p-[25px] shadow-xl focus:outline-none"
            >
                <DialogTitle v-if="$slots.title" class="text-foreground mb-4 text-xl leading-6 font-semibold">
                    <slot name="title" />
                </DialogTitle>
                <slot name="contentMain" />
                <DialogClose as-child>
                    <button
                        type="button"
                        @click="handleClose"
                        aria-label="Close"
                        class="text-muted-foreground hover:text-foreground hover:bg-muted absolute top-3 right-3 inline-flex cursor-pointer items-center justify-center rounded-full p-1.5 transition"
                    >
                        <X class="size-5" />
                    </button>
                </DialogClose>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
