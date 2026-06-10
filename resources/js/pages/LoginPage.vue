<script setup>
import { ref } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const form = ref({ email: 'demo@blog.test', password: 'password123' });
const error = ref('');
const loading = ref(false);

async function submit() {
    error.value = '';
    loading.value = true;
    try {
        await auth.login(form.value);
        router.push(route.query.redirect || { name: 'home' });
    } catch (e) {
        error.value = e.response?.data?.message || 'Unable to log in. Check your credentials.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="mx-auto flex max-w-md flex-col px-4 py-16">
        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <h1 class="text-2xl font-extrabold text-slate-900">Welcome back</h1>
            <p class="mt-1 text-sm text-slate-500">Log in to write, like and comment.</p>

            <div class="mt-4 rounded-lg bg-indigo-50 px-3 py-2 text-xs text-indigo-700">
                Demo account is pre-filled — just hit “Log in”.
            </div>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input v-model="form.email" type="email" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none ring-indigo-300 focus:ring-2" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
                    <input v-model="form.password" type="password" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none ring-indigo-300 focus:ring-2" />
                </div>
                <p v-if="error" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-600">{{ error }}</p>
                <button type="submit" :disabled="loading" class="w-full rounded-lg bg-indigo-600 py-2.5 font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-60">
                    {{ loading ? 'Logging in…' : 'Log in' }}
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-500">
                No account?
                <RouterLink :to="{ name: 'register' }" class="font-semibold text-indigo-600">Create one</RouterLink>
            </p>
        </div>
    </div>
</template>
