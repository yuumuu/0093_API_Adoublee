<script setup lang="ts">
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import AlertDialog from '@/components/ui/Overlays/AlertDialog.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import CopyButton from '@/components/ui/Primitives/CopyButton.vue';
import { CalendarClock, Eye, EyeOff, KeyRound, RefreshCw, Trash2 } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

export interface ApiKeyInfo {
    id: string | number;
    name: string;
    token: string;
    prefix?: string;
    expiresAt?: string;
    expired?: boolean;
    lastUsedAt?: string;
    scopes?: string[];
}

const props = withDefaults(
    defineProps<{
        apiKey: ApiKeyInfo;
        revealDuration?: number;
        loading?: boolean;
        disabled?: boolean;
    }>(),
    {
        revealDuration: 10000,
        loading: false,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'regenerate', id: string | number): void;
    (e: 'revoke', id: string | number): void;
}>();

const revealed = ref(false);
const confirmAction = ref<'regenerate' | 'revoke' | null>(null);
let revealTimer: ReturnType<typeof setTimeout> | null = null;

function clearRevealTimer() {
    if (revealTimer !== null) {
        clearTimeout(revealTimer);
        revealTimer = null;
    }
}

function toggleReveal() {
    if (revealed.value) {
        revealed.value = false;
        clearRevealTimer();
        return;
    }
    revealed.value = true;
    clearRevealTimer();
    revealTimer = setTimeout(() => {
        revealed.value = false;
        revealTimer = null;
    }, props.revealDuration);
}

onBeforeUnmount(clearRevealTimer);

const maskedToken = computed(() => {
    const raw = props.apiKey.token;
    const prefix = props.apiKey.prefix ?? (raw.length > 8 ? raw.slice(0, 8) : raw.slice(0, 2));
    const tail = raw.length > 4 ? raw.slice(-4) : '';
    return `${prefix}••••••••${tail}`;
});

function handleConfirmAction() {
    const action = confirmAction.value;
    confirmAction.value = null;
    if (action === 'regenerate') {
        revealed.value = false;
        clearRevealTimer();
        emit('regenerate', props.apiKey.id);
    } else if (action === 'revoke') {
        emit('revoke', props.apiKey.id);
    }
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 space-y-3.5 shadow-attio-xs">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] grid place-items-center shrink-0">
                    <KeyRound class="w-4 h-4 text-[var(--brand-accent)]" aria-hidden="true" />
                </span>
                <div class="min-w-0">
                    <h3 class="text-[13.5px] font-semibold text-[var(--text-primary)] truncate">
                        {{ apiKey.name }}
                    </h3>
                    <p v-if="apiKey.lastUsedAt" class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                        Terakhir dipakai: {{ apiKey.lastUsedAt }}
                    </p>
                </div>
            </div>

            <Badge
                v-if="apiKey.expired"
                variant="danger"
                size="sm"
                dot
            >
                Kedaluwarsa
            </Badge>
            <Badge
                v-else-if="apiKey.expiresAt"
                variant="info"
                size="sm"
                class="tabular-nums"
            >
                <CalendarClock class="w-3 h-3 shrink-0" aria-hidden="true" />
                <span>Berlaku s.d. {{ apiKey.expiresAt }}</span>
            </Badge>
        </div>

        <!-- Token Display Row -->
        <div class="flex flex-wrap items-center gap-2 rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-subtle)] px-3 py-2">
            <span
                data-api-token
                class="flex-1 min-w-0 text-[13px] font-medium text-[var(--text-primary)] font-sans tabular-nums truncate select-all"
            >
                {{ revealed ? apiKey.token : maskedToken }}
            </span>

            <button
                type="button"
                :aria-label="revealed ? 'Sembunyikan token' : 'Tampilkan token'"
                class="w-7 h-7 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-active)] hover:text-[var(--text-primary)] transition"
                @click="toggleReveal"
            >
                <EyeOff v-if="revealed" class="w-3.5 h-3.5" aria-hidden="true" />
                <Eye v-else class="w-3.5 h-3.5" aria-hidden="true" />
            </button>

            <CopyButton
                :text="apiKey.token"
                size="xs"
                variant="outline"
                tooltip="Salin token API"
            />
        </div>

        <!-- Scopes & Actions -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <div class="flex flex-wrap items-center gap-1.5">
                <Badge
                    v-for="scope in apiKey.scopes ?? []"
                    :key="scope"
                    variant="neutral"
                    size="sm"
                >
                    {{ scope }}
                </Badge>
            </div>

            <div class="flex items-center gap-2 ml-auto">
                <Button
                    size="xs"
                    variant="outline"
                    :loading="loading"
                    :disabled="disabled"
                    @click="confirmAction = 'regenerate'"
                >
                    <template #icon-left>
                        <RefreshCw class="w-3 h-3" aria-hidden="true" />
                    </template>
                    Buat Ulang
                </Button>
                <Button
                    size="xs"
                    variant="danger"
                    :disabled="disabled || loading"
                    @click="confirmAction = 'revoke'"
                >
                    <template #icon-left>
                        <Trash2 class="w-3 h-3" aria-hidden="true" />
                    </template>
                    Cabut Token
                </Button>
            </div>
        </div>

        <AlertDialog
            :open="confirmAction !== null"
            :title="confirmAction === 'regenerate' ? 'Buat Ulang Token API?' : 'Cabut Token API?'"
            :description="
                confirmAction === 'regenerate'
                    ? 'Token lama akan langsung tidak berlaku setelah token baru dibuat. Pastikan memperbarui aplikasi yang terhubung.'
                    : 'Token ini akan dicabut permanen dan semua permintaan API menggunakan token ini akan ditolak.'
            "
            :confirm-label="confirmAction === 'regenerate' ? 'Ya, Buat Ulang' : 'Ya, Cabut Token'"
            @cancel="confirmAction = null"
            @confirm="handleConfirmAction"
        />
    </div>
</template>
