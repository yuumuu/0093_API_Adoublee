<script setup lang="ts">
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFocusTrap } from '@/composables/useFocusTrap';
import { ChevronLeft, ChevronRight, X, ZoomIn } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

export interface GalleryImage {
    id: string | number;
    src: string;
    alt: string;
    caption?: string;
}

const props = withDefaults(
    defineProps<{
        images: GalleryImage[];
        modelValue?: number;
        thumbnailPosition?: 'bottom' | 'left';
        zoomScale?: number;
        enableLightbox?: boolean;
    }>(),
    {
        modelValue: 0,
        thumbnailPosition: 'bottom',
        zoomScale: 2.2,
        enableLightbox: true,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', index: number): void;
}>();

const activeIndex = computed(() => {
    if (props.images.length === 0) return 0;
    return Math.min(props.images.length - 1, Math.max(0, props.modelValue));
});

const activeImage = computed<GalleryImage | null>(() => props.images[activeIndex.value] ?? null);

// Hover Zoom
const isZooming = ref(false);
const originX = ref(50);
const originY = ref(50);

function onMouseMove(event: MouseEvent) {
    const el = event.currentTarget as HTMLElement | null;
    if (!el) return;
    const rect = el.getBoundingClientRect();
    if (rect.width <= 0 || rect.height <= 0) return;
    const x = Math.min(100, Math.max(0, ((event.clientX - rect.left) / rect.width) * 100));
    const y = Math.min(100, Math.max(0, ((event.clientY - rect.top) / rect.height) * 100));
    originX.value = Math.round(x * 10) / 10;
    originY.value = Math.round(y * 10) / 10;
}

const zoomStyle = computed(() =>
    isZooming.value
        ? {
              transformOrigin: `${originX.value}% ${originY.value}%`,
              transform: `scale(${props.zoomScale})`,
          }
        : {
              transformOrigin: '50% 50%',
              transform: 'scale(1)',
          },
);

function selectIndex(idx: number) {
    if (props.images.length === 0) return;
    const wrapped = (idx + props.images.length) % props.images.length;
    emit('update:modelValue', wrapped);
}

// Lightbox
const lightboxOpen = ref(false);
const lightboxRef = ref<HTMLElement | null>(null);

function openLightbox() {
    if (!props.enableLightbox || !activeImage.value) return;
    isZooming.value = false;
    lightboxOpen.value = true;
}

function closeLightbox() {
    lightboxOpen.value = false;
}

useEscapeKey(closeLightbox, lightboxOpen);
useFocusTrap(lightboxRef, lightboxOpen);

function onLightboxKeydown(event: KeyboardEvent) {
    if (!lightboxOpen.value || props.images.length <= 1) return;
    if (event.key === 'ArrowRight') {
        event.preventDefault();
        selectIndex(activeIndex.value + 1);
    } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        selectIndex(activeIndex.value - 1);
    }
}

watch(lightboxOpen, (open) => {
    if (typeof window === 'undefined') return;
    if (open) {
        window.addEventListener('keydown', onLightboxKeydown);
    } else {
        window.removeEventListener('keydown', onLightboxKeydown);
    }
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', onLightboxKeydown);
    }
});
</script>

<template>
    <div
        class="flex gap-3"
        :class="thumbnailPosition === 'left' ? 'flex-col-reverse sm:flex-row' : 'flex-col'"
    >
        <!-- Thumbnail Strip (left) -->
        <div
            v-if="thumbnailPosition === 'left' && images.length > 1"
            class="flex sm:flex-col gap-2 overflow-x-auto sm:overflow-y-auto sm:w-20 shrink-0"
        >
            <button
                v-for="(img, idx) in images"
                :key="img.id"
                type="button"
                :aria-label="`Lihat foto ${idx + 1}: ${img.alt}`"
                :aria-pressed="idx === activeIndex"
                :data-thumb-index="idx"
                class="relative w-16 h-16 sm:w-20 sm:h-16 shrink-0 rounded-[var(--radius-sm)] overflow-hidden border bg-[var(--bg-subtle)] transition"
                :class="
                    idx === activeIndex
                        ? 'border-[var(--brand-accent)] ring-2 ring-[var(--brand-accent)]/35'
                        : 'border-[var(--border-default)] opacity-75 hover:opacity-100'
                "
                @click="selectIndex(idx)"
            >
                <img :src="img.src" :alt="img.alt" class="w-full h-full object-cover" />
            </button>
        </div>

        <!-- Main Image Frame -->
        <div class="flex-1 min-w-0 space-y-2">
            <div
                role="button"
                tabindex="0"
                :aria-label="enableLightbox ? 'Perbesar gambar dalam layar penuh' : activeImage?.alt"
                class="group relative aspect-[4/3] w-full rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-subtle)] overflow-hidden select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                :class="enableLightbox ? 'cursor-zoom-in' : ''"
                @mouseenter="isZooming = true"
                @mouseleave="isZooming = false"
                @mousemove="onMouseMove"
                @click="openLightbox"
                @keydown.enter.prevent="openLightbox"
                @keydown.space.prevent="openLightbox"
            >
                <img
                    v-if="activeImage"
                    :src="activeImage.src"
                    :alt="activeImage.alt"
                    class="w-full h-full object-cover transition-transform duration-150 ease-out"
                    :style="zoomStyle"
                />

                <span
                    v-if="enableLightbox"
                    class="pointer-events-none absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] bg-[var(--tooltip-bg)]/85 px-2.5 py-1 text-[11.5px] font-medium text-[var(--tooltip-fg)] opacity-90 group-hover:opacity-100 transition"
                >
                    <ZoomIn class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Klik untuk layar penuh</span>
                </span>

                <span
                    v-if="images.length > 1"
                    class="pointer-events-none absolute top-3 left-3 rounded-[var(--radius-sm)] bg-[var(--tooltip-bg)]/80 px-2 py-0.5 text-[11px] font-medium text-[var(--tooltip-fg)] font-sans tabular-nums"
                >
                    {{ activeIndex + 1 }} / {{ images.length }}
                </span>
            </div>

            <p v-if="activeImage?.caption" class="text-[12px] text-[var(--text-secondary)]">
                {{ activeImage.caption }}
            </p>
        </div>

        <!-- Thumbnail Strip (bottom) -->
        <div
            v-if="thumbnailPosition === 'bottom' && images.length > 1"
            class="flex items-center gap-2 overflow-x-auto pb-1"
        >
            <button
                v-for="(img, idx) in images"
                :key="img.id"
                type="button"
                :aria-label="`Lihat foto ${idx + 1}: ${img.alt}`"
                :aria-pressed="idx === activeIndex"
                :data-thumb-index="idx"
                class="relative w-16 h-14 shrink-0 rounded-[var(--radius-sm)] overflow-hidden border bg-[var(--bg-subtle)] transition"
                :class="
                    idx === activeIndex
                        ? 'border-[var(--brand-accent)] ring-2 ring-[var(--brand-accent)]/35'
                        : 'border-[var(--border-default)] opacity-75 hover:opacity-100'
                "
                @click="selectIndex(idx)"
            >
                <img :src="img.src" :alt="img.alt" class="w-full h-full object-cover" />
            </button>
        </div>

        <!-- Fullscreen Lightbox -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-120 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="lightboxOpen && activeImage"
                    ref="lightboxRef"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Pratinjau foto layar penuh"
                    class="fixed inset-0 z-[80] bg-black/85 backdrop-blur-sm flex flex-col items-center justify-center p-4 sm:p-8"
                    @click.self="closeLightbox"
                >
                    <button
                        type="button"
                        aria-label="Tutup lightbox"
                        class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white grid place-items-center transition"
                        @click="closeLightbox"
                    >
                        <X class="w-5 h-5" aria-hidden="true" />
                    </button>

                    <button
                        v-if="images.length > 1"
                        type="button"
                        aria-label="Foto sebelumnya"
                        class="absolute left-3 sm:left-6 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white grid place-items-center transition"
                        @click="selectIndex(activeIndex - 1)"
                    >
                        <ChevronLeft class="w-5 h-5" aria-hidden="true" />
                    </button>

                    <div class="max-w-4xl max-h-[82vh] flex flex-col items-center gap-3">
                        <img
                            :src="activeImage.src"
                            :alt="activeImage.alt"
                            class="max-w-full max-h-[72vh] rounded-[var(--radius-md)] object-contain shadow-2xl"
                        />
                        <div class="text-center text-white/90 text-[13px] space-y-0.5">
                            <div class="font-medium">{{ activeImage.caption ?? activeImage.alt }}</div>
                            <div class="text-[11.5px] text-white/65 font-sans tabular-nums">
                                {{ activeIndex + 1 }} / {{ images.length }}
                            </div>
                        </div>
                    </div>

                    <button
                        v-if="images.length > 1"
                        type="button"
                        aria-label="Foto berikutnya"
                        class="absolute right-3 sm:right-6 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white grid place-items-center transition"
                        @click="selectIndex(activeIndex + 1)"
                    >
                        <ChevronRight class="w-5 h-5" aria-hidden="true" />
                    </button>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
