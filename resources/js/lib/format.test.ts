import { describe, expect, test } from 'vite-plus/test';
import {
    formatDate,
    formatDateTime,
    formatRupiah,
    formatTime,
    formatTimeAgo,
    formatVariance,
} from './format';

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

describe('formatTimeAgo', () => {
    const now = new Date('2027-01-12T07:00:00Z');

    test.each([
        ['2027-01-12T06:59:40Z', 'baru saja'],
        ['2027-01-12T06:55:00Z', '5 menit lalu'],
        ['2027-01-12T05:00:00Z', '2 jam lalu'],
        ['2027-01-09T07:00:00Z', '3 hari lalu'],
        ['2026-12-20T07:00:00Z', '20 Des 2026'],
    ])('reads %s as %s', (value, expected) => {
        expect(formatTimeAgo(value, now)).toBe(expected);
    });
});

describe('formatVariance', () => {
    test.each([
        [3_200_000, '+Rp3.200.000 di atas estimasi'],
        [-500_000, '-Rp500.000 di bawah estimasi'],
        [0, 'Sesuai estimasi'],
    ])('writes %i as %s', (variance, expected) => {
        expect(formatVariance(variance)).toBe(expected);
    });
});
