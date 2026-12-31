import { computed, ref } from 'vue';

export type AppearanceMode = 'light' | 'dark' | 'system';
export type ThemeMode = 'light' | 'dark';

const STORAGE_KEY = 'adoublee_theme';
const LEGACY_STORAGE_KEY = 'adoublee_appearance';

const appearance = ref<AppearanceMode>('light');
let systemPrefersDark = ref(false);
let initialized = false;
let mediaQuery: MediaQueryList | null = null;
let mediaListener: ((event: MediaQueryListEvent) => void) | null = null;

function readSystemDark(): boolean {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return false;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

function isAppearanceMode(value: string | null): value is AppearanceMode {
    return value === 'light' || value === 'dark' || value === 'system';
}

const theme = computed<ThemeMode>(() => {
    if (appearance.value === 'system') {
        return systemPrefersDark.value ? 'dark' : 'light';
    }

    return appearance.value;
});

function applyEffectiveTheme(mode: ThemeMode): void {
    if (typeof document !== 'undefined') {
        document.documentElement.classList.toggle('dark', mode === 'dark');
    }
}

function attachMediaListener(): void {
    if (mediaQuery || typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return;
    }

    mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    systemPrefersDark.value = mediaQuery.matches;

    mediaListener = (event: MediaQueryListEvent) => {
        systemPrefersDark.value = event.matches;
        if (appearance.value === 'system') {
            applyEffectiveTheme(theme.value);
        }
    };

    if (typeof mediaQuery.addEventListener === 'function') {
        mediaQuery.addEventListener('change', mediaListener);
    }
}

function initIfNeeded(defaultMode?: AppearanceMode): void {
    if (initialized || typeof window === 'undefined') {
        return;
    }

    attachMediaListener();
    systemPrefersDark.value = readSystemDark();

    const saved = window.localStorage.getItem(STORAGE_KEY);
    const legacy = window.localStorage.getItem(LEGACY_STORAGE_KEY);

    if (isAppearanceMode(saved)) {
        appearance.value = saved;
    } else if (isAppearanceMode(legacy)) {
        appearance.value = legacy;
        window.localStorage.setItem(STORAGE_KEY, legacy);
    } else if (defaultMode && isAppearanceMode(defaultMode)) {
        appearance.value = defaultMode;
    } else {
        appearance.value = 'light';
    }

    applyEffectiveTheme(theme.value);
    initialized = true;
}

function setAppearance(mode: AppearanceMode): void {
    initIfNeeded();
    appearance.value = mode;
    if (mode === 'system') {
        systemPrefersDark.value = readSystemDark();
    }
    applyEffectiveTheme(theme.value);

    if (typeof window !== 'undefined') {
        window.localStorage.setItem(STORAGE_KEY, mode);
        window.localStorage.setItem(LEGACY_STORAGE_KEY, mode);
    }
}

function setTheme(mode: ThemeMode): void {
    setAppearance(mode);
}

function toggleTheme(): void {
    initIfNeeded();
    setAppearance(theme.value === 'dark' ? 'light' : 'dark');
}

export function resetThemeForTest(): void {
    if (mediaQuery && mediaListener && typeof mediaQuery.removeEventListener === 'function') {
        mediaQuery.removeEventListener('change', mediaListener);
    }
    mediaQuery = null;
    mediaListener = null;
    initialized = false;
    appearance.value = 'light';
    systemPrefersDark.value = false;
    if (typeof document !== 'undefined') {
        document.documentElement.classList.remove('dark');
    }
}

export function useTheme(defaultMode?: AppearanceMode) {
    initIfNeeded(defaultMode);

    return {
        appearance,
        theme,
        setAppearance,
        setTheme,
        toggleTheme,
    };
}
