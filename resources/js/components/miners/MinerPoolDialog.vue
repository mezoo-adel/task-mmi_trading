<script setup lang="ts">
import type { HttpExceptionResponse } from '@inertiajs/core';
import { Form } from '@inertiajs/vue3';
import { Cable } from '@lucide/vue';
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
import type { Miner } from '@/types';

const props = defineProps<{
    miner: Miner;
}>();

const open = ref(false);
const actionError = ref<string | null>(null);

const onHttpException = (response: HttpExceptionResponse) => {
    if (response.status === 429) {
        actionError.value =
            'Too many pool changes. Wait a minute and try again.';
        return false;
    }

    if (response.status === 404) {
        actionError.value =
            'This miner is no longer registered. Reload the page and try again.';
        return false;
    }

    return undefined;
};

const onOpenChange = (value: boolean) => {
    open.value = value;
    if (value) {
        actionError.value = null;
    }
};
</script>

<template>
    <Dialog :open="open" @update:open="onOpenChange">
        <DialogTrigger as-child>
            <Button
                variant="outline"
                size="sm"
                :aria-label="`Change pool for ${props.miner.name}`"
            >
                <Cable aria-hidden="true" />
                Change pool
            </Button>
        </DialogTrigger>
        <DialogContent class="max-h-[85dvh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="wrap-anywhere"
                    >Change pool — {{ props.miner.name }}</DialogTitle
                >
                <DialogDescription>
                    Update the pool endpoint for this miner. Use stratum+tcp://
                    or stratum+ssl:// with host and optional port only — no
                    username or password. Every change is written to the audit
                    log.
                </DialogDescription>
            </DialogHeader>

            <Form
                v-bind="
                    MinerController.updatePool.form({ miner: props.miner.id })
                "
                :options="{ preserveScroll: true }"
                :on-success="() => (open = false)"
                :on-start="() => (actionError = null)"
                :on-http-exception="onHttpException"
                class="grid gap-4"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <span class="text-sm text-muted-foreground">
                        Current pool
                    </span>
                    <p class="font-mono text-sm break-all">
                        {{ props.miner.pool_url }}
                    </p>
                </div>

                <div class="grid gap-2">
                    <Label for="pool-url">New pool URL</Label>
                    <Input
                        id="pool-url"
                        name="pool_url"
                        type="text"
                        required
                        autocomplete="off"
                        :default-value="props.miner.pool_url"
                        aria-describedby="pool-url-hint"
                        class="font-mono"
                        v-focus
                    />
                    <p id="pool-url-hint" class="text-xs text-muted-foreground">
                        Host and optional port only — credentials are not
                        allowed.
                    </p>
                    <InputError :message="errors.pool_url" />
                </div>

                <p v-if="actionError" role="alert" class="text-sm text-red-500">
                    {{ actionError }}
                </p>

                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancel</Button>
                    </DialogClose>
                    <Button type="submit" :disabled="processing">
                        <Spinner v-if="processing" />
                        Update pool
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
