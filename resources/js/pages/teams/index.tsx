import { Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import StudioMark from '@/components/studio-mark';
import { reefButton } from '@/lib/reef-button';
import { dashboard } from '@/routes';
import { create, leave, switchMethod } from '@/routes/teams';
import type { Team } from '@/types';

type Props = {
    teams: Team[];
};

/** *Studio saya*: every studio the person belongs to, and their role. */
export default function TeamsIndex({ teams }: Props) {
    const [teamToLeave, setTeamToLeave] = useState<Team | null>(null);

    const open = (team: Team) => {
        router.visit(switchMethod(team.slug), {
            onSuccess: () => router.visit(dashboard(team.slug)),
        });
    };

    return (
        <>
            <Head title="Studio saya" />

            <section aria-labelledby="studios-heading" className="grid gap-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h2
                        id="studios-heading"
                        className="text-subheading font-semibold"
                    >
                        Studio saya
                    </h2>
                    <Link
                        href={create()}
                        className={reefButton({
                            variant: 'outline',
                            size: 'sm',
                        })}
                    >
                        <Plus aria-hidden="true" />
                        Buat studio baru
                    </Link>
                </div>

                {teams.length === 0 ? (
                    <p className="rounded-panel border border-line bg-paper p-6 text-center text-ink-muted">
                        Anda belum tergabung di studio mana pun.
                    </p>
                ) : (
                    <ul className="divide-y divide-line border-y border-line">
                        {teams.map((team) => (
                            <li
                                key={team.id}
                                className="flex flex-wrap items-center gap-4 py-4"
                                data-test="team-row"
                            >
                                <StudioMark
                                    name={team.name}
                                    logoUrl={team.logoUrl}
                                />
                                <div className="min-w-0 flex-1">
                                    <p className="truncate font-semibold">
                                        {team.name}
                                    </p>
                                    <p className="text-small text-ink-muted">
                                        {team.roleLabel}
                                        {team.isCurrent && ', sedang dibuka'}
                                    </p>
                                </div>
                                <div className="flex gap-2">
                                    {team.role !== 'owner' && (
                                        <button
                                            type="button"
                                            className={reefButton({
                                                variant: 'outline',
                                                size: 'sm',
                                            })}
                                            onClick={() => setTeamToLeave(team)}
                                            data-test="leave-team-button"
                                        >
                                            Keluar
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        className={reefButton({ size: 'sm' })}
                                        onClick={() => open(team)}
                                    >
                                        Buka
                                    </button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            <ConfirmDialog
                open={teamToLeave !== null}
                onOpenChange={(isOpen) => !isOpen && setTeamToLeave(null)}
                title={`Keluar dari ${teamToLeave?.name ?? ''}?`}
                description="Anda tidak bisa lagi membuka proyek studio ini sampai diundang kembali."
                confirmLabel="Keluar dari studio"
                action={teamToLeave ? leave(teamToLeave.slug) : null}
                danger
            />
        </>
    );
}
