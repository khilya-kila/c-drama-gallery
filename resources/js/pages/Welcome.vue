<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { dashboard, login, register } from '@/routes';
</script>

<template>
    <Head title="Welcome" />

    <div
        class="flex min-h-screen flex-col items-center justify-center bg-background p-6 text-foreground lg:p-8"
    >
        <div
            class="w-full max-w-lg rounded-3xl border border-border/80 bg-card p-8 text-center shadow-card"
        >
            <div class="mx-auto mb-4 flex size-16 items-center justify-center">
                <AppLogoIcon class="size-16 rounded-2xl shadow-sm" />
            </div>

            <h1 class="font-editorial text-4xl font-semibold text-foreground">
                C-Drama Gallery ♡
            </h1>
            <p class="mt-2 text-sm text-muted-foreground">
                Your personal archive for Chinese dramas, episode progress,
                heartfelt reviews, favorite actors, quotes, and OST memories.
            </p>

            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <Link
                    v-if="$page.props.auth.user"
                    :href="dashboard()"
                    class="inline-flex items-center justify-center rounded-full bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground shadow-xs transition hover:opacity-90"
                >
                    Open Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        class="inline-flex items-center justify-center rounded-full bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground shadow-xs transition hover:opacity-90"
                    >
                        Log in
                    </Link>
                    <Link
                        :href="register()"
                        class="inline-flex items-center justify-center rounded-full border border-border bg-secondary px-6 py-2.5 text-sm font-medium text-secondary-foreground transition hover:border-primary/40"
                    >
                        Register
                    </Link>
                </template>
            </div>
        </div>
    </div>
</template>
