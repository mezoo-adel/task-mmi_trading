import type { Ref } from 'vue';
import { onMounted, ref } from 'vue';
import type { Appearance } from '@/types';

export type { Appearance };

export type UseAppearanceReturn = {
    appearance: Ref<Appearance>;
    updateAppearance: (value: Appearance) => void;
};

export function updateTheme(value: Appearance): void {
    if (typeof window === 'undefined') {
        return;
    }

    if (value === 'system') {
        const mediaQueryList = window.matchMedia(
            '(prefers-color-scheme: dark)',
        );
        const systemTheme = mediaQueryList.matches ? 'dark' : 'light';

        document.documentElement.classList.toggle(
            'dark',
            systemTheme === 'dark',
        );
    } else {
        document.documentElement.classList.toggle('dark', value === 'dark');
    }
}

const setCookie = (name: string, value: string, days = 365) => {
    if (typeof document === 'undefined') {
        return;
    }

    const maxAge = days * 24 * 60 * 60;

    document.cookie = `${name}=${value};path=/;max-age=${maxAge};SameSite=Lax`;
};

const mediaQuery = () => {
    if (typeof window === 'undefined') {
        return null;
    }

    return window.matchMedia('(prefers-color-scheme: dark)');
};

const appearances: readonly Appearance[] = ['light', 'dark', 'system'];

const resolveAppearance = (): Appearance => {
    if (typeof window === 'undefined') {
        return 'dark';
    }

    const stored = localStorage.getItem('appearance');

    if (stored && appearances.includes(stored as Appearance)) {
        return stored as Appearance;
    }

    const rendered = document.documentElement.dataset.appearance;

    if (rendered && appearances.includes(rendered as Appearance)) {
        return rendered as Appearance;
    }

    return 'dark';
};

const handleSystemThemeChange = () => {
    updateTheme(resolveAppearance());
};

export function initializeTheme(): void {
    if (typeof window === 'undefined') {
        return;
    }

    // Initialize theme from the resolved saved, server-rendered, or default preference...
    updateTheme(resolveAppearance());

    // Set up system theme change listener...
    mediaQuery()?.addEventListener('change', handleSystemThemeChange);
}

const appearance = ref<Appearance>('dark');

export function useAppearance(): UseAppearanceReturn {
    onMounted(() => {
        appearance.value = resolveAppearance();
    });

    function updateAppearance(value: Appearance) {
        appearance.value = value;

        // Store in localStorage for client-side persistence...
        localStorage.setItem('appearance', value);

        // Store in cookie for SSR...
        setCookie('appearance', value);

        updateTheme(value);
    }

    return {
        appearance,
        updateAppearance,
    };
}
