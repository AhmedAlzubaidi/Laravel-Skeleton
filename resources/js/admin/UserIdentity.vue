<script setup>
import { computed } from "vue";

const props = defineProps({ user: { type: Object, required: true } });
const hue = computed(() => {
    let hash = 0;
    for (const character of props.user.username) {
        hash = (hash * 31 + character.charCodeAt(0)) % 360;
    }
    return hash;
});
</script>

<template>
    <component
        :is="user.editUrl ? 'a' : 'div'"
        class="flex min-w-0 items-center gap-3"
        :class="{ group: user.editUrl }"
        :href="user.editUrl"
    >
        <span class="avatar" aria-hidden="true" :style="{ '--hue': hue }">{{
            user.username[0].toUpperCase()
        }}</span>
        <span class="min-w-0">
            <span
                class="text-ink group-hover:text-accent block wrap-anywhere font-semibold"
                >{{ user.username }}</span
            >
            <span class="text-muted block wrap-anywhere text-sm">{{
                user.email
            }}</span>
        </span>
    </component>
</template>
