<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import MinerController from '@/actions/App/Http/Controllers/MinerController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

const open = ref(false);
const poolUrlPlaceholder = 'stratum+tcp://pool.example.com:3333';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button>
                <Plus aria-hidden="true" />
                Add miner
            </Button>
        </DialogTrigger>
        <DialogContent class="max-h-[85dvh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle>Add miner</DialogTitle>
                <DialogDescription>
                    Register a machine in your fleet. The pool URL must use
                    stratum+tcp:// or stratum+ssl://.
                </DialogDescription>
            </DialogHeader>

            <Form
                v-bind="MinerController.store.form()"
                :options="{ preserveScroll: true }"
                :on-success="() => (open = false)"
                class="grid gap-4"
            >
                <template #default="{ errors, processing }">
                    <div class="grid gap-2">
                        <Label for="miner-name">Name</Label>
                        <Input
                            id="miner-name"
                            name="name"
                            required
                            autocomplete="off"
                            placeholder="rack-01"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="miner-ip">IP address</Label>
                        <Input
                            id="miner-ip"
                            name="ip_address"
                            required
                            autocomplete="off"
                            placeholder="10.0.0.12"
                            class="font-mono"
                        />
                        <InputError :message="errors.ip_address" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="miner-pool">Pool URL</Label>
                        <Input
                            id="miner-pool"
                            name="pool_url"
                            required
                            autocomplete="off"
                            :placeholder="poolUrlPlaceholder"
                            aria-describedby="miner-pool-hint"
                            class="font-mono"
                        />
                        <p
                            id="miner-pool-hint"
                            class="text-xs text-muted-foreground"
                        >
                            Host and optional port only, e.g.
                            stratum+tcp://pool.example.com:3333. No username or
                            password.
                        </p>
                        <InputError :message="errors.pool_url" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="miner-worker">Worker name</Label>
                        <Input
                            id="miner-worker"
                            name="worker_name"
                            required
                            autocomplete="off"
                            placeholder="rack-01.worker-a"
                            class="font-mono"
                        />
                        <InputError :message="errors.worker_name" />
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="outline"
                                >Cancel</Button
                            >
                        </DialogClose>
                        <Button type="submit" :disabled="processing">
                            <Spinner v-if="processing" />
                            Save miner
                        </Button>
                    </DialogFooter>
                </template>
            </Form>
        </DialogContent>
    </Dialog>
</template>
