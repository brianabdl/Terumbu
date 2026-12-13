import { Mail } from 'lucide-react';
import type { TeamInvitationContext } from '@/types';

type Props = {
    invitation: TeamInvitationContext;
    action: 'login' | 'register';
};

/** Reminds an invited person why they are signing in or up. */
export default function TeamInvitationAlert({ invitation, action }: Props) {
    return (
        <p
            role="status"
            data-test="team-invitation-alert"
            className="flex items-start gap-3 rounded-panel border border-line bg-paper px-4 py-3"
        >
            <Mail className="mt-1 size-4 shrink-0" aria-hidden="true" />
            <span>
                {action === 'login' ? 'Masuk' : 'Buat akun'} untuk bergabung
                dengan studio <strong>{invitation.teamName}</strong>.
            </span>
        </p>
    );
}
