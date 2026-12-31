<script setup lang="ts">
import AccountingNumber from '@/components/ui/DataDisplay/AccountingNumber.vue';
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import UiKbd from '@/components/ui/Primitives/UiKbd.vue';
import { Package } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted } from 'vue';

export interface PosProduct {
    id: string | number;
    name: string;
    sku?: string;
    category?: string;
    price: number;
    stock: number;
    lowStockThreshold?: number;
    image?: string;
    shortcut?: string;
}

const props = withDefaults(
    defineProps<{
        products: PosProduct[];
        cartQuantities?: Record<string | number, number>;
        currency?: string;
        lowStockThreshold?: number;
        enableShortcuts?: boolean;
        columns?: 2 | 3 | 4;
    }>(),
    {
        cartQuantities: () => ({}),
        currency: 'Rp',
        lowStockThreshold: 5,
        enableShortcuts: true,
        columns: 3,
    },
);

const emit = defineEmits<{
    (e: 'add', product: PosProduct): void;
}>();

const gridClass = computed(
    () =>
        ({
            2: 'grid-cols-1 sm:grid-cols-2',
            3: 'grid-cols-2 md:grid-cols-3',
            4: 'grid-cols-2 md:grid-cols-4',
        })[props.columns],
);

function thresholdFor(product: PosProduct): number {
    return product.lowStockThreshold ?? props.lowStockThreshold;
}

function qtyInCart(product: PosProduct): number {
    return props.cartQuantities[product.id] ?? 0;
}

function isOutOfStock(product: PosProduct): boolean {
    return product.stock <= 0;
}

function isLowStock(product: PosProduct): boolean {
    return product.stock > 0 && product.stock <= thresholdFor(product);
}

function handleAdd(product: PosProduct) {
    if (isOutOfStock(product)) return;
    emit('add', product);
}

function isTypingTarget(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) return false;
    const tag = target.tagName.toLowerCase();
    return tag === 'input' || tag === 'textarea' || tag === 'select' || target.isContentEditable;
}

function onGlobalKeydown(event: KeyboardEvent) {
    if (!props.enableShortcuts) return;
    if (event.ctrlKey || event.metaKey || event.altKey) return;
    if (isTypingTarget(event.target)) return;

    const pressed = event.key.toLowerCase();
    const matched = props.products.find((p) => p.shortcut && p.shortcut.toLowerCase() === pressed);
    if (matched && !isOutOfStock(matched)) {
        event.preventDefault();
        emit('add', matched);
    }
}

onMounted(() => {
    if (typeof window !== 'undefined') {
        window.addEventListener('keydown', onGlobalKeydown);
    }
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', onGlobalKeydown);
    }
});
</script>

<template>
    <div class="grid gap-3" :class="gridClass">
        <button
            v-for="product in products"
            :key="product.id"
            type="button"
            :disabled="isOutOfStock(product)"
            :data-pos-product="product.id"
            class="group relative flex flex-col text-left rounded-[var(--radius-lg)] border bg-[var(--bg-surface)] p-3 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
            :class="[
                qtyInCart(product) > 0
                    ? 'border-[var(--brand-accent)] shadow-attio-sm'
                    : 'border-[var(--border-default)] hover:border-[var(--border-strong)] hover:shadow-attio-xs',
                isOutOfStock(product)
                    ? 'opacity-55 cursor-not-allowed hover:border-[var(--border-default)] hover:shadow-none'
                    : 'cursor-pointer active:scale-[0.99]',
            ]"
            @click="handleAdd(product)"
        >
            <!-- Badge Jumlah di Keranjang -->
            <span
                v-if="qtyInCart(product) > 0"
                data-cart-badge
                class="absolute -top-2 -right-2 z-10 min-w-[24px] h-6 px-1.5 rounded-full bg-[var(--btn-primary-bg)] text-[var(--btn-primary-fg)] text-[11.5px] font-bold font-sans tabular-nums grid place-items-center shadow-attio-sm ring-2 ring-[var(--bg-surface)]"
            >
                {{ qtyInCart(product) }}
            </span>

            <!-- Thumbnail -->
            <div class="relative aspect-[4/3] w-full rounded-[var(--radius-sm)] border border-[var(--border-subtle)] bg-[var(--bg-subtle)] overflow-hidden grid place-items-center mb-2.5">
                <img
                    v-if="product.image"
                    :src="product.image"
                    :alt="product.name"
                    class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-105"
                />
                <Package v-else class="w-7 h-7 text-[var(--text-muted)]" aria-hidden="true" />

                <UiKbd
                    v-if="product.shortcut"
                    class="absolute top-2 left-2 shadow-attio-xs"
                >
                    {{ product.shortcut.toUpperCase() }}
                </UiKbd>

                <Badge
                    v-if="isOutOfStock(product)"
                    variant="danger"
                    size="sm"
                    class="absolute bottom-2 right-2"
                >
                    Habis
                </Badge>
                <Badge
                    v-else-if="isLowStock(product)"
                    variant="warning"
                    size="sm"
                    class="absolute bottom-2 right-2 tabular-nums"
                >
                    Stok: {{ product.stock }}
                </Badge>
            </div>

            <!-- Info Produk -->
            <div class="flex-1 flex flex-col gap-1 min-w-0 w-full">
                <div v-if="product.category" class="text-[11px] font-medium text-[var(--text-muted)] truncate">
                    {{ product.category }}
                </div>
                <div class="text-[13px] font-semibold text-[var(--text-primary)] leading-snug line-clamp-2">
                    {{ product.name }}
                </div>
                <div class="mt-auto pt-1.5 flex items-center justify-between gap-2">
                    <AccountingNumber
                        :value="product.price"
                        :currency="currency"
                        bold
                        align="left"
                        class="text-[13.5px] text-[var(--link-fg)]"
                    />
                    <span
                        v-if="!isOutOfStock(product) && !isLowStock(product)"
                        class="text-[11px] text-[var(--text-muted)] font-sans tabular-nums"
                    >
                        Stok {{ product.stock }}
                    </span>
                </div>
            </div>
        </button>
    </div>
</template>
