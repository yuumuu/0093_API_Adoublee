<script setup lang="ts">
import Avatar from '@/components/ui/DataDisplay/Avatar.vue';
import AvatarGroup from '@/components/ui/DataDisplay/AvatarGroup.vue';
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { Check, Search, UserPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

export interface TeamMember {
    id: string | number;
    name: string;
    role?: string;
    avatar?: string;
    status?: 'online' | 'offline' | 'away' | 'busy';
}

const props = withDefaults(
    defineProps<{
        members: TeamMember[];
        modelValue: Array<string | number>;
        maxAvatars?: number;
        placeholder?: string;
        searchPlaceholder?: string;
        multiple?: boolean;
        disabled?: boolean;
    }>(),
    {
        maxAvatars: 3,
        placeholder: 'Pilih anggota',
        searchPlaceholder: 'Cari anggota tim...',
        multiple: true,
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', ids: Array<string | number>): void;
    (e: 'change', members: TeamMember[]): void;
}>();

const open = ref(false);
const query = ref('');
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

const selectedMembers = computed(() =>
    props.members.filter((m) => props.modelValue.includes(m.id)),
);

const selectedAvatarItems = computed(() =>
    selectedMembers.value.map((m) => ({
        name: m.name,
        src: m.avatar,
        status: m.status,
    })),
);

const filteredMembers = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.members;
    return props.members.filter(
        (m) =>
            m.name.toLowerCase().includes(q) ||
            (m.role && m.role.toLowerCase().includes(q)),
    );
});

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: 'bottom',
    align: 'start',
    offset: 6,
});

function close() {
    open.value = false;
    query.value = '';
}

useClickOutside([triggerRef, floatingRef], close, open);
useEscapeKey(close, open);

function toggleOpen() {
    if (props.disabled) return;
    open.value = !open.value;
}

function toggleMember(member: TeamMember) {
    if (props.disabled) return;
    const exists = props.modelValue.includes(member.id);
    let nextIds: Array<string | number>;

    if (props.multiple) {
        nextIds = exists
            ? props.modelValue.filter((id) => id !== member.id)
            : [...props.modelValue, member.id];
    } else {
        nextIds = exists ? [] : [member.id];
        close();
    }

    emit('update:modelValue', nextIds);
    emit('change', props.members.filter((m) => nextIds.includes(m.id)));
}

function clearAll() {
    if (props.disabled) return;
    emit('update:modelValue', []);
    emit('change', []);
}
</script>

<template>
    <span ref="triggerRef" class="inline-flex">
        <button
            type="button"
            :disabled="disabled"
            :aria-expanded="open"
            aria-label="Pilih penanggung jawab"
            class="inline-flex items-center gap-2 rounded-full transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]/40 disabled:opacity-55 disabled:cursor-not-allowed"
            :class="
                selectedMembers.length > 0
                    ? 'p-0.5 pr-2 border border-transparent hover:border-[var(--border-default)] hover:bg-[var(--bg-hover)]'
                    : 'h-7 px-2.5 border border-dashed border-[var(--border-strong)] bg-[var(--bg-surface)] text-[12px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'
            "
            @click.stop="toggleOpen"
        >
            <template v-if="selectedMembers.length > 0">
                <AvatarGroup :items="selectedAvatarItems" :max="maxAvatars" size="xs" />
                <span class="text-[12px] font-medium text-[var(--text-secondary)] font-sans tabular-nums">
                    {{ selectedMembers.length === 1 ? selectedMembers[0].name : `${selectedMembers.length} orang` }}
                </span>
            </template>
            <template v-else>
                <UserPlus class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span>{{ placeholder }}</span>
            </template>
        </button>

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-120 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-if="open"
                    ref="floatingRef"
                    role="dialog"
                    aria-label="Daftar anggota tim"
                    :style="style"
                    class="z-[70] w-64 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-popover overflow-hidden"
                >
                    <div class="p-2 border-b border-[var(--border-subtle)]">
                        <div class="relative">
                            <Search class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                            <input
                                v-model="query"
                                type="text"
                                :placeholder="searchPlaceholder"
                                class="w-full h-8 pl-8 pr-2.5 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-canvas)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-[var(--brand-accent)]"
                            />
                        </div>
                    </div>

                    <ul class="max-h-56 overflow-y-auto p-1 space-y-0.5">
                        <li v-for="member in filteredMembers" :key="member.id">
                            <button
                                type="button"
                                role="option"
                                :aria-selected="modelValue.includes(member.id)"
                                class="w-full flex items-center gap-2.5 px-2 py-1.5 rounded-[var(--radius-xs)] text-left transition"
                                :class="
                                    modelValue.includes(member.id)
                                        ? 'bg-[var(--brand-accent-soft)] text-[var(--text-primary)]'
                                        : 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'
                                "
                                @click.stop="toggleMember(member)"
                            >
                                <Avatar :name="member.name" :src="member.avatar" :status="member.status" size="xs" />
                                <div class="flex-1 min-w-0">
                                    <div class="text-[12.5px] font-medium truncate">{{ member.name }}</div>
                                    <div v-if="member.role" class="text-[11px] text-[var(--text-muted)] truncate">
                                        {{ member.role }}
                                    </div>
                                </div>
                                <Check
                                    v-if="modelValue.includes(member.id)"
                                    class="w-4 h-4 text-[var(--brand-accent)] shrink-0"
                                    aria-hidden="true"
                                />
                            </button>
                        </li>
                        <li v-if="filteredMembers.length === 0" class="px-3 py-4 text-center text-[12px] text-[var(--text-muted)]">
                            Anggota tidak ditemukan.
                        </li>
                    </ul>

                    <div
                        v-if="modelValue.length > 0"
                        class="px-2.5 py-1.5 border-t border-[var(--border-subtle)] bg-[var(--bg-sidebar)] flex justify-end"
                    >
                        <button
                            type="button"
                            class="text-[11.5px] font-medium text-[var(--danger-fg)] hover:underline"
                            @click.stop="clearAll"
                        >
                            Hapus semua
                        </button>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </span>
</template>
