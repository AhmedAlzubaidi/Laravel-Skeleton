<script setup>
import { inject } from "vue";
import Brand from "./Brand.vue";
import PostForm from "./PostForm.vue";
import UserIdentity from "./UserIdentity.vue";

defineProps({
    clientName: { type: String, required: true },
    authToken: { type: String, required: true },
    admin: Boolean,
    scopes: { type: Array, required: true },
    approveUrl: { type: String, required: true },
    denyUrl: { type: String, required: true },
});
const { account } = inject("admin");
</script>

<template>
    <section class="panel w-full min-w-0 max-w-lg px-6 py-8 sm:p-10">
        <Brand />
        <h1 class="mt-7 mb-5 wrap-anywhere">
            Allow {{ clientName }} to access your account?
        </h1>
        <UserIdentity :user="account" class="bg-canvas rounded-xl p-4" />
        <div class="mt-5 space-y-3 leading-relaxed">
            <p>
                This app will be able to view your profile, edit your details
                and change your password.
            </p>
            <p v-if="admin" class="font-semibold">
                Your admin access also lets this app create, edit and delete
                users and manage their roles.
            </p>
            <ul v-if="scopes.length" class="list-disc space-y-1 pl-5">
                <li
                    v-for="scope in scopes"
                    :key="scope.id"
                    class="wrap-anywhere"
                >
                    {{ scope.description }}
                </li>
            </ul>
            <p class="text-muted text-sm">
                Only allow access if you trust this app.
            </p>
        </div>
        <div class="mt-7 grid grid-cols-1 gap-3 min-[360px]:grid-cols-2">
            <PostForm :action="denyUrl" method="DELETE">
                <input type="hidden" name="auth_token" :value="authToken" />
                <button type="submit" class="button secondary min-h-11 w-full">
                    Deny
                </button>
            </PostForm>
            <PostForm :action="approveUrl">
                <input type="hidden" name="auth_token" :value="authToken" />
                <button type="submit" class="button primary min-h-11 w-full">
                    Allow access
                </button>
            </PostForm>
        </div>
    </section>
</template>
