<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import UiEmptyState from '@/components/ui/DataDisplay/UiEmptyState.vue';
import Modal from '@/components/ui/Overlays/Modal.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import CopyButton from '@/components/ui/Primitives/CopyButton.vue';
import {
    Check,
    FileText,
    Film,
    Image as ImageIcon,
    LayoutGrid,
    List,
    Search,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

export type MediaAssetType = 'image' | 'document' | 'video';

export interface MediaAsset {
    id: string | number;
    name: string;
    type: MediaAssetType;
    url: string;
    thumbnailUrl?: string;
    sizeBytes: number;
    mimeType?: string;
    dimensions?: string;
    uploadedAt?: string;
    uploadedBy?: string;
}

const props = withDefaults(
    defineProps<{
        open: boolean;
        assets: MediaAsset[];
        modelValue?: Array<string | number> | string | number | null;
        multiple?: boolean;
        title?: string;
        confirmLabel?: string;
    }>(),
    {
        modelValue: null,
        multiple: false,
        title: 'Pustaka Media',
        confirmLabel: 'Pilih Aset',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'update:modelValue', value: Array<string | number> | string | number | null): void;
    (e: 'confirm', assets: MediaAsset[]): void;
}>();

const viewMode = ref<'grid' | 'list'>('grid');
const typeFilter = ref<'all' | MediaAssetType>('all');
const search = ref('');
const selectedIds = ref<Array<string | number>>([]);
const inspectedId = ref<string | number | null>(null);

function syncFromProp() {
    if (Array.isArray(props.modelValue)) {
        selectedIds.value = [...props.modelValue];
    } else if (props.modelValue !== null && props.modelValue !== undefined) {
        selectedIds.value = [props.modelValue];
    } else {
        selectedIds.value = [];
    }
    inspectedId.value = selectedIds.value[0] ?? props.assets[0]?.id ?? null;
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            syncFromProp();
        }
    },
    { immediate: true },
);

const filteredAssets = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.assets.filter((asset) => {
        if (typeFilter.value !== 'all' && asset.type !== typeFilter.value) return false;
        if (q && !asset.name.toLowerCase().includes(q)) return false;
        return true;
    });
});

const inspectedAsset = computed<MediaAsset | null>(() => {
    if (inspectedId.value !== null) {
        const found = props.assets.find((a) => a.id === inspectedId.value);
        if (found) return found;
    }
    return filteredAssets.value[0] ?? null;
});

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function typeLabel(type: MediaAssetType): string {
    return { image: 'Gambar', document: 'Dokumen', video: 'Video' }[type];
}

function typeBadgeVariant(type: MediaAssetType): 'brand' | 'info' | 'warning' {
    return { image: 'brand' as const, document: 'info' as const, video: 'warning' as const }[type];
}

function toggleSelect(asset: MediaAsset) {
    inspectedId.value = asset.id;
    if (props.multiple) {
        const exists = selectedIds.value.includes(asset.id);
        selectedIds.value = exists
            ? selectedIds.value.filter((id) => id !== asset.id)
            : [...selectedIds.value, asset.id];
    } else {
        selectedIds.value = [asset.id];
    }
}

function confirmSelection() {
    const selectedAssets = props.assets.filter((a) => selectedIds.value.includes(a.id));
    emit('update:modelValue', props.multiple ? [...selectedIds.value] : (selectedIds.value[0] ?? null));
    emit('confirm', selectedAssets);
    emit('close');
}
</script>

<template>
    <Modal
        :open="open"
        size="2xl"
        :title="title"
        description="Kelola gambar, dokumen, dan video. Pilih satu atau beberapa aset untuk digunakan."
        @close="emit('close')"
    >
        <div class="space-y-4">
            <!-- Toolbar -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative flex-1 min-w-[180px]">
                    <Search class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari nama file..."
                        class="w-full h-8 pl-8 pr-3 rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-surface)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-[var(--brand-accent)]"
                    />
                </div>

                <div class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5">
                    <button
                        v-for="tab in ([
                            { key: 'all', label: 'Semua' },
                            { key: 'image', label: 'Gambar' },
                            { key: 'document', label: 'Dokumen' },
                            { key: 'video', label: 'Video' },
                        ] as const)"
                        :key="tab.key"
                        type="button"
                        :data-media-filter="tab.key"
                        class="px-2.5 py-1 rounded-[var(--radius-xs)] text-[11.5px] font-medium transition"
                        :class="
                            typeFilter === tab.key
                                ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-attio-xs'
                                : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                        "
                        @click="typeFilter = tab.key"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <div class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5">
                    <button
                        type="button"
                        aria-label="Tampilan grid"
                        :aria-pressed="viewMode === 'grid'"
                        class="w-7 h-7 rounded-[var(--radius-xs)] grid place-items-center transition"
                        :class="viewMode === 'grid' ? 'bg-[var(--bg-surface)] text-[var(--brand-accent)] shadow-attio-xs' : 'text-[var(--text-secondary)]'"
                        @click="viewMode = 'grid'"
                    >
                        <LayoutGrid class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                    <button
                        type="button"
                        aria-label="Tampilan daftar"
                        :aria-pressed="viewMode === 'list'"
                        class="w-7 h-7 rounded-[var(--radius-xs)] grid place-items-center transition"
                        :class="viewMode === 'list' ? 'bg-[var(--bg-surface)] text-[var(--brand-accent)] shadow-attio-xs' : 'text-[var(--text-secondary)]'"
                        @click="viewMode = 'list'"
                    >
                        <List class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <!-- Body Split: Assets + Detail Sidebar -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 min-h-[320px]">
                <div class="md:col-span-8 max-h-[380px] overflow-y-auto pr-1">
                    <UiEmptyState
                        v-if="filteredAssets.length === 0"
                        title="Tidak ada aset ditemukan"
                        description="Ubah kata kunci pencarian atau filter tipe file."
                    />

                    <!-- Grid Mode -->
                    <div
                        v-else-if="viewMode === 'grid'"
                        data-media-view="grid"
                        class="grid grid-cols-2 sm:grid-cols-3 gap-2.5"
                    >
                        <button
                            v-for="asset in filteredAssets"
                            :key="asset.id"
                            type="button"
                            :data-media-id="asset.id"
                            class="group relative rounded-[var(--radius-md)] border overflow-hidden text-left bg-[var(--bg-surface)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                            :class="
                                selectedIds.includes(asset.id)
                                    ? 'border-[var(--brand-accent)] ring-2 ring-[var(--brand-accent)]/25'
                                    : 'border-[var(--border-default)] hover:border-[var(--border-strong)]'
                            "
                            @click="toggleSelect(asset)"
                        >
                            <span
                                v-if="selectedIds.includes(asset.id)"
                                class="absolute top-2 right-2 z-10 w-5 h-5 rounded-full bg-[var(--btn-primary-bg)] text-white grid place-items-center shadow-sm"
                                aria-hidden="true"
                            >
                                <Check class="w-3 h-3 stroke-[3]" />
                            </span>

                            <div class="aspect-[4/3] bg-[var(--bg-subtle)] grid place-items-center overflow-hidden">
                                <img
                                    v-if="asset.type === 'image' && (asset.thumbnailUrl || asset.url)"
                                    :src="asset.thumbnailUrl || asset.url"
                                    :alt="asset.name"
                                    class="w-full h-full object-cover"
                                />
                                <FileText v-else-if="asset.type === 'document'" class="w-8 h-8 text-[var(--info-fg)]" aria-hidden="true" />
                                <Film v-else-if="asset.type === 'video'" class="w-8 h-8 text-[var(--warn-fg)]" aria-hidden="true" />
                                <ImageIcon v-else class="w-8 h-8 text-[var(--text-muted)]" aria-hidden="true" />
                            </div>

                            <div class="p-2 space-y-0.5">
                                <div class="text-[12px] font-medium text-[var(--text-primary)] truncate">
                                    {{ asset.name }}
                                </div>
                                <div class="text-[10.5px] text-[var(--text-muted)] font-sans tabular-nums">
                                    {{ formatBytes(asset.sizeBytes) }}
                                </div>
                            </div>
                        </button>
                    </div>

                    <!-- List Mode -->
                    <ul v-else data-media-view="list" class="divide-y divide-[var(--border-subtle)] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)]">
                        <li v-for="asset in filteredAssets" :key="asset.id">
                            <button
                                type="button"
                                :data-media-id="asset.id"
                                class="w-full px-3 py-2 flex items-center gap-3 text-left transition"
                                :class="
                                    selectedIds.includes(asset.id)
                                        ? 'bg-[var(--brand-accent-soft)]'
                                        : 'hover:bg-[var(--bg-hover)]'
                                "
                                @click="toggleSelect(asset)"
                            >
                                <div class="w-9 h-9 shrink-0 rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-subtle)] grid place-items-center overflow-hidden">
                                    <img
                                        v-if="asset.type === 'image' && (asset.thumbnailUrl || asset.url)"
                                        :src="asset.thumbnailUrl || asset.url"
                                        :alt="asset.name"
                                        class="w-full h-full object-cover"
                                    />
                                    <FileText v-else-if="asset.type === 'document'" class="w-4 h-4 text-[var(--info-fg)]" aria-hidden="true" />
                                    <Film v-else class="w-4 h-4 text-[var(--warn-fg)]" aria-hidden="true" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-[12.5px] font-medium text-[var(--text-primary)] truncate">
                                        {{ asset.name }}
                                    </div>
                                    <div class="text-[11px] text-[var(--text-muted)] font-sans tabular-nums">
                                        {{ formatBytes(asset.sizeBytes) }}{{ asset.dimensions ? ` · ${asset.dimensions}` : '' }}
                                    </div>
                                </div>
                                <Badge :variant="typeBadgeVariant(asset.type)" size="sm">
                                    {{ typeLabel(asset.type) }}
                                </Badge>
                                <Check
                                    v-if="selectedIds.includes(asset.id)"
                                    class="w-4 h-4 text-[var(--brand-accent)] shrink-0"
                                    aria-hidden="true"
                                />
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Right Metadata Sidebar -->
                <aside class="md:col-span-4 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-sidebar)] p-3.5 space-y-3">
                    <template v-if="inspectedAsset">
                        <div class="aspect-[4/3] rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden grid place-items-center">
                            <img
                                v-if="inspectedAsset.type === 'image' && (inspectedAsset.thumbnailUrl || inspectedAsset.url)"
                                :src="inspectedAsset.thumbnailUrl || inspectedAsset.url"
                                :alt="inspectedAsset.name"
                                class="w-full h-full object-cover"
                            />
                            <FileText v-else-if="inspectedAsset.type === 'document'" class="w-10 h-10 text-[var(--info-fg)]" aria-hidden="true" />
                            <Film v-else class="w-10 h-10 text-[var(--warn-fg)]" aria-hidden="true" />
                        </div>

                        <div class="space-y-1">
                            <div class="text-[13px] font-semibold text-[var(--text-primary)] break-words">
                                {{ inspectedAsset.name }}
                            </div>
                            <Badge :variant="typeBadgeVariant(inspectedAsset.type)" size="sm">
                                {{ typeLabel(inspectedAsset.type) }}
                            </Badge>
                        </div>

                        <dl class="space-y-1.5 text-[12px] border-t border-[var(--border-subtle)] pt-2.5">
                            <div class="flex justify-between gap-2">
                                <dt class="text-[var(--text-muted)]">Ukuran</dt>
                                <dd class="font-medium text-[var(--text-primary)] font-sans tabular-nums">
                                    {{ formatBytes(inspectedAsset.sizeBytes) }}
                                </dd>
                            </div>
                            <div v-if="inspectedAsset.dimensions" class="flex justify-between gap-2">
                                <dt class="text-[var(--text-muted)]">Dimensi</dt>
                                <dd class="font-medium text-[var(--text-primary)] font-sans tabular-nums">
                                    {{ inspectedAsset.dimensions }}
                                </dd>
                            </div>
                            <div v-if="inspectedAsset.uploadedAt" class="flex justify-between gap-2">
                                <dt class="text-[var(--text-muted)]">Diunggah</dt>
                                <dd class="font-medium text-[var(--text-primary)] font-sans tabular-nums">
                                    {{ inspectedAsset.uploadedAt }}
                                </dd>
                            </div>
                            <div v-if="inspectedAsset.uploadedBy" class="flex justify-between gap-2">
                                <dt class="text-[var(--text-muted)]">Oleh</dt>
                                <dd class="font-medium text-[var(--text-primary)] truncate">
                                    {{ inspectedAsset.uploadedBy }}
                                </dd>
                            </div>
                        </dl>

                        <div class="space-y-1 border-t border-[var(--border-subtle)] pt-2.5">
                            <div class="text-[11px] font-medium text-[var(--text-muted)]">URL Aset</div>
                            <div class="flex items-center gap-1.5">
                                <input
                                    type="text"
                                    readonly
                                    :value="inspectedAsset.url"
                                    class="flex-1 min-w-0 h-7 px-2 rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[11.5px] text-[var(--text-secondary)] truncate"
                                />
                                <CopyButton :text="inspectedAsset.url" size="xs" variant="outline" tooltip="Salin URL" />
                            </div>
                        </div>
                    </template>
                    <div v-else class="h-full flex items-center justify-center text-center text-[12px] text-[var(--text-muted)]">
                        Pilih aset untuk melihat detail metadata.
                    </div>
                </aside>
            </div>
        </div>

        <template #footer>
            <div class="w-full flex flex-wrap items-center justify-between gap-2">
                <span class="text-[12px] text-[var(--text-secondary)] font-sans tabular-nums">
                    {{ selectedIds.length }} aset dipilih
                </span>
                <div class="flex items-center gap-2">
                    <Button variant="secondary" size="sm" @click="emit('close')">Batal</Button>
                    <Button
                        variant="primary"
                        size="sm"
                        :disabled="selectedIds.length === 0"
                        @click="confirmSelection"
                    >
                        {{ confirmLabel }}
                    </Button>
                </div>
            </div>
        </template>
    </Modal>
</template>
