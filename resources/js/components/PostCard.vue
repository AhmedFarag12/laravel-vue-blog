<script setup>
import { formatDate, avatarFor, compactNumber } from '../lib/format';

defineProps({
    post: { type: Object, required: true },
});
</script>

<template>
    <article class="group animate-rise overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
        <RouterLink :to="{ name: 'post', params: { slug: post.slug } }" class="block">
            <div class="relative aspect-[16/9] overflow-hidden bg-slate-100">
                <img
                    v-if="post.cover_image"
                    :src="post.cover_image"
                    loading="lazy"
                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                    alt=""
                />
                <span
                    v-if="post.category"
                    class="absolute left-3 top-3 rounded-full px-3 py-1 text-xs font-semibold text-white shadow"
                    :style="{ backgroundColor: post.category.color }"
                >
                    {{ post.category.name }}
                </span>
            </div>
        </RouterLink>

        <div class="p-5">
            <RouterLink :to="{ name: 'post', params: { slug: post.slug } }">
                <h3 class="line-clamp-2 text-lg font-bold leading-snug text-slate-900 transition group-hover:text-indigo-600">
                    {{ post.title }}
                </h3>
            </RouterLink>
            <p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ post.excerpt }}</p>

            <div class="mt-4 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <img :src="avatarFor(post.author)" class="h-7 w-7 rounded-full object-cover" alt="" />
                    <div class="text-xs">
                        <p class="font-semibold text-slate-700">{{ post.author?.name }}</p>
                        <p class="text-slate-400">{{ formatDate(post.published_at) }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 text-xs text-slate-400">
                    <span title="Reading time">{{ post.reading_time }} min</span>
                    <span class="flex items-center gap-1" title="Views">👁 {{ compactNumber(post.views) }}</span>
                    <span class="flex items-center gap-1" title="Likes">❤ {{ compactNumber(post.likes_count) }}</span>
                </div>
            </div>
        </div>
    </article>
</template>
