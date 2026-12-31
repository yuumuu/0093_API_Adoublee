import { nextTick, onBeforeUnmount, ref, watch, type Ref } from 'vue';

export type FloatingPlacement = 'top' | 'bottom' | 'left' | 'right';
export type FloatingAlign = 'start' | 'center' | 'end';

export interface VirtualPoint {
    x: number;
    y: number;
}

export interface UseFloatingPositionOptions {
    triggerRef?: Ref<HTMLElement | null>;
    floatingRef: Ref<HTMLElement | null>;
    open: Ref<boolean>;
    placement?: FloatingPlacement;
    align?: FloatingAlign;
    offset?: number;
    padding?: number;
    virtualPoint?: Ref<VirtualPoint | null>;
}

/**
 * Menghitung koordinat fixed (top, left) dengan viewport boundary detection otomatis.
 * Membalik sisi jika ruang tidak cukup dan menjepit agar tidak keluar layar.
 */
export function useFloatingPosition(options: UseFloatingPositionOptions) {
    const style = ref<Record<string, string>>({
        position: 'fixed',
        top: '-9999px',
        left: '-9999px',
    });
    const resolvedPlacement = ref<FloatingPlacement>(options.placement ?? 'bottom');

    const margin = options.padding ?? 8;
    const gap = options.offset ?? 6;

    function getAnchorRect(): DOMRect | null {
        const vp = options.virtualPoint?.value;
        if (vp) {
            return new DOMRect(vp.x, vp.y, 0, 0);
        }
        return options.triggerRef?.value?.getBoundingClientRect() ?? null;
    }

    function updatePosition() {
        if (!options.open.value || typeof window === 'undefined') return;
        const floating = options.floatingRef.value;
        const anchor = getAnchorRect();
        if (!floating || !anchor) return;

        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const fw = floating.offsetWidth || 200;
        const fh = floating.offsetHeight || 40;

        let placement: FloatingPlacement = options.placement ?? 'bottom';
        const align: FloatingAlign = options.align ?? 'start';

        // Balik sisi otomatis jika ruang di sisi utama tidak mencukupi.
        if (placement === 'bottom' && anchor.bottom + gap + fh > vh - margin && anchor.top - gap - fh >= margin) {
            placement = 'top';
        } else if (placement === 'top' && anchor.top - gap - fh < margin && anchor.bottom + gap + fh <= vh - margin) {
            placement = 'bottom';
        } else if (placement === 'right' && anchor.right + gap + fw > vw - margin && anchor.left - gap - fw >= margin) {
            placement = 'left';
        } else if (placement === 'left' && anchor.left - gap - fw < margin && anchor.right + gap + fw <= vw - margin) {
            placement = 'right';
        }

        let top = 0;
        let left = 0;

        if (placement === 'bottom' || placement === 'top') {
            top = placement === 'bottom' ? anchor.bottom + gap : anchor.top - fh - gap;
            if (align === 'center') left = anchor.left + anchor.width / 2 - fw / 2;
            else if (align === 'end') left = anchor.right - fw;
            else left = anchor.left;
        } else {
            left = placement === 'right' ? anchor.right + gap : anchor.left - fw - gap;
            if (align === 'center') top = anchor.top + anchor.height / 2 - fh / 2;
            else if (align === 'end') top = anchor.bottom - fh;
            else top = anchor.top;
        }

        // Jepit agar selalu berada di dalam batas viewport.
        top = Math.max(margin, Math.min(vh - fh - margin, top));
        left = Math.max(margin, Math.min(vw - fw - margin, left));

        resolvedPlacement.value = placement;
        style.value = {
            position: 'fixed',
            top: `${Math.round(top)}px`,
            left: `${Math.round(left)}px`,
        };
    }

    function attachListeners() {
        window.addEventListener('resize', updatePosition);
        window.addEventListener('scroll', updatePosition, true);
    }

    function detachListeners() {
        window.removeEventListener('resize', updatePosition);
        window.removeEventListener('scroll', updatePosition, true);
    }

    watch(
        [options.open, () => options.virtualPoint?.value],
        ([isOpen]) => {
            if (isOpen) {
                nextTick(() => {
                    updatePosition();
                    attachListeners();
                });
            } else {
                detachListeners();
            }
        },
        { immediate: true },
    );

    onBeforeUnmount(detachListeners);

    return { style, resolvedPlacement, updatePosition };
}
