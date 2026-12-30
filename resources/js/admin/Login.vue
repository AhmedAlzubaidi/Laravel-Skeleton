<script setup>
import { inject } from "vue";
import Brand from "./Brand.vue";
import PostForm from "./PostForm.vue";
import TextField from "./TextField.vue";

const { links, old } = inject("admin");
</script>

<template>
    <div
        class="panel grid w-full max-w-[930px] overflow-hidden md:grid-cols-[.95fr_1.05fr]"
    >
        <div class="artwork hidden items-center justify-center md:flex">
            <img class="w-[92%]" src="./access.svg" alt="" />
        </div>
        <PostForm :action="links.login" class="px-6 py-9 sm:p-12 lg:p-16">
            <Brand />
            <h1 class="mt-9 mb-6">Sign in</h1>
            <div class="space-y-5">
                <TextField
                    name="login"
                    label="Username or email"
                    autocomplete="username"
                    required
                    autofocus
                    maxlength="255"
                />
                <TextField
                    name="password"
                    label="Password"
                    type="password"
                    autocomplete="current-password"
                    required
                />
                <label class="inline-flex cursor-pointer items-center gap-2.5">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        :checked="Boolean(old.remember)"
                    />
                    Remember me
                </label>
            </div>
            <button type="submit" class="button primary mt-7 min-h-11 w-full">
                Sign in
            </button>
        </PostForm>
    </div>
</template>
