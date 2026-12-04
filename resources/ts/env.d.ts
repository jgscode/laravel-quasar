import type { Axios } from 'axios';

declare global {
    interface Window {
        axios: Axios;
    }
}

declare module 'vue-router' {
    interface RouteMeta {
        guest?: boolean;
        requiresAuth?: boolean;
        requiresAdmin?: boolean;
        // RBAC permission (route name) the page needs; admins always pass.
        permission?: string;
    }
}
