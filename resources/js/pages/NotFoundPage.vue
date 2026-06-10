<template>
    <div class="mx-auto max-w-xl px-4 py-24 text-center">
        <p class="text-7xl font-black text-slate-200">404</p>
        <h1 class="mt-4 text-2xl font-bold text-slate-800">This page wandered off.</h1>
        <RouterLink :to="{ name: 'home' }" class="mt-6 inline-block rounded-full bg-indigo-600 px-5 py-2.5 font-semibold text-white transition hover:bg-indigo-500">
            Back to home
        </RouterLink>
    </div>
</template>
