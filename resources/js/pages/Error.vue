<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { AlertTriangle, ArrowLeft, Home, RefreshCw, SearchX, ShieldAlert } from 'lucide-vue-next';
import { computed, type Component } from 'vue';

interface ErrorCopy {
    title: string;
    heading: string;
    description: string;
    icon: Component;
    showReload?: boolean;
}

const props = withDefaults(
    defineProps<{
        status: number;
        isAuthenticated?: boolean;
    }>(),
    {
        isAuthenticated: false,
    },
);

const page = usePage<Partial<SharedData>>();

const authenticated = computed(() => props.isAuthenticated || Boolean(page.props.auth?.user));
const primaryHref = computed(() => (authenticated.value ? '/dashboard' : '/'));
const primaryLabel = computed(() => (authenticated.value ? 'Go to Dashboard' : 'Back to Home'));

const errorMap: Record<number, ErrorCopy> = {
    403: {
        title: 'Forbidden',
        heading: 'Access denied',
        description: 'You do not have permission to view this page or perform this action.',
        icon: ShieldAlert,
    },
    404: {
        title: 'Page Not Found',
        heading: 'Page not found',
        description: 'The page you are looking for could not be found or may have been moved.',
        icon: SearchX,
    },
    419: {
        title: 'Session Expired',
        heading: 'Page expired',
        description: 'Your session has expired. Please reload the page and try again.',
        icon: RefreshCw,
        showReload: true,
    },
    500: {
        title: 'Server Error',
        heading: 'Something went wrong',
        description: 'An unexpected error occurred on our server. Please try again in a moment.',
        icon: AlertTriangle,
        showReload: true,
    },
    503: {
        title: 'Service Unavailable',
        heading: 'Temporarily unavailable',
        description: 'ProManage is currently undergoing maintenance. Please check back shortly.',
        icon: AlertTriangle,
        showReload: true,
    },
};

const current = computed<ErrorCopy>(
    () =>
        errorMap[props.status] ?? {
            title: `Error ${props.status}`,
            heading: 'Unexpected error',
            description: 'Something went wrong while processing your request. Please try again.',
            icon: AlertTriangle,
            showReload: true,
        },
);

const goBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
        return;
    }

    if (typeof window !== 'undefined') {
        window.location.href = primaryHref.value;
    }
};

const reloadPage = () => {
    if (typeof window !== 'undefined') {
        window.location.reload();
    }
};
</script>

<template>
    <Head :title="`${status} - ${current.title}`" />

    <div class="bg-background text-foreground flex min-h-screen flex-col items-center justify-center px-6 py-12">
        <div class="mb-8">
            <Link :href="primaryHref" class="inline-flex items-center">
                <AppLogo />
            </Link>
        </div>

        <div class="bg-card border-border w-full max-w-md rounded-xl border p-8 text-center shadow-sm">
            <div class="bg-primary/10 text-primary mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full">
                <component :is="current.icon" class="h-7 w-7" />
            </div>

            <span class="bg-muted text-muted-foreground inline-block rounded-full px-3 py-1 text-xs font-semibold tracking-wider">
                ERROR {{ status }}
            </span>

            <h1 class="text-foreground mt-4 text-2xl font-bold tracking-tight">
                {{ current.heading }}
            </h1>

            <p class="text-muted-foreground mt-2 text-sm leading-relaxed">
                {{ current.description }}
            </p>

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <Button type="button" variant="outline" @click="goBack">
                    <ArrowLeft class="h-4 w-4" />
                    Go Back
                </Button>

                <Button v-if="current.showReload" type="button" variant="secondary" @click="reloadPage">
                    <RefreshCw class="h-4 w-4" />
                    Reload
                </Button>

                <Button as-child>
                    <Link :href="primaryHref">
                        <Home class="h-4 w-4" />
                        {{ primaryLabel }}
                    </Link>
                </Button>
            </div>
        </div>
    </div>
</template>
