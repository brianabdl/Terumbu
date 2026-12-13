import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';

type StudioMarkProps = {
    name: string;
    logoUrl?: string | null;
    className?: string;
};

/**
 * A studio's logo at 40px, or its initials on paper when it has none
 * (WSP-004). Decorative: the studio name always sits next to it.
 */
export default function StudioMark({
    name,
    logoUrl,
    className,
}: StudioMarkProps) {
    const getInitials = useInitials();

    return logoUrl ? (
        <img
            src={logoUrl}
            alt=""
            className={cn(
                'size-10 shrink-0 rounded-control border border-line bg-white object-cover',
                className,
            )}
        />
    ) : (
        <span
            aria-hidden="true"
            className={cn(
                'flex size-10 shrink-0 items-center justify-center rounded-control border border-line bg-white text-small font-bold text-ink',
                className,
            )}
        >
            {getInitials(name)}
        </span>
    );
}
