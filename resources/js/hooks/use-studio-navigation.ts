import { usePage } from '@inertiajs/react';
import { Building2, House, ListOrdered, Users } from 'lucide-react';
import { dashboard } from '@/routes';
import { index as templates } from '@/routes/templates';
import { edit } from '@/routes/teams';
import { index as members } from '@/routes/teams/members';
import type { NavItem } from '@/types';

/**
 * The studio's main navigation (DESIGN.md section 7, D-023): Beranda,
 * Proyek, Template, Tim, Studio. Proyek joins with projects in S07.
 * Empty when the user has no studio yet.
 */
export function useStudioNavigation(): NavItem[] {
    const { currentTeam } = usePage().props;

    if (!currentTeam) {
        return [];
    }

    return [
        { title: 'Beranda', href: dashboard(currentTeam.slug), icon: House },
        {
            title: 'Template',
            href: templates({ current_team: currentTeam.slug }),
            icon: ListOrdered,
        },
        { title: 'Tim', href: members(currentTeam.slug), icon: Users },
        { title: 'Studio', href: edit(currentTeam.slug), icon: Building2 },
    ];
}
