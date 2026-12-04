<script setup lang="ts">
import type { HttpExceptionResponse } from '@inertiajs/core';
import { useForm } from '@inertiajs/vue3';
import { Camera } from '@lucide/vue';
import { ref } from 'vue';
import AvatarController from '@/actions/App/Http/Controllers/Settings/AvatarController';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import Heading from '@/components/Heading.vue';
import { Spinner } from '@/components/ui/spinner';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';

const props = defineProps<{
    user: User;
}>();

const { getInitials } = useInitials();

const avatarInput = ref<HTMLInputElement | null>(null);
const actionError = ref<string | null>(null);

const form = useForm<{ avatar: File | null }>({
    avatar: null,
});

const onHttpException = (response: HttpExceptionResponse): false | void => {
    if (response.status === 429) {
        actionError.value = 'Too many uploads. Wait a minute and try again.';
        return false;
    }

    if (response.status === 413) {
        actionError.value = 'The picture is too large to upload.';
        return false;
    }

    return undefined;
};

const openPicker = () => {
    if (form.processing) {
        return;
    }

    avatarInput.value?.click();
};

const onFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    input.value = '';

    if (!file || form.processing) {
        return;
    }

    actionError.value = null;
    form.avatar = file;
    form.post(AvatarController.update.url(), {
        forceFormData: true,
        preserveScroll: true,
        onHttpException,
        onFinish: () => {
            form.avatar = null;
            form.defaults({ avatar: null });
        },
    });
};
</script>

<template>
    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Profile picture"
            description="Select your picture to choose a new one. It saves automatically."
        />

        <div class="flex items-center gap-4">
            <button
                type="button"
                aria-label="Change profile picture"
                aria-describedby="avatar-hint"
                :disabled="form.processing"
                class="group relative size-16 shrink-0 rounded-lg outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed"
                @click="openPicker"
            >
                <Avatar class="size-16 overflow-hidden rounded-lg">
                    <AvatarImage
                        v-if="props.user.avatar"
                        :src="props.user.avatar"
                        :alt="`Profile picture of ${props.user.name}`"
                    />
                    <AvatarFallback class="rounded-lg text-foreground">
                        {{ getInitials(props.user.name) }}
                    </AvatarFallback>
                </Avatar>
                <span
                    aria-hidden="true"
                    class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/50 opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
                >
                    <Camera class="size-5 text-white" />
                </span>
                <span
                    aria-hidden="true"
                    class="absolute -right-1.5 -bottom-1.5 flex size-6 items-center justify-center rounded-full border border-border bg-popover text-popover-foreground"
                >
                    <Camera class="size-3.5" />
                </span>
            </button>

            <div class="grid gap-1">
                <p id="avatar-hint" class="text-sm text-muted-foreground">
                    JPEG or PNG, 64–2,000 px, up to 2 MiB.
                </p>
                <p
                    v-if="form.processing"
                    role="status"
                    class="flex items-center gap-2 text-sm text-muted-foreground"
                >
                    <Spinner />
                    Uploading…
                </p>
                <p v-else class="text-sm text-muted-foreground">
                    The image is re-encoded and stored privately.
                </p>
            </div>
        </div>

        <input
            id="avatar"
            ref="avatarInput"
            type="file"
            name="avatar"
            accept="image/jpeg,image/png"
            class="hidden"
            aria-hidden="true"
            tabindex="-1"
            @change="onFileChange"
        />

        <div v-if="form.errors.avatar || actionError" role="alert">
            <InputError
                :message="form.errors.avatar ?? actionError ?? undefined"
            />
        </div>
    </div>
</template>
