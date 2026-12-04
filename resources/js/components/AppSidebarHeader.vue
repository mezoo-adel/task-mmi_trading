<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Palette } from '@lucide/vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { edit } from '@/routes/appearance';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
        <Tooltip>
            <TooltipTrigger as-child>
                <Button variant="ghost" size="icon" as-child>
                    <Link
                        :href="edit()"
                        aria-label="Appearance"
                        title="Appearance"
                        :aria-current="
                            isCurrentUrl(edit()) ? 'page' : undefined
                        "
                    >
                        <Palette aria-hidden="true" />
                    </Link>
                </Button>
            </TooltipTrigger>
            <TooltipContent>Appearance</TooltipContent>
        </Tooltip>
    </header>
</template>
