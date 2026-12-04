<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';
</script>

<template>
    <Head title="Rackline" />

    <div
        data-rackline-auth
        class="flex min-h-screen flex-col bg-background px-6 py-8 text-foreground"
    >
        <header class="mx-auto flex w-full max-w-4xl items-center gap-2.5">
            <AppLogo />
        </header>

        <main
            class="mx-auto flex w-full max-w-4xl flex-1 flex-col justify-center py-16"
        >
            <h1
                class="max-w-xl text-3xl font-semibold tracking-tight md:text-4xl"
            >
                A secure rack ledger for your mining fleet.
            </h1>
            <p class="mt-4 max-w-xl text-base text-muted-foreground">
                Register machines, keep pool assignments auditable, and let
                hosted WorkOS AuthKit handle sign-in and authenticator
                verification.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <Button
                    v-if="$page.props.auth.user"
                    as-child
                    class="bg-primary px-5 text-primary-foreground hover:bg-primary/90"
                >
                    <Link :href="dashboard()">
                        Open your fleet
                        <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                </Button>
                <template v-else>
                    <Button
                        as-child
                        class="bg-primary px-5 text-primary-foreground hover:bg-primary/90"
                    >
                        <Link :href="register()">
                            Create account
                            <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                    </Button>
                    <Button
                        as-child
                        variant="outline"
                        class="border-border bg-transparent px-5 text-foreground hover:border-primary/60 hover:bg-transparent hover:text-primary"
                    >
                        <Link :href="login()"> Log in </Link>
                    </Button>
                </template>
            </div>
        </main>

        <footer class="mx-auto w-full max-w-4xl text-xs text-muted-foreground">
            Authentication, enrollment, and MFA are hosted by WorkOS.
        </footer>
    </div>
</template>
