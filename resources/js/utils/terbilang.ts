const UNITS = [
    '',
    'satu',
    'dua',
    'tiga',
    'empat',
    'lima',
    'enam',
    'tujuh',
    'delapan',
    'sembilan',
    'sepuluh',
    'sebelas',
];

function convertBelowTrillion(n: number): string {
    const value = Math.floor(n);
    if (value < 12) return UNITS[value];
    if (value < 20) return `${UNITS[value - 10]} belas`;
    if (value < 100) {
        const tens = Math.floor(value / 10);
        const rest = value % 10;
        return `${UNITS[tens]} puluh${rest > 0 ? ` ${convertBelowTrillion(rest)}` : ''}`;
    }
    if (value < 200) {
        const rest = value - 100;
        return `seratus${rest > 0 ? ` ${convertBelowTrillion(rest)}` : ''}`;
    }
    if (value < 1000) {
        const hundreds = Math.floor(value / 100);
        const rest = value % 100;
        return `${UNITS[hundreds]} ratus${rest > 0 ? ` ${convertBelowTrillion(rest)}` : ''}`;
    }
    if (value < 2000) {
        const rest = value - 1000;
        return `seribu${rest > 0 ? ` ${convertBelowTrillion(rest)}` : ''}`;
    }
    if (value < 1_000_000) {
        const thousands = Math.floor(value / 1000);
        const rest = value % 1000;
        return `${convertBelowTrillion(thousands)} ribu${rest > 0 ? ` ${convertBelowTrillion(rest)}` : ''}`;
    }
    if (value < 1_000_000_000) {
        const millions = Math.floor(value / 1_000_000);
        const rest = value % 1_000_000;
        return `${convertBelowTrillion(millions)} juta${rest > 0 ? ` ${convertBelowTrillion(rest)}` : ''}`;
    }
    if (value < 1_000_000_000_000) {
        const billions = Math.floor(value / 1_000_000_000);
        const rest = value % 1_000_000_000;
        return `${convertBelowTrillion(billions)} miliar${rest > 0 ? ` ${convertBelowTrillion(rest)}` : ''}`;
    }

    const trillions = Math.floor(value / 1_000_000_000_000);
    const rest = value % 1_000_000_000_000;
    return `${convertBelowTrillion(trillions)} triliun${rest > 0 ? ` ${convertBelowTrillion(rest)}` : ''}`;
}

export function terbilang(value: number): string {
    if (!Number.isFinite(value)) return '';
    const rounded = Math.trunc(value);
    if (rounded === 0) return 'nol';
    if (rounded < 0) return `minus ${convertBelowTrillion(Math.abs(rounded))}`;
    return convertBelowTrillion(rounded).replace(/\s+/g, ' ').trim();
}

export function terbilangRupiah(amount: number): string {
    const words = terbilang(amount);
    if (!words) return '';
    const capitalized = words.charAt(0).toUpperCase() + words.slice(1);
    return `${capitalized} rupiah`;
}
