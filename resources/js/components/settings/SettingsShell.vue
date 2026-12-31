<script setup lang="ts">
import { Badge } from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    activeTab: 'profile' | 'security' | 'appearance';
    heading: string;
    subheading?: string;
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user ?? null);

const tabs = [
    { key: 'profile' as const, label: 'Profil', href: '/settings/profile' },
    { key: 'security' as const, label: 'Keamanan', href: '/settings/security' },
    { key: 'appearance' as const, label: 'Tampilan', href: '/settings/appearance' },
];

const tabLabel = computed(
    () => tabs.find((t) => t.key === props.activeTab)?.label ?? 'Profil',
);
</script>

<template>
    <AppLayout
        :title="tabLabel"
        icon="settings"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Pengaturan' },
            { label: tabLabel },
        ]"
    >
        <!-- Top Context Strip dengan Tab Pill -->
        <div class="border-b border-[var(--border-default)] bg-[var(--bg-canvas)] px-4 md:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <nav aria-label="Pengaturan" class="inline-flex items-center gap-1 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5">
                <Link
                    v-for="tab in tabs"
                    :key="tab.key"
                    :href="tab.href"
                    class="px-3 py-1 rounded-[var(--radius-sm)] text-[12.5px] font-medium transition"
                    :class="activeTab === tab.key
                        ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-attio-xs border border-[var(--border-default)]'
                        : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)] border border-transparent'"
                >
                    {{ tab.label }}
                </Link>
            </nav>

            <div v-if="user" class="flex flex-wrap items-center gap-2">
                <Badge variant="neutral" size="sm">
                    {{ user.is_admin ? 'Admin' : 'Pengguna' }}
                </Badge>
                <Badge
                    :variant="user.email_verified_at ? 'success' : 'warning'"
                    size="sm"
                    dot
                >
                    {{ user.email_verified_at ? 'Email Terverifikasi' : 'Belum Terverifikasi' }}
                </Badge>
            </div>
        </div>

        <div class="max-w-[920px] mx-auto px-4 md:px-6 py-6 space-y-5">
            <div class="space-y-1">
                <h1 class="text-[18px] font-semibold tracking-tight text-[var(--text-primary)]">
                    {{ heading }}
                </h1>
                <p v-if="subheading" class="text-[12.5px] text-[var(--text-secondary)]">
                    {{ subheading }}
                </p>
            </div>

            <div class="space-y-5">
                <slot />
            </div>
        </div>
    </AppLayout>
</template>
