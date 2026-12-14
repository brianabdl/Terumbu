export type SavedView = {
    name: string;
    orbit: string;
    target: string;
    fov: string;
};

export type DesignImage = {
    id: number;
    url: string;
    thumbnailUrl: string;
    width: number;
    height: number;
};

export type DesignVersionView = {
    id: number;
    number: number | null;
    label: string;
    kind: 'model' | 'images';
    status: 'draft' | 'in_review' | 'superseded' | 'approved';
    statusLabel: string;
    changeNote: string | null;
    /** *Putaran revisi*, *Putaran tambahan* or *Perbaikan dari studio*. */
    roundLabel: string | null;
    authorName: string;
    publishedAt: string | null;
    createdAt: string;
    modelUrl: string | null;
    posterUrl: string | null;
    savedViews: SavedView[];
    images: DesignImage[];
};

/** Where a viewer looks: a model camera, or an image with zoom and pan. */
export type CameraView =
    | { type: 'model'; orbit: string; target: string; fov: string }
    | { type: 'image'; image: number; zoom: number; x: number; y: number };

/** A point on the design: a surface point on the model, or x/y on an image. */
export type DesignPoint =
    | { type: 'model'; position: string; normal: string }
    | { type: 'image'; image: number; x: number; y: number };

export type ViewerMarker = {
    id: number;
    number: number;
    point: DesignPoint;
    /** Tailwind classes for the marker fill (DESIGN.md §3, F04 §8). */
    tone: string;
    label: string;
    selected?: boolean;
};

export type PinStatusValue =
    | 'open'
    | 'in_progress'
    | 'done'
    | 'declined'
    | 'withdrawn';

export type PinMessageItem = {
    id: number;
    authorType: 'client' | 'member' | 'system';
    authorName: string;
    body: string;
    imageUrl: string | null;
    createdAt: string;
};

export type PinItem = {
    id: number;
    number: number;
    versionId: number;
    versionNumber: number | null;
    authorType: 'client' | 'member' | 'system';
    authorName: string;
    isInternal: boolean;
    point: DesignPoint | null;
    camera: CameraView | null;
    note: string;
    referencePhotoUrl: string | null;
    status: PinStatusValue;
    statusLabel: string;
    declineReason: string | null;
    answeredIn: number | null;
    isAdditionalWork: boolean;
    additionalWorkOutcome: string | null;
    createdAt: string;
    messages: PinMessageItem[];
    /** Tracker only: the client placed this pin themselves. */
    isOwn?: boolean;
};

export type RevisionRounds = {
    allowance: number;
    used: number;
    left: number;
    additional: number;
    label: string;
};
