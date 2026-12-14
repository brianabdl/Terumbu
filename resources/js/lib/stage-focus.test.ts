import { describe, expect, it } from 'vite-plus/test';
import { stageFocus } from './stage-focus';
import type { StageStatusValue } from '@/types';

const stages = (...statuses: StageStatusValue[]) =>
    statuses.map((status) => ({ status }));

describe('stageFocus', () => {
    it('keeps one stage either side of the stage in progress', () => {
        expect(
            stageFocus(
                stages(
                    'completed',
                    'completed',
                    'completed',
                    'in_progress',
                    'pending',
                    'pending',
                    'pending',
                    'pending',
                ),
            ),
        ).toEqual({ start: 2, end: 5 });
    });

    it('spans every moving stage when several run at once', () => {
        expect(
            stageFocus(
                stages(
                    'completed',
                    'awaiting_approval',
                    'completed',
                    'in_progress',
                    'pending',
                    'pending',
                    'pending',
                ),
            ),
        ).toEqual({ start: 0, end: 5 });
    });

    it('centres on the first stage not started when nothing moves', () => {
        expect(
            stageFocus(
                stages('pending', 'pending', 'pending', 'pending', 'pending'),
            ),
        ).toEqual({ start: 0, end: 2 });
    });

    it('ends on the last stage once every stage is done', () => {
        expect(
            stageFocus(
                stages(
                    'completed',
                    'completed',
                    'completed',
                    'completed',
                    'completed',
                ),
            ),
        ).toEqual({ start: 3, end: 5 });
    });

    it('keeps all stages when folding would hide only one', () => {
        expect(
            stageFocus(
                stages('completed', 'in_progress', 'pending', 'pending'),
            ),
        ).toEqual({ start: 0, end: 4 });
    });

    it('handles a project without stages', () => {
        expect(stageFocus([])).toEqual({ start: 0, end: 0 });
    });
});
