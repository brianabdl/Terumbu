import { ChevronLeft, ChevronRight } from 'lucide-react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import type { StagePhoto } from '@/types';

type PhotoViewerProps = {
    photos: StagePhoto[];
    /** The photo on screen, or null when the viewer is closed. */
    index: number | null;
    onIndexChange: (index: number | null) => void;
    /** Alt text for every photo, taken from the update's note (DESIGN.md §11). */
    alt: string;
    title: string;
};

/**
 * Photos of an update opened large, one at a time, with previous and next
 * buttons and the arrow keys.
 */
export default function PhotoViewer({
    photos,
    index,
    onIndexChange,
    alt,
    title,
}: PhotoViewerProps) {
    const photo = index === null ? null : photos[index];
    const go = (offset: number) =>
        index !== null &&
        onIndexChange((index + offset + photos.length) % photos.length);

    return (
        <Dialog
            open={photo !== null}
            onOpenChange={(open) => !open && onIndexChange(null)}
        >
            <DialogContent
                className="max-w-[min(64rem,calc(100%-2rem))] gap-4 rounded-sheet border-line p-4 sm:max-w-[min(64rem,calc(100%-2rem))] sm:p-6"
                onKeyDown={(event) => {
                    if (photos.length < 2) {
                        return;
                    }

                    if (event.key === 'ArrowRight') {
                        go(1);
                    }

                    if (event.key === 'ArrowLeft') {
                        go(-1);
                    }
                }}
            >
                <DialogTitle className="pr-8 text-body font-semibold">
                    {title}
                </DialogTitle>
                <DialogDescription className="sr-only">
                    Foto {index === null ? 0 : index + 1} dari {photos.length}
                </DialogDescription>

                {photo && (
                    <img
                        src={photo.url}
                        alt={alt}
                        width={photo.width}
                        height={photo.height}
                        className="max-h-[70svh] w-full rounded-control bg-paper object-contain"
                    />
                )}

                {photos.length > 1 && (
                    <div className="flex items-center justify-between gap-3">
                        <button
                            type="button"
                            onClick={() => go(-1)}
                            className={cn(
                                reefButton({ variant: 'outline', size: 'sm' }),
                                'w-11 px-0',
                            )}
                            aria-label="Foto sebelumnya"
                        >
                            <ChevronLeft />
                        </button>
                        <span className="text-small text-ink-muted tabular-nums">
                            {index === null ? 0 : index + 1} dari{' '}
                            {photos.length}
                        </span>
                        <button
                            type="button"
                            onClick={() => go(1)}
                            className={cn(
                                reefButton({ variant: 'outline', size: 'sm' }),
                                'w-11 px-0',
                            )}
                            aria-label="Foto berikutnya"
                        >
                            <ChevronRight />
                        </button>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
