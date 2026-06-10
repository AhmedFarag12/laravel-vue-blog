<script setup>
import { ref, onMounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import api from '../lib/api';

const router = useRouter();

const form = ref({
    title: '',
    excerpt: '',
    body: '',
    category_id: null,
    cover_image: '',
    tags: '',
    publish: true,
});
const categories = ref([]);
const errors = ref({});
const saving = ref(false);

const readingTime = computed(() => {
    const words = form.value.body.trim().split(/\s+/).filter(Boolean).length;
    return Math.max(1, Math.ceil(words / 200));
});

async function submit() {
    errors.value = {};
    saving.value = true;
    try {
        const payload = {
            ...form.value,
            category_id: form.value.category_id || null,
            cover_image: form.value.cover_image || null,
            tags: form.value.tags ? form.value.tags.split(',').map((t) => t.trim()).filter(Boolean) : [],
        };
        const { data } = await api.post('/posts', payload);
        router.push({ name: 'post', params: { slug: data.data.slug } });
    } catch (e) {
        if (e.response?.status === 422) errors.value = e.response.data.errors || {};
    } finally {
        saving.value = false;
    }
}

onMounted(async () => {
    const { data } = await api.get('/categories');
    categories.value = data.data;
});
</script>

<template>
    <div class="mx-auto max-w-3xl px-4 py-10">
        <h1 class="text-3xl font-extrabold text-slate-900">Write a story</h1>
        <p class="mt-1 text-sm text-slate-500">{{ readingTime }} min read · drafts publish instantly unless you say otherwise.</p>

        <form class="mt-8 space-y-6" @submit.prevent="submit">
            <div>
                <input
                    v-model="form.title"
                    placeholder="Title"
                    class="w-full border-b-2 border-slate-200 pb-2 text-3xl font-bold outline-none placeholder:text-slate-300 focus:border-indigo-500"
                />
                <p v-if="errors.title" class="mt-1 text-xs text-rose-600">{{ errors.title[0] }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Category</label>
                    <select v-model="form.category_id" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:ring-2 focus:ring-indigo-300">
                        <option :value="null">— none —</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Tags (comma separated)</label>
                    <input v-model="form.tags" placeholder="laravel, vue, redis" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:ring-2 focus:ring-indigo-300" />
                </div>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Cover image URL</label>
                <input v-model="form.cover_image" placeholder="https://…" class="w-full rounded-lg border border-slate-200 px-3 py-2 outline-none focus:ring-2 focus:ring-indigo-300" />
                <p v-if="errors.cover_image" class="mt-1 text-xs text-rose-600">{{ errors.cover_image[0] }}</p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Body <span class="text-slate-400">(HTML allowed)</span></label>
                <textarea
                    v-model="form.body"
                    rows="14"
                    placeholder="Tell your story… use <p>, <h2>, <a> tags for formatting."
                    class="w-full rounded-xl border border-slate-200 p-4 font-mono text-sm leading-relaxed outline-none focus:ring-2 focus:ring-indigo-300"
                ></textarea>
                <p v-if="errors.body" class="mt-1 text-xs text-rose-600">{{ errors.body[0] }}</p>
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input v-model="form.publish" type="checkbox" class="h-4 w-4 rounded" />
                    Publish immediately
                </label>
                <button type="submit" :disabled="saving" class="rounded-full bg-slate-900 px-6 py-2.5 font-semibold text-white transition hover:bg-slate-700 disabled:opacity-60">
                    {{ saving ? 'Saving…' : 'Publish' }}
                </button>
            </div>
        </form>
    </div>
</template>
