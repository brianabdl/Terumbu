import { Link, router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown, Plus, Settings2 } from 'lucide-react';
import StudioMark from '@/components/studio-mark';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { create, index, switchMethod } from '@/routes/teams';
import type { Team } from '@/types';

type StudioSwitcherProps = {
    compact?: boolean;
};

/**
 * The active studio's identity, and the way to move between the studios a
 * person works for (WSP-008). The studio leads; Terumbu stays in the back.
 */
export default function StudioSwitcher({
    compact = false,
}: StudioSwitcherProps) {
    const { currentTeam, teams } = usePage().props;

    const switchTo = (team: Team) => {
        router.visit(switchMethod(team.slug), {
            onSuccess: () => router.visit(dashboard(team.slug)),
        });
    };

    if (!currentTeam) {
        return (
            <Link
                href={create()}
                className="flex min-h-11 items-center gap-3 rounded-control px-2 font-semibold"
            >
                <span className="flex size-10 items-center justify-center rounded-control border border-dashed border-line-strong">
                    <Plus className="size-4.5" aria-hidden="true" />
                </span>
                Buat studio
            </Link>
        );
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className={cn(
                    'flex min-h-11 w-full min-w-0 items-center gap-3 rounded-control px-2 py-1.5 text-left transition-colors duration-150 ease-reef hover:bg-white data-[state=open]:bg-white',
                    compact && 'w-auto px-1',
                )}
                data-test="studio-switcher-trigger"
            >
                <StudioMark
                    name={currentTeam.name}
                    logoUrl={currentTeam.logoUrl}
                />
                <span className="grid min-w-0 flex-1">
                    <span className="truncate font-semibold">
                        {currentTeam.name}
                    </span>
                    {!compact && currentTeam.roleLabel && (
                        <span className="truncate text-small text-ink-muted">
                            {currentTeam.roleLabel}
                        </span>
                    )}
                </span>
                <ChevronsUpDown
                    className="size-4 shrink-0 text-ink-muted"
                    aria-hidden="true"
                />
                <span className="sr-only">Ganti studio</span>
            </DropdownMenuTrigger>

            <DropdownMenuContent
                align="start"
                className="w-72 rounded-panel border-line p-1.5"
            >
                <DropdownMenuLabel className="text-small font-semibold text-ink-muted">
                    Studio Anda
                </DropdownMenuLabel>
                {teams.map((team) => (
                    <DropdownMenuItem
                        key={team.id}
                        className="min-h-11 cursor-pointer gap-3 rounded-control"
                        onSelect={() => switchTo(team)}
                        data-test="studio-switcher-item"
                    >
                        <StudioMark
                            name={team.name}
                            logoUrl={team.logoUrl}
                            className="size-8"
                        />
                        <span className="min-w-0 flex-1 truncate">
                            {team.name}
                        </span>
                        {team.id === currentTeam.id && (
                            <Check className="size-4" aria-label="Dipilih" />
                        )}
                    </DropdownMenuItem>
                ))}
                <DropdownMenuSeparator className="bg-line" />
                <DropdownMenuItem
                    asChild
                    className="min-h-11 cursor-pointer gap-3 rounded-control"
                >
                    <Link href={create()}>
                        <Plus className="size-4" aria-hidden="true" />
                        Buat studio baru
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem
                    asChild
                    className="min-h-11 cursor-pointer gap-3 rounded-control"
                >
                    <Link href={index()}>
                        <Settings2 className="size-4" aria-hidden="true" />
                        Semua studio
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
