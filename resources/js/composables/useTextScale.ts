import { ref } from 'vue';

export type TextScale = 'normal' | 'large';

const STORAGE_KEY = 'adoublee_text_scale';
const textScale = ref<TextScale>('normal');
let initialized = false;

function applyTextScale(scale: TextScale) {
    if (typeof document === 'undefined') return;
    document.documentElement.classList.toggle('text-scale-large', scale === 'large');
}

function readStored(): TextScale | null {
    if (typeof window === 'undefined') return null;
    try {
        const val = window.localStorage.getItem(STORAGE_KEY);
        if (val === 'normal' || val === 'large') return val;
    } catch {
        // Abaikan jika localStorage dibatasi.
    }
    return null;
}

export function useTextScale() {
    if (!initialized) {
        textScale.value = readStored() ?? 'normal';
        applyTextScale(textScale.value);
        initialized = true;
    }

    function setTextScale(next: TextScale) {
        textScale.value = next;
        applyTextScale(next);
        if (typeof window !== 'undefined') {
            try {
                window.localStorage.setItem(STORAGE_KEY, next);
            } catch {
                // Abaikan jika localStorage dibatasi.
            }
        }
    }

    return {
        textScale,
        setTextScale,
    };
}
