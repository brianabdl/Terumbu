import { Head, Link, usePage } from '@inertiajs/react';
import { reefButton } from '@/lib/reef-button';
import { home } from '@/routes';
import { entry } from '@/routes/tracker';

const messages: Record<number, { title: string; body: string }> = {
    403: {
        title: 'Anda tidak punya akses ke halaman ini',
        body: 'Halaman ini hanya untuk anggota studio dengan peran tertentu, atau untuk klien proyek ini. Masuk dengan akun yang tepat, atau minta akses ke pemilik studio.',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        body: 'Tautannya mungkin salah ketik atau sudah tidak berlaku. Klien yang membuka proyek dari WhatsApp bisa memasukkan kode proyek di halaman Lacak proyek.',
    },
    429: {
        title: 'Terlalu banyak percobaan',
        body: 'Tunggu beberapa menit, lalu coba lagi.',
    },
    500: {
        title: 'Ada yang tidak beres di sisi kami',
        body: 'Data Anda aman. Coba lagi beberapa saat lagi.',
    },
    503: {
        title: 'Terumbu sedang dirawat sebentar',
        body: 'Coba lagi beberapa menit lagi.',
    },
};

/**
 * The Indonesian error page (NFR-OPS-003): what happened and what to do,
 * without apologies or technical detail.
 */
export default function ErrorPage({ status }: { status: number }) {
    const { auth } = usePage().props;
    const message = messages[status] ?? messages[500];

    return (
        <>
            <Head title={message.title} />
            <main className="mx-auto grid max-w-xl place-items-center gap-5 px-5 py-24 text-center">
                <img src="/brand/terumbu-icon.svg" alt="" className="size-12" />
                <p className="text-small font-semibold tracking-[0.08em] text-ink-muted tabular-nums">
                    {status}
                </p>
                <h1 className="text-heading font-bold">{message.title}</h1>
                <p className="max-w-[48ch] text-ink-muted">{message.body}</p>
                <div className="flex flex-wrap justify-center gap-3">
                    <Link href={home()} className={reefButton()}>
                        Ke beranda Terumbu
                    </Link>
                    {!auth?.user && (
                        <Link
                            href={entry()}
                            className={reefButton({ variant: 'outline' })}
                        >
                            Lacak proyek
                        </Link>
                    )}
                </div>
            </main>
        </>
    );
}
