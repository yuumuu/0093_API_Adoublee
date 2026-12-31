import { onBeforeUnmount, onMounted, type Ref } from 'vue';

export type MaybeElementRef = Ref<HTMLElement | null>;

/**
 * Mendeteksi klik/sentuh di luar satu atau beberapa elemen target (mendukung trigger + panel Teleport).
 */
export function useClickOutside(
    targets: MaybeElementRef | MaybeElementRef[],
    handler: (event: MouseEvent | TouchEvent) => void,
    enabled?: Ref<boolean>,
): void {
    const targetList = Array.isArray(targets) ? targets : [targets];

    function listener(event: MouseEvent | TouchEvent) {
        if (enabled && !enabled.value) return;
        const targetNode = event.target as Node | null;
        if (!targetNode) return;

        for (const elRef of targetList) {
            if (elRef.value && elRef.value.contains(targetNode)) {
                return;
            }
        }

        handler(event);
    }

    onMounted(() => {
        document.addEventListener('mousedown', listener);
        document.addEventListener('touchstart', listener);
    });

    onBeforeUnmount(() => {
        document.removeEventListener('mousedown', listener);
        document.removeEventListener('touchstart', listener);
    });
}
