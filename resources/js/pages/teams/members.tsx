import { Head, router } from '@inertiajs/react';
import { Mail, UserPlus, X } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import InviteMemberModal from '@/components/invite-member-modal';
import PageHeader from '@/components/page-header';
import { useInitials } from '@/hooks/use-initials';
import { formatDate } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { destroy as destroyInvitation } from '@/routes/teams/invitations';
import {
    destroy as destroyMember,
    update as updateMember,
} from '@/routes/teams/members';
import type {
    RoleOption,
    TeamInvitation,
    TeamMember,
    TeamPermissions,
} from '@/types';

type Props = {
    team: { id: number; name: string; slug: string };
    members: TeamMember[];
    invitations: TeamInvitation[];
    permissions: TeamPermissions;
    availableRoles: RoleOption[];
};

/**
 * *Tim*: who works in the studio and with which role (WSP-006, WSP-007).
 */
export default function TeamMembers({
    team,
    members,
    invitations,
    permissions,
    availableRoles,
}: Props) {
    const getInitials = useInitials();
    const [inviteOpen, setInviteOpen] = useState(false);
    const [memberToRemove, setMemberToRemove] = useState<TeamMember | null>(
        null,
    );
    const [invitationToCancel, setInvitationToCancel] =
        useState<TeamInvitation | null>(null);

    const changeRole = (member: TeamMember, role: string) => {
        router.visit(updateMember([team.slug, member.id]), {
            data: { role },
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Tim" />

            <PageHeader
                title="Tim"
                description="Anggota studio dan perannya. Peran menentukan siapa yang boleh mengubah proyek, template dan pembayaran."
                actions={
                    permissions.canCreateInvitation && (
                        <button
                            type="button"
                            className={reefButton()}
                            onClick={() => setInviteOpen(true)}
                            data-test="invite-member-button"
                        >
                            <UserPlus aria-hidden="true" />
                            Undang anggota
                        </button>
                    )
                }
            />

            <section aria-labelledby="members-heading" className="mt-8">
                <h2 id="members-heading" className="sr-only">
                    Anggota
                </h2>
                <ul className="divide-y divide-line border-y border-line">
                    {members.map((member) => (
                        <li
                            key={member.id}
                            data-test="member-row"
                            className="flex flex-wrap items-center gap-4 py-4"
                        >
                            <span
                                aria-hidden="true"
                                className="flex size-10 shrink-0 items-center justify-center rounded-full bg-paper text-small font-semibold"
                            >
                                {getInitials(member.name)}
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate font-semibold">
                                    {member.name}
                                </p>
                                <p className="truncate text-small text-ink-muted">
                                    {member.email}
                                </p>
                            </div>

                            {member.role !== 'owner' &&
                            permissions.canUpdateMember ? (
                                <label className="flex items-center gap-2 text-small text-ink-muted">
                                    <span className="sr-only">
                                        Peran {member.name}
                                    </span>
                                    <select
                                        value={member.role}
                                        onChange={(event) =>
                                            changeRole(
                                                member,
                                                event.target.value,
                                            )
                                        }
                                        className="h-11 rounded-control border border-line-strong bg-white px-3 text-body font-semibold text-ink"
                                        data-test="member-role-select"
                                    >
                                        {availableRoles.map((role) => (
                                            <option
                                                key={role.value}
                                                value={role.value}
                                            >
                                                {role.label}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            ) : (
                                <span className="rounded-full border border-line bg-paper px-2.5 py-1 text-small font-semibold">
                                    {member.role_label}
                                </span>
                            )}

                            {member.role !== 'owner' &&
                                permissions.canRemoveMember && (
                                    <button
                                        type="button"
                                        className={cn(
                                            reefButton({
                                                variant: 'outline',
                                                size: 'sm',
                                            }),
                                            'w-11 px-0',
                                        )}
                                        onClick={() =>
                                            setMemberToRemove(member)
                                        }
                                        aria-label={`Keluarkan ${member.name}`}
                                        data-test="member-remove-button"
                                    >
                                        <X aria-hidden="true" />
                                    </button>
                                )}
                        </li>
                    ))}
                </ul>
            </section>

            {invitations.length > 0 && (
                <section
                    aria-labelledby="invitations-heading"
                    className="mt-12"
                >
                    <h2
                        id="invitations-heading"
                        className="text-subheading font-semibold"
                    >
                        Undangan terkirim
                    </h2>
                    <p className="mt-1 text-ink-muted">
                        Belum diterima oleh orang yang diundang.
                    </p>
                    <ul className="mt-4 divide-y divide-line border-y border-line">
                        {invitations.map((invitation) => (
                            <li
                                key={invitation.code}
                                data-test="invitation-row"
                                className="flex flex-wrap items-center gap-4 py-4"
                            >
                                <span
                                    aria-hidden="true"
                                    className="flex size-10 shrink-0 items-center justify-center rounded-full border border-dashed border-line-strong"
                                >
                                    <Mail className="size-4.5" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="truncate font-semibold">
                                        {invitation.email}
                                    </p>
                                    <p className="text-small text-ink-muted">
                                        {invitation.role_label}, dikirim{' '}
                                        {formatDate(invitation.created_at)}
                                    </p>
                                </div>
                                {permissions.canCancelInvitation && (
                                    <button
                                        type="button"
                                        className={reefButton({
                                            variant: 'outline',
                                            size: 'sm',
                                        })}
                                        onClick={() =>
                                            setInvitationToCancel(invitation)
                                        }
                                        data-test="invitation-cancel-button"
                                    >
                                        Batalkan undangan
                                    </button>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {permissions.canCreateInvitation && (
                <InviteMemberModal
                    team={team}
                    availableRoles={availableRoles}
                    open={inviteOpen}
                    onOpenChange={setInviteOpen}
                />
            )}

            <ConfirmDialog
                open={memberToRemove !== null}
                onOpenChange={(open) => !open && setMemberToRemove(null)}
                title={`Keluarkan ${memberToRemove?.name ?? ''}?`}
                description="Orang ini tidak bisa lagi membuka proyek studio. Riwayat yang pernah dibuatnya tetap tersimpan."
                confirmLabel="Keluarkan dari tim"
                action={
                    memberToRemove
                        ? destroyMember([team.slug, memberToRemove.id])
                        : null
                }
                danger
            />

            <ConfirmDialog
                open={invitationToCancel !== null}
                onOpenChange={(open) => !open && setInvitationToCancel(null)}
                title="Batalkan undangan?"
                description={`Tautan undangan untuk ${invitationToCancel?.email ?? ''} tidak bisa dipakai lagi.`}
                confirmLabel="Batalkan undangan"
                cancelLabel="Biarkan"
                action={
                    invitationToCancel
                        ? destroyInvitation([
                              team.slug,
                              invitationToCancel.code,
                          ])
                        : null
                }
                danger
            />
        </>
    );
}
