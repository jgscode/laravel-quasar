import { Dark } from 'quasar';

// A theme is a full look (see resources/scss/_themes.scss), not just light/dark.
// `dark` tells Quasar which of its own component styles to use as the base.
export type ThemeId = 'light' | 'black' | 'blue' | 'pale';
export type ThemeChoice = ThemeId | 'auto';

export interface ThemeInfo {
    label: string;
    dark: boolean;
    // Preview chip: page, bar (header) and accent colours.
    swatch: [string, string, string];
}

export const themes: Record<ThemeId, ThemeInfo> = {
    light: { label: 'Claro', dark: false, swatch: ['#ffffff', '#1976d2', '#1976d2'] },
    blue: { label: 'Azul', dark: true, swatch: ['#0a1020', '#12204a', '#1976d2'] },
    black: { label: 'Preto', dark: true, swatch: ['#000000', '#101010', '#5b8def'] },
    pale: { label: 'Pálido', dark: false, swatch: ['#f4ede1', '#ead9c3', '#a87b5a'] },
};

export const themeChoiceLabels: Record<ThemeChoice, string> = {
    auto: 'Automático',
    light: themes.light.label,
    black: themes.black.label,
    blue: themes.blue.label,
    pale: themes.pale.label,
};

const KEY = 'theme';
const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');
let current: ThemeChoice = 'auto';

export const isThemeChoice = (v: unknown): v is ThemeChoice => typeof v === 'string' && v in themeChoiceLabels;

// The choice last used on this browser: lets the login page and the first paint
// follow the user's theme before the account settings are loaded.
export function cachedTheme(): ThemeChoice {
    const stored = localStorage.getItem(KEY);
    if (isThemeChoice(stored)) return stored;
    // Before themes there was only a dark on/off switch.
    const legacy = localStorage.getItem('dark');
    return legacy === null ? 'auto' : legacy === 'true' ? 'black' : 'light';
}

export const cacheTheme = (choice: ThemeChoice) => localStorage.setItem(KEY, choice);

const resolve = (choice: ThemeChoice): ThemeId => (choice === 'auto' ? (prefersDark.matches ? 'black' : 'light') : choice);

export function applyTheme(choice: ThemeChoice) {
    current = choice;
    const id = resolve(choice);
    Dark.set(themes[id].dark);
    document.documentElement.dataset.theme = id;
}

export function initTheme() {
    // "Automático" follows the OS live.
    prefersDark.addEventListener('change', () => current === 'auto' && applyTheme('auto'));
    applyTheme(cachedTheme());
}
