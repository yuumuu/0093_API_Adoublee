<script setup lang="ts">
import type { AppIconName } from '@/components/iconRegistry';
import UiProgress from '@/components/ui/Feedback/UiProgress.vue';
import StickerIcon from '@/components/ui/Primitives/StickerIcon.vue';
import { FileText, RotateCcw, Trash2, UploadCloud } from 'lucide-vue-next';
import { onBeforeUnmount, ref } from 'vue';

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export interface UploadFileItem {
    id: string;
    file?: File;
    name: string;
    size: number;
    type: string;
    previewUrl?: string;
    progress: number;
    status: 'idle' | 'uploading' | 'done' | 'error';
    error?: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: UploadFileItem[];
        accept?: string;
        maxSizeMb?: number;
        maxFiles?: number;
        multiple?: boolean;
        label?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        sticker?: AppIconName;
    }>(),
    {
        accept: 'image/jpeg,image/png,image/webp,application/pdf',
        maxSizeMb: 10,
        maxFiles: 5,
        multiple: true,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', items: UploadFileItem[]): void;
    (e: 'files-added', items: UploadFileItem[]): void;
    (e: 'remove', item: UploadFileItem): void;
    (e: 'retry', item: UploadFileItem): void;
    (e: 'validation-error', messages: string[]): void;
}>();

const isDragging = ref(false);
const inputRef = ref<HTMLInputElement | null>(null);
const localErrors = ref<string[]>([]);

function isTypeAccepted(file: File): boolean {
    if (!props.accept) return true;
    const accepted = props.accept.split(',').map((s) => s.trim().toLowerCase());
    const fileType = file.type.toLowerCase();
    const ext = `.${file.name.split('.').pop()?.toLowerCase() ?? ''}`;
    return accepted.some((rule) => {
        if (rule.endsWith('/*')) return fileType.startsWith(rule.slice(0, -1));
        if (rule.startsWith('.')) return ext === rule;
        return fileType === rule;
    });
}

function createPreviewUrl(file: File): string | undefined {
    if (!file.type.startsWith('image/')) return undefined;
    if (typeof URL === 'undefined' || typeof URL.createObjectURL !== 'function') return undefined;
    return URL.createObjectURL(file);
}

function revokePreview(item: UploadFileItem) {
    if (item.previewUrl && typeof URL !== 'undefined' && typeof URL.revokeObjectURL === 'function') {
        URL.revokeObjectURL(item.previewUrl);
    }
}

function processFiles(fileList: FileList | File[]) {
    if (props.disabled) return;
    localErrors.value = [];
    const errors: string[] = [];
    const added: UploadFileItem[] = [];
    const incoming = Array.from(fileList);
    const maxBytes = props.maxSizeMb * 1024 * 1024;
    const remainingSlots = Math.max(0, props.maxFiles - props.modelValue.length);

    if (incoming.length > remainingSlots) {
        errors.push(`Maksimal ${props.maxFiles} berkas dapat diunggah.`);
    }

    for (const file of incoming.slice(0, remainingSlots)) {
        if (!isTypeAccepted(file)) {
            errors.push(`Tipe berkas "${file.name}" tidak diizinkan.`);
            continue;
        }
        if (file.size > maxBytes) {
            errors.push(`"${file.name}" melebihi batas ${props.maxSizeMb} MB.`);
            continue;
        }

        added.push({
            id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
            file,
            name: file.name,
            size: file.size,
            type: file.type,
            previewUrl: createPreviewUrl(file),
            progress: 0,
            status: 'idle',
        });
    }

    if (errors.length > 0) {
        localErrors.value = errors;
        emit('validation-error', errors);
    }

    if (added.length > 0) {
        emit('update:modelValue', [...props.modelValue, ...added]);
        emit('files-added', added);
    }
}

function onDrop(event: DragEvent) {
    isDragging.value = false;
    if (event.dataTransfer?.files) {
        processFiles(event.dataTransfer.files);
    }
}

function onFileChange(event: Event) {
    const input = event.target as HTMLInputElement;
    if (input.files) {
        processFiles(input.files);
        input.value = '';
    }
}

function removeItem(item: UploadFileItem) {
    revokePreview(item);
    emit('update:modelValue', props.modelValue.filter((i) => i.id !== item.id));
    emit('remove', item);
}

onBeforeUnmount(() => {
    for (const item of props.modelValue) {
        revokePreview(item);
    }
});
</script>

<template>
    <div class="space-y-2">
        <label v-if="label" class="block text-[12px] font-medium text-[var(--text-secondary)]">
            {{ label }}
        </label>

        <div
            class="rounded-[var(--radius-lg)] border-2 border-dashed p-5 text-center transition"
            :class="[
                isDragging && !disabled
                    ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)]'
                    : error || localErrors.length > 0
                        ? 'border-[var(--danger-border)] bg-[var(--danger-bg)]/40'
                        : 'border-[var(--border-strong)] bg-[var(--bg-sidebar)] hover:border-[var(--brand-accent)]',
                disabled ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer',
            ]"
            @dragover.prevent="!disabled && (isDragging = true)"
            @dragleave="isDragging = false"
            @drop.prevent="onDrop"
            @click="!disabled && inputRef?.click()"
        >
            <input
                ref="inputRef"
                type="file"
                :accept="accept"
                :multiple="multiple"
                :disabled="disabled"
                class="sr-only"
                @change="onFileChange"
            />
            <div class="flex justify-center mb-2">
                <slot name="sticker">
                    <StickerIcon v-if="sticker" :name="sticker" size="md" :interactive="!disabled" />
                    <UploadCloud v-else class="w-7 h-7 text-[var(--text-muted)]" aria-hidden="true" />
                </slot>
            </div>
            <div class="text-[13px] font-semibold text-[var(--text-primary)]">
                Tarik &amp; lepas berkas ke sini, atau <span class="text-[var(--link-fg)]">pilih dari perangkat</span>
            </div>
            <p class="text-[11.5px] text-[var(--text-muted)] mt-1">
                Maksimal {{ maxFiles }} berkas · {{ maxSizeMb }} MB per berkas
            </p>
        </div>

        <ul v-if="localErrors.length > 0" role="alert" class="space-y-0.5 text-[12px] text-[var(--danger-fg)]">
            <li v-for="(msg, idx) in localErrors" :key="idx">{{ msg }}</li>
        </ul>
        <p v-else-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>

        <!-- Daftar file + preview instan + progress bar -->
        <div v-if="modelValue.length > 0" class="space-y-2 pt-1">
            <div
                v-for="item in modelValue"
                :key="item.id"
                class="flex items-center gap-3 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-2.5"
            >
                <div class="w-11 h-11 rounded-[var(--radius-sm)] border border-[var(--border-subtle)] bg-[var(--bg-subtle)] overflow-hidden grid place-items-center shrink-0">
                    <img v-if="item.previewUrl" :src="item.previewUrl" :alt="item.name" class="w-full h-full object-cover" />
                    <FileText v-else class="w-5 h-5 text-[var(--text-muted)]" aria-hidden="true" />
                </div>

                <div class="flex-1 min-w-0 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[12.5px] font-medium truncate">{{ item.name }}</span>
                        <span class="text-[11px] text-[var(--text-muted)] tabular-nums shrink-0">{{ formatFileSize(item.size) }}</span>
                    </div>

                    <UiProgress
                        v-if="item.status === 'uploading' || item.status === 'done'"
                        :value="item.progress"
                        :variant="item.status === 'done' ? 'success' : 'brand'"
                    />
                    <p v-else-if="item.status === 'error'" class="text-[11.5px] text-[var(--danger-fg)]">
                        {{ item.error || 'Gagal mengunggah berkas.' }}
                    </p>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <button
                        v-if="item.status === 'error'"
                        type="button"
                        aria-label="Coba unggah ulang"
                        class="w-7 h-7 rounded-[var(--radius-xs)] grid place-items-center text-[var(--warn-fg)] hover:bg-[var(--warn-bg)]"
                        @click.stop="emit('retry', item)"
                    >
                        <RotateCcw class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                    <button
                        type="button"
                        :disabled="disabled"
                        aria-label="Hapus berkas"
                        class="w-7 h-7 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-muted)] hover:bg-[var(--danger-bg)] hover:text-[var(--danger-fg)] disabled:opacity-45"
                        @click.stop="removeItem(item)"
                    >
                        <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
