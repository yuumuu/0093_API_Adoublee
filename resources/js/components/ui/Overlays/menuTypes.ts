import type { Component } from 'vue';

export interface MenuItem {
    key: string;
    label?: string;
    type?: 'item' | 'separator' | 'label';
    shortcut?: string[];
    danger?: boolean;
    disabled?: boolean;
    icon?: Component;
    children?: MenuItem[];
}
