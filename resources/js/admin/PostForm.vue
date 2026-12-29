<script setup>
import { inject, onMounted, onUnmounted, ref } from "vue";

defineProps({ method: { type: String, default: "POST" } });
const { csrf } = inject("admin");
const pending = ref(false);

function submit(event) {
    if (pending.value) {
        event.preventDefault();
        return;
    }
    pending.value = true;
}

function reset() {
    pending.value = false;
}

onMounted(() => window.addEventListener("pageshow", reset));
onUnmounted(() => window.removeEventListener("pageshow", reset));
</script>

<template>
    <form method="post" :aria-busy="pending" @submit="submit">
        <input type="hidden" name="_token" :value="csrf" />
        <input
            v-if="method !== 'POST'"
            type="hidden"
            name="_method"
            :value="method"
        />
        <slot />
    </form>
</template>
