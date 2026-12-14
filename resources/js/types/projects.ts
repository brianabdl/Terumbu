export type ProjectStatusValue =
    | 'active'
    | 'on_hold'
    | 'completed'
    | 'cancelled';

export type ProjectCard = {
    id: number;
    code: string;
    title: string;
    type: string;
    typeLabel: string;
    city: string;
    clientName: string;
    targetDate: string;
    status: ProjectStatusValue;
    isLate: boolean;
    progress: { done: number; total: number };
};

export type ProjectDetail = ProjectCard & {
    address: string;
    value: number;
    startDate: string;
    statusReason: string | null;
    completedAt: string | null;
    clientWhatsapp: string;
    /** When the client last had the tracker open (TRK-015). */
    clientLastSeenAt: string | null;
};

export type StageStatusValue =
    | 'pending'
    | 'in_progress'
    | 'awaiting_approval'
    | 'completed';

export type StagePhoto = {
    id: number;
    url: string;
    thumbnailUrl: string;
    width: number;
    height: number;
};

export type StageUpdateItem = {
    id: number;
    authorName: string;
    note: string | null;
    /** The day it happened, which may differ from the day it was posted. */
    happenedOn: string;
    postedAt: string;
    editedAt: string | null;
    photos: StagePhoto[];
    /** Studio side only. */
    canEdit?: boolean;
    hidden?: { reason: string | null; by: string | null } | null;
    edits?: {
        editor: string;
        at: string;
        previousNote: string | null;
        photosRemoved: number;
    }[];
};

export type ProjectStage = {
    id: number;
    position: number;
    name: string;
    kind: string;
    kindLabel: string;
    requiresApproval: boolean;
    status: StageStatusValue;
    statusLabel: string;
    dueDate: string | null;
    isOverdue: boolean;
    startedAt: string | null;
    completedAt: string | null;
    /** The earlier gated stage the client must approve first (STG-006). */
    blockedBy: string | null;
    /** The client's latest revision note while the stage is reworked. */
    revisionNote: string | null;
    /** Design versions sent to the client so far (F04). */
    publishedVersions: number;
    /** The day of the newest visible update (SIT-007). */
    latestUpdateOn: string | null;
    /** What the client confirms, while the stage awaits approval (STG-011). */
    approvalStatement: string | null;
    updates: StageUpdateItem[];
};

export type TimelineItem = {
    id: number;
    type: string;
    category: string;
    sentence: string;
    occurredAt: string;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type Option = { value: string; label: string };

export type ShareMessage = {
    key: string;
    template: string;
    stageId: number | null;
    label: string;
    text: string;
    instalmentId?: number;
};

export type PaymentRow = {
    id: number;
    amount: number;
    paidOn: string;
    method: string;
    reference: string | null;
    isEarly: boolean;
    proofUrl: string | null;
    proofThumbnailUrl: string | null;
    /** Studio side only: never sent to the tracker (TRK-012). */
    recordedBy?: string;
    voidedAt: string | null;
    voidedBy?: string | null;
    voidReason: string | null;
};

export type InstalmentRow = {
    id: number;
    position: number;
    label: string;
    amount: number;
    paid: number;
    unpaid: number;
    payments: PaymentRow[];
    kind: 'planned' | 'additional_work';
    stageId: number | null;
    stageName: string | null;
    termDays: number;
    status:
        | 'scheduled'
        | 'due'
        | 'overdue'
        | 'partially_paid'
        | 'paid'
        | 'cancelled';
    statusLabel: string;
    dueDate: string | null;
    cancelReason: string | null;
};

export type PaymentSummary = {
    value: number;
    planTotal: number;
    paid: number;
    dueNow: number;
    remaining: number;
    shortfall: number;
    instalments: InstalmentRow[];
};

export type CostLine = {
    id: number;
    description: string;
    estimated: number;
    /** Only present when the viewer may see actual amounts (CST-005). */
    actual?: number | null;
    variance?: number | null;
};

export type CostCategoryGroup = {
    value: string;
    label: string;
    items: CostLine[];
    estimatedTotal: number;
    actualTotal?: number;
    actualCount?: number;
    varianceTotal?: number;
};

export type CostSummary = {
    categories: CostCategoryGroup[];
    estimatedTotal: number;
    actualTotal?: number;
    actualCount?: number;
    varianceTotal?: number;
    showsActual?: boolean;
};
