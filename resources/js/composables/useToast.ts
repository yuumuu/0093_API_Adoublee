import { ref } from 'vue';

export type ToastVariant = 'success' | 'error' | 'info' | 'warning';

export interface ToastAction {
    label: string;
    onClick: () => void;
}

export interface ToastOptions {
    variant?: ToastVariant;
    title: string;
    message?: string;
    duration?: number;
    action?: ToastAction;
}

export interface ToastItem {
    id: number;
    variant: ToastVariant;
    title: string;
    message?: string;
    duration: number;
    action?: ToastAction;
    createdAt: number;
    paused: boolean;
    remaining: number;
}

const toasts = ref<ToastItem[]>([]);
const timers = new Map<number, ReturnType<typeof setTimeout>>();
let nextId = 1;

function clearTimer(id: number) {
    const existing = timers.get(id);
    if (existing) {
        clearTimeout(existing);
        timers.delete(id);
    }
}

function scheduleDismiss(item: ToastItem) {
    clearTimer(item.id);
    if (item.duration <= 0 || item.remaining <= 0) return;

    item.createdAt = Date.now();
    const handle = setTimeout(() => {
        dismiss(item.id);
    }, item.remaining);
    timers.set(item.id, handle);
}

function add(options: ToastOptions): number {
    const id = nextId++;
    const duration = options.duration ?? 4500;
    const item: ToastItem = {
        id,
        variant: options.variant ?? 'info',
        title: options.title,
        message: options.message,
        duration,
        action: options.action,
        createdAt: Date.now(),
        paused: false,
        remaining: duration,
    };

    // Maksimal 5 toast tampil sekaligus agar tidak memenuhi layar.
    if (toasts.value.length >= 5) {
        const oldest = toasts.value[0];
        if (oldest) dismiss(oldest.id);
    }

    toasts.value = [...toasts.value, item];
    scheduleDismiss(item);
    return id;
}

function dismiss(id: number): void {
    clearTimer(id);
    toasts.value = toasts.value.filter((t) => t.id !== id);
}

function pause(id: number): void {
    const item = toasts.value.find((t) => t.id === id);
    if (!item || item.paused || item.duration <= 0) return;
    clearTimer(id);
    item.remaining = Math.max(0, item.remaining - (Date.now() - item.createdAt));
    item.paused = true;
}

function resume(id: number): void {
    const item = toasts.value.find((t) => t.id === id);
    if (!item || !item.paused || item.duration <= 0) return;
    item.paused = false;
    scheduleDismiss(item);
}

function clear(): void {
    for (const id of timers.keys()) {
        clearTimer(id);
    }
    toasts.value = [];
}

export function useToast() {
    return {
        toasts,
        add,
        dismiss,
        pause,
        resume,
        clear,
        success: (title: string, message?: string, extra?: Omit<ToastOptions, 'variant' | 'title' | 'message'>) =>
            add({ variant: 'success', title, message, ...extra }),
        error: (title: string, message?: string, extra?: Omit<ToastOptions, 'variant' | 'title' | 'message'>) =>
            add({ variant: 'error', title, message, ...extra }),
        warning: (title: string, message?: string, extra?: Omit<ToastOptions, 'variant' | 'title' | 'message'>) =>
            add({ variant: 'warning', title, message, ...extra }),
        info: (title: string, message?: string, extra?: Omit<ToastOptions, 'variant' | 'title' | 'message'>) =>
            add({ variant: 'info', title, message, ...extra }),
    };
}
