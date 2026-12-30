<script setup>
import { inject } from "vue";
defineProps({ admin: Boolean });
const { name } = inject("admin");
</script>

<template>
    <span class="inline-flex min-w-0 items-center gap-2.5">
        <svg
            aria-hidden="true"
            width="34"
            height="36"
            viewBox="0 0 34 36"
            class="shrink-0"
        >
            <rect
                x="1"
                y="7"
                width="22"
                height="27"
                rx="5"
                transform="rotate(-14 1 7)"
                fill="#ffb640"
            />
            <rect
                x="8"
                y="4"
                width="24"
                height="30"
                rx="5"
                transform="rotate(6 8 4)"
                fill="#157664"
            />
            <path
                d="m15 10 7 .73m-10 10 3.6 4.4 8-7"
                stroke="white"
                stroke-width="2.6"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>
        <span class="truncate text-xl font-bold tracking-tight">{{
            name
        }}</span>
        <span
            v-if="admin"
            class="border-line text-muted border-l pl-2.5 font-medium"
            >Admin</span
        >
    </span>
</template>
