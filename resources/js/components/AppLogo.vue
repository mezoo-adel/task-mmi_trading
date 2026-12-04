<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-md border border-sidebar-border bg-sidebar"
    >
        <AppLogoIcon class-name="size-5 text-sidebar-primary" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold"
            >Rackline</span
        >
    </div>
</template>
