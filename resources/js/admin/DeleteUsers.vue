<script setup>
import { ref } from "vue";
import Icon from "./Icon.vue";
import PostForm from "./PostForm.vue";

defineProps({
    action: { type: String, required: true },
    users: { type: Array, required: true },
    bulk: Boolean,
});
const dialog = ref(null);
</script>

<template>
    <button
        type="button"
        class="button danger-outline"
        @click="dialog.showModal()"
    >
        <Icon name="trash" />{{ bulk ? "Delete selected" : "Delete user" }}
    </button>
    <dialog
        ref="dialog"
        aria-labelledby="delete-heading"
        class="panel text-ink fixed inset-0 m-auto w-[min(26rem,92vw)] p-6 backdrop:bg-black/45"
    >
        <h2 id="delete-heading">
            Delete
            {{ users.length === 1 ? "this user" : users.length + " users" }}?
        </h2>
        <ul
            class="border-line my-4 max-h-48 space-y-1 overflow-y-auto border-y py-3 font-semibold wrap-anywhere"
        >
            <li v-for="user in users" :key="user.id">{{ user.username }}</li>
        </ul>
        <p class="text-muted">
            This permanently deletes
            {{ users.length === 1 ? "the account" : "these accounts" }} and
            removes all assigned roles.
        </p>
        <PostForm
            :action="action"
            method="DELETE"
            class="mt-6 flex justify-end gap-3"
        >
            <template v-if="bulk">
                <input
                    v-for="user in users"
                    :key="user.id"
                    type="hidden"
                    name="ids[]"
                    :value="user.id"
                />
            </template>
            <button
                type="button"
                class="button secondary"
                autofocus
                @click="dialog.close()"
            >
                Cancel
            </button>
            <button type="submit" class="button danger">
                Delete {{ users.length === 1 ? "user" : "users" }}
            </button>
        </PostForm>
    </dialog>
</template>
