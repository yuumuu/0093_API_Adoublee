import { nextTick, onBeforeUnmount, watch, type Ref } from 'vue';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

/**
 * Menjebak fokus Tab / Shift+Tab di dalam modal/drawer, mengunci scroll body,
 * dan mengembalikan fokus ke elemen sebelumnya saat ditutup.
 */
export function useFocusTrap(containerRef: Ref<HTMLElement | null>, active: Ref<boolean>): void {
    let previousFocused: HTMLElement | null = null;
    let previousOverflow = '';

    function getFocusable(): HTMLElement[] {
        if (!containerRef.value) return [];
        return Array.from(containerRef.value.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR)).filter(
            (el) => el.offsetParent !== null || el === document.activeElement,
        );
    }

    function onKeydown(event: KeyboardEvent) {
        if (!active.value || event.key !== 'Tab' || !containerRef.value) return;

        const focusables = getFocusable();
        if (focusables.length === 0) {
            event.preventDefault();
            return;
        }

        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        const current = document.activeElement as HTMLElement | null;

        if (event.shiftKey) {
            if (!current || current === first || !containerRef.value.contains(current)) {
                event.preventDefault();
                last.focus();
            }
        } else if (!current || current === last || !containerRef.value.contains(current)) {
            event.preventDefault();
            first.focus();
        }
    }

    function activate() {
        if (typeof document === 'undefined') return;
        previousFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', onKeydown);

        nextTick(() => {
            const focusables = getFocusable();
            if (focusables.length > 0) {
                focusables[0].focus();
            } else {
                containerRef.value?.focus();
            }
        });
    }

    function deactivate() {
        if (typeof document === 'undefined') return;
        document.body.style.overflow = previousOverflow;
        document.removeEventListener('keydown', onKeydown);
        if (previousFocused && typeof previousFocused.focus === 'function') {
            previousFocused.focus();
        }
        previousFocused = null;
    }

    watch(
        active,
        (isOpen) => {
            if (isOpen) activate();
            else deactivate();
        },
        { immediate: true },
    );

    onBeforeUnmount(() => {
        if (active.value) deactivate();
    });
}
