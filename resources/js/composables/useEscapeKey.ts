import { onBeforeUnmount, onMounted, type Ref } from 'vue';

/**
 * Menjalankan handler saat tombol Escape ditekan selama state aktif.
 */
export function useEscapeKey(handler: (event: KeyboardEvent) => void, enabled: Ref<boolean>): void {
    function listener(event: KeyboardEvent) {
        if (!enabled.value) return;
        if (event.key === 'Escape') {
            event.stopPropagation();
            handler(event);
        }
    }

    onMounted(() => window.addEventListener('keydown', listener));
    onBeforeUnmount(() => window.removeEventListener('keydown', listener));
}
