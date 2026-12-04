import { reactive } from 'vue';

export const auth = reactive({
    user: null,
    loaded: false,

    // Resolves the current session once; a 401 simply means "guest".
    async fetchUser() {
        if (this.loaded) return this.user;
        try {
            this.user = (await window.axios.get('/api/user')).data;
        } catch (e) {
            if (e.response?.status !== 401) throw e;
            this.user = null;
        }
        this.loaded = true;
        return this.user;
    },

    async login(credentials) {
        this.user = (await window.axios.post('/api/login', credentials)).data;
        this.loaded = true;
    },

    async logout() {
        await window.axios.post('/api/logout');
        this.user = null;
    },
});
