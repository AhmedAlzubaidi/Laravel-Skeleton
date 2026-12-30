<script setup>
defineProps({ date: String, withTime: Boolean });
const calendar = new Intl.DateTimeFormat(undefined, { dateStyle: "medium" });
const clock = new Intl.DateTimeFormat(undefined, { timeStyle: "short" });
</script>

<template>
    <time
        v-if="date"
        class="text-xs md:text-sm tabular-nums"
        :datetime="date"
        :title="new Date(date).toLocaleString()"
    >
        {{ calendar.format(new Date(date)) }}
        <span v-if="withTime" class="text-muted md:block text-xs">{{
            clock.format(new Date(date))
        }}</span>
    </time>
    <span v-else>—</span>
</template>
