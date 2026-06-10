<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();
const menuOpen = ref(false);

async function logout() {
    await auth.logout();
    menuOpen.value = false;
    router.push({ name: 'home' });
}
</script>

<template>
    <header class="glass sticky top-0 z-40 border-b border-slate-200/70">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <RouterLink :to="{ name: 'home' }" class="flex items-center gap-2 text-xl font-extrabold tracking-tight">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-fuchsia-500 text-white">✦</span>
                <span class="bg-gradient-to-r from-indigo-600 to-fuchsia-600 bg-clip-text text-transparent">Social Blog</span>
            </RouterLink>

            <div class="flex items-center gap-2">
                <RouterLink
                    :to="{ name: 'write' }"
                    class="hidden rounded-full bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700 sm:inline-block"
                >
                    Write
                </RouterLink>

                <template v-if="auth.isAuthenticated">
                    <div class="relative">
                        <button
                            class="flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3 text-sm font-medium shadow-sm transition hover:shadow"
                            @click="menuOpen = !menuOpen"
                        >
                            <img
                                :src="auth.user.avatar || `https://ui-avatars.com/api/?name=${auth.user.name}&background=6366f1&color=fff`"
                                class="h-7 w-7 rounded-full object-cover"
                                alt=""
                            />
                            <span>{{ auth.user.name.split(' ')[0] }}</span>
                        </button>
                        <div
                            v-if="menuOpen"
                            class="absolute right-0 mt-2 w-44 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-lg"
                            @click="menuOpen = false"
                        >
                            <RouterLink :to="{ name: 'write' }" class="block px-4 py-2 text-sm hover:bg-slate-50 sm:hidden">Write a post</RouterLink>
                            <button class="block w-full px-4 py-2 text-left text-sm text-rose-600 hover:bg-slate-50" @click="logout">Sign out</button>
                        </div>
                    </div>
                </template>
                <template v-else>
                    <RouterLink :to="{ name: 'login' }" class="rounded-full px-4 py-2 text-sm font-semibold text-slate-700 hover:text-slate-900">Log in</RouterLink>
                    <RouterLink :to="{ name: 'register' }" class="rounded-full bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500">Sign up</RouterLink>
                </template>
            </div>
        </nav>
    </header>
</template>
