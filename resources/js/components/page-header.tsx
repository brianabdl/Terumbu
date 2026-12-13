import type { ReactNode } from 'react';

type PageHeaderProps = {
    title: string;
    description?: string;
    actions?: ReactNode;
};

/**
 * The title block at the top of every studio page: the page's name, one
 * plain line on what it is for, and its main action on the right.
 */
export default function PageHeader({
    title,
    description,
    actions,
}: PageHeaderProps) {
    return (
        <header className="flex flex-wrap items-end justify-between gap-4 border-b border-line pb-6">
            <div className="min-w-0">
                <h1 className="text-heading font-bold md:text-title">
                    {title}
                </h1>
                {description && (
                    <p className="mt-2 max-w-[62ch] text-ink-muted">
                        {description}
                    </p>
                )}
            </div>
            {actions && <div className="flex gap-3">{actions}</div>}
        </header>
    );
}
