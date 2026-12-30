<script setup>
import Icon from "./Icon.vue";

const themes = { system: "monitor", light: "sun", dark: "moon" };
const current = defineModel({ type: String, required: true });

function select(theme) {
    current.value = theme;
    document.documentElement.dataset.theme = theme;
    try {
        localStorage.setItem("admin-theme", theme);
    } catch {
        // The theme still works when browser storage is disabled.
    }
}

try {
    const saved = localStorage.getItem("admin-theme");
    if (Object.hasOwn(themes, saved)) select(saved);
} catch {
    // Follow the system theme in private browsing.
}
</script>

<template>
    <div
        class="border-line bg-canvas inline-flex gap-0.5 rounded-full border p-0.5"
        role="group"
        aria-label="Appearance"
    >
        <button
            v-for="(icon, theme) in themes"
            :key="theme"
            type="button"
            :title="`Use ${theme} theme`"
            :aria-label="`Use ${theme} theme`"
            :aria-pressed="current === theme"
            class="text-muted hover:text-ink aria-pressed:text-accent aria-pressed:bg-surface grid size-8 place-items-center rounded-full aria-pressed:shadow-sm"
            @click="select(theme)"
        >
            <Icon :name="icon" class="size-4" />
        </button>
    </div>
</template>
