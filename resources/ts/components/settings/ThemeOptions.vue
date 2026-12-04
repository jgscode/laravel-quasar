<script setup lang="ts">
import { themeChoiceLabels, themes, type ThemeChoice } from '../../themes';

const model = defineModel<ThemeChoice>({ required: true });

const choices = Object.keys(themeChoiceLabels) as ThemeChoice[];

// "Automático" shows the light and black halves side by side.
const swatch = (c: ThemeChoice) => {
    const [a, b] = c === 'auto' ? [themes.light.swatch, themes.black.swatch] : [themes[c].swatch, themes[c].swatch];
    return { '--sw-page-a': a[0], '--sw-bar-a': a[1], '--sw-page-b': b[0], '--sw-bar-b': b[1], '--sw-accent': (c === 'auto' ? themes.light : themes[c]).swatch[2] };
};
</script>

<template>
    <div class="theme-options" role="radiogroup" aria-label="Tema">
        <button
            v-for="c in choices"
            :key="c"
            type="button"
            role="radio"
            :aria-checked="model === c"
            :class="['theme-option', { 'theme-option--active': model === c }]"
            @click="model = c"
        >
            <span class="theme-option__chip" :style="swatch(c)">
                <span class="theme-option__bar" />
                <span class="theme-option__dot" />
            </span>
            <span class="theme-option__label">{{ themeChoiceLabels[c] }}</span>
        </button>
    </div>
</template>

<style scoped>
.theme-options {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(88px, 1fr));
    gap: 8px;
}

.theme-option {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 8px 6px;
    border: 2px solid transparent;
    border-radius: 12px;
    background: transparent;
    color: inherit;
    font: inherit;
    cursor: pointer;
}

.theme-option:hover {
    background: rgba(128, 128, 128, 0.12);
}

.theme-option:focus-visible {
    outline: 2px solid var(--q-primary);
    outline-offset: 2px;
}

.theme-option--active {
    border-color: var(--q-primary);
}

.theme-option__chip {
    position: relative;
    width: 100%;
    height: 44px;
    overflow: hidden;
    border-radius: 8px;
    box-shadow: inset 0 0 0 1px rgba(128, 128, 128, 0.35);
    background: linear-gradient(115deg, var(--sw-page-a) 50%, var(--sw-page-b) 50%);
}

.theme-option__bar {
    position: absolute;
    inset: 0 0 auto 0;
    height: 12px;
    background: linear-gradient(115deg, var(--sw-bar-a) 50%, var(--sw-bar-b) 50%);
}

.theme-option__dot {
    position: absolute;
    right: 8px;
    bottom: 7px;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background: var(--sw-accent);
}

.theme-option__label {
    font-size: 0.8125rem;
}
</style>
