<script setup lang="ts">
import Avatar from '@/components/ui/DataDisplay/Avatar.vue';
import Button from '@/components/ui/Primitives/Button.vue';
import { Send } from 'lucide-vue-next';
import { ref } from 'vue';
import CommentThreadItem, { type CommentItem } from './CommentThreadItem.vue';

const props = withDefaults(
    defineProps<{
        comments: CommentItem[];
        currentUser?: { name: string; role?: string; avatar?: string };
        allowReply?: boolean;
        allowReactions?: boolean;
        allowEdit?: boolean;
        now?: Date | string;
        placeholder?: string;
    }>(),
    {
        allowReply: true,
        allowReactions: true,
        allowEdit: true,
        placeholder: 'Tulis komentar atau catatan diskusi...',
    },
);

const emit = defineEmits<{
    (e: 'add-comment', payload: { content: string; parentId: string | number | null }): void;
    (e: 'toggle-reaction', payload: { commentId: string | number; reactionKey: string }): void;
    (e: 'edit-comment', payload: { commentId: string | number; content: string }): void;
}>();

const draft = ref('');

function formatRelativeTime(raw: string): string {
    const parsed = new Date(raw);
    if (Number.isNaN(parsed.getTime())) {
        return raw;
    }
    const refTime = props.now ? new Date(props.now).getTime() : Date.now();
    const diffSec = Math.max(0, Math.floor((refTime - parsed.getTime()) / 1000));
    if (diffSec < 60) return 'Baru saja';
    const diffMin = Math.floor(diffSec / 60);
    if (diffMin < 60) return `${diffMin} menit lalu`;
    const diffHour = Math.floor(diffMin / 60);
    if (diffHour < 24) return `${diffHour} jam lalu`;
    const diffDay = Math.floor(diffHour / 24);
    if (diffDay < 30) return `${diffDay} hari lalu`;
    return parsed.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

function submitTopLevel() {
    const text = draft.value.trim();
    if (!text) return;
    emit('add-comment', { content: text, parentId: null });
    draft.value = '';
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 space-y-5">
        <div v-if="comments.length > 0" class="space-y-4">
            <CommentThreadItem
                v-for="comment in comments"
                :key="comment.id"
                :comment="comment"
                :depth="0"
                :allow-reply="allowReply"
                :allow-reactions="allowReactions"
                :allow-edit="allowEdit"
                :format-relative-time="formatRelativeTime"
                @reply="(p) => emit('add-comment', { content: p.content, parentId: p.parentId })"
                @toggle-reaction="(p) => emit('toggle-reaction', p)"
                @edit="(p) => emit('edit-comment', p)"
            />
        </div>
        <p v-else class="text-[12.5px] text-[var(--text-muted)] text-center py-4">
            Belum ada komentar. Mulai diskusi di bawah ini.
        </p>

        <!-- New Top-level Comment -->
        <div class="pt-3 border-t border-[var(--border-subtle)] flex items-start gap-2.5">
            <Avatar :name="currentUser?.name ?? 'Pengguna'" :src="currentUser?.avatar" size="sm" class="mt-0.5 shrink-0" />
            <div class="flex-1 min-w-0 space-y-2">
                <textarea
                    v-model="draft"
                    rows="2"
                    :placeholder="placeholder"
                    class="w-full rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-canvas)] px-3 py-2 text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-[var(--brand-accent)] focus:ring-2 focus:ring-[var(--brand-accent)]/20"
                    @keydown.ctrl.enter.prevent="submitTopLevel"
                    @keydown.meta.enter.prevent="submitTopLevel"
                />
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] text-[var(--text-muted)]">Tekan Ctrl+Enter untuk mengirim cepat</span>
                    <Button size="xs" variant="primary" :disabled="!draft.trim()" @click="submitTopLevel">
                        <template #icon-left>
                            <Send class="w-3 h-3" aria-hidden="true" />
                        </template>
                        Kirim Komentar
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
