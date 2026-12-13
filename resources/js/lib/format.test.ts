import { describe, expect, test } from 'vite-plus/test';
import { formatDate, formatDateTime, formatRupiah, formatTime } from './format';

describe('formatRupiah', () => {
    test.each([
        [0, 'Rp0'],
        [10_000, 'Rp10.000'],
        [125_000_000, 'Rp125.000.000'],
        [-5_000_000, '-Rp5.000.000'],
    ])('writes %i as %s', (amount, expected) => {
        expect(formatRupiah(amount)).toBe(expected);
    });
});

describe('dates and times in WIB', () => {
    test.each([
        ['2026-12-13T03:00:00Z', '13 Des 2026'],
        ['2027-08-05T03:00:00Z', '5 Agu 2027'],
        ['2026-12-31T18:00:00Z', '1 Jan 2027'],
        ['2026-12-20', '20 Des 2026'],
    ])('formats %s as %s', (value, expected) => {
        expect(formatDate(value)).toBe(expected);
    });

    test('formats times with a dot and the zone name', () => {
        expect(formatTime('2027-01-12T07:05:00Z')).toBe('14.05 WIB');
        expect(formatDateTime('2027-01-12T07:05:00Z')).toBe(
            '12 Jan 2027, 14.05 WIB',
        );
    });

    test('shows midnight as 00.00', () => {
        expect(formatTime('2026-12-13T17:00:00Z')).toBe('00.00 WIB');
    });
});
