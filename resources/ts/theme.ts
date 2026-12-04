import { Dark } from 'quasar';

// Without a stored choice, follow the OS preference ('auto').
export function initTheme() {
    const stored = localStorage.getItem('dark');
    Dark.set(stored === null ? 'auto' : stored === 'true');
}

export function toggleDark() {
    Dark.toggle();
    localStorage.setItem('dark', String(Dark.isActive));
}
