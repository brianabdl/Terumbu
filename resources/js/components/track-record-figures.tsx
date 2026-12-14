import type { TrackRecordData } from '@/types';

const NOT_ENOUGH = 'Belum cukup data';

/**
 * The track record's figures, each with its sample size and one sentence on
 * how it is counted (REP-003, REP-004, REP-007). Shared by the public
 * profile and the owner's settings page, so both say the same.
 */
export default function TrackRecordFigures({
    record,
}: {
    record: TrackRecordData;
}) {
    const figures = [
        {
            label: 'Proyek selesai',
            value: String(record.completed),
            sample:
                record.cancelled > 0
                    ? `${record.cancelled} proyek dibatalkan`
                    : null,
            method: 'Proyek yang semua tahapnya selesai. Proyek yang dibatalkan dihitung terpisah.',
        },
        {
            label: 'Selesai tepat waktu',
            value:
                record.onTime.value === null
                    ? NOT_ENOUGH
                    : `${record.onTime.value}%`,
            sample: `dari ${record.onTime.sample} proyek`,
            method: 'Selesai pada atau sebelum target yang berlaku saat proyek selesai.',
        },
        {
            label: 'Target pernah dimundurkan',
            value:
                record.extended.value === null
                    ? NOT_ENOUGH
                    : `${record.extended.value}%`,
            sample: `dari ${record.extended.sample} proyek`,
            method: 'Proyek selesai yang target selesainya pernah diubah ke tanggal lebih lambat, selalu dengan alasan yang dilihat klien.',
        },
        {
            label: 'Persetujuan klien tercatat',
            value: String(record.approvals),
            sample: null,
            method: 'Setiap persetujuan disimpan dengan pernyataan, waktu dan perangkat klien, dan tidak bisa diubah.',
        },
        {
            label: 'Rata-rata putaran revisi',
            value:
                record.rounds.value === null
                    ? NOT_ENOUGH
                    : record.rounds.value.toLocaleString('id-ID'),
            sample: `dari ${record.rounds.sample} tahap desain disetujui${record.rounds.extra ? `, ditambah ${record.rounds.extra.toLocaleString('id-ID')} putaran tambahan` : ''}`,
            method: 'Versi desain yang menjawab revisi klien, per tahap desain yang sudah disetujui.',
        },
    ];

    return (
        <dl className="grid gap-px overflow-hidden rounded-sheet border border-line bg-line sm:grid-cols-2 lg:grid-cols-3">
            {figures.map((figure) => (
                <div
                    key={figure.label}
                    className="grid content-start gap-1 bg-white p-6"
                >
                    <dt className="text-small font-semibold text-ink-muted">
                        {figure.label}
                    </dt>
                    <dd
                        className={
                            figure.value === NOT_ENOUGH
                                ? 'text-subheading font-semibold text-ink-muted'
                                : 'text-title font-bold tabular-nums'
                        }
                    >
                        {figure.value}
                    </dd>
                    {figure.sample && (
                        <dd className="text-small text-ink-muted tabular-nums">
                            {figure.sample}
                        </dd>
                    )}
                    <dd className="mt-2 text-small text-ink-muted">
                        {figure.method}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
