import InvitationList from '@/components/invitation-list';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { DashboardInvitation } from '@/types';

type Props = {
    invitations: DashboardInvitation[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export default function PendingInvitationsModal({
    invitations,
    open,
    onOpenChange,
}: Props) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                data-test="pending-invitations-modal"
                className="rounded-sheet border-line"
            >
                <DialogHeader>
                    <DialogTitle className="text-heading font-bold">
                        Undangan studio
                    </DialogTitle>
                    <DialogDescription className="text-ink-muted">
                        Gabung untuk ikut mengerjakan proyek studio itu.
                    </DialogDescription>
                </DialogHeader>

                <InvitationList
                    invitations={invitations}
                    onLastDeclined={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}
