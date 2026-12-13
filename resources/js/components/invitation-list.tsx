import { router } from '@inertiajs/react';
import { useState } from 'react';
import TeamInvitationController from '@/actions/App/Http/Controllers/Teams/TeamInvitationController';
import { reefButton } from '@/lib/reef-button';
import type { DashboardInvitation } from '@/types';

type InvitationListProps = {
    invitations: DashboardInvitation[];
    onLastDeclined?: () => void;
};

/** Invitations to join a studio, each with *Gabung* and *Tolak*. */
export default function InvitationList({
    invitations,
    onLastDeclined,
}: InvitationListProps) {
    const [processingCode, setProcessingCode] = useState<string | null>(null);

    const accept = (invitation: DashboardInvitation) => {
        router.visit(TeamInvitationController.accept(invitation), {
            onStart: () => setProcessingCode(invitation.code),
            onFinish: () => setProcessingCode(null),
        });
    };

    const decline = (invitation: DashboardInvitation) => {
        router.visit(TeamInvitationController.decline(invitation), {
            onStart: () => setProcessingCode(invitation.code),
            onFinish: () => setProcessingCode(null),
            onSuccess: () => {
                if (invitations.length === 1) {
                    onLastDeclined?.();
                }
            },
        });
    };

    return (
        <ul className="grid gap-3">
            {invitations.map((invitation) => (
                <li
                    key={invitation.code}
                    data-test="pending-invitation-row"
                    className="flex flex-wrap items-center justify-between gap-4 rounded-panel border border-line p-4"
                >
                    <div className="min-w-0">
                        <p className="font-semibold">{invitation.team.name}</p>
                        <p className="text-small text-ink-muted">
                            Diundang oleh {invitation.inviterName}
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <button
                            type="button"
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                            data-test="pending-invitation-decline"
                            disabled={processingCode === invitation.code}
                            onClick={() => decline(invitation)}
                        >
                            Tolak
                        </button>
                        <button
                            type="button"
                            className={reefButton({ size: 'sm' })}
                            data-test="pending-invitation-accept"
                            disabled={processingCode === invitation.code}
                            onClick={() => accept(invitation)}
                        >
                            Gabung
                        </button>
                    </div>
                </li>
            ))}
        </ul>
    );
}
