import { Link, usePage } from '@inertiajs/react';
import { FlaskConical } from 'lucide-react';
import { show } from '@/routes/tracker';
import { cn } from '@/lib/utils';

export type DemoPanelData = {
    password: string;
    accounts: { email: string; name: string; role: string; studio: string }[];
    projects: {
        code: string;
        title: string;
        whatsapp: string;
        studio: string;
    }[];
};

/**
 * *Coba demo* (PUB-006, F15): demo logins and tracker codes so a judge can
 * try both sides in minutes. The server sends it only in demo mode, and
 * every studio, person and project in it is fictional.
 */
export default function DemoPanel({ className }: { className?: string }) {
    const demo = usePage().props.demo as DemoPanelData | null | undefined;

    if (!demo) {
        return null;
    }

    return (
        <section
            aria-labelledby="demo-panel-heading"
            className={cn(
                'rounded-sheet border border-line bg-white p-5 text-ink sm:p-6',
                className,
            )}
        >
            <h2
                id="demo-panel-heading"
                className="flex items-center gap-2 text-subheading font-semibold"
            >
                <FlaskConical aria-hidden="true" className="size-5" />
                Coba demo
            </h2>
            <p className="mt-1 text-small text-ink-muted">
                Semua akun, studio dan proyek di sini fiktif. Kata sandi semua
                akun:{' '}
                <code className="rounded bg-paper px-1.5 py-0.5 font-semibold text-ink">
                    {demo.password}
                </code>
            </p>

            <div className="mt-4 grid gap-6 md:grid-cols-2">
                <div>
                    <h3 className="text-small font-semibold">
                        Masuk sebagai studio
                    </h3>
                    <ul className="mt-2 grid gap-2">
                        {demo.accounts.map((account) => (
                            <li key={account.email} className="text-small">
                                <span className="font-semibold break-all">
                                    {account.email}
                                </span>
                                <span className="block text-ink-muted">
                                    {account.name}, {account.role.toLowerCase()}{' '}
                                    {account.studio}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
                <div>
                    <h3 className="text-small font-semibold">
                        Buka sebagai klien
                    </h3>
                    <ul className="mt-2 grid gap-2">
                        {demo.projects.map((project) => (
                            <li key={project.code} className="text-small">
                                <Link
                                    href={show({ code: project.code })}
                                    className="font-semibold tracking-[0.08em] tabular-nums underline decoration-line-strong underline-offset-4"
                                >
                                    {project.code}
                                </Link>{' '}
                                <span className="tabular-nums">
                                    {project.whatsapp}
                                </span>
                                <span className="block text-ink-muted">
                                    {project.title}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </section>
    );
}
