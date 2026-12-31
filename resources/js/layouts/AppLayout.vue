<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import type { AppIconName } from '@/components/iconRegistry';
import SidebarHelpfulBanner from '@/components/layout/SidebarHelpfulBanner.vue';
import {
    Avatar,
    Badge,
    Breadcrumb,
    Button,
    CommandPalette,
    Drawer,
    Popover,
    Toast,
    Tooltip,
    UiCommandTrigger,
    type BreadcrumbEntry,
    type CommandItem,
} from '@/components/ui/kit';
import { useSidebarState } from '@/composables/useSidebarState';
import { useTheme } from '@/composables/useTheme';
import { useToast } from '@/composables/useToast';
import type { NotificationActivityItem, SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    ChevronDown,
    ClipboardList,
    Code2,
    Cpu,
    FileBarChart2,
    FileUp,
    LayoutDashboard,
    LayoutGrid,
    LogOut,
    Menu,
    Moon,
    PanelLeftClose,
    PanelLeftOpen,
    Search,
    Settings,
    Share2,
    SlidersHorizontal,
    Sun,
    Users,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface BreadcrumbInput {
    label: string;
    href?: string;
}

const props = withDefaults(
    defineProps<{
        title?: string;
        icon?: AppIconName;
        breadcrumbs?: BreadcrumbInput[];
    }>(),
    {
        title: 'Adoublee',
        icon: 'dashboard',
        breadcrumbs: () => [],
    },
);

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user ?? null);
const appName = computed(() => (page.props.name as string) || 'Adoublee');
const isAdmin = computed(() => Boolean(user.value?.is_admin));

const notificationSummary = computed(() => page.props.notifications ?? { active_count: 0, recent: [] });
const activeNotifCount = computed(() => notificationSummary.value.active_count ?? 0);
const recentNotifications = computed<NotificationActivityItem[]>(() => notificationSummary.value.recent ?? []);

const { theme, toggleTheme } = useTheme();
const { isCollapsed, toggleSidebar } = useSidebarState();
const toast = useToast();

const mobileMenuOpen = ref(false);
const commandOpen = ref(false);
const pendingGKey = ref(false);
let gKeyTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => page.props.flash?.success,
    (msg) => {
        if (msg) toast.success('Berhasil', msg);
    },
    { immediate: true },
);

watch(
    () => page.props.flash?.error,
    (msg) => {
        if (msg) toast.error('Terjadi Kesalahan', msg);
    },
    { immediate: true },
);

const resolvedBreadcrumbs = computed<BreadcrumbEntry[]>(() => {
    if (props.breadcrumbs && props.breadcrumbs.length > 0) {
        return props.breadcrumbs;
    }
    return [{ label: props.title }];
});

interface NavEntry {
    label: string;
    href: string;
    prefix: string;
    icon: AppIconName;
    shortcut?: string;
}

const mainNavItems: NavEntry[] = [
    { label: 'Dashboard', href: '/dashboard', prefix: '/dashboard', icon: 'dashboard', shortcut: 'D' },
    { label: 'Sources', href: '/sources', prefix: '/sources', icon: 'empty-folder', shortcut: 'S' },
    { label: 'Configs', href: '/configs', prefix: '/configs', icon: 'settings', shortcut: 'C' },
    { label: 'Analyses', href: '/analyses', prefix: '/analyses', icon: 'scan', shortcut: 'A' },
    { label: 'Reports', href: '/reports', prefix: '/reports', icon: 'report', shortcut: 'R' },
    { label: 'Shares', href: '/shares', prefix: '/shares', icon: 'key', shortcut: 'H' },
];

const adminNavItems: NavEntry[] = [
    { label: 'Pengguna', href: '/admin/users', prefix: '/admin/users', icon: 'audit' },
    { label: 'Resource Global', href: '/admin/resources', prefix: '/admin/resources', icon: 'kanban' },
    { label: 'Audit Logs', href: '/admin/audit-logs', prefix: '/admin/audit-logs', icon: 'lock' },
];

function isActiveUrl(prefix: string): boolean {
    const clean = (page.url || '/').split('?')[0] || '/';
    return clean === prefix || clean.startsWith(`${prefix}/`);
}

const commandItems = computed<CommandItem[]>(() => {
    const items: CommandItem[] = [
        { id: 'nav-dashboard', label: 'Dashboard', group: 'Menu Utama', icon: LayoutDashboard, shortcut: ['G', 'D'], href: '/dashboard', keywords: ['beranda', 'ringkasan', 'kpi'] },
        { id: 'nav-sources', label: 'Sources (Sumber Data)', group: 'Menu Utama', icon: FileUp, shortcut: ['G', 'S'], href: '/sources', keywords: ['unggah', 'csv', 'xlsx', 'sheets'] },
        { id: 'nav-configs', label: 'Configs (Konfigurasi)', group: 'Menu Utama', icon: SlidersHorizontal, shortcut: ['G', 'C'], href: '/configs', keywords: ['kolom', 'normalisasi'] },
        { id: 'nav-analyses', label: 'Analyses (Deteksi Duplikat)', group: 'Menu Utama', icon: Cpu, shortcut: ['G', 'A'], href: '/analyses', keywords: ['analisis', 'job', 'ai', 'gemini'] },
        { id: 'nav-reports', label: 'Reports (Laporan)', group: 'Menu Utama', icon: FileBarChart2, shortcut: ['G', 'R'], href: '/reports', keywords: ['laporan', 'ekspor', 'csv'] },
        { id: 'nav-shares', label: 'Shares (Tautan Publik)', group: 'Menu Utama', icon: Share2, shortcut: ['G', 'H'], href: '/shares', keywords: ['bagikan', 'token', 'publik'] },
    ];

    if (isAdmin.value) {
        items.push(
            { id: 'adm-users', label: 'Admin · Pengguna', group: 'Administrasi', icon: Users, href: '/admin/users' },
            { id: 'adm-resources', label: 'Admin · Resource Global', group: 'Administrasi', icon: LayoutGrid, href: '/admin/resources' },
            { id: 'adm-audit', label: 'Admin · Audit Logs', group: 'Administrasi', icon: ClipboardList, href: '/admin/audit-logs' },
        );
    }

    items.push(
        {
            id: 'acc-settings',
            label: 'Pengaturan Akun & Keamanan',
            group: 'Akun',
            icon: Settings,
            keywords: ['profil', 'password', '2fa', 'passkey', 'tampilan', 'tema'],
            href: '/settings/profile',
        },
        {
            id: 'util-api',
            label: 'Status API',
            group: 'Utilitas',
            icon: Code2,
            action: () => {
                window.open('/api/v1', '_blank', 'noopener');
            },
        },
        {
            id: 'util-theme',
            label: theme.value === 'dark' ? 'Pindah ke Mode Terang' : 'Pindah ke Mode Gelap',
            group: 'Tampilan',
            icon: theme.value === 'dark' ? Sun : Moon,
            action: toggleTheme,
        },
        {
            id: 'util-sidebar',
            label: isCollapsed.value ? 'Perluas Sidebar' : 'Lipat Sidebar',
            group: 'Tampilan',
            icon: isCollapsed.value ? PanelLeftOpen : PanelLeftClose,
            shortcut: ['Ctrl', 'B'],
            action: toggleSidebar,
        },
    );

    return items;
});

function logout() {
    try {
        window.sessionStorage.removeItem('adoublee_sidebar_banner_dismissed');
    } catch {
        // Abaikan error sessionStorage.
    }
    router.post('/logout');
}

function statusDotClass(status: NotificationActivityItem['status']): string {
    if (status === 'done') return 'bg-emerald-500';
    if (status === 'failed') return 'bg-rose-500';
    if (status === 'processing') return 'bg-[var(--amber-accent)]';
    return 'bg-slate-400';
}

function statusLabel(status: NotificationActivityItem['status']): string {
    if (status === 'done') return 'Selesai';
    if (status === 'failed') return 'Gagal';
    if (status === 'processing') return 'Diproses';
    return 'Antre';
}

function formatNotifTime(iso: string | null): string {
    if (!iso) return '';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    }).format(d);
}

function openActivity(item: NotificationActivityItem, close: () => void) {
    close();
    if (item.report_id && item.status === 'done') {
        router.visit(`/reports/${item.report_id}`);
    } else {
        router.visit(`/analyses/${item.id}`);
    }
}

function onKeydown(event: KeyboardEvent) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'b') {
        event.preventDefault();
        toggleSidebar();
        return;
    }

    const activeTag = document.activeElement?.tagName;
    if (activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT') return;
    if (event.metaKey || event.ctrlKey || event.altKey) return;

    const key = event.key.toLowerCase();
    if (pendingGKey.value) {
        pendingGKey.value = false;
        if (gKeyTimer) clearTimeout(gKeyTimer);
        if (key === 'd') router.visit('/dashboard');
        else if (key === 's') router.visit('/sources');
        else if (key === 'c') router.visit('/configs');
        else if (key === 'a') router.visit('/analyses');
        else if (key === 'r') router.visit('/reports');
        else if (key === 'h') router.visit('/shares');
        return;
    }

    if (key === 'g') {
        pendingGKey.value = true;
        gKeyTimer = setTimeout(() => {
            pendingGKey.value = false;
        }, 1200);
    }
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    if (gKeyTimer) clearTimeout(gKeyTimer);
});
</script>

<template>
    <div class="min-h-screen flex bg-[var(--bg-canvas)] text-[var(--text-primary)]">
        <!-- Sidebar Desktop (> 700px) — Persis style kas-sekolah -->
        <aside
            class="hidden min-[701px]:flex sticky top-0 h-screen shrink-0 flex-col overflow-hidden border-r border-[var(--border-default)] bg-[var(--bg-sidebar)] select-none transition-[width] duration-200 no-print"
            :class="isCollapsed ? 'w-[60px]' : 'w-[236px]'"
        >
            <!-- Zona Atas (Tetap) -->
            <div class="shrink-0 p-2.5 space-y-2 border-b border-[var(--border-subtle)]">
                <div class="flex items-center gap-2" :class="isCollapsed ? 'justify-center' : 'justify-between px-1'">
                    <Link href="/dashboard" class="flex items-center gap-2 min-w-0" :title="appName">
                        <img
                            src="/favicon.svg"
                            :alt="appName"
                            width="24"
                            height="24"
                            class="w-6 h-6 rounded object-contain shrink-0"
                        />
                        <div v-if="!isCollapsed" class="min-w-0 leading-tight">
                            <div class="truncate text-[13px] font-semibold text-[var(--text-primary)]">
                                {{ appName }}
                            </div>
                            <div class="truncate text-[10.5px] text-[var(--text-muted)]">
                                Pencari Data Ganda
                            </div>
                        </div>
                    </Link>

                    <Tooltip v-if="!isCollapsed" text="Lipat sidebar" :keys="['Ctrl', 'B']" placement="right">
                        <button
                            type="button"
                            aria-label="Lipat sidebar"
                            class="w-7 h-7 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition shrink-0"
                            @click="toggleSidebar"
                        >
                            <PanelLeftClose class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </Tooltip>
                </div>

                <UiCommandTrigger
                    v-if="!isCollapsed"
                    placeholder="Cari menu / aksi..."
                    :keys="['Ctrl', 'K']"
                    @trigger="commandOpen = true"
                />
                <div v-else class="flex flex-col items-center gap-1.5">
                    <Tooltip text="Perluas sidebar" :keys="['Ctrl', 'B']" placement="right">
                        <button
                            type="button"
                            aria-label="Perluas sidebar"
                            class="w-9 h-8 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                            @click="toggleSidebar"
                        >
                            <PanelLeftOpen class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </Tooltip>
                    <Tooltip text="Cari menu atau aksi" :keys="['Ctrl', 'K']" placement="right">
                        <button
                            type="button"
                            aria-label="Cari cepat"
                            class="w-9 h-8 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center text-[var(--text-muted)] hover:border-[var(--border-strong)] hover:text-[var(--text-primary)] transition"
                            @click="commandOpen = true"
                        >
                            <Search class="w-3.5 h-3.5" aria-hidden="true" />
                        </button>
                    </Tooltip>
                </div>
            </div>

            <!-- Zona Tengah (Scroll Independen) -->
            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-2.5 space-y-3.5">
                <!-- Menu Utama -->
                <div>
                    <div
                        v-if="!isCollapsed"
                        class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]"
                    >
                        <ChevronDown class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span>Menu Utama</span>
                    </div>
                    <nav class="flex flex-col gap-0.5">
                        <template v-for="item in mainNavItems" :key="item.href">
                            <Tooltip
                                v-if="isCollapsed"
                                :text="item.label"
                                :keys="item.shortcut ? ['G', item.shortcut] : []"
                                placement="right"
                            >
                                <Link
                                    :href="item.href"
                                    :aria-label="item.label"
                                    class="w-9 h-9 mx-auto grid place-items-center rounded-md transition"
                                    :class="isActiveUrl(item.prefix)
                                        ? 'bg-[var(--bg-active)] text-[var(--text-primary)]'
                                        : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                                >
                                    <AppIcon :name="item.icon" :size="18" />
                                </Link>
                            </Tooltip>
                            <Link
                                v-else
                                :href="item.href"
                                class="flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition"
                                :class="isActiveUrl(item.prefix)
                                    ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                                    : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                            >
                                <AppIcon :name="item.icon" :size="17" />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                        </template>
                    </nav>
                </div>

                <!-- Administrasi (Khusus Admin) -->
                <div v-if="isAdmin">
                    <div
                        v-if="!isCollapsed"
                        class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]"
                    >
                        <ChevronDown class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span>Administrasi</span>
                    </div>
                    <div v-else class="mx-2 my-1 border-t border-[var(--border-subtle)]" />
                    <nav class="flex flex-col gap-0.5">
                        <template v-for="item in adminNavItems" :key="item.href">
                            <Tooltip v-if="isCollapsed" :text="item.label" placement="right">
                                <Link
                                    :href="item.href"
                                    :aria-label="item.label"
                                    class="w-9 h-9 mx-auto grid place-items-center rounded-md transition"
                                    :class="isActiveUrl(item.prefix)
                                        ? 'bg-[var(--bg-active)] text-[var(--text-primary)]'
                                        : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                                >
                                    <AppIcon :name="item.icon" :size="18" />
                                </Link>
                            </Tooltip>
                            <Link
                                v-else
                                :href="item.href"
                                class="flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition"
                                :class="isActiveUrl(item.prefix)
                                    ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                                    : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                            >
                                <AppIcon :name="item.icon" :size="17" />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                        </template>
                    </nav>
                </div>
            </div>

            <!-- Zona Bawah (Tetap): Banner Acak + Kartu Profil + Keluar -->
            <div class="shrink-0 p-2.5 border-t border-[var(--border-default)] space-y-2">
                <SidebarHelpfulBanner v-if="!isCollapsed" @open-command="commandOpen = true" />

                <div v-if="!isCollapsed && user" class="flex items-center justify-between gap-1.5">
                    <Link
                        href="/settings/profile"
                        class="flex-1 min-w-0 flex items-center gap-2 rounded-md px-1.5 py-1 transition"
                        :class="isActiveUrl('/settings') ? 'bg-[var(--bg-active)]' : 'hover:bg-[var(--bg-hover)]'"
                        title="Profil & Pengaturan Akun"
                    >
                        <Avatar :name="user.name" size="sm" status="online" />
                        <div class="min-w-0">
                            <div class="truncate text-[12.5px] font-semibold leading-tight text-[var(--text-primary)]">
                                {{ user.name }}
                            </div>
                            <div class="text-[11px] text-[var(--text-muted)] truncate">
                                {{ user.is_admin ? 'Administrator' : 'Pengguna' }}
                            </div>
                        </div>
                    </Link>
                    <Tooltip text="Keluar dari akun" placement="top">
                        <Button size="icon" variant="ghost" class="!h-7 !w-7 shrink-0" aria-label="Keluar" @click="logout">
                            <LogOut class="w-3.5 h-3.5" aria-hidden="true" />
                        </Button>
                    </Tooltip>
                </div>

                <div v-else-if="user" class="flex flex-col items-center gap-1.5">
                    <Tooltip text="Pengaturan Akun" placement="right">
                        <Link
                            href="/settings/profile"
                            aria-label="Pengaturan Akun"
                            class="rounded-full transition"
                            :class="isActiveUrl('/settings') ? 'ring-2 ring-[var(--brand-accent)]/40' : 'hover:ring-2 hover:ring-[var(--brand-accent)]/30'"
                        >
                            <Avatar :name="user.name" size="sm" status="online" />
                        </Link>
                    </Tooltip>
                    <Tooltip text="Keluar" placement="right">
                        <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Keluar" @click="logout">
                            <LogOut class="w-3.5 h-3.5" aria-hidden="true" />
                        </Button>
                    </Tooltip>
                </div>
            </div>
        </aside>

        <!-- Drawer Navigasi Mobile (<= 700px) -->
        <Drawer
            :open="mobileMenuOpen"
            side="left"
            size="sm"
            :title="appName"
            class="min-[701px]:hidden no-print"
            @close="mobileMenuOpen = false"
        >
            <div class="space-y-4">
                <div>
                    <div class="px-3 pb-1 text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide">
                        Menu Utama
                    </div>
                    <nav class="flex flex-col gap-0.5">
                        <Link
                            v-for="item in mainNavItems"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium hover:bg-[var(--bg-hover)]"
                            :class="isActiveUrl(item.prefix) ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold' : 'text-[var(--text-secondary)]'"
                            @click="mobileMenuOpen = false"
                        >
                            <AppIcon :name="item.icon" :size="18" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </nav>
                </div>

                <div v-if="isAdmin">
                    <div class="px-3 pb-1 text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide">
                        Administrasi
                    </div>
                    <nav class="flex flex-col gap-0.5">
                        <Link
                            v-for="item in adminNavItems"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium hover:bg-[var(--bg-hover)]"
                            :class="isActiveUrl(item.prefix) ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold' : 'text-[var(--text-secondary)]'"
                            @click="mobileMenuOpen = false"
                        >
                            <AppIcon :name="item.icon" :size="18" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </nav>
                </div>
            </div>

            <template #footer>
                <div class="w-full space-y-2">
                    <Link href="/settings/profile" class="block" @click="mobileMenuOpen = false">
                        <Button variant="secondary" block>
                            <template #icon-left><Settings class="w-4 h-4" aria-hidden="true" /></template>
                            Pengaturan Akun
                        </Button>
                    </Link>
                    <Button variant="ghost" block @click="logout">
                        <template #icon-left><LogOut class="w-4 h-4" aria-hidden="true" /></template>
                        Keluar
                    </Button>
                </div>
            </template>
        </Drawer>

        <!-- Area Konten Utama -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Header Tipis (44px) persis kas-sekolah -->
            <header class="sticky top-0 z-20 h-[44px] flex items-center justify-between gap-2 px-4 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] no-print">
                <div class="flex items-center gap-2 min-w-0">
                    <Button
                        size="icon"
                        variant="secondary"
                        class="min-[701px]:hidden !h-8 !w-8 shrink-0"
                        aria-label="Buka menu navigasi"
                        @click="mobileMenuOpen = true"
                    >
                        <Menu class="w-4 h-4" aria-hidden="true" />
                    </Button>
                    <AppIcon :name="icon" :size="16" class="shrink-0" />
                    <Breadcrumb :items="resolvedBreadcrumbs" class="min-w-0" />
                    <Badge v-if="isAdmin" variant="brand" size="sm" class="shrink-0 hidden sm:inline-flex">
                        Admin
                    </Badge>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <Tooltip text="Cari menu atau aksi" :keys="['Ctrl', 'K']" placement="bottom">
                        <Button
                            size="icon"
                            variant="ghost"
                            class="!h-8 !w-8 min-[701px]:hidden"
                            aria-label="Cari menu atau aksi"
                            @click="commandOpen = true"
                        >
                            <Search class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </Tooltip>

                    <!-- Popover Aktivitas Terbaru -->
                    <Popover placement="bottom" align="end" :offset="6">
                        <template #trigger>
                            <button
                                type="button"
                                aria-label="Aktivitas Analisis Terbaru"
                                class="relative h-8 w-8 rounded-[var(--radius-sm)] inline-flex items-center justify-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                            >
                                <Bell class="w-4 h-4" aria-hidden="true" />
                                <span
                                    v-if="activeNotifCount > 0"
                                    class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-[var(--amber-accent)] text-[#1b1d21] text-[10px] font-semibold font-sans tabular-nums inline-flex items-center justify-center leading-none"
                                >
                                    {{ activeNotifCount > 99 ? '99+' : activeNotifCount }}
                                </span>
                            </button>
                        </template>

                        <template #default="{ close }">
                            <div class="w-[310px] max-w-[90vw]">
                                <div class="flex items-center justify-between gap-2 px-2.5 py-2 border-b border-[var(--border-subtle)]">
                                    <span class="text-[12.5px] font-semibold text-[var(--text-primary)]">
                                        Aktivitas Analisis
                                    </span>
                                    <Link
                                        href="/analyses"
                                        class="text-[11px] font-medium text-[var(--link-fg)] hover:underline"
                                        @click="close"
                                    >
                                        Lihat semua
                                    </Link>
                                </div>

                                <div v-if="recentNotifications.length === 0" class="px-3 py-6 text-center text-[12px] text-[var(--text-muted)]">
                                    Belum ada aktivitas analisis terbaru.
                                </div>
                                <div v-else class="divide-y divide-[var(--border-subtle)] max-h-[280px] overflow-y-auto">
                                    <button
                                        v-for="item in recentNotifications"
                                        :key="item.id"
                                        type="button"
                                        class="w-full px-2.5 py-2 text-left flex items-start gap-2.5 hover:bg-[var(--bg-hover)] transition"
                                        @click="openActivity(item, close)"
                                    >
                                        <span class="mt-1.5 w-2 h-2 rounded-full shrink-0" :class="statusDotClass(item.status)" />
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-medium text-[var(--text-primary)] truncate">
                                                {{ item.label }}
                                            </div>
                                            <div class="text-[11px] text-[var(--text-muted)] flex flex-wrap items-center gap-1.5">
                                                <span>{{ statusLabel(item.status) }}</span>
                                                <span
                                                    v-if="item.status === 'done' && item.ai_status === 'failed'"
                                                    class="inline-flex items-center px-1.5 py-0 rounded bg-rose-500/10 text-rose-600 dark:text-rose-400 text-[10px] font-semibold"
                                                >
                                                    AI Gagal
                                                </span>
                                                <span
                                                    v-else-if="item.status === 'done' && item.ai_status === 'quota_exceeded'"
                                                    class="inline-flex items-center px-1.5 py-0 rounded bg-[var(--amber-soft)] text-[var(--amber-fg)] text-[10px] font-semibold"
                                                >
                                                    Kuota AI
                                                </span>
                                                <span v-if="item.source_name" class="truncate">&middot; {{ item.source_name }}</span>
                                            </div>
                                            <div class="text-[10.5px] text-[var(--text-muted)] tabular-nums mt-0.5">
                                                {{ formatNotifTime(item.created_at) }}
                                            </div>
                                        </div>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </Popover>

                    <Tooltip text="Status API" placement="bottom">
                        <a
                            href="/api/v1"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Status API"
                            class="h-8 w-8 rounded-[var(--radius-sm)] inline-flex items-center justify-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                        >
                            <Code2 class="w-4 h-4" aria-hidden="true" />
                        </a>
                    </Tooltip>

                    <Tooltip :text="theme === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'" placement="bottom">
                        <Button
                            size="icon"
                            variant="ghost"
                            class="!h-8 !w-8"
                            aria-label="Ganti tema"
                            @click="toggleTheme"
                        >
                            <Sun v-if="theme === 'dark'" class="w-4 h-4" aria-hidden="true" />
                            <Moon v-else class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </Tooltip>
                </div>
            </header>

            <!-- Konten Halaman Full-Width Fluid -->
            <main class="flex-1 min-w-0">
                <slot />
            </main>
        </div>

        <CommandPalette
            v-model:open="commandOpen"
            :items="commandItems"
            placeholder="Ketik nama menu, fitur, atau perintah..."
        />

        <Toast />
    </div>
</template>
