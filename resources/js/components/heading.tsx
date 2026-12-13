/** A section heading inside a page, with one line on what the section does. */
export default function Heading({
    title,
    description,
}: {
    title: string;
    description?: string;
}) {
    return (
        <header className="grid gap-1">
            <h2 className="text-subheading font-semibold">{title}</h2>
            {description && <p className="text-ink-muted">{description}</p>}
        </header>
    );
}
