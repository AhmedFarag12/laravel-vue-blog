import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '../lib/api';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const token = ref(localStorage.getItem('token'));
    const ready = ref(false);

    const isAuthenticated = computed(() => !!user.value);

    function setToken(value) {
        token.value = value;
        if (value) {
            localStorage.setItem('token', value);
        } else {
            localStorage.removeItem('token');
        }
    }

    async function fetchUser() {
        if (!token.value) {
            ready.value = true;
            return;
        }
        try {
            const { data } = await api.get('/me');
            user.value = data.data;
        } catch {
            setToken(null);
            user.value = null;
        } finally {
            ready.value = true;
        }
    }

    async function register(payload) {
        const { data } = await api.post('/register', payload);
        setToken(data.token);
        user.value = data.user;
    }

    async function login(payload) {
        const { data } = await api.post('/login', payload);
        setToken(data.token);
        user.value = data.user;
    }

    async function logout() {
        try {
            await api.post('/logout');
        } catch {
            // ignore — clearing locally is enough
        }
        setToken(null);
        user.value = null;
    }

    return { user, token, ready, isAuthenticated, fetchUser, register, login, logout };
});
