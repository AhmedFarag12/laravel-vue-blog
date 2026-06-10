<script setup>
import { ref, onMounted, watch } from 'vue';
import api from '../lib/api';
import PostCard from '../components/PostCard.vue';
import { compactNumber } from '../lib/format';

const posts = ref([]);
const trending = ref([]);
const categories = ref([]);
const meta = ref({ current_page: 1, last_page: 1 });
const loading = ref(true);
const activeCategory = ref(null);
const search = ref('');
let searchTimer = null;

async function loadFeed(page = 1) {
    loading.value = true;
    const { data } = await api.get('/posts', {
        params: {
            page,
            per_page: 9,
            category: activeCategory.value || undefined,
            search: search.value || undefined,
        },
    });
    posts.value = data.data;
    meta.value = data.meta;
    loading.value = false;
}

async function loadSidebar() {
    const [t, c] = await Promise.all([api.get('/posts/trending'), api.get('/categories')]);
    trending.value = t.data.data;
    categories.value = c.data.data;
}

function selectCategory(slug) {
    activeCategory.value = activeCategory.value === slug ? null : slug;
}

watch([activeCategory], () => loadFeed(1));
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadFeed(1), 350);
});

onMounted(() => {
    loadFeed();
    loadSidebar();
});
</script>

<template>
    <div>
        <!-- Hero -->
        <section class="relative overflow-hidden border-b border-slate-200 bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 text-white">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:py-20">
                <p class="mb-3 text-sm font-semibold uppercase tracking-widest text-indigo-200">Stories worth your time</p>
                <h1 class="max-w-2xl text-4xl font-extrabold leading-tight sm:text-5xl">
                    Read, write and discover what the community is talking about.
                </h1>
                <p class="mt-4 max-w-xl text-indigo-100">
                    A blogging platform built on Laravel &amp; Vue, with a live trending feed powered by Redis.
                </p>
                <div class="mt-8 max-w-md">
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search articles…"
                        class="w-full rounded-full border-0 bg-white/95 px-5 py-3 text-slate-800 shadow-lg outline-none ring-indigo-300 placeholder:text-slate-400 focus:ring-2"
                    />
                </div>
            </div>
        </section>

        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-8 px-4 py-10 lg:grid-cols-[1fr_300px]">
            <!-- Feed -->
            <div>
                <div class="mb-6 flex flex-wrap items-center gap-2">
                    <button
                        class="rounded-full border px-4 py-1.5 text-sm font-medium transition"
                        :class="!activeCategory ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                        @click="activeCategory = null"
                    >
                        All
                    </button>
                    <button
                        v-for="c in categories"
                        :key="c.id"
                        class="rounded-full border px-4 py-1.5 text-sm font-medium transition"
                        :class="activeCategory === c.slug ? 'border-transparent text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                        :style="activeCategory === c.slug ? { backgroundColor: c.color } : {}"
                        @click="selectCategory(c.slug)"
                    >
                        {{ c.name }}
                    </button>
                </div>

                <div v-if="loading" class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div v-for="n in 4" :key="n" class="h-80 animate-pulse rounded-2xl bg-slate-200/70"></div>
                </div>

                <div v-else-if="posts.length" class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <PostCard v-for="post in posts" :key="post.id" :post="post" />
                </div>

                <div v-else class="rounded-2xl border border-dashed border-slate-300 py-20 text-center text-slate-500">
                    No posts found. Try a different search or category.
                </div>

                <!-- Pagination -->
                <div v-if="meta.last_page > 1" class="mt-8 flex items-center justify-center gap-2">
                    <button
                        v-for="p in meta.last_page"
                        :key="p"
                        class="h-9 w-9 rounded-lg text-sm font-semibold transition"
                        :class="p === meta.current_page ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'"
                        @click="loadFeed(p)"
                    >
                        {{ p }}
                    </button>
                </div>
            </div>

            <!-- Trending sidebar -->
            <aside class="space-y-6 lg:sticky lg:top-20 lg:self-start">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-slate-500">
                        <span class="text-base">🔥</span> Trending now
                    </h2>
                    <ol class="space-y-4">
                        <li v-for="(post, i) in trending" :key="post.id">
                            <RouterLink :to="{ name: 'post', params: { slug: post.slug } }" class="group flex gap-3">
                                <span class="text-lg font-black text-slate-200">{{ String(i + 1).padStart(2, '0') }}</span>
                                <div>
                                    <p class="line-clamp-2 text-sm font-semibold text-slate-800 transition group-hover:text-indigo-600">{{ post.title }}</p>
                                    <p class="mt-1 text-xs text-slate-400">👁 {{ compactNumber(post.views) }} views</p>
                                </div>
                            </RouterLink>
                        </li>
                    </ol>
                </div>

                <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5">
                    <p class="text-sm font-semibold text-indigo-900">Have something to say?</p>
                    <p class="mt-1 text-sm text-indigo-700">Share your story with the community.</p>
                    <RouterLink :to="{ name: 'write' }" class="mt-3 inline-block rounded-full bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500">
                        Start writing →
                    </RouterLink>
                </div>
            </aside>
        </div>
    </div>
</template>
