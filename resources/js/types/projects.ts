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
};

export type StageStatusValue =
    | 'pending'
    | 'in_progress'
    | 'awaiting_approval'
    | 'completed';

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
