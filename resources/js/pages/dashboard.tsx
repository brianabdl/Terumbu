import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import PageHeader from '@/components/page-header';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import type { DashboardInvitation } from '@/types';

type Props = {
    pendingInvitations?: DashboardInvitation[];
};

/**
 * *Beranda*. The full dashboard (needs action, counts, active projects,
 * activity) arrives with projects in S20; until then it greets the person
 * and says what the space is for.
 */
export default function Dashboard({ pendingInvitations = [] }: Props) {
    const { auth, currentTeam } = usePage().props;
    const [showInvitations, setShowInvitations] = useState(
        pendingInvitations.length > 0,
    );
    const firstName = auth.user.name.split(' ')[0];

    return (
        <>
            <Head title="Beranda" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />

            <PageHeader
                title={`Halo, ${firstName}`}
                description={
                    currentTeam
                        ? `Ringkasan proyek ${currentTeam.name}.`
                        : undefined
                }
            />

            <section className="mt-16 flex flex-col items-center text-center">
                <h2 className="text-subheading font-semibold">
                    Belum ada proyek
                </h2>
                <p className="mt-2 max-w-[44ch] text-ink-muted">
                    Proyek, tahap dan pin revisi dari klien akan tampil di sini
                    begitu proyek pertama dibuat.
                </p>
            </section>
        </>
    );
}
