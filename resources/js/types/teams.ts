export type TeamRole = 'owner' | 'admin' | 'member';

export type Team = {
    id: number;
    name: string;
    slug: string;
    isPersonal: boolean;
    role?: TeamRole;
    roleLabel?: string;
    isCurrent?: boolean;
    logoUrl?: string | null;
};

export type TeamMember = {
    id: number;
    name: string;
    email: string;
    avatar?: string | null;
    role: TeamRole;
    role_label: string;
};

export type TeamInvitation = {
    code: string;
    email: string;
    role: TeamRole;
    role_label: string;
    created_at: string;
};

export type TeamInvitationContext = {
    code: string;
    teamName: string;
};

export type DashboardInvitation = {
    code: string;
    inviterName: string;
    team: {
        name: string;
        slug: string;
    };
};

export type TeamPermissions = {
    canUpdateTeam: boolean;
    canDeleteTeam: boolean;
    canAddMember: boolean;
    canUpdateMember: boolean;
    canRemoveMember: boolean;
    canCreateInvitation: boolean;
    canCancelInvitation: boolean;
};

export type RoleOption = {
    value: TeamRole;
    label: string;
};

export type CategoryOption = {
    value: string;
    label: string;
};

export type StudioDetails = {
    id: number;
    name: string;
    slug: string;
    category: string | null;
    city: string | null;
    whatsappNumber: string | null;
    logoUrl: string | null;
};

export type StageKindValue = 'design' | 'construction' | 'other';

export type TemplateSummary = {
    id: number;
    name: string;
    stageCount: number;
    isArchived: boolean;
};

export type TemplateStageInput = {
    name: string;
    kind: StageKindValue;
    requires_approval: boolean;
    revision_allowance: number | null;
};
