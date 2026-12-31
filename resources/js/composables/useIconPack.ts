import { ref } from 'vue';

export type IconPack = 'sticker' | 'solar' | 'vadivam' | 'pixelarticons';

export const ICON_PACK_OPTIONS: Array<{ value: IconPack; label: string }> = [
    { value: 'sticker', label: 'Sticker (Default)' },
    { value: 'solar', label: 'Solar Bold Duotone' },
    { value: 'vadivam', label: 'Vadivam (Minimal)' },
    { value: 'pixelarticons', label: 'Pixelarticons' },
];

const STORAGE_KEY = 'adoublee_icon_pack';
const VALID_PACKS: readonly IconPack[] = ['sticker', 'solar', 'vadivam', 'pixelarticons'];

const iconPack = ref<IconPack>('sticker');
let initialized = false;

export function isValidIconPack(value: unknown): value is IconPack {
    return typeof value === 'string' && VALID_PACKS.includes(value as IconPack);
}

export function useIconPack(defaultPack?: IconPack) {
    if (!initialized && typeof window !== 'undefined') {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        iconPack.value = isValidIconPack(saved)
            ? saved
            : defaultPack && isValidIconPack(defaultPack)
              ? defaultPack
              : 'sticker';
        initialized = true;
    }

    function setIconPack(pack: IconPack): void {
        if (!isValidIconPack(pack)) return;
        iconPack.value = pack;
        if (typeof window !== 'undefined') {
            window.localStorage.setItem(STORAGE_KEY, pack);
        }
    }

    return { iconPack, setIconPack, options: ICON_PACK_OPTIONS };
}

export function resetIconPackForTest(): void {
    initialized = false;
    iconPack.value = 'sticker';
}
