<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();

const form = ref({ name: '', username: '', email: '', password: '', password_confirmation: '' });
const errors = ref({});
const general = ref('');
const loading = ref(false);

async function submit() {
    errors.value = {};
    general.value = '';
    loading.value = true;
    try {
        await auth.register(form.value);
        router.push({ name: 'home' });
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {};
        } else {
            general.value = 'Something went wrong. Please try again.';
        }
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="mx-auto flex max-w-md flex-col px-4 py-16">
        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <h1 class="text-2xl font-extrabold text-slate-900">Join Social Blog</h1>
            <p class="mt-1 text-sm text-slate-500">Create an account to start writing.</p>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                    <input v-model="form.name" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none ring-indigo-300 focus:ring-2" />
                    <p v-if="errors.name" class="mt-1 text-xs text-rose-600">{{ errors.name[0] }}</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Username</label>
                    <input v-model="form.username" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none ring-indigo-300 focus:ring-2" />
                    <p v-if="errors.username" class="mt-1 text-xs text-rose-600">{{ errors.username[0] }}</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input v-model="form.email" type="email" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none ring-indigo-300 focus:ring-2" />
                    <p v-if="errors.email" class="mt-1 text-xs text-rose-600">{{ errors.email[0] }}</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
                        <input v-model="form.password" type="password" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none ring-indigo-300 focus:ring-2" />
                        <p v-if="errors.password" class="mt-1 text-xs text-rose-600">{{ errors.password[0] }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Confirm</label>
                        <input v-model="form.password_confirmation" type="password" required class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none ring-indigo-300 focus:ring-2" />
                    </div>
                </div>
                <p v-if="general" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-600">{{ general }}</p>
                <button type="submit" :disabled="loading" class="w-full rounded-lg bg-indigo-600 py-2.5 font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-60">
                    {{ loading ? 'Creating account…' : 'Create account' }}
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-500">
                Already a member?
                <RouterLink :to="{ name: 'login' }" class="font-semibold text-indigo-600">Log in</RouterLink>
            </p>
        </div>
    </div>
</template>
