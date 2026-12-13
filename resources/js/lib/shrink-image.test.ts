import { describe, expect, test } from 'vite-plus/test';
import { readTakenAt } from './shrink-image';

/**
 * Builds a minimal JPEG whose APP1 block holds an EXIF IFD with
 * DateTimeOriginal, in either byte order.
 */
function jpegWithTakenAt(date: string, littleEndian: boolean): ArrayBuffer {
    const tiff = new DataView(new ArrayBuffer(64));
    tiff.setUint16(0, littleEndian ? 0x4949 : 0x4d4d);
    tiff.setUint16(2, 42, littleEndian);
    tiff.setUint32(4, 8, littleEndian);
    // IFD0 at 8: one entry pointing to the EXIF IFD at 26.
    tiff.setUint16(8, 1, littleEndian);
    tiff.setUint16(10, 0x8769, littleEndian);
    tiff.setUint16(12, 4, littleEndian);
    tiff.setUint32(14, 1, littleEndian);
    tiff.setUint32(18, 26, littleEndian);
    // EXIF IFD at 26: DateTimeOriginal, ASCII, stored at 44.
    tiff.setUint16(26, 1, littleEndian);
    tiff.setUint16(28, 0x9003, littleEndian);
    tiff.setUint16(30, 2, littleEndian);
    tiff.setUint32(32, 20, littleEndian);
    tiff.setUint32(36, 44, littleEndian);
    Array.from(date).forEach((char, index) =>
        tiff.setUint8(44 + index, char.charCodeAt(0)),
    );

    const header = [0xff, 0xd8, 0xff, 0xe1, 0, 8 + 64];
    const exif = Array.from('Exif')
        .map((char) => char.charCodeAt(0))
        .concat([0, 0]);

    return new Uint8Array([
        ...header,
        ...exif,
        ...new Uint8Array(tiff.buffer),
        0xff,
        0xd9,
    ]).buffer;
}

describe('readTakenAt', () => {
    test.each([true, false])(
        'reads DateTimeOriginal (little endian: %s)',
        (littleEndian) => {
            const jpeg = jpegWithTakenAt('2026:12:13 09:41:05', littleEndian);

            expect(readTakenAt(jpeg)).toBe('2026-12-13 09:41:05');
        },
    );

    test('returns null for a file that is not a JPEG', () => {
        const png = new Uint8Array([0x89, 0x50, 0x4e, 0x47, 0, 0]).buffer;

        expect(readTakenAt(png)).toBeNull();
    });

    test('returns null for a malformed date', () => {
        const jpeg = jpegWithTakenAt('kemarin sore       ', true);

        expect(readTakenAt(jpeg)).toBeNull();
    });
});
