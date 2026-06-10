<script setup>
import { ref, onMounted, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../lib/api';
import { useAuthStore } from '../stores/auth';
import { formatDate, avatarFor, compactNumber } from '../lib/format';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const post = ref(null);
const loading = ref(true);
const notFound = ref(false);
const commentBody = ref('');
const submitting = ref(false);
const likePending = ref(false);

const liked = computed(() => post.value?.liked);

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get(`/posts/${route.params.slug}`);
        post.value = data.data;
    } catch (e) {
        if (e.response?.status === 404) notFound.value = true;
    } finally {
        loading.value = false;
    }
}

async function toggleLike() {
    if (!auth.isAuthenticated) {
        return router.push({ name: 'login', query: { redirect: route.fullPath } });
    }
    likePending.value = true;
    try {
        const { data } = await api.post(`/posts/${post.value.slug}/like`);
        post.value.liked = data.liked;
        post.value.likes_count = data.likes_count;
    } finally {
        likePending.value = false;
    }
}

async function submitComment() {
    if (!commentBody.value.trim()) return;
    submitting.value = true;
    try {
        const { data } = await api.post(`/posts/${post.value.slug}/comments`, { body: commentBody.value });
        post.value.comments.unshift(data.data);
        post.value.comments_count++;
        commentBody.value = '';
    } finally {
        submitting.value = false;
    }
}

async function deleteComment(id) {
    await api.delete(`/comments/${id}`);
    post.value.comments = post.value.comments.filter((c) => c.id !== id);
    post.value.comments_count--;
}

async function deletePost() {
    if (!confirm('Delete this post? This cannot be undone.')) return;
    await api.delete(`/posts/${post.value.slug}`);
    router.push({ name: 'home' });
}

onMounted(load);
</script>

<template>
    <div v-if="loading" class="mx-auto max-w-3xl animate-pulse px-4 py-12">
        <div class="h-10 w-3/4 rounded bg-slate-200"></div>
        <div class="mt-6 h-64 rounded-2xl bg-slate-200"></div>
    </div>

    <div v-else-if="notFound" class="mx-auto max-w-3xl px-4 py-24 text-center">
        <h1 class="text-3xl font-bold">Post not found</h1>
        <RouterLink :to="{ name: 'home' }" class="mt-4 inline-block text-indigo-600">← Back home</RouterLink>
    </div>

    <article v-else-if="post" class="mx-auto max-w-3xl px-4 py-10">
        <div class="mb-4 flex items-center gap-2">
            <span
                v-if="post.category"
                class="rounded-full px-3 py-1 text-xs font-semibold text-white"
                :style="{ backgroundColor: post.category.color }"
            >{{ post.category.name }}</span>
            <span class="text-xs text-slate-400">{{ post.reading_time }} min read · 👁 {{ compactNumber(post.views) }} views</span>
        </div>

        <h1 class="text-4xl font-extrabold leading-tight text-slate-900">{{ post.title }}</h1>

        <div class="mt-5 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img :src="avatarFor(post.author)" class="h-11 w-11 rounded-full object-cover" alt="" />
                <div>
                    <p class="font-semibold text-slate-800">{{ post.author?.name }}</p>
                    <p class="text-sm text-slate-400">@{{ post.author?.username }} · {{ formatDate(post.published_at) }}</p>
                </div>
            </div>
            <button
                v-if="post.is_owner"
                class="rounded-full border border-rose-200 px-3 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50"
                @click="deletePost"
            >
                Delete
            </button>
        </div>

        <img v-if="post.cover_image" :src="post.cover_image" class="mt-8 aspect-[16/9] w-full rounded-2xl object-cover shadow-md" alt="" />

        <div class="prose-post mt-8 text-lg" v-html="post.body"></div>

        <div v-if="post.tags?.length" class="mt-8 flex flex-wrap gap-2">
            <span v-for="t in post.tags" :key="t.slug" class="rounded-full bg-slate-100 px-3 py-1 text-sm text-slate-600">#{{ t.name }}</span>
        </div>

        <!-- Like bar -->
        <div class="sticky bottom-4 mt-10 flex items-center justify-center">
            <button
                class="flex items-center gap-2 rounded-full border bg-white px-6 py-3 font-semibold shadow-lg transition active:scale-95 disabled:opacity-60"
                :class="liked ? 'border-rose-200 text-rose-600' : 'border-slate-200 text-slate-700 hover:border-rose-200 hover:text-rose-600'"
                :disabled="likePending"
                @click="toggleLike"
            >
                <span class="text-xl">{{ liked ? '❤️' : '🤍' }}</span>
                {{ compactNumber(post.likes_count) }} {{ post.likes_count === 1 ? 'like' : 'likes' }}
            </button>
        </div>

        <!-- Comments -->
        <section class="mt-12 border-t border-slate-200 pt-8">
            <h2 class="mb-6 text-xl font-bold">Comments ({{ post.comments_count }})</h2>

            <form v-if="auth.isAuthenticated" class="mb-8" @submit.prevent="submitComment">
                <textarea
                    v-model="commentBody"
                    rows="3"
                    placeholder="Add to the discussion…"
                    class="w-full rounded-xl border border-slate-200 p-4 outline-none ring-indigo-300 focus:ring-2"
                ></textarea>
                <div class="mt-2 text-right">
                    <button
                        type="submit"
                        class="rounded-full bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-60"
                        :disabled="submitting || !commentBody.trim()"
                    >
                        {{ submitting ? 'Posting…' : 'Post comment' }}
                    </button>
                </div>
            </form>
            <p v-else class="mb-8 rounded-xl bg-slate-100 p-4 text-sm text-slate-600">
                <RouterLink :to="{ name: 'login' }" class="font-semibold text-indigo-600">Log in</RouterLink> to join the conversation.
            </p>

            <ul class="space-y-5">
                <li v-for="c in post.comments" :key="c.id" class="flex gap-3">
                    <img :src="avatarFor(c.user)" class="h-9 w-9 rounded-full object-cover" alt="" />
                    <div class="flex-1 rounded-2xl bg-slate-50 px-4 py-3">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-slate-800">{{ c.user?.name }}</p>
                            <button v-if="c.can_delete" class="text-xs text-slate-400 hover:text-rose-600" @click="deleteComment(c.id)">delete</button>
                        </div>
                        <p class="mt-1 text-slate-700">{{ c.body }}</p>
                    </div>
                </li>
            </ul>
            <p v-if="!post.comments.length" class="text-sm text-slate-400">Be the first to comment.</p>
        </section>
    </article>
</template>
