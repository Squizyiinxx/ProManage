<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import usePermission from '@/composables/usePermission';
import { navItems } from '@/constants/sideNav';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const { has } = usePermission();
const { state } = useSidebar();

const mainNavItems = computed(() => navItems.filter((item) => !item.permission || has(item.permission)));
const logo = computed(() => (state.value === 'collapsed' ? '/assets/logoPro.png' : '/assets/logo.webp'));
</script>
<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child class="h-16">
                        <Link :href="route('dashboard')" class="flex items-center justify-center">
                            <img :src="logo" class="max-h-12 w-full object-contain" alt="ProManage Logo" />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser class="cursor-pointer" />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
