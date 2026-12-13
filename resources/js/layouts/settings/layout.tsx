import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import PageHeader from '@/components/page-header';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { index as studios } from '@/routes/teams';

const tabs = [
    { title: 'Profil', href: editProfile() },
    { title: 'Keamanan', href: editSecurity() },
    { title: 'Studio saya', href: studios() },
];

/** The person's own account: profile, sign-in security and their studios. */
export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <>
            <PageHeader
                title="Akun"
                description="Data diri, keamanan masuk dan studio tempat Anda bekerja."
            />

            <nav aria-label="Akun" className="border-b border-line">
                <ul className="-mb-px flex gap-6 overflow-x-auto">
                    {tabs.map((tab) => {
                        const active = isCurrentOrParentUrl(tab.href);

                        return (
                            <li key={toUrl(tab.href)}>
                                <Link
                                    href={tab.href}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'flex min-h-12 items-center border-b-2 whitespace-nowrap transition-colors duration-150 ease-reef',
                                        active
                                            ? 'border-ink font-semibold text-ink'
                                            : 'border-transparent text-ink-muted hover:text-ink',
                                    )}
                                >
                                    {tab.title}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <div className="mt-8 max-w-xl space-y-12">{children}</div>
        </>
    );
}
