import { Head, Link, router, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { archive, create, duplicate, edit, restore } from '@/routes/templates';
import type { TemplateSummary } from '@/types';

type Props = {
    templates: TemplateSummary[];
    canManage: boolean;
};

/**
 * *Template*: the stage lists new projects start from. Editing a template
 * never changes projects already running (STG-003).
 */
export default function TemplatesIndex({ templates, canManage }: Props) {
    const { currentTeam, errors } = usePage().props;
    const studio = currentTeam?.slug ?? '';

    const send = (
        action: typeof archive | typeof restore | typeof duplicate,
        id: number,
    ) => {
        router.visit(action({ current_team: studio, stageTemplate: id }), {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Template" />

            <PageHeader
                title="Template"
                description="Urutan tahap yang dipakai saat membuat proyek. Mengubah template tidak mengubah proyek yang sudah berjalan."
                actions={
                    canManage && (
                        <Link
                            href={create({ current_team: studio })}
                            className={reefButton()}
                        >
                            <Plus aria-hidden="true" />
                            Buat template
                        </Link>
                    )
                }
            />

            <InputError
                message={(errors as Record<string, string>).template}
                className="mt-6"
            />

            {templates.length === 0 && (
                <p className="mt-16 text-center text-ink-muted">
                    Belum ada template. Buat satu untuk menyusun tahap proyek.
                </p>
            )}

            <ul
                className={cn(
                    'mt-8 divide-y divide-line border-y border-line',
                    templates.length === 0 && 'hidden',
                )}
            >
                {templates.map((template) => (
                    <li
                        key={template.id}
                        className="flex flex-wrap items-center gap-4 py-4"
                        data-test="template-row"
                    >
                        <div className="min-w-0 flex-1">
                            <Link
                                href={edit({
                                    current_team: studio,
                                    stageTemplate: template.id,
                                })}
                                className="font-semibold underline decoration-line-strong underline-offset-4 hover:decoration-ink"
                            >
                                {template.name}
                            </Link>
                            <p className="text-small text-ink-muted">
                                {template.stageCount} tahap
                                {template.isArchived && ', diarsipkan'}
                            </p>
                        </div>

                        {canManage && (
                            <div className="flex gap-2">
                                <button
                                    type="button"
                                    className={reefButton({
                                        variant: 'outline',
                                        size: 'sm',
                                    })}
                                    onClick={() => send(duplicate, template.id)}
                                >
                                    Duplikat
                                </button>
                                <button
                                    type="button"
                                    className={reefButton({
                                        variant: 'outline',
                                        size: 'sm',
                                    })}
                                    onClick={() =>
                                        send(
                                            template.isArchived
                                                ? restore
                                                : archive,
                                            template.id,
                                        )
                                    }
                                >
                                    {template.isArchived
                                        ? 'Pakai lagi'
                                        : 'Arsipkan'}
                                </button>
                            </div>
                        )}
                    </li>
                ))}
            </ul>
        </>
    );
}
