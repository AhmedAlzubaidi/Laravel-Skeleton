<script setup>
import { computed, inject } from "vue";
import Icon from "./Icon.vue";
import UserDate from "./UserDate.vue";
import UserIdentity from "./UserIdentity.vue";

const props = defineProps({
    total: Number,
    admins: Number,
    unassigned: Number,
    recentUsers: Array,
});
const { links, account } = inject("admin");
const breakdown = computed(() => [
    { label: "Administrators", value: props.admins, color: "bg-[#1d907c]" },
    {
        label: "Other roles",
        value: props.total - props.admins - props.unassigned,
        color: "bg-[#f2b23f]",
    },
    { label: "No role", value: props.unassigned, color: "bg-line" },
]);
</script>

<template>
    <div class="page-heading">
        <h1>Dashboard</h1>
        <a class="button primary" :href="links.create"
            ><Icon name="plus" /> Create user</a
        >
    </div>
    <section
        class="artwork relative mb-6 flex sm:min-h-48 items-center overflow-hidden rounded-2xl px-6 py-7 sm:px-10"
    >
        <div class="relative z-1 max-w-full text-white sm:max-w-[62%]">
            <h2
                class="truncate text-2xl font-semibold tracking-tight sm:text-3xl"
            >
                Welcome, {{ account.username }}
            </h2>
            <p class="mt-1.5 truncate text-base text-[#c3e4db]">
                {{ account.email }}
            </p>
            <a
                class="mt-5 inline-flex items-center gap-2 font-semibold text-[#ffcb73] hover:underline"
                :href="links.profile"
            >
                <Icon name="user" class="size-4" /> My account
            </a>
        </div>
        <img
            src="./access.svg"
            alt=""
            class="absolute top-1/2 right-[3%] hidden w-56 -translate-y-1/2 sm:block lg:right-[8%]"
        />
    </section>
    <div
        class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.9fr)_minmax(19rem,1fr)]"
    >
        <section class="panel min-w-0">
            <div
                class="border-line flex items-center justify-between gap-3 border-b px-5 py-5 sm:px-6"
            >
                <h2>Recently added</h2>
                <a :href="links.users" class="text-link">View all users</a>
            </div>
            <ul class="divide-line divide-y px-5 sm:px-6">
                <li
                    v-for="user in recentUsers"
                    :key="user.editUrl"
                    class="flex items-center justify-between gap-3 py-3.5"
                >
                    <UserIdentity :user="user" />
                    <UserDate
                        :date="user.createdAt"
                        class="text-muted hidden shrink-0 sm:block"
                    />
                </li>
            </ul>
        </section>
        <section class="panel p-5 sm:p-6">
            <h2>User access</h2>
            <p class="text-muted mt-5 flex items-baseline gap-2">
                <strong
                    class="text-ink text-4xl font-semibold tracking-tight tabular-nums"
                    >{{ total.toLocaleString() }}</strong
                >
                {{ total === 1 ? "user" : "users" }}
            </p>
            <div
                aria-hidden="true"
                class="mt-4 flex h-2.5 overflow-hidden rounded-full"
            >
                <span
                    v-for="item in breakdown"
                    :key="item.label"
                    :class="item.color"
                    :style="{ flex: item.value }"
                />
            </div>
            <dl class="mt-6 space-y-4">
                <div
                    v-for="item in breakdown"
                    :key="item.label"
                    class="flex justify-between gap-3"
                >
                    <dt class="flex items-center gap-2.5">
                        <span
                            :class="item.color"
                            class="size-2.5 rounded-full"
                        />{{ item.label }}
                    </dt>
                    <dd class="font-semibold tabular-nums">
                        {{ item.value.toLocaleString() }}
                    </dd>
                </div>
            </dl>
            <div v-if="unassigned" class="border-line mt-6 border-t pt-5">
                <a class="text-link" :href="links.users + '?role=0'"
                    >Review users without a role</a
                >
            </div>
        </section>
    </div>
</template>
