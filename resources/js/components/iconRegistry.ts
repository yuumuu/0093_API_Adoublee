import type { IconPack } from '@/composables/useIconPack';
import type { Component } from 'vue';

// Deep imports agar Vite build & vue-tsc hanya memuat ikon yang dipakai (tree-shaking optimal).
// Default: Sticker (MIT) | Solar Bold Duotone (CC BY 4.0) | Vadivam (MIT) | Pixelarticons (MIT).

// Sticker (@icons-d2/vue/sticker)
import StickerAlertTriangle from '@icons-d2/vue/sticker/icons/alert-triangle';
import StickerArrowDownLeft from '@icons-d2/vue/sticker/icons/arrow-down-left';
import StickerArrowUpRight from '@icons-d2/vue/sticker/icons/arrow-up-right';
import StickerBell from '@icons-d2/vue/sticker/icons/bell';
import StickerBookOpenText from '@icons-d2/vue/sticker/icons/book-open-text';
import StickerCalendarCheck from '@icons-d2/vue/sticker/icons/calendar-check';
import StickerCalendarDays from '@icons-d2/vue/sticker/icons/calendar-days';
import StickerChartBar from '@icons-d2/vue/sticker/icons/chart-bar';
import StickerChartGantt from '@icons-d2/vue/sticker/icons/chart-gantt';
import StickerClipboardCheck from '@icons-d2/vue/sticker/icons/clipboard-check';
import StickerFolderOpen from '@icons-d2/vue/sticker/icons/folder-open';
import StickerImagePlus from '@icons-d2/vue/sticker/icons/image-plus';
import StickerKanban from '@icons-d2/vue/sticker/icons/kanban';
import StickerKeyRound from '@icons-d2/vue/sticker/icons/key-round';
import StickerLock from '@icons-d2/vue/sticker/icons/lock';
import StickerLogIn from '@icons-d2/vue/sticker/icons/log-in';
import StickerMailCheck from '@icons-d2/vue/sticker/icons/mail-check';
import StickerMinusCircle from '@icons-d2/vue/sticker/icons/minus-circle';
import StickerPackageCheck from '@icons-d2/vue/sticker/icons/package-check';
import StickerPiggyBank from '@icons-d2/vue/sticker/icons/piggy-bank';
import StickerPlusCircle from '@icons-d2/vue/sticker/icons/plus-circle';
import StickerPresentation from '@icons-d2/vue/sticker/icons/presentation';
import StickerReceiptText from '@icons-d2/vue/sticker/icons/receipt-text';
import StickerScale from '@icons-d2/vue/sticker/icons/scale';
import StickerScan from '@icons-d2/vue/sticker/icons/scan';
import StickerSettings from '@icons-d2/vue/sticker/icons/settings';
import StickerShieldCheck from '@icons-d2/vue/sticker/icons/shield-check';
import StickerShoppingBag from '@icons-d2/vue/sticker/icons/shopping-bag';
import StickerStore from '@icons-d2/vue/sticker/icons/store';
import StickerWallet from '@icons-d2/vue/sticker/icons/wallet';

// Solar Bold Duotone (@icons-d2/vue)
import SolarAddCircle from '@icons-d2/vue/icons/add-circle-bold-duotone';
import SolarArrowLeftDown from '@icons-d2/vue/icons/arrow-left-down-bold-duotone';
import SolarArrowRightUp from '@icons-d2/vue/icons/arrow-right-up-bold-duotone';
import SolarBag4 from '@icons-d2/vue/icons/bag-4-bold-duotone';
import SolarBell from '@icons-d2/vue/icons/bell-bold-duotone';
import SolarBook2 from '@icons-d2/vue/icons/book-2-bold-duotone';
import SolarBox from '@icons-d2/vue/icons/box-bold-duotone';
import SolarCalendar from '@icons-d2/vue/icons/calendar-bold-duotone';
import SolarCalendarMark from '@icons-d2/vue/icons/calendar-mark-bold-duotone';
import SolarCartLarge2 from '@icons-d2/vue/icons/cart-large-2-bold-duotone';
import SolarChart2 from '@icons-d2/vue/icons/chart-2-bold-duotone';
import SolarChartSquare from '@icons-d2/vue/icons/chart-square-bold-duotone';
import SolarClipboardCheck from '@icons-d2/vue/icons/clipboard-check-bold-duotone';
import SolarDangerTriangle from '@icons-d2/vue/icons/danger-triangle-bold-duotone';
import SolarDocumentText from '@icons-d2/vue/icons/document-text-bold-duotone';
import SolarFolderOpen from '@icons-d2/vue/icons/folder-open-bold-duotone';
import SolarGallery from '@icons-d2/vue/icons/gallery-bold-duotone';
import SolarKanban from '@icons-d2/vue/icons/kanban-bold-duotone';
import SolarKey from '@icons-d2/vue/icons/key-bold-duotone';
import SolarLetter from '@icons-d2/vue/icons/letter-bold-duotone';
import SolarLockKeyhole from '@icons-d2/vue/icons/lock-keyhole-bold-duotone';
import SolarLogin2 from '@icons-d2/vue/icons/login-2-bold-duotone';
import SolarMinusCircle from '@icons-d2/vue/icons/minus-circle-bold-duotone';
import SolarPresentationGraph from '@icons-d2/vue/icons/presentation-graph-bold-duotone';
import SolarSafeSquare from '@icons-d2/vue/icons/safe-square-bold-duotone';
import SolarScale from '@icons-d2/vue/icons/scale-bold-duotone';
import SolarScanner from '@icons-d2/vue/icons/scanner-bold-duotone';
import SolarSettings from '@icons-d2/vue/icons/settings-bold-duotone';
import SolarShieldCheck from '@icons-d2/vue/icons/shield-check-bold-duotone';
import SolarWalletMoney from '@icons-d2/vue/icons/wallet-money-bold-duotone';

// Vadivam (@icons-d2/vue/vadivam)
import VadivamArrowDownLeft from '@icons-d2/vue/vadivam/icons/arrow-down-left';
import VadivamArrowUpRight from '@icons-d2/vue/vadivam/icons/arrow-up-right';
import VadivamBell from '@icons-d2/vue/vadivam/icons/bell';
import VadivamBookOpen from '@icons-d2/vue/vadivam/icons/book-open';
import VadivamCalendarCheck from '@icons-d2/vue/vadivam/icons/calendar-check';
import VadivamCalendarDays from '@icons-d2/vue/vadivam/icons/calendar-days';
import VadivamChartBar from '@icons-d2/vue/vadivam/icons/chart-bar';
import VadivamChartGantt from '@icons-d2/vue/vadivam/icons/chart-gantt';
import VadivamCircleExclamation from '@icons-d2/vue/vadivam/icons/circle-exclamation-point';
import VadivamCircleMinus from '@icons-d2/vue/vadivam/icons/circle-minus';
import VadivamCirclePlus from '@icons-d2/vue/vadivam/icons/circle-plus';
import VadivamClipboardCheck from '@icons-d2/vue/vadivam/icons/clipboard-check';
import VadivamFileText from '@icons-d2/vue/vadivam/icons/file-text';
import VadivamFolderOpen from '@icons-d2/vue/vadivam/icons/folder-open';
import VadivamGalleryThumbnails from '@icons-d2/vue/vadivam/icons/gallery-thumbnails';
import VadivamKanban from '@icons-d2/vue/vadivam/icons/kanban';
import VadivamKeyRound from '@icons-d2/vue/vadivam/icons/key-round';
import VadivamLandmark from '@icons-d2/vue/vadivam/icons/landmark';
import VadivamLock from '@icons-d2/vue/vadivam/icons/lock';
import VadivamLogIn from '@icons-d2/vue/vadivam/icons/log-in';
import VadivamMailCheck from '@icons-d2/vue/vadivam/icons/mail-check';
import VadivamPackageCheck from '@icons-d2/vue/vadivam/icons/package-check';
import VadivamPresentation from '@icons-d2/vue/vadivam/icons/presentation';
import VadivamScale from '@icons-d2/vue/vadivam/icons/scale';
import VadivamScan from '@icons-d2/vue/vadivam/icons/scan';
import VadivamSettings from '@icons-d2/vue/vadivam/icons/settings';
import VadivamShieldCheck from '@icons-d2/vue/vadivam/icons/shield-check';
import VadivamShoppingBag from '@icons-d2/vue/vadivam/icons/shopping-bag';
import VadivamStore from '@icons-d2/vue/vadivam/icons/store';
import VadivamWallet from '@icons-d2/vue/vadivam/icons/wallet';

// Pixelarticons (@icons-d2/vue/pixelarticons)
import PixelArrowDownBox from '@icons-d2/vue/pixelarticons/icons/arrow-down-box';
import PixelArrowUpBox from '@icons-d2/vue/pixelarticons/icons/arrow-up-box';
import PixelAvatarMinus from '@icons-d2/vue/pixelarticons/icons/avatar-circle-minus';
import PixelAvatarPlus from '@icons-d2/vue/pixelarticons/icons/avatar-circle-plus';
import PixelBell from '@icons-d2/vue/pixelarticons/icons/bell';
import PixelBookOpen from '@icons-d2/vue/pixelarticons/icons/book-open';
import PixelCalendar from '@icons-d2/vue/pixelarticons/icons/calendar';
import PixelCalendar2 from '@icons-d2/vue/pixelarticons/icons/calendar-2';
import PixelChartBar from '@icons-d2/vue/pixelarticons/icons/chart-bar-big';
import PixelChartLine from '@icons-d2/vue/pixelarticons/icons/chart-line';
import PixelClipboard from '@icons-d2/vue/pixelarticons/icons/clipboard';
import PixelCoins from '@icons-d2/vue/pixelarticons/icons/coins';
import PixelFileText from '@icons-d2/vue/pixelarticons/icons/file-text';
import PixelFolder from '@icons-d2/vue/pixelarticons/icons/folder';
import PixelGalleryThumbnails from '@icons-d2/vue/pixelarticons/icons/gallery-thumbnails';
import PixelKey from '@icons-d2/vue/pixelarticons/icons/key';
import PixelLayoutSolid from '@icons-d2/vue/pixelarticons/icons/layout-solid';
import PixelLock from '@icons-d2/vue/pixelarticons/icons/lock';
import PixelLogin from '@icons-d2/vue/pixelarticons/icons/login';
import PixelMailOpen from '@icons-d2/vue/pixelarticons/icons/mail-open';
import PixelPackage from '@icons-d2/vue/pixelarticons/icons/package';
import PixelPresentation from '@icons-d2/vue/pixelarticons/icons/presentation';
import PixelScale from '@icons-d2/vue/pixelarticons/icons/scale';
import PixelScanBarcode from '@icons-d2/vue/pixelarticons/icons/scan-barcode';
import PixelSettingsCog from '@icons-d2/vue/pixelarticons/icons/settings-cog';
import PixelShield from '@icons-d2/vue/pixelarticons/icons/shield';
import PixelShoppingBag from '@icons-d2/vue/pixelarticons/icons/shopping-bag';
import PixelStore from '@icons-d2/vue/pixelarticons/icons/store';
import PixelWallet from '@icons-d2/vue/pixelarticons/icons/wallet';
import PixelWarningDiamond from '@icons-d2/vue/pixelarticons/icons/warning-diamond';

export type AppIconName =
    | 'dashboard'
    | 'cash-in'
    | 'cash-out'
    | 'ledger'
    | 'scan'
    | 'report'
    | 'audit'
    | 'settings'
    | 'wallet'
    | 'safe'
    | 'plus-circle'
    | 'minus-circle'
    | 'warning'
    | 'lock'
    | 'empty-folder'
    | 'presentation'
    | 'bell'
    | 'scale'
    | 'shopping-bag'
    | 'store'
    | 'package'
    | 'kanban'
    | 'gantt'
    | 'checklist'
    | 'calendar'
    | 'calendar-check'
    | 'media'
    | 'key'
    | 'login'
    | 'mail';

export const ICON_REGISTRY: Record<IconPack, Record<AppIconName, Component>> = {
    sticker: {
        dashboard: StickerChartBar,
        'cash-in': StickerArrowDownLeft,
        'cash-out': StickerArrowUpRight,
        ledger: StickerBookOpenText,
        scan: StickerScan,
        report: StickerReceiptText,
        audit: StickerShieldCheck,
        settings: StickerSettings,
        wallet: StickerWallet,
        safe: StickerPiggyBank,
        'plus-circle': StickerPlusCircle,
        'minus-circle': StickerMinusCircle,
        warning: StickerAlertTriangle,
        lock: StickerLock,
        'empty-folder': StickerFolderOpen,
        presentation: StickerPresentation,
        bell: StickerBell,
        scale: StickerScale,
        'shopping-bag': StickerShoppingBag,
        store: StickerStore,
        package: StickerPackageCheck,
        kanban: StickerKanban,
        gantt: StickerChartGantt,
        checklist: StickerClipboardCheck,
        calendar: StickerCalendarDays,
        'calendar-check': StickerCalendarCheck,
        media: StickerImagePlus,
        key: StickerKeyRound,
        login: StickerLogIn,
        mail: StickerMailCheck,
    },
    solar: {
        dashboard: SolarChartSquare,
        'cash-in': SolarArrowLeftDown,
        'cash-out': SolarArrowRightUp,
        ledger: SolarBook2,
        scan: SolarScanner,
        report: SolarDocumentText,
        audit: SolarShieldCheck,
        settings: SolarSettings,
        wallet: SolarWalletMoney,
        safe: SolarSafeSquare,
        'plus-circle': SolarAddCircle,
        'minus-circle': SolarMinusCircle,
        warning: SolarDangerTriangle,
        lock: SolarLockKeyhole,
        'empty-folder': SolarFolderOpen,
        presentation: SolarPresentationGraph,
        bell: SolarBell,
        scale: SolarScale,
        'shopping-bag': SolarBag4,
        store: SolarCartLarge2,
        package: SolarBox,
        kanban: SolarKanban,
        gantt: SolarChart2,
        checklist: SolarClipboardCheck,
        calendar: SolarCalendar,
        'calendar-check': SolarCalendarMark,
        media: SolarGallery,
        key: SolarKey,
        login: SolarLogin2,
        mail: SolarLetter,
    },
    vadivam: {
        dashboard: VadivamChartBar,
        'cash-in': VadivamArrowDownLeft,
        'cash-out': VadivamArrowUpRight,
        ledger: VadivamBookOpen,
        scan: VadivamScan,
        report: VadivamFileText,
        audit: VadivamShieldCheck,
        settings: VadivamSettings,
        wallet: VadivamWallet,
        safe: VadivamLandmark,
        'plus-circle': VadivamCirclePlus,
        'minus-circle': VadivamCircleMinus,
        warning: VadivamCircleExclamation,
        lock: VadivamLock,
        'empty-folder': VadivamFolderOpen,
        presentation: VadivamPresentation,
        bell: VadivamBell,
        scale: VadivamScale,
        'shopping-bag': VadivamShoppingBag,
        store: VadivamStore,
        package: VadivamPackageCheck,
        kanban: VadivamKanban,
        gantt: VadivamChartGantt,
        checklist: VadivamClipboardCheck,
        calendar: VadivamCalendarDays,
        'calendar-check': VadivamCalendarCheck,
        media: VadivamGalleryThumbnails,
        key: VadivamKeyRound,
        login: VadivamLogIn,
        mail: VadivamMailCheck,
    },
    pixelarticons: {
        dashboard: PixelChartBar,
        'cash-in': PixelArrowDownBox,
        'cash-out': PixelArrowUpBox,
        ledger: PixelBookOpen,
        scan: PixelScanBarcode,
        report: PixelFileText,
        audit: PixelShield,
        settings: PixelSettingsCog,
        wallet: PixelWallet,
        safe: PixelCoins,
        'plus-circle': PixelAvatarPlus,
        'minus-circle': PixelAvatarMinus,
        warning: PixelWarningDiamond,
        lock: PixelLock,
        'empty-folder': PixelFolder,
        presentation: PixelPresentation,
        bell: PixelBell,
        scale: PixelScale,
        'shopping-bag': PixelShoppingBag,
        store: PixelStore,
        package: PixelPackage,
        kanban: PixelLayoutSolid,
        gantt: PixelChartLine,
        checklist: PixelClipboard,
        calendar: PixelCalendar,
        'calendar-check': PixelCalendar2,
        media: PixelGalleryThumbnails,
        key: PixelKey,
        login: PixelLogin,
        mail: PixelMailOpen,
    },
};
