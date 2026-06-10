<script setup>
import { onMounted } from 'vue';
import { useAuthStore } from './stores/auth';
import TheNavbar from './components/TheNavbar.vue';

const auth = useAuthStore();

onMounted(() => {
    if (!auth.ready) auth.fetchUser();
});
</script>

<template>
    <div class="min-h-screen flex flex-col">
        <TheNavbar />
        <main class="flex-1">
            <RouterView v-slot="{ Component }">
                <Transition name="fade" mode="out-in">
                    <component :is="Component" />
                </Transition>
            </RouterView>
        </main>
        <footer class="border-t border-slate-200 py-8 text-center text-sm text-slate-500">
            <p>
                Social Blog — built with Laravel 12, Vue 3 &amp; Redis.
                <span class="text-slate-400">Trending powered by Redis sorted sets.</span>
            </p>
        </footer>
    </div>
</template>

<style>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
