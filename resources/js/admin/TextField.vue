<script setup>
import { computed, inject, ref } from "vue";
import Icon from "./Icon.vue";

defineOptions({ inheritAttrs: false });
const props = defineProps({
    name: { type: String, required: true },
    label: { type: String, required: true },
    type: { type: String, default: "text" },
    value: { type: String, default: "" },
    hint: String,
});
const { errors, old } = inject("admin");
const error = computed(() => errors[props.name]?.[0]);
const visible = ref(false);
const input = ref(
    Object.hasOwn(old, props.name) ? (old[props.name] ?? "") : props.value,
);
</script>

<template>
    <div>
        <label class="field-label" :for="name">{{ label }}</label>
        <div class="relative">
            <input
                :id="name"
                :name="name"
                :type="visible ? 'text' : type"
                v-model="input"
                class="field"
                :class="{ 'pr-12': type === 'password' }"
                :aria-invalid="Boolean(error)"
                :aria-describedby="error || hint ? name + '-help' : undefined"
                v-bind="$attrs"
            />
            <button
                v-if="type === 'password'"
                type="button"
                :aria-label="
                    (visible ? 'Hide ' : 'Show ') + label.toLowerCase()
                "
                class="text-muted hover:text-ink absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-lg"
                @click="visible = !visible"
            >
                <Icon :name="visible ? 'eyeOff' : 'eye'" />
            </button>
        </div>
        <p
            v-if="error || hint"
            :id="name + '-help'"
            :role="error ? 'alert' : undefined"
            class="mt-1.5 text-sm"
            :class="error ? 'text-danger' : 'text-muted'"
        >
            {{ error ?? hint }}
        </p>
    </div>
</template>
