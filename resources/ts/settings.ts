import { watch } from 'vue';
import { auth } from './stores/auth';
import { applyTheme, cachedTheme, cacheTheme, DEFAULT_THEME, type ThemeChoice } from './themes';

export interface Settings {
    font_family: 'default' | 'roboto-condensed' | 'segoe-ui';
    text_case: 'normal' | 'uppercase' | 'lowercase' | 'capitalize';
    font_size: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
    theme: ThemeChoice;
    // Drops blur, transitions and ripples, for slower computers.
    reduced_effects: boolean;
    // Visible table columns per resource (e.g. `users`); absent means all.
    columns?: Record<string, string[]>;
}

export const defaultSettings: Settings = { font_family: 'default', text_case: 'normal', font_size: 'md', theme: DEFAULT_THEME, reduced_effects: false };

export const fontFamilies: Record<Settings['font_family'], { label: string; css: string }> = {
    default: { label: 'Padrão (Roboto)', css: '' },
    'roboto-condensed': { label: 'Roboto Condensed', css: '"Roboto Condensed", sans-serif' },
    'segoe-ui': { label: 'Segoe UI', css: '"Segoe UI", sans-serif' },
};

export const fontSizes: Record<Settings['font_size'], { label: string; scale: number }> = {
    xs: { label: 'Muito pequeno', scale: 0.85 },
    sm: { label: 'Pequeno', scale: 0.92 },
    md: { label: 'Médio', scale: 1 },
    lg: { label: 'Grande', scale: 1.12 },
    xl: { label: 'Extra grande', scale: 1.25 },
};

export const textCases: Record<Settings['text_case'], string> = {
    normal: 'Normal',
    uppercase: 'Maiúsculo',
    lowercase: 'Minúsculo',
    capitalize: 'Capitalizado',
};

export function userSettings(): Settings {
    // Accounts saved before themes existed keep the choice cached on this browser.
    return { ...defaultSettings, theme: cachedTheme(), ...auth.user?.settings };
}

// Writes the settings to the document: a font-family override, a text-case
// attribute, a size scale and the reduced-effects flag (all consumed by resources/scss/app.scss).
export function applySettings(s: Settings) {
    const root = document.documentElement;
    const family = fontFamilies[s.font_family]?.css;
    if (family) root.style.setProperty('--app-font-family', family);
    else root.style.removeProperty('--app-font-family');
    root.style.setProperty('--app-font-scale', String(fontSizes[s.font_size]?.scale ?? 1));
    if (s.text_case === 'normal') delete root.dataset.textCase;
    else root.dataset.textCase = s.text_case;
    root.toggleAttribute('data-reduced-effects', s.reduced_effects);
    applyTheme(s.theme);
}

// Re-applies whenever the logged-in user (login, logout, saved settings) changes.
export function initSettings() {
    watch(
        () => auth.user?.settings,
        () => {
            const s = userSettings();
            applySettings(s);
            // Only a saved choice is remembered; a ConfigPanel preview never gets here.
            if (auth.user) cacheTheme(s.theme);
        },
        { immediate: true, deep: true },
    );
}

export function savedColumns(resource: string): string[] | undefined {
    return auth.user?.settings?.columns?.[resource];
}

export async function saveColumns(resource: string, columns: string[]): Promise<void> {
    auth.user = (await window.axios.put('/api/account/columns', { resource, columns })).data;
}

export async function saveSettings(s: Settings): Promise<void> {
    auth.user = (await window.axios.put('/api/account/settings', s)).data;
}
