<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, ChevronLeft, ChevronRight, Server } from '@lucide/vue';
import MinerCreateDialog from '@/components/miners/MinerCreateDialog.vue';
import MinerPoolDialog from '@/components/miners/MinerPoolDialog.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { Miner, MinerPaginator, PoolChange } from '@/types';

defineProps<{
    miners: MinerPaginator;
    recentPoolChanges: PoolChange[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Fleet',
                href: dashboard(),
            },
        ],
    },
});

const formatChangeTime = (iso: string | null): string => {
    if (!iso) {
        return '—';
    }

    return `${new Intl.DateTimeFormat('en-US', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'UTC',
    }).format(new Date(iso))} UTC`;
};

const workerFields = (miner: Miner) => [
    { label: 'IP address', value: miner.ip_address },
    { label: 'Pool', value: miner.pool_url },
    { label: 'Worker', value: miner.worker_name },
];
</script>

<template>
    <Head title="Fleet" />

    <div class="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">Fleet</h1>
                <p class="text-sm text-muted-foreground">
                    {{ miners.total }}
                    {{ miners.total === 1 ? 'miner' : 'miners' }} on this
                    account
                </p>
            </div>
            <MinerCreateDialog />
        </div>

        <section aria-labelledby="fleet-inventory">
            <h2 id="fleet-inventory" class="sr-only">Miner inventory</h2>

            <div
                v-if="miners.data.length === 0"
                class="flex flex-col items-center gap-3 rounded-lg border border-dashed border-border px-6 py-16 text-center"
            >
                <Server
                    class="size-8 text-muted-foreground"
                    aria-hidden="true"
                />
                <div>
                    <p class="font-medium">No miners registered</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Add your first machine with the Add miner button above
                        to start tracking pool assignments.
                    </p>
                </div>
            </div>

            <template v-else>
                <div
                    aria-hidden="true"
                    class="h-2 rounded-t-lg border-x border-t border-border bg-[repeating-linear-gradient(90deg,transparent,transparent_6px,var(--border)_6px,var(--border)_7px)] opacity-60"
                />

                <div
                    class="overflow-x-auto rounded-b-lg border border-border bg-card"
                >
                    <table class="hidden w-full text-sm md:table">
                        <thead>
                            <tr class="border-b border-border text-left">
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-medium text-muted-foreground"
                                >
                                    Miner
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-medium text-muted-foreground"
                                >
                                    IP address
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-medium text-muted-foreground"
                                >
                                    Pool
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-medium text-muted-foreground"
                                >
                                    Worker
                                </th>
                                <th scope="col" class="px-4 py-3">
                                    <span class="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="miner in miners.data"
                                :key="miner.id"
                                class="border-b border-border/60 last:border-b-0"
                            >
                                <td
                                    class="max-w-56 px-4 py-3 font-medium wrap-anywhere"
                                >
                                    {{ miner.name }}
                                </td>
                                <td
                                    class="px-4 py-3 font-mono text-sm break-all"
                                >
                                    {{ miner.ip_address }}
                                </td>
                                <td
                                    class="max-w-72 px-4 py-3 font-mono text-sm break-all"
                                >
                                    {{ miner.pool_url }}
                                </td>
                                <td
                                    class="px-4 py-3 font-mono text-sm break-all"
                                >
                                    {{ miner.worker_name }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <MinerPoolDialog :miner="miner" />
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <ul class="divide-y divide-border md:hidden">
                        <li
                            v-for="miner in miners.data"
                            :key="miner.id"
                            class="flex flex-col gap-3 px-4 py-4"
                        >
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <p class="min-w-0 font-medium wrap-anywhere">
                                    {{ miner.name }}
                                </p>
                                <div class="shrink-0">
                                    <MinerPoolDialog :miner="miner" />
                                </div>
                            </div>
                            <dl class="grid gap-2">
                                <div
                                    v-for="field in workerFields(miner)"
                                    :key="field.label"
                                    class="grid gap-0.5"
                                >
                                    <dt class="text-xs text-muted-foreground">
                                        {{ field.label }}
                                    </dt>
                                    <dd class="font-mono text-sm break-all">
                                        {{ field.value }}
                                    </dd>
                                </div>
                            </dl>
                        </li>
                    </ul>
                </div>

                <nav
                    v-if="miners.last_page > 1"
                    class="mt-4 flex items-center justify-between gap-3"
                    aria-label="Miners pagination"
                >
                    <Button
                        variant="outline"
                        size="sm"
                        as-child
                        :disabled="!miners.prev_page_url"
                    >
                        <Link
                            v-if="miners.prev_page_url"
                            :href="miners.prev_page_url"
                            preserve-scroll
                        >
                            <ChevronLeft aria-hidden="true" />
                            Previous
                        </Link>
                        <span v-else>
                            <ChevronLeft aria-hidden="true" />
                            Previous
                        </span>
                    </Button>
                    <p class="text-sm text-muted-foreground">
                        Page {{ miners.current_page }} of {{ miners.last_page }}
                    </p>
                    <Button
                        variant="outline"
                        size="sm"
                        as-child
                        :disabled="!miners.next_page_url"
                    >
                        <Link
                            v-if="miners.next_page_url"
                            :href="miners.next_page_url"
                            preserve-scroll
                        >
                            Next
                            <ChevronRight aria-hidden="true" />
                        </Link>
                        <span v-else>
                            Next
                            <ChevronRight aria-hidden="true" />
                        </span>
                    </Button>
                </nav>
            </template>
        </section>

        <section aria-labelledby="recent-pool-changes">
            <h2
                id="recent-pool-changes"
                class="mb-3 text-sm font-medium text-muted-foreground"
            >
                Recent pool changes
            </h2>

            <p
                v-if="recentPoolChanges.length === 0"
                class="rounded-lg border border-dashed border-border px-4 py-6 text-sm text-muted-foreground"
            >
                No pool changes recorded yet.
            </p>

            <ul
                v-else
                class="divide-y divide-border rounded-lg border border-border bg-card"
            >
                <li
                    v-for="change in recentPoolChanges"
                    :key="change.id"
                    class="flex flex-col gap-1 px-4 py-3"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1"
                    >
                        <p class="min-w-0 text-sm font-medium wrap-anywhere">
                            {{ change.miner_name }}
                        </p>
                        <time
                            class="shrink-0 text-xs text-muted-foreground"
                            :datetime="change.created_at ?? undefined"
                        >
                            {{ formatChangeTime(change.created_at) }}
                        </time>
                    </div>
                    <p
                        class="flex flex-wrap items-center gap-x-2 gap-y-1 font-mono text-xs break-all text-muted-foreground"
                    >
                        <span class="min-w-0 wrap-anywhere"
                            ><span class="sr-only">Previous pool URL: </span
                            >{{ change.old_pool_url }}</span
                        >
                        <ArrowRight
                            class="size-3.5 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 wrap-anywhere text-primary"
                            ><span class="sr-only">New pool URL: </span
                            >{{ change.new_pool_url }}</span
                        >
                    </p>
                </li>
            </ul>
        </section>
    </div>
</template>
