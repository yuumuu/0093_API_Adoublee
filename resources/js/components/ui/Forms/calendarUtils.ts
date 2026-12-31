/**
 * Helper kalender murni TypeScript (tanpa dependensi eksternal) untuk DatePicker & DateRangePicker.
 */

export const MONTH_NAMES_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

export const DAY_NAMES_SHORT_ID = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

export interface CalendarCell {
    iso: string;
    day: number;
    inCurrentMonth: boolean;
    isToday: boolean;
}

export interface DateRangeValue {
    start: string | null;
    end: string | null;
}

export interface DateRangePreset {
    key: string;
    label: string;
    getRange: () => DateRangeValue;
}

export function pad2(num: number): string {
    return String(num).padStart(2, '0');
}

export function toIsoDate(year: number, monthIndex: number, day: number): string {
    return `${year}-${pad2(monthIndex + 1)}-${pad2(day)}`;
}

export function getTodayIso(): string {
    const now = new Date();
    return toIsoDate(now.getFullYear(), now.getMonth(), now.getDate());
}

export function parseIsoDate(iso: string | null | undefined): { year: number; month: number; day: number } | null {
    if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null;
    const [y, m, d] = iso.split('-').map(Number);
    if (m < 1 || m > 12 || d < 1 || d > 31) return null;
    return { year: y, month: m - 1, day: d };
}

export function formatIsoShortId(iso: string | null | undefined): string {
    const parsed = parseIsoDate(iso);
    if (!parsed) return '';
    return `${pad2(parsed.day)} ${MONTH_NAMES_ID[parsed.month].slice(0, 3)} ${parsed.year}`;
}

export function buildCalendarMatrix(year: number, monthIndex: number): CalendarCell[] {
    const first = new Date(year, monthIndex, 1);
    // Konversi getDay() (0=Minggu) menjadi offset Senin=0..Minggu=6
    const startOffset = (first.getDay() + 6) % 7;
    const startDate = new Date(year, monthIndex, 1 - startOffset);
    const todayIso = getTodayIso();

    const cells: CalendarCell[] = [];
    for (let i = 0; i < 42; i++) {
        const d = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate() + i);
        const iso = toIsoDate(d.getFullYear(), d.getMonth(), d.getDate());
        cells.push({
            iso,
            day: d.getDate(),
            inCurrentMonth: d.getMonth() === monthIndex,
            isToday: iso === todayIso,
        });
    }

    return cells;
}

export function addDaysIso(iso: string, delta: number): string {
    const parsed = parseIsoDate(iso);
    if (!parsed) return iso;
    const d = new Date(parsed.year, parsed.month, parsed.day + delta);
    return toIsoDate(d.getFullYear(), d.getMonth(), d.getDate());
}

export function defaultRangePresets(): DateRangePreset[] {
    return [
        {
            key: 'today',
            label: 'Hari Ini',
            getRange: () => {
                const t = getTodayIso();
                return { start: t, end: t };
            },
        },
        {
            key: 'last-7',
            label: '7 Hari Terakhir',
            getRange: () => {
                const t = getTodayIso();
                return { start: addDaysIso(t, -6), end: t };
            },
        },
        {
            key: 'last-30',
            label: '30 Hari Terakhir',
            getRange: () => {
                const t = getTodayIso();
                return { start: addDaysIso(t, -29), end: t };
            },
        },
        {
            key: 'this-month',
            label: 'Bulan Ini',
            getRange: () => {
                const now = new Date();
                const start = toIsoDate(now.getFullYear(), now.getMonth(), 1);
                const endDate = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                return { start, end: toIsoDate(endDate.getFullYear(), endDate.getMonth(), endDate.getDate()) };
            },
        },
        {
            key: 'last-month',
            label: 'Bulan Lalu',
            getRange: () => {
                const now = new Date();
                const prevStart = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                const prevEnd = new Date(now.getFullYear(), now.getMonth(), 0);
                return {
                    start: toIsoDate(prevStart.getFullYear(), prevStart.getMonth(), 1),
                    end: toIsoDate(prevEnd.getFullYear(), prevEnd.getMonth(), prevEnd.getDate()),
                };
            },
        },
    ];
}
