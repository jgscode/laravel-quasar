import { reactive } from 'vue';
import { isAxiosError } from 'axios';
import type { Settings } from '../settings';
import { getPasskey } from '../webauthn';

export interface User {
    id: number;
    name: string;
    email: string;
    is_admin?: boolean;
    // Names of the permissions granted by the user's roles (only on the signed-in user).
    permissions?: string[];
    // Roles of a user listed in the users table.
    roles?: { id: number; name: string }[];
    settings?: Settings | null;
    created_at?: string;
    updated_at?: string;
}

export interface Credentials {
    email: string;
    password: string;
    remember: boolean;
}

export const auth = reactive({
    user: null as User | null,
    loaded: false,

    // Resolves the current session once; a 401 simply means "guest".
    async fetchUser(): Promise<User | null> {
        if (this.loaded) return this.user;
        try {
            this.user = (await window.axios.get<User>('/api/user')).data;
        } catch (e) {
            if (!isAxiosError(e) || e.response?.status !== 401) throw e;
            this.user = null;
        }
        this.loaded = true;
        return this.user;
    },

    // Admins can do everything. This only decides what the UI shows: the server enforces it.
    can(permission: string): boolean {
        return !!this.user && (!!this.user.is_admin || !!this.user.permissions?.includes(permission));
    },

    async login(credentials: Credentials): Promise<void> {
        this.user = (await window.axios.post<User>('/api/login', credentials)).data;
        this.loaded = true;
    },

    async loginWithPasskey(remember: boolean): Promise<void> {
        const { data: options } = await window.axios.post('/api/passkeys/login/options');
        const assertion = await getPasskey(options);
        this.user = (
            await window.axios.post<User>('/api/passkeys/login', { ...assertion, ...(remember && { remember: true }) })
        ).data;
        this.loaded = true;
    },

    // The server no longer knows this session: the next fetchUser() asks it again.
    forget(): void {
        this.user = null;
        this.loaded = false;
    },

    async logout(): Promise<void> {
        await window.axios.post('/api/logout');
        this.user = null;
    },
});
