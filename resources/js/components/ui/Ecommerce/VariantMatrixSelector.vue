<script setup lang="ts">
import AccountingNumber from '@/components/ui/DataDisplay/AccountingNumber.vue';
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import { Check } from 'lucide-vue-next';
import { computed, watch } from 'vue';

export interface VariantOption {
    value: string;
    label: string;
    swatchColor?: string;
}

export interface VariantAttribute {
    key: string;
    label: string;
    type?: 'swatch' | 'pill';
    options: VariantOption[];
}

export interface VariantCombination {
    sku: string;
    attributes: Record<string, string>;
    stock: number;
    price?: number;
}

const props = withDefaults(
    defineProps<{
        attributes: VariantAttribute[];
        combinations: VariantCombination[];
        modelValue: Record<string, string>;
        currency?: string;
        disabled?: boolean;
    }>(),
    {
        currency: 'Rp',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: Record<string, string>): void;
    (e: 'select-variant', combo: VariantCombination | null): void;
}>();

function isOptionAvailable(attrKey: string, optValue: string): boolean {
    return props.combinations.some((combo) => {
        if (combo.stock <= 0) return false;
        if (combo.attributes[attrKey] !== optValue) return false;
        return props.attributes.every((otherAttr) => {
            if (otherAttr.key === attrKey) return true;
            const selected = props.modelValue[otherAttr.key];
            if (!selected) return true;
            return combo.attributes[otherAttr.key] === selected;
        });
    });
}

const matchedVariant = computed<VariantCombination | null>(() => {
    const allSelected = props.attributes.every((attr) => Boolean(props.modelValue[attr.key]));
    if (!allSelected) return null;
    return (
        props.combinations.find((combo) =>
            props.attributes.every((attr) => combo.attributes[attr.key] === props.modelValue[attr.key]),
        ) ?? null
    );
});

watch(matchedVariant, (combo) => {
    emit('select-variant', combo);
});

function selectOption(attrKey: string, optValue: string) {
    if (props.disabled || !isOptionAvailable(attrKey, optValue)) return;
    const next = { ...props.modelValue, [attrKey]: optValue };
    emit('update:modelValue', next);
    const combo =
        props.combinations.find((c) =>
            props.attributes.every((attr) => c.attributes[attr.key] === next[attr.key]),
        ) ?? null;
    emit('select-variant', combo);
}

function getSelectedLabel(attr: VariantAttribute): string {
    const val = props.modelValue[attr.key];
    return attr.options.find((o) => o.value === val)?.label ?? 'Belum dipilih';
}

function isLightColor(hex?: string): boolean {
    if (!hex || !hex.startsWith('#')) return false;
    const clean = hex.slice(1);
    const normalized = clean.length === 3
        ? clean.split('').map((c) => c + c).join('')
        : clean;
    if (normalized.length !== 6) return false;
    const r = Number.parseInt(normalized.slice(0, 2), 16);
    const g = Number.parseInt(normalized.slice(2, 4), 16);
    const b = Number.parseInt(normalized.slice(4, 6), 16);
    const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
    return luminance > 0.72;
}
</script>

<template>
    <div class="space-y-4">
        <div v-for="attr in attributes" :key="attr.key" class="space-y-2">
            <div class="flex items-center justify-between gap-2 text-[12.5px]">
                <span class="font-semibold text-[var(--text-primary)]">{{ attr.label }}</span>
                <span class="text-[var(--text-secondary)]">{{ getSelectedLabel(attr) }}</span>
            </div>

            <!-- Swatch bulat -->
            <div v-if="attr.type === 'swatch'" class="flex flex-wrap items-center gap-2.5">
                <button
                    v-for="opt in attr.options"
                    :key="opt.value"
                    type="button"
                    :title="isOptionAvailable(attr.key, opt.value) ? opt.label : `${opt.label} (stok habis)`"
                    :aria-label="`${attr.label}: ${opt.label}${isOptionAvailable(attr.key, opt.value) ? '' : ' (stok habis)'}`"
                    :aria-pressed="modelValue[attr.key] === opt.value"
                    :disabled="disabled || !isOptionAvailable(attr.key, opt.value)"
                    :data-variant-value="opt.value"
                    class="relative w-8 h-8 rounded-full grid place-items-center border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] focus-visible:ring-offset-2"
                    :class="[
                        modelValue[attr.key] === opt.value
                            ? 'ring-2 ring-[var(--brand-accent)] ring-offset-2 ring-offset-[var(--bg-surface)] border-[var(--border-strong)]'
                            : 'border-[var(--border-strong)] hover:scale-105',
                        !isOptionAvailable(attr.key, opt.value)
                            ? 'opacity-40 cursor-not-allowed'
                            : 'cursor-pointer',
                    ]"
                    :style="{ backgroundColor: opt.swatchColor ?? '#94a3b8' }"
                    @click="selectOption(attr.key, opt.value)"
                >
                    <Check
                        v-if="modelValue[attr.key] === opt.value && isOptionAvailable(attr.key, opt.value)"
                        class="w-3.5 h-3.5 stroke-[3]"
                        :class="isLightColor(opt.swatchColor) ? 'text-[#1b1d21]' : 'text-white'"
                        aria-hidden="true"
                    />
                    <svg
                        v-if="!isOptionAvailable(attr.key, opt.value)"
                        viewBox="0 0 100 100"
                        preserveAspectRatio="none"
                        class="pointer-events-none absolute inset-0 w-full h-full rounded-full"
                        aria-hidden="true"
                    >
                        <line
                            x1="14"
                            y1="86"
                            x2="86"
                            y2="14"
                            stroke="var(--danger-fg)"
                            stroke-width="8"
                            stroke-linecap="round"
                        />
                    </svg>
                </button>
            </div>

            <!-- Pill / Kotak Ukuran -->
            <div v-else class="flex flex-wrap items-center gap-2">
                <button
                    v-for="opt in attr.options"
                    :key="opt.value"
                    type="button"
                    :aria-label="`${attr.label}: ${opt.label}${isOptionAvailable(attr.key, opt.value) ? '' : ' (stok habis)'}`"
                    :aria-pressed="modelValue[attr.key] === opt.value"
                    :disabled="disabled || !isOptionAvailable(attr.key, opt.value)"
                    :data-variant-value="opt.value"
                    class="relative overflow-hidden min-w-[44px] h-9 px-3 rounded-[var(--radius-sm)] border text-[12.5px] font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/40"
                    :class="[
                        modelValue[attr.key] === opt.value && isOptionAvailable(attr.key, opt.value)
                            ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)] font-semibold'
                            : 'border-[var(--border-strong)] bg-[var(--bg-surface)] text-[var(--text-primary)] hover:bg-[var(--bg-hover)]',
                        !isOptionAvailable(attr.key, opt.value)
                            ? 'opacity-45 cursor-not-allowed bg-[var(--bg-subtle)] text-[var(--text-muted)] hover:bg-[var(--bg-subtle)]'
                            : 'cursor-pointer',
                    ]"
                    @click="selectOption(attr.key, opt.value)"
                >
                    <span>{{ opt.label }}</span>
                    <svg
                        v-if="!isOptionAvailable(attr.key, opt.value)"
                        viewBox="0 0 100 100"
                        preserveAspectRatio="none"
                        class="pointer-events-none absolute inset-0 w-full h-full"
                        aria-hidden="true"
                    >
                        <line
                            x1="6"
                            y1="94"
                            x2="94"
                            y2="6"
                            stroke="var(--text-muted)"
                            stroke-width="4"
                        />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Ringkasan SKU & Stok -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-[var(--border-subtle)] text-[12.5px]">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[var(--text-muted)]">SKU:</span>
                <span class="font-medium text-[var(--text-primary)] font-sans tabular-nums">
                    {{ matchedVariant?.sku ?? '—' }}
                </span>
                <Badge v-if="matchedVariant && matchedVariant.stock > 5" variant="success" size="sm" dot>
                    Stok: {{ matchedVariant.stock }}
                </Badge>
                <Badge v-else-if="matchedVariant && matchedVariant.stock > 0" variant="warning" size="sm" dot>
                    Sisa {{ matchedVariant.stock }}
                </Badge>
                <Badge v-else variant="danger" size="sm" dot>
                    Stok habis
                </Badge>
            </div>

            <AccountingNumber
                v-if="matchedVariant?.price !== undefined"
                :value="matchedVariant.price"
                :currency="currency"
                bold
                class="text-[14px]"
            />
        </div>
    </div>
</template>
