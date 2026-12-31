<script setup lang="ts">
import Avatar from '@/components/ui/DataDisplay/Avatar.vue';
import Badge from '@/components/ui/DataDisplay/Badge.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import {
    CheckCircle2,
    Flame,
    Heart,
    MessageSquare,
    Pencil,
    Send,
    SmilePlus,
    ThumbsUp,
} from 'lucide-vue-next';
import { ref, type Component } from 'vue';

defineOptions({ name: 'CommentThreadItem' });

export interface CommentReaction {
    key: string;
    label?: string;
    count: number;
    reacted?: boolean;
}

export interface CommentItem {
    id: string | number;
    author: {
        name: string;
        role?: string;
        avatar?: string;
    };
    content: string;
    createdAt: string;
    edited?: boolean;
    reactions?: CommentReaction[];
    replies?: CommentItem[];
}

const REACTION_CATALOG: Array<{ key: string; label: string; icon: Component }> = [
    { key: 'like', label: 'Suka', icon: ThumbsUp },
    { key: 'heart', label: 'Apresiasi', icon: Heart },
    { key: 'done', label: 'Setuju', icon: CheckCircle2 },
    { key: 'fire', label: 'Mantap', icon: Flame },
];

const props = withDefaults(
    defineProps<{
        comment: CommentItem;
        depth: number;
        allowReply: boolean;
        allowReactions: boolean;
        allowEdit: boolean;
        formatRelativeTime: (raw: string) => string;
    }>(),
    {
        depth: 0,
    },
);

const emit = defineEmits<{
    (e: 'reply', payload: { parentId: string | number; content: string }): void;
    (e: 'toggle-reaction', payload: { commentId: string | number; reactionKey: string }): void;
    (e: 'edit', payload: { commentId: string | number; content: string }): void;
}>();

const replying = ref(false);
const replyText = ref('');
const editing = ref(false);
const editText = ref('');
const reactionPickerOpen = ref(false);

function iconForReaction(key: string): Component {
    return REACTION_CATALOG.find((r) => r.key === key)?.icon ?? ThumbsUp;
}

function submitReply() {
    const text = replyText.value.trim();
    if (!text) return;
    emit('reply', { parentId: props.comment.id, content: text });
    replyText.value = '';
    replying.value = false;
}

function startEdit() {
    editText.value = props.comment.content;
    editing.value = true;
}

function submitEdit() {
    const text = editText.value.trim();
    if (!text) return;
    emit('edit', { commentId: props.comment.id, content: text });
    editing.value = false;
}

function pickReaction(key: string) {
    emit('toggle-reaction', { commentId: props.comment.id, reactionKey: key });
    reactionPickerOpen.value = false;
}
</script>

<template>
    <div class="relative">
        <div class="flex items-start gap-2.5">
            <Avatar
                :name="comment.author.name"
                :src="comment.author.avatar"
                size="sm"
                class="mt-0.5 shrink-0"
            />

            <div class="flex-1 min-w-0 space-y-1.5">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span class="text-[13px] font-semibold text-[var(--text-primary)]">
                        {{ comment.author.name }}
                    </span>
                    <Badge v-if="comment.author.role" variant="neutral" size="sm">
                        {{ comment.author.role }}
                    </Badge>
                    <time class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                        {{ formatRelativeTime(comment.createdAt) }}
                    </time>
                    <span v-if="comment.edited" class="text-[11px] italic text-[var(--text-muted)]">
                        (diedit)
                    </span>
                </div>

                <!-- Content / Inline Edit -->
                <div v-if="editing" class="space-y-2">
                    <textarea
                        v-model="editText"
                        rows="2"
                        class="w-full rounded-[var(--radius-sm)] border border-[var(--brand-accent)] bg-[var(--bg-canvas)] px-2.5 py-1.5 text-[12.5px] text-[var(--text-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--brand-accent)]/20"
                    />
                    <div class="flex items-center gap-1.5">
                        <Button size="xs" variant="primary" :disabled="!editText.trim()" @click="submitEdit">Simpan</Button>
                        <Button size="xs" variant="ghost" @click="editing = false">Batal</Button>
                    </div>
                </div>
                <p v-else class="text-[13px] text-[var(--text-primary)] leading-relaxed whitespace-pre-wrap">
                    {{ comment.content }}
                </p>

                <!-- Reactions & Actions -->
                <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                    <template v-if="allowReactions">
                        <button
                            v-for="reaction in comment.reactions ?? []"
                            :key="reaction.key"
                            type="button"
                            :aria-pressed="Boolean(reaction.reacted)"
                            class="inline-flex items-center gap-1 h-6 px-2 rounded-full border text-[11.5px] font-medium font-sans tabular-nums transition"
                            :class="
                                reaction.reacted
                                    ? 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)]'
                                    : 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]'
                            "
                            @click="emit('toggle-reaction', { commentId: comment.id, reactionKey: reaction.key })"
                        >
                            <component :is="iconForReaction(reaction.key)" class="w-3 h-3 shrink-0" aria-hidden="true" />
                            <span>{{ reaction.count }}</span>
                        </button>

                        <button
                            type="button"
                            aria-label="Tambah reaksi"
                            class="inline-flex items-center justify-center w-6 h-6 rounded-full border border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                            @click="reactionPickerOpen = !reactionPickerOpen"
                        >
                            <SmilePlus class="w-3.5 h-3.5" aria-hidden="true" />
                        </button>

                        <div
                            v-if="reactionPickerOpen"
                            class="inline-flex items-center gap-0.5 rounded-full border border-[var(--border-default)] bg-[var(--bg-surface)] px-1 py-0.5 shadow-attio-sm"
                        >
                            <button
                                v-for="opt in REACTION_CATALOG"
                                :key="opt.key"
                                type="button"
                                :title="opt.label"
                                :aria-label="opt.label"
                                class="w-6 h-6 rounded-full grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--brand-accent-soft)] hover:text-[var(--link-fg)] transition"
                                @click="pickReaction(opt.key)"
                            >
                                <component :is="opt.icon" class="w-3.5 h-3.5" aria-hidden="true" />
                            </button>
                        </div>
                    </template>

                    <button
                        v-if="allowReply"
                        type="button"
                        class="inline-flex items-center gap-1 h-6 px-2 rounded-[var(--radius-xs)] text-[11.5px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                        @click="replying = !replying"
                    >
                        <MessageSquare class="w-3 h-3 shrink-0" aria-hidden="true" />
                        <span>Balas</span>
                    </button>

                    <button
                        v-if="allowEdit && !editing"
                        type="button"
                        class="inline-flex items-center gap-1 h-6 px-2 rounded-[var(--radius-xs)] text-[11.5px] font-medium text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                        @click="startEdit"
                    >
                        <Pencil class="w-3 h-3 shrink-0" aria-hidden="true" />
                        <span>Edit</span>
                    </button>
                </div>

                <!-- Inline Reply Composer -->
                <div v-if="replying" class="pt-2 flex items-start gap-2">
                    <input
                        v-model="replyText"
                        type="text"
                        placeholder="Tulis balasan..."
                        class="flex-1 min-w-0 h-8 px-2.5 rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-canvas)] text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-[var(--brand-accent)]"
                        @keydown.enter.prevent="submitReply"
                        @keydown.escape.prevent="replying = false"
                    />
                    <Button size="xs" variant="primary" :disabled="!replyText.trim()" @click="submitReply">
                        <template #icon-left>
                            <Send class="w-3 h-3" aria-hidden="true" />
                        </template>
                        Kirim
                    </Button>
                </div>

                <!-- Nested Replies -->
                <div
                    v-if="comment.replies?.length"
                    class="mt-3 pl-4 border-l-2 border-[var(--border-subtle)] space-y-3.5"
                >
                    <CommentThreadItem
                        v-for="reply in comment.replies"
                        :key="reply.id"
                        :comment="reply"
                        :depth="depth + 1"
                        :allow-reply="allowReply"
                        :allow-reactions="allowReactions"
                        :allow-edit="allowEdit"
                        :format-relative-time="formatRelativeTime"
                        @reply="emit('reply', $event)"
                        @toggle-reaction="emit('toggle-reaction', $event)"
                        @edit="emit('edit', $event)"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
