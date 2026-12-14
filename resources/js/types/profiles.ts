export type Rate = { value: number | null; sample: number };

export type TrackRecordData = {
    completed: number;
    cancelled: number;
    onTime: Rate;
    extended: Rate;
    approvals: number;
    rounds: { value: number | null; extra: number | null; sample: number };
    projects: {
        id: number;
        title: string | null;
        type: string;
        city: string;
        year: number | null;
        coverUrl: string | null;
    }[];
};
