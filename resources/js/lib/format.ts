/**
 * Indonesian display formats, matching app/Support/Rupiah.php and
 * app/Support/Wib.php so the server and the browser never disagree
 * (NFR-L10N-002, NFR-L10N-003).
 */

const WIB = 'Asia/Jakarta';

const MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
] as const;

const wibParts = new Intl.DateTimeFormat('en-US', {
    timeZone: WIB,
    year: 'numeric',
    month: 'numeric',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

const thousands = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

/** `Rp125.000.000`; negative amounts read `-Rp5.000.000`. */
export function formatRupiah(amount: number): string {
    const digits = thousands.format(Math.abs(amount));

    return `${amount < 0 ? '-' : ''}Rp${digits}`;
}

function inWib(value: string | Date) {
    const parts = Object.fromEntries(
        wibParts
            .formatToParts(typeof value === 'string' ? new Date(value) : value)
            .map((part) => [part.type, part.value]),
    );

    return {
        day: Number(parts.day),
        month: Number(parts.month),
        year: Number(parts.year),
        hour: parts.hour,
        minute: parts.minute,
    };
}

/** `13 Des 2026`. Accepts an ISO timestamp, a `YYYY-MM-DD` date or a Date. */
export function formatDate(value: string | Date): string {
    const { day, month, year } = inWib(value);

    return `${day} ${MONTHS[month - 1]} ${year}`;
}

/** `14.05 WIB`. */
export function formatTime(value: string | Date): string {
    const { hour, minute } = inWib(value);

    return `${hour}.${minute} WIB`;
}

/** `12 Jan 2027, 14.05 WIB`. */
export function formatDateTime(value: string | Date): string {
    return `${formatDate(value)}, ${formatTime(value)}`;
}

/**
 * How long ago, in plain words: `baru saja`, `5 menit lalu`, `2 jam lalu`,
 * `3 hari lalu`, then the date (TRK-015).
 */
export function formatTimeAgo(
    value: string | Date,
    now: Date = new Date(),
): string {
    const then = typeof value === 'string' ? new Date(value) : value;
    const minutes = Math.floor((now.getTime() - then.getTime()) / 60_000);

    if (minutes < 1) {
        return 'baru saja';
    }

    if (minutes < 60) {
        return `${minutes} menit lalu`;
    }

    const hours = Math.floor(minutes / 60);

    if (hours < 24) {
        return `${hours} jam lalu`;
    }

    const days = Math.floor(hours / 24);

    return days < 7 ? `${days} hari lalu` : formatDate(then);
}

/**
 * A cost variance in words, never by colour alone (F07 §4):
 * `+Rp3.200.000 di atas estimasi`, `-Rp500.000 di bawah estimasi`.
 */
export function formatVariance(variance: number): string {
    if (variance === 0) {
        return 'Sesuai estimasi';
    }

    return variance > 0
        ? `+${formatRupiah(variance)} di atas estimasi`
        : `${formatRupiah(variance)} di bawah estimasi`;
}
