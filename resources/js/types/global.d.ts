import type { ModelViewerElement } from '@google/model-viewer';
import type { Auth } from '@/types/auth';
import type { Team } from '@/types/teams';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }

    namespace JSX {
        interface IntrinsicElements {
            /** Google's <model-viewer> web component, loaded on demand. */
            'model-viewer': DetailedHTMLProps<
                HTMLAttributes<ModelViewerElement>,
                ModelViewerElement
            > & {
                src: string;
                alt: string;
                poster?: string;
                'camera-controls'?: boolean;
                'disable-pan'?: boolean;
                'camera-orbit'?: string;
                'min-camera-orbit'?: string;
                'max-camera-orbit'?: string;
                'field-of-view'?: string;
                'interaction-prompt'?: string;
                'shadow-intensity'?: string;
                'shadow-softness'?: string;
                exposure?: string;
                'tone-mapping'?: string;
                'interpolation-decay'?: string;
                'environment-image'?: string;
            };
        }
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            currentTeam: Team | null;
            teams: Team[];
            [key: string]: unknown;
        };
    }
}
