<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Info, LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <AuthLayout
        title="Forgot password"
        :description="
            canResetPassword ? 'Enter your email to receive a password reset link' : 'Email password reset is unavailable for this workspace'
        "
    >
        <Head title="Forgot password" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <div v-if="!canResetPassword" class="space-y-6">
            <div class="border-border bg-muted/50 text-muted-foreground flex items-start gap-3 rounded-lg border p-4 text-sm leading-relaxed">
                <Info class="text-primary mt-0.5 h-5 w-5 shrink-0" />
                <p>
                    Self-service password reset via email is disabled because outbound mail is not configured. Please contact your administrator to
                    reset your password.
                </p>
            </div>

            <Button as-child class="w-full">
                <Link :href="route('login')">Return to log in</Link>
            </Button>
        </div>

        <div v-else class="space-y-6">
            <form @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input id="email" type="email" name="email" autocomplete="off" v-model="form.email" autofocus placeholder="email@example.com" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="my-6 flex items-center justify-start">
                    <Button class="w-full" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Email password reset link
                    </Button>
                </div>
            </form>

            <div class="text-muted-foreground space-x-1 text-center text-sm">
                <span>Or, return to</span>
                <TextLink :href="route('login')">log in</TextLink>
            </div>
        </div>
    </AuthLayout>
</template>
