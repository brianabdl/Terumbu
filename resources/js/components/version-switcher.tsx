import type { ProjectStatus } from '@/components/status-badge';
import { cn } from '@/lib/utils';
import type { DesignVersionView } from '@/types';

/** The status badge for each version state (DESIGN.md §3). */
export const versionBadge: Record<DesignVersionView['status'], ProjectStatus> =
    {
        draft: 'not-started',
        in_review: 'awaiting-approval',
        superseded: 'cancelled',
        approved: 'done',
    };

/**
 * Picks which version to show (DRV-009). Earlier versions open read-only;
 * the one in review is marked so nobody reviews an old one by mistake.
 */
export default function VersionSwitcher({
    versions,
    selectedId,
    onSelect,
}: {
    versions: DesignVersionView[];
    selectedId: number | null;
    onSelect: (id: number) => void;
}) {
    if (versions.length < 2) {
        return null;
    }

    return (
        <div
            role="group"
            aria-label="Pilih versi"
            className="flex flex-wrap gap-2"
        >
            {versions.map((version) => {
                const active = version.id === selectedId;

                return (
                    <button
                        key={version.id}
                        type="button"
                        aria-pressed={active}
                        onClick={() => onSelect(version.id)}
                        className={cn(
                            'min-h-11 rounded-full border px-4 text-small font-semibold transition-colors duration-150 ease-reef',
                            active
                                ? 'border-ink bg-ink text-white'
                                : 'border-line-strong bg-white text-ink hover:border-ink',
                        )}
                    >
                        {version.label}
                        {version.status === 'in_review' && ', sedang ditinjau'}
                        {version.status === 'approved' && ', disetujui'}
                    </button>
                );
            })}
        </div>
    );
}
