import type { StageStatusValue } from '@/types';

/**
 * The slice of a project's stages the tracker shows before the client asks
 * for all of them: every stage that is moving (in progress or waiting for
 * the client), with one stage of context on each side. With nothing moving
 * it centres on the first stage not started, or the last stage once all
 * are done. Folding away a single stage saves nothing, so then it keeps all.
 *
 * @returns the slice as [start, end), end exclusive.
 */
export function stageFocus(stages: { status: StageStatusValue }[]): {
    start: number;
    end: number;
} {
    const moving = stages.flatMap((stage, position) =>
        stage.status === 'in_progress' || stage.status === 'awaiting_approval'
            ? [position]
            : [],
    );
    const firstPending = stages.findIndex(
        (stage) => stage.status === 'pending',
    );
    const anchors =
        moving.length > 0
            ? moving
            : [firstPending === -1 ? stages.length - 1 : firstPending];

    const start = Math.max(0, Math.min(...anchors) - 1);
    const end = Math.min(stages.length, Math.max(...anchors) + 2);

    return stages.length - (end - start) <= 1
        ? { start: 0, end: stages.length }
        : { start, end };
}
