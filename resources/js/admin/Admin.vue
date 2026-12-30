<script setup>
import { inject, onMounted, ref } from "vue";
import Authorize from "./Authorize.vue";
import Brand from "./Brand.vue";
import Dashboard from "./Dashboard.vue";
import Icon from "./Icon.vue";
import Login from "./Login.vue";
import PostForm from "./PostForm.vue";
import ThemeSwitch from "./ThemeSwitch.vue";
import UserForm from "./UserForm.vue";
import Users from "./Users.vue";

const { account, errors, links, page, props, status } = inject("admin");
const pages = { dashboard: Dashboard, users: Users, form: UserForm };
const notice = ref(status);
const menu = ref(null);
const theme = ref("system");

onMounted(() => {
    if (Object.keys(errors).length) {
        document.querySelector('[aria-invalid="true"]')?.focus();
    }
});
const error = Object.entries(errors).find(([field]) =>
    /^(ids|user)(\.|$)/.test(field),
)?.[1][0];

function closeMenu(event) {
    if (menu.value && !menu.value.contains(event.target)) {
        menu.value.open = false;
    }
}
</script>

<template>
    <main
        v-if="page === 'login' || page === 'authorize'"
        class="relative grid min-h-dvh place-items-center px-5 py-20 sm:px-8"
    >
        <div class="absolute top-5 right-5 sm:top-7 sm:right-8">
            <ThemeSwitch v-model="theme" />
        </div>
        <Login v-if="page === 'login'" />
        <Authorize v-else v-bind="props" />
    </main>
    <div
        v-else
        class="min-h-dvh"
        @click="closeMenu"
        @focusin="closeMenu"
        @keydown.esc="menu.open = false"
    >
        <a
            href="#main"
            class="button primary sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-20"
            >Skip to content</a
        >
        <header class="border-line bg-surface border-b">
            <div
                class="frame flex flex-wrap items-center justify-between gap-x-4 pt-4 md:justify-start md:gap-10 md:pt-0"
            >
                <a
                    :href="links.dashboard"
                    class="flex min-w-0 max-w-[calc(100%-5rem)] items-center md:max-w-[32%]"
                >
                    <Brand admin />
                </a>
                <nav
                    aria-label="Main"
                    class="order-last flex w-full gap-6 pt-2 md:order-none md:w-auto md:pt-0"
                >
                    <a
                        :href="links.dashboard"
                        :aria-current="page === 'dashboard' ? 'page' : null"
                        class="nav-link"
                    >
                        <Icon name="dashboard" /> Dashboard
                    </a>
                    <a
                        :href="links.users"
                        :aria-current="page !== 'dashboard' ? 'page' : null"
                        class="nav-link"
                    >
                        <Icon name="users" /> Users
                    </a>
                </nav>
                <div class="ml-auto flex items-center gap-5">
                    <div class="hidden md:flex">
                        <ThemeSwitch v-model="theme" />
                    </div>
                    <details ref="menu" class="relative">
                        <summary
                            class="flex cursor-pointer list-none items-center gap-2 rounded-lg"
                            aria-label="Account menu"
                        >
                            <span
                                class="bg-accent text-on-accent grid size-9 place-items-center rounded-full font-bold"
                                >{{ account.username[0].toUpperCase() }}</span
                            >
                            <span
                                class="hidden max-w-32 truncate font-semibold lg:block"
                                >{{ account.username }}</span
                            >
                            <Icon name="down" class="text-muted size-4" />
                        </summary>
                        <div
                            class="bg-surface border-line absolute right-0 z-10 mt-3 w-64 rounded-xl border p-2 shadow-lg"
                        >
                            <div class="border-line mb-1 border-b px-3 py-2.5">
                                <div class="truncate font-semibold">
                                    {{ account.username }}
                                </div>
                                <div class="text-muted truncate text-sm">
                                    {{ account.email }}
                                </div>
                                <div class="mt-3 md:hidden">
                                    <ThemeSwitch v-model="theme" />
                                </div>
                            </div>
                            <a :href="links.profile" class="menu-item"
                                ><Icon name="user" /> My account</a
                            >
                            <PostForm :action="links.logout">
                                <button type="submit" class="menu-item">
                                    <Icon name="logout" /> Sign out
                                </button>
                            </PostForm>
                        </div>
                    </details>
                </div>
            </div>
        </header>
        <main id="main" class="frame py-7 sm:py-10">
            <div
                v-if="notice"
                role="status"
                class="bg-tint text-accent mb-5 flex items-center gap-2 rounded-lg px-4 py-3 font-medium"
            >
                <Icon name="check" /> {{ notice }}
                <button
                    type="button"
                    class="ml-auto"
                    aria-label="Dismiss notice"
                    @click="notice = null"
                >
                    <Icon name="close" />
                </button>
            </div>
            <p v-if="error" role="alert" class="text-danger mb-5 font-medium">
                {{ error }}
            </p>
            <component :is="pages[page]" v-bind="props" />
        </main>
    </div>
</template>
