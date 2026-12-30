<script setup>
import { computed, inject, ref } from "vue";
import DeleteUsers from "./DeleteUsers.vue";
import Icon from "./Icon.vue";
import PostForm from "./PostForm.vue";
import TextField from "./TextField.vue";

const props = defineProps({
    user: Object,
    roles: Array,
    usernameMax: Number,
    saveUrl: String,
    deleteUrl: String,
});
const { account, links, old, errors } = inject("admin");
const editingSelf = props.user?.id === account.id;
const roleError = Object.entries(errors).find(
    ([key]) => key === "roles" || key.startsWith("roles."),
)?.[1][0];
const initialRoles = Object.hasOwn(old, "roles")
    ? old.roles
    : props.user?.roles;
const selected = ref(
    Array.isArray(initialRoles) ? initialRoles.map(Number) : [],
);
const ownAdminRole = computed(
    () => editingSelf && props.roles.find((role) => role.name === "admin"),
);
const passwordHint =
    "Use at least 8 characters with uppercase and lowercase letters, a number and a symbol.";
</script>

<template>
    <div class="mx-auto max-w-4xl">
        <a
            :href="links.users"
            class="text-link mb-4 inline-flex items-center gap-1"
        >
            <Icon name="left" class="size-4" /> Users
        </a>
        <div class="page-heading">
            <h1>{{ user ? "Edit user" : "Create user" }}</h1>
            <DeleteUsers
                v-if="user && !editingSelf"
                :action="deleteUrl"
                :users="[user]"
            />
        </div>
        <PostForm
            class="panel divide-line divide-y"
            :action="saveUrl"
            :method="user ? 'PUT' : 'POST'"
        >
            <section class="form-part">
                <div>
                    <h2>Account details</h2>
                    <p class="text-muted mt-1 text-sm">
                        Admins can sign in with their username or email.
                    </p>
                </div>
                <div class="grid gap-5">
                    <TextField
                        name="username"
                        label="Username"
                        :value="user?.username"
                        :maxlength="usernameMax"
                        autocomplete="off"
                        required
                        hint="Letters, numbers and underscores only."
                    />
                    <TextField
                        name="email"
                        type="email"
                        label="Email address"
                        :value="user?.email"
                        maxlength="255"
                        autocomplete="off"
                        required
                    />
                </div>
            </section>
            <section class="form-part">
                <div>
                    <h2 id="role-heading">Roles</h2>
                    <p class="text-muted mt-1 text-sm">
                        {{
                            editingSelf
                                ? "Select any additional roles."
                                : "Leave all unchecked for no roles."
                        }}
                    </p>
                </div>
                <div>
                    <div
                        class="flex flex-wrap gap-3"
                        role="group"
                        aria-labelledby="role-heading"
                    >
                        <input
                            v-if="
                                user?.roles.length &&
                                !editingSelf &&
                                !selected.length
                            "
                            type="hidden"
                            name="roles"
                            value=""
                        />
                        <label
                            v-for="role in roles"
                            :key="role.id"
                            class="role-option"
                        >
                            <template v-if="ownAdminRole?.id === role.id">
                                <input type="checkbox" checked disabled />
                                <input
                                    type="hidden"
                                    name="roles[]"
                                    :value="role.id"
                                />
                            </template>
                            <input
                                v-else
                                v-model="selected"
                                type="checkbox"
                                name="roles[]"
                                :value="role.id"
                            />
                            <span class="first-letter:uppercase">{{
                                role.name
                            }}</span>
                        </label>
                    </div>
                    <p
                        v-if="roleError"
                        role="alert"
                        class="text-danger mt-2 text-sm"
                    >
                        {{ roleError }}
                    </p>
                    <p v-if="editingSelf" class="text-muted mt-2 text-sm">
                        Your account must keep the admin role.
                    </p>
                </div>
            </section>
            <section class="form-part">
                <div>
                    <h2>Sign-in password</h2>
                    <p v-if="user" class="text-muted mt-1 text-sm">
                        Leave both fields blank to keep the current password.
                    </p>
                </div>
                <div class="grid gap-5">
                    <TextField
                        name="password"
                        type="password"
                        :label="user ? 'New password' : 'Password'"
                        :hint="passwordHint"
                        :required="!user"
                        autocomplete="new-password"
                    />
                    <TextField
                        name="password_confirmation"
                        type="password"
                        label="Confirm password"
                        :required="!user"
                        autocomplete="new-password"
                    />
                </div>
            </section>
            <div
                class="flex flex-col items-stretch gap-3 p-5 sm:flex-row sm:items-center sm:px-8"
            >
                <a
                    :href="links.users"
                    class="text-link order-last text-center sm:order-first sm:mr-auto"
                    >Cancel</a
                >
                <button class="button primary" type="submit">
                    {{ user ? "Save changes" : "Create user" }}
                </button>
                <button
                    v-if="!user"
                    class="button secondary"
                    type="submit"
                    name="another"
                    value="1"
                >
                    Create another
                </button>
            </div>
        </PostForm>
    </div>
</template>
