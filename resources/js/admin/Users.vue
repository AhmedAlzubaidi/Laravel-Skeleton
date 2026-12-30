<script setup>
import { computed, inject, ref } from "vue";
import DeleteUsers from "./DeleteUsers.vue";
import Icon from "./Icon.vue";
import UserDate from "./UserDate.vue";
import UserIdentity from "./UserIdentity.vue";

const props = defineProps({
    users: Object,
    roles: Array,
    search: String,
    role: Number,
    deleteUrl: String,
});
const { links, account } = inject("admin");
const selected = ref([]);
const available = computed(() =>
    props.users.data.filter((user) => user.id !== account.id),
);
const selection = computed(() =>
    available.value.filter((user) => selected.value.includes(user.id)),
);
const allSelected = computed({
    get: () =>
        available.value.length > 0 &&
        selected.value.length === available.value.length,
    set: (all) => {
        selected.value = all ? available.value.map((user) => user.id) : [];
    },
});
function applyFilters(event) {
    event.target.form.requestSubmit();
}
</script>

<template>
    <div class="page-heading">
        <h1>Users</h1>
        <a :href="links.create" class="button primary"
            ><Icon name="plus" /> Create user</a
        >
    </div>
    <section class="panel overflow-hidden" aria-label="User directory">
        <div
            class="flex flex-wrap items-center justify-between gap-4 p-4 sm:p-5"
        >
            <form
                id="filters"
                :action="links.users"
                class="flex w-full flex-wrap items-center gap-3 sm:w-auto"
            >
                <div class="relative w-full sm:w-80">
                    <label class="sr-only" for="search"
                        >Search by username or email</label
                    >
                    <input
                        id="search"
                        type="search"
                        class="field pl-10"
                        name="search"
                        maxlength="255"
                        :value="search"
                        placeholder="Username or email"
                    />
                    <button
                        type="submit"
                        aria-label="Search"
                        class="text-muted hover:text-accent absolute inset-y-0 left-0 grid w-10 place-items-center"
                    >
                        <Icon name="search" />
                    </button>
                </div>
                <select
                    aria-label="Filter by role"
                    class="field max-w-full flex-1 sm:min-w-36 sm:max-w-52"
                    name="role"
                    @change="applyFilters"
                >
                    <option value="">All roles</option>
                    <option
                        v-for="item in roles"
                        :key="item.id"
                        :selected="item.id === role"
                        :value="item.id"
                    >
                        {{ item.name }}
                    </option>
                    <option value="0" :selected="role === 0">No role</option>
                </select>
                <a
                    v-if="search || role !== null"
                    class="text-link"
                    :href="links.users"
                    >Clear filters</a
                >
            </form>
            <div
                v-if="selected.length"
                class="flex flex-wrap items-center gap-4"
            >
                <button
                    type="button"
                    class="text-link inline-flex items-center gap-1"
                    @click="selected = []"
                >
                    {{ selected.length }} selected
                    <Icon name="close" class="size-4" />
                    <span class="sr-only">Clear selection</span>
                </button>
                <DeleteUsers :users="selection" :action="deleteUrl" bulk />
            </div>
        </div>
        <table
            v-if="users.data.length"
            class="directory w-full table-fixed text-left"
        >
            <caption class="sr-only">
                User accounts
            </caption>
            <thead class="bg-canvas text-muted">
                <tr>
                    <th class="w-12 text-center sm:w-14">
                        <input
                            v-model="allSelected"
                            type="checkbox"
                            :disabled="!available.length"
                            :indeterminate="selected.length > 0 && !allSelected"
                            aria-label="Select all other users on this page"
                        />
                    </th>
                    <th scope="col">User</th>
                    <th class="w-[18%]" scope="col">Roles</th>
                    <th class="w-[16%]" scope="col">Created</th>
                    <th class="w-[16%]" scope="col">Updated</th>
                    <th class="w-24" scope="col">
                        <span class="sr-only">Actions</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="user in users.data"
                    :key="user.id"
                    class="hover:bg-canvas has-checked:bg-tint"
                >
                    <td class="text-center">
                        <input
                            type="checkbox"
                            v-model="selected"
                            :value="user.id"
                            :disabled="user.id === account.id"
                            :aria-label="'Select ' + user.username"
                            :title="
                                user.id === account.id
                                    ? 'You cannot delete your own account'
                                    : undefined
                            "
                        />
                    </td>
                    <td class="min-w-0 pr-3"><UserIdentity :user="user" /></td>
                    <td>
                        <div class="flex flex-wrap gap-1">
                            <span
                                v-for="name in user.roles"
                                :key="name"
                                class="role-tag"
                                :class="{ 'admin-tag': name === 'admin' }"
                                >{{ name }}</span
                            >
                            <span
                                v-if="!user.roles.length"
                                class="text-muted text-sm"
                                >No role</span
                            >
                        </div>
                    </td>
                    <td>
                        <span class="date-label">Created</span
                        ><UserDate :date="user.createdAt" with-time />
                    </td>
                    <td>
                        <span class="date-label">Updated</span
                        ><UserDate :date="user.updatedAt" with-time />
                    </td>
                    <td class="pr-4 text-right sm:pr-6">
                        <a
                            class="text-link inline-flex min-h-8 items-center gap-1.5"
                            :href="user.editUrl"
                            :aria-label="'Edit ' + user.username"
                        >
                            <Icon name="edit" class="size-4" /><span
                                class="hidden min-[375px]:inline"
                                >Edit</span
                            >
                        </a>
                    </td>
                </tr>
            </tbody>
        </table>
        <div
            v-else
            class="border-line flex flex-col items-center gap-3 border-t px-4 py-16 text-center"
        >
            <Icon name="users" class="text-muted size-8" />
            <h2>No users found</h2>
            <a class="text-link" :href="links.users">Show all users</a>
        </div>
        <footer
            class="border-line text-muted flex flex-wrap items-center justify-between gap-4 border-t p-4 text-sm sm:px-6"
        >
            <p>
                {{ users.from ?? 0 }}–{{ users.to ?? 0 }} of {{ users.total }}
            </p>
            <label class="flex items-center gap-2"
                >Per page
                <select
                    name="per_page"
                    form="filters"
                    class="field compact"
                    @change="applyFilters"
                >
                    <option
                        v-for="size in [5, 10, 25, 50, 100]"
                        :key="size"
                        :selected="users.per_page === size"
                        :value="size"
                    >
                        {{ size }}
                    </option>
                </select>
            </label>
            <nav
                v-if="users.last_page > 1"
                aria-label="Pagination"
                class="flex max-w-full flex-wrap items-center gap-1"
            >
                <a
                    class="page-link"
                    aria-label="Previous page"
                    :href="users.prev_page_url"
                    :aria-disabled="!users.prev_page_url"
                >
                    <Icon name="left" class="size-4" />
                </a>
                <template
                    v-for="(link, index) in users.links.slice(1, -1)"
                    :key="index"
                >
                    <a
                        v-if="link.url"
                        class="page-link"
                        :href="link.url"
                        :aria-current="link.active ? 'page' : null"
                        >{{ link.label }}</a
                    >
                    <span v-else class="px-1">…</span>
                </template>
                <a
                    class="page-link"
                    aria-label="Next page"
                    :href="users.next_page_url"
                    :aria-disabled="!users.next_page_url"
                >
                    <Icon name="right" class="size-4" />
                </a>
            </nav>
        </footer>
    </section>
</template>
