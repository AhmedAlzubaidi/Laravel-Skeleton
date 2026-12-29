<script setup>
defineProps({ name: { type: String, required: true } });

const paths = {
    dashboard: "M3 3h7v9H3z M14 3h7v5h-7z M3 16h7v5H3z M14 12h7v9h-7z",
    users: "M15 20v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2 M12 7a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0 M16 4a3.5 3.5 0 0 1 0 6.5 M18 13.5a5 5 0 0 1 4 5V20",
    user: "M20 21v-2a6 6 0 0 0-6-6h-4a6 6 0 0 0-6 6v2 M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0",
    sun: "M16.5 12a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0 M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5",
    moon: "M20.8 14A9 9 0 0 1 10 3.2 9 9 0 1 0 20.8 14Z",
    monitor:
        "M4 3.5h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-10a2 2 0 0 1 2-2ZM12 17.5V21m-4 0h8",
    logout: "M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5 M9 12h12m-5-5 5 5-5 5",
    eye: "M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0",
    eyeOff: "M3 3l18 18 M9 5.4Q10.5 5 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 4 M6 7a17 17 0 0 0-4 5s3.5 7 10 7a10 10 0 0 0 5-1.3 M9.9 9.9a3 3 0 0 0 4.2 4.2",
    down: "m6 9 6 6 6-6",
    right: "m9 6 6 6-6 6",
    left: "m15 6-6 6 6 6",
    plus: "M5 12h14M12 5v14",
    edit: "m15 5 4 4 M4 20l5-1L21 7a2 2 0 0 0 0-3l-1-1a2 2 0 0 0-3 0L5 15Z",
    search: "M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0ZM16 16l5 5",
    trash: "M3 6h18M9 6V3h6v3M5 6l1 13a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-13 M10 10v7m4-7v7",
    close: "M6 6l12 12M6 18 18 6",
    check: "m5 12 4 4 10-10",
};
</script>

<template>
    <svg
        aria-hidden="true"
        viewBox="0 0 24 24"
        width="18"
        height="18"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="shrink-0"
    >
        <path :d="paths[name]" />
    </svg>
</template>
