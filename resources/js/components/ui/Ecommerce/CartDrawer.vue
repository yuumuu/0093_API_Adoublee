<script setup lang="ts">
import AccountingNumber from '@/components/ui/DataDisplay/AccountingNumber.vue';
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import Tag from '@/components/ui/DataDisplay/Tag.vue';
import UiEmptyState from '@/components/ui/DataDisplay/UiEmptyState.vue';
import Input from '@/components/ui/Forms/Input.vue';
import Drawer from '@/components/ui/Overlays/Drawer.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import { Package, ShoppingCart, Tag as TagIcon, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import QuantityStepper from './QuantityStepper.vue';

export interface CartItem {
    id: string | number;
    name: string;
    variant?: string;
    price: number;
    quantity: number;
    stock: number;
    image?: string;
}

export interface AppliedPromo {
    code: string;
    label?: string;
    discountAmount: number;
}

const props = withDefaults(
    defineProps<{
        open: boolean;
        items: CartItem[];
        currency?: string;
        appliedPromo?: AppliedPromo | null;
        promoError?: string;
        promoLoading?: boolean;
        checkoutLoading?: boolean;
        title?: string;
    }>(),
    {
        currency: 'Rp',
        appliedPromo: null,
        promoLoading: false,
        checkoutLoading: false,
        title: 'Keranjang Belanja',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'update:quantity', payload: { id: string | number; quantity: number }): void;
    (e: 'remove-item', id: string | number): void;
    (e: 'apply-promo', code: string): void;
    (e: 'remove-promo'): void;
    (e: 'checkout', summary: { subtotal: number; discount: number; total: number }): void;
}>();

const promoInput = ref('');

const totalCount = computed(() => props.items.reduce((sum, item) => sum + item.quantity, 0));
const subtotal = computed(() => props.items.reduce((sum, item) => sum + item.price * item.quantity, 0));
const discount = computed(() => {
    if (!props.appliedPromo) return 0;
    return Math.min(subtotal.value, Math.max(0, props.appliedPromo.discountAmount));
});
const total = computed(() => Math.max(0, subtotal.value - discount.value));

function submitPromo() {
    const clean = promoInput.value.trim().toUpperCase();
    if (!clean) return;
    emit('apply-promo', clean);
    promoInput.value = '';
}
</script>

<template>
    <Drawer
        :open="open"
        side="right"
        size="md"
        :title="`${title} (${totalCount})`"
        description="Periksa jumlah barang dan masukkan kode promo sebelum lanjut."
        @close="emit('close')"
    >
        <div v-if="items.length === 0" class="py-10">
            <UiEmptyState
                title="Keranjang masih kosong"
                description="Tambahkan produk dari katalog atau kasir cepat untuk mulai transaksi."
            >
                <template #action>
                    <Button size="sm" variant="secondary" @click="emit('close')">Kembali Belanja</Button>
                </template>
            </UiEmptyState>
        </div>

        <div v-else class="space-y-4">
            <ul class="divide-y divide-[var(--border-subtle)] -mx-1 px-1">
                <li
                    v-for="item in items"
                    :key="item.id"
                    class="py-3 first:pt-0 flex items-start gap-3"
                >
                    <div class="w-14 h-14 shrink-0 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] overflow-hidden grid place-items-center">
                        <img
                            v-if="item.image"
                            :src="item.image"
                            :alt="item.name"
                            class="w-full h-full object-cover"
                        />
                        <Package v-else class="w-5 h-5 text-[var(--text-muted)]" aria-hidden="true" />
                    </div>

                    <div class="flex-1 min-w-0 space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-[13px] font-semibold text-[var(--text-primary)] truncate">
                                    {{ item.name }}
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                    <Badge v-if="item.variant" variant="neutral" size="sm">
                                        {{ item.variant }}
                                    </Badge>
                                    <span class="text-[11px] text-[var(--text-muted)] font-sans tabular-nums">
                                        Stok: {{ item.stock }}
                                    </span>
                                </div>
                            </div>

                            <button
                                type="button"
                                aria-label="Hapus item dari keranjang"
                                class="w-7 h-7 shrink-0 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-muted)] hover:bg-[var(--danger-bg)] hover:text-[var(--danger-fg)] transition"
                                @click="emit('remove-item', item.id)"
                            >
                                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                            </button>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <QuantityStepper
                                :model-value="item.quantity"
                                :min="1"
                                :max="item.stock"
                                size="sm"
                                @update:model-value="(qty) => emit('update:quantity', { id: item.id, quantity: qty })"
                            />
                            <AccountingNumber
                                :value="item.price * item.quantity"
                                :currency="currency"
                                bold
                                class="text-[13px]"
                            />
                        </div>
                    </div>
                </li>
            </ul>

            <!-- Promo / Voucher Section -->
            <div class="pt-3 border-t border-[var(--border-default)] space-y-2">
                <label class="flex items-center gap-1.5 text-[12px] font-medium text-[var(--text-secondary)]">
                    <TagIcon class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Kode Promo / Voucher</span>
                </label>

                <div class="flex items-start gap-2">
                    <div class="flex-1 min-w-0">
                        <Input
                            v-model="promoInput"
                            placeholder="Contoh: KOPERASI10"
                            :error="promoError"
                            @keydown.enter.prevent="submitPromo"
                        />
                    </div>
                    <Button
                        size="md"
                        variant="secondary"
                        :loading="promoLoading"
                        :disabled="!promoInput.trim()"
                        @click="submitPromo"
                    >
                        Terapkan
                    </Button>
                </div>

                <div v-if="appliedPromo" class="flex items-center gap-2 pt-0.5">
                    <Tag variant="success" dot removable @remove="emit('remove-promo')">
                        {{ appliedPromo.code }}{{ appliedPromo.label ? ` — ${appliedPromo.label}` : '' }}
                    </Tag>
                </div>
            </div>
        </div>

        <template #footer>
            <div v-if="items.length > 0" class="w-full space-y-3">
                <div class="space-y-1.5 text-[13px]">
                    <div class="flex items-center justify-between gap-2 text-[var(--text-secondary)]">
                        <span>Subtotal</span>
                        <AccountingNumber :value="subtotal" :currency="currency" />
                    </div>
                    <div v-if="discount > 0" class="flex items-center justify-between gap-2 text-[var(--success-fg)]">
                        <span>Diskon Promo</span>
                        <AccountingNumber :value="-discount" :currency="currency" negative-format="minus" color-mode="income" />
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-[var(--border-default)] text-[14.5px] font-semibold">
                        <span>Total Bayar</span>
                        <AccountingNumber :value="total" :currency="currency" bold class="text-[15px]" />
                    </div>
                </div>

                <Button
                    variant="primary"
                    size="md"
                    block
                    :loading="checkoutLoading"
                    @click="emit('checkout', { subtotal, discount, total })"
                >
                    <template #icon-left>
                        <ShoppingCart class="w-4 h-4" aria-hidden="true" />
                    </template>
                    Lanjut Pembayaran
                </Button>
            </div>
        </template>
    </Drawer>
</template>
