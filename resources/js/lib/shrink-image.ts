/**
 * Shrinks a photo in the browser before it is uploaded, so a phone on weak
 * 4G sends a few hundred kilobytes instead of a 10 MB original (SIT-006).
 * The server still checks and resizes every upload; this only saves time.
 */

export const MAX_SIDE = 2048;

const JPEG_QUALITY = 0.85;

export type ShrunkImage = {
    file: File;
    /** Capture time from the photo's EXIF data, as `YYYY-MM-DD HH:MM:SS`. */
    takenAt: string | null;
};

export async function shrinkImage(
    original: File,
    maxSide = MAX_SIDE,
): Promise<ShrunkImage> {
    const takenAt = readTakenAt(await original.arrayBuffer());

    try {
        // createImageBitmap applies the EXIF orientation, so the shrunk copy
        // is upright even though it carries no EXIF data of its own.
        const bitmap = await createImageBitmap(original);
        const scale = Math.min(
            1,
            maxSide / Math.max(bitmap.width, bitmap.height),
        );

        if (scale === 1 && original.type === 'image/jpeg') {
            bitmap.close();

            return { file: original, takenAt };
        }

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas
            .getContext('2d')
            ?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        // PNG keeps transparency (floor plans, logos); photos become JPEG.
        const type = original.type === 'image/png' ? 'image/png' : 'image/jpeg';
        const blob = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, type, JPEG_QUALITY),
        );

        if (blob === null || blob.size >= original.size) {
            return { file: original, takenAt };
        }

        const extension = type === 'image/png' ? 'png' : 'jpg';
        const name = original.name.replace(/\.[^.]+$/, '') + `.${extension}`;

        return { file: new File([blob], name, { type }), takenAt };
    } catch {
        // An image the browser cannot decode still goes to the server, which
        // decides whether it is valid.
        return { file: original, takenAt };
    }
}

const EXIF_IFD_POINTER = 0x8769;
const DATE_TIME_ORIGINAL = 0x9003;

/**
 * Reads DateTimeOriginal from a JPEG's EXIF block. Returns null for other
 * formats or when the tag is missing or malformed.
 */
export function readTakenAt(buffer: ArrayBuffer): string | null {
    const view = new DataView(buffer);

    if (view.byteLength < 4 || view.getUint16(0) !== 0xffd8) {
        return null;
    }

    let offset = 2;

    while (offset + 4 <= view.byteLength) {
        const marker = view.getUint16(offset);
        const length = view.getUint16(offset + 2);

        if (marker === 0xffe1 && readAscii(view, offset + 4, 4) === 'Exif') {
            return readExif(view, offset + 10);
        }

        if ((marker & 0xff00) !== 0xff00 || marker === 0xffda) {
            return null;
        }

        offset += 2 + length;
    }

    return null;
}

function readExif(view: DataView, tiffStart: number): string | null {
    try {
        const littleEndian = view.getUint16(tiffStart) === 0x4949;
        const firstIfd =
            tiffStart + view.getUint32(tiffStart + 4, littleEndian);
        const exifIfd = findTag(view, firstIfd, EXIF_IFD_POINTER, littleEndian);

        if (exifIfd === null) {
            return null;
        }

        const dateOffset = findTag(
            view,
            tiffStart + exifIfd,
            DATE_TIME_ORIGINAL,
            littleEndian,
        );

        if (dateOffset === null) {
            return null;
        }

        const raw = readAscii(view, tiffStart + dateOffset, 19);
        const match = /^(\d{4}):(\d{2}):(\d{2}) (\d{2}:\d{2}:\d{2})$/.exec(raw);

        return match ? `${match[1]}-${match[2]}-${match[3]} ${match[4]}` : null;
    } catch {
        return null;
    }
}

/** Returns the value or offset field of a tag in one IFD. */
function findTag(
    view: DataView,
    ifdStart: number,
    tag: number,
    littleEndian: boolean,
): number | null {
    const entries = view.getUint16(ifdStart, littleEndian);

    for (let index = 0; index < entries; index++) {
        const entry = ifdStart + 2 + index * 12;

        if (view.getUint16(entry, littleEndian) === tag) {
            return view.getUint32(entry + 8, littleEndian);
        }
    }

    return null;
}

function readAscii(view: DataView, start: number, length: number): string {
    let text = '';

    for (
        let index = 0;
        index < length && start + index < view.byteLength;
        index++
    ) {
        text += String.fromCharCode(view.getUint8(start + index));
    }

    return text;
}
