<script setup lang="ts">
import { useVModel } from '@vueuse/core';
import { CheckCheck, ChevronDown, ChevronUp } from 'lucide-vue-next';
import {
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectItemIndicator,
    SelectItemText,
    SelectLabel,
    SelectPortal,
    SelectRoot,
    SelectScrollDownButton,
    SelectScrollUpButton,
    SelectTrigger,
    SelectValue,
    SelectViewport,
} from 'reka-ui';

const props = defineProps<{
    defaultValue?: string | number;
    modelValue?: string | number;
    title?: string;
    placeholder?: string;
    options: any[] | null;
}>();

const emits = defineEmits<{
    (e: 'update:modelValue', payload: string | number): void;
}>();

const modelValue = useVModel(props, 'modelValue', emits, {
    passive: true,
    defaultValue: props.defaultValue,
});
</script>

<template>
    <SelectRoot v-model="modelValue">
        <SelectTrigger
            class="border-input bg-background text-foreground data-[placeholder]:text-muted-foreground focus:ring-ring inline-flex h-9 w-full items-center justify-between gap-2 rounded-md border px-3 text-sm leading-none shadow-xs outline-none focus:ring-2"
            :aria-label="props.title || 'Select option'"
        >
            <SelectValue class="truncate" :placeholder="props.placeholder || `Select ${props.title || 'option'}...`" />
            <ChevronDown class="text-muted-foreground h-4 w-4 shrink-0" />
        </SelectTrigger>

        <SelectPortal>
            <SelectContent
                class="border-border bg-popover text-popover-foreground data-[side=top]:animate-slideDownAndFade data-[side=right]:animate-slideLeftAndFade data-[side=bottom]:animate-slideUpAndFade data-[side=left]:animate-slideRightAndFade z-[120] max-h-60 min-w-[160px] rounded-lg border shadow-md will-change-[opacity,transform]"
                :side-offset="5"
            >
                <SelectScrollUpButton class="bg-popover text-muted-foreground flex h-6 cursor-default items-center justify-center">
                    <ChevronUp class="h-4 w-4" />
                </SelectScrollUpButton>

                <SelectViewport class="p-1">
                    <SelectLabel v-if="props.title" class="text-muted-foreground px-6 py-1.5 text-xs font-medium">
                        Select {{ props.title }}
                    </SelectLabel>
                    <SelectGroup>
                        <SelectItem
                            v-for="(option, index) in props.options"
                            :key="option?.id ?? option?.uuid ?? index"
                            class="text-popover-foreground data-[disabled]:text-muted-foreground data-[highlighted]:bg-primary data-[highlighted]:text-primary-foreground relative flex h-8 items-center rounded-sm pr-8 pl-7 text-sm select-none data-[disabled]:pointer-events-none data-[highlighted]:cursor-pointer data-[highlighted]:outline-none"
                            :value="option?.id ?? option?.uuid"
                        >
                            <SelectItemIndicator class="absolute left-0 inline-flex w-6 items-center justify-center">
                                <CheckCheck class="h-4 w-4" />
                            </SelectItemIndicator>
                            <SelectItemText class="truncate font-medium">
                                {{ option.name }}
                            </SelectItemText>
                        </SelectItem>
                    </SelectGroup>
                </SelectViewport>

                <SelectScrollDownButton class="bg-popover text-muted-foreground flex h-6 cursor-default items-center justify-center">
                    <ChevronDown class="h-4 w-4" />
                </SelectScrollDownButton>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
