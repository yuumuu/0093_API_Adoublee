import { ref } from 'vue';

const STORAGE_KEY = 'adoublee_sidebar_collapsed';
const GROUPS_STORAGE_KEY = 'adoublee_sidebar_groups';

export type SidebarGroupMap = Record<string, boolean>;

const DEFAULT_GROUPS: SidebarGroupMap = {
    studio: true,
    finance: true,
    ecommerce: true,
    projects: true,
    booking: true,
    saas: true,
    auth: false,
};

function readInitialState(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }
    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function readInitialGroups(): SidebarGroupMap {
    if (typeof window === 'undefined') {
        return { ...DEFAULT_GROUPS };
    }
    try {
        const raw = window.localStorage.getItem(GROUPS_STORAGE_KEY);
        if (!raw) {
            return { ...DEFAULT_GROUPS };
        }
        const parsed = JSON.parse(raw) as unknown;
        if (parsed && typeof parsed === 'object') {
            return { ...DEFAULT_GROUPS, ...(parsed as SidebarGroupMap) };
        }
    } catch {
        // Abaikan jika localStorage dibatasi atau JSON tidak valid.
    }
    return { ...DEFAULT_GROUPS };
}

const isCollapsed = ref<boolean>(readInitialState());
const openGroups = ref<SidebarGroupMap>(readInitialGroups());

function persist(value: boolean) {
    if (typeof window === 'undefined') {
        return;
    }
    try {
        window.localStorage.setItem(STORAGE_KEY, value ? '1' : '0');
    } catch {
        // Abaikan jika penyimpanan lokal dibatasi browser.
    }
}

function persistGroups(groups: SidebarGroupMap) {
    if (typeof window === 'undefined') {
        return;
    }
    try {
        window.localStorage.setItem(GROUPS_STORAGE_KEY, JSON.stringify(groups));
    } catch {
        // Abaikan jika penyimpanan lokal dibatasi browser.
    }
}

export function useSidebarState() {
    function setCollapsed(value: boolean) {
        isCollapsed.value = value;
        persist(value);
    }

    function toggleSidebar() {
        setCollapsed(!isCollapsed.value);
    }

    function isGroupOpen(key: string): boolean {
        return openGroups.value[key] ?? true;
    }

    function setGroupOpen(key: string, open: boolean) {
        openGroups.value = { ...openGroups.value, [key]: open };
        persistGroups(openGroups.value);
    }

    function toggleGroup(key: string) {
        setGroupOpen(key, !isGroupOpen(key));
    }

    function resetGroups() {
        openGroups.value = { ...DEFAULT_GROUPS };
        persistGroups(openGroups.value);
    }

    return {
        isCollapsed,
        setCollapsed,
        toggleSidebar,
        openGroups,
        isGroupOpen,
        setGroupOpen,
        toggleGroup,
        resetGroups,
    };
}
