import { Link, router, usePage } from '@inertiajs/react';
import { LogOut, ShieldCheck, UserRound } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

type UserMenuProps = {
    compact?: boolean;
};

/** The signed-in person: their account settings and signing out. */
export default function UserMenu({ compact = false }: UserMenuProps) {
    const { user } = usePage().props.auth;
    const getInitials = useInitials();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className={cn(
                    'flex min-h-11 min-w-0 items-center gap-3 rounded-control px-2 py-1.5 text-left transition-colors duration-150 ease-reef hover:bg-white data-[state=open]:bg-white',
                    !compact && 'w-full',
                )}
                data-test="user-menu-trigger"
            >
                <span
                    aria-hidden="true"
                    className="flex size-9 shrink-0 items-center justify-center rounded-full bg-ink text-small font-semibold text-white"
                >
                    {getInitials(user.name)}
                </span>
                {compact ? (
                    <span className="sr-only">Akun {user.name}</span>
                ) : (
                    <span className="grid min-w-0">
                        <span className="truncate font-semibold">
                            {user.name}
                        </span>
                        <span className="truncate text-small text-ink-muted">
                            {user.email}
                        </span>
                    </span>
                )}
            </DropdownMenuTrigger>

            <DropdownMenuContent
                align={compact ? 'end' : 'start'}
                side={compact ? 'bottom' : 'top'}
                className="w-64 rounded-panel border-line p-1.5"
            >
                <DropdownMenuLabel className="grid font-normal">
                    <span className="truncate font-semibold">{user.name}</span>
                    <span className="truncate text-small text-ink-muted">
                        {user.email}
                    </span>
                </DropdownMenuLabel>
                <DropdownMenuSeparator className="bg-line" />
                <DropdownMenuItem
                    asChild
                    className="min-h-11 cursor-pointer gap-3 rounded-control"
                >
                    <Link href={editProfile()}>
                        <UserRound className="size-4" aria-hidden="true" />
                        Profil
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem
                    asChild
                    className="min-h-11 cursor-pointer gap-3 rounded-control"
                >
                    <Link href={editSecurity()}>
                        <ShieldCheck className="size-4" aria-hidden="true" />
                        Keamanan
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuSeparator className="bg-line" />
                <DropdownMenuItem
                    asChild
                    className="min-h-11 cursor-pointer gap-3 rounded-control"
                >
                    <Link
                        href={logout()}
                        as="button"
                        className="w-full"
                        onClick={() => router.flushAll()}
                        data-test="logout-button"
                    >
                        <LogOut className="size-4" aria-hidden="true" />
                        Keluar
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
