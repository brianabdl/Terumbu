import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { home } from '@/routes';

const sections: { title: string; body: ReactNode }[] = [
    {
        title: 'Data yang dicatat',
        body: (
            <ul className="grid list-disc gap-2 pl-5">
                <li>
                    Akun anggota studio: nama, email dan kata sandi yang
                    disimpan dalam bentuk acak (hash).
                </li>
                <li>
                    Detail studio: nama, kategori, kota, nomor WhatsApp dan
                    logo.
                </li>
                <li>
                    Klien: nama dan nomor WhatsApp, dicatat oleh studio setelah
                    klien setuju.
                </li>
                <li>
                    Proyek: alamat lokasi, nilai, jadwal, tahap, catatan dan
                    foto yang diunggah studio.
                </li>
                <li>
                    Persetujuan klien: pernyataan yang disetujui, waktu, alamat
                    IP dan jenis peramban, sebagai bukti persetujuan.
                </li>
                <li>
                    Satu cookie di perangkat klien yang menyimpan akses ke
                    proyek selama 30 hari.
                </li>
            </ul>
        ),
    },
    {
        title: 'Untuk apa',
        body: 'Hanya untuk menjalankan proyek: menunjukkan kemajuan kepada klien, mencatat persetujuan, revisi dan pembayaran, serta mengirim tautan proyek lewat WhatsApp. Terumbu tidak memakai iklan, analitik pihak ketiga atau skrip pelacak, dan tidak menjual data.',
    },
    {
        title: 'Siapa yang bisa melihat',
        body: 'Data proyek hanya terlihat oleh anggota studio yang menangani proyek dan klien proyek itu. Klien membuka proyeknya dengan kode proyek dan nomor WhatsApp-nya, dan tidak bisa melihat proyek lain. Foto disimpan di server tertutup dan dibuka lewat tautan berbatas waktu. Halaman publik tidak pernah menampilkan nama, nomor WhatsApp, alamat lengkap atau foto klien.',
    },
    {
        title: 'Berapa lama disimpan',
        body: 'Data proyek disimpan selama akun studio aktif, karena riwayat, persetujuan dan pembayaran adalah catatan yang perlu dipegang studio dan klien. Akses klien di sebuah perangkat berakhir setelah 30 hari, saat klien keluar dari perangkat itu, atau saat studio mengganti kode proyek.',
    },
    {
        title: 'Cookie',
        body: 'Terumbu memakai cookie yang diperlukan saja: sesi masuk anggota studio, perlindungan formulir, dan satu cookie terenkripsi di perangkat klien yang menyimpan akses ke proyeknya. Tidak ada cookie iklan atau pelacak.',
    },
    {
        title: 'Keamanan',
        body: 'Akses dibatasi per studio dan per proyek. Kode proyek dan nomor WhatsApp dibatasi jumlah percobaannya, sesi klien disimpan dalam bentuk acak, dan studio bisa mengganti kode proyek kapan saja untuk menutup semua akses klien lama.',
    },
    {
        title: 'Meminta data diubah atau dihapus',
        body: 'Klien dapat meminta studio yang mendaftarkan datanya untuk memperbaiki atau menghapus data tersebut. Studio dapat menghapus akunnya sendiri dari pengaturan akun. Catatan persetujuan dan pembayaran disimpan selama proyeknya ada, karena menjadi bukti bagi kedua pihak.',
    },
    {
        title: 'Pengelola',
        body: 'Terumbu dibuat dan dikelola oleh tim pengembangnya sebagai karya Techcomfest 2027. Semua studio dan proyek di mode demo fiktif.',
    },
];

/**
 * The privacy notice (PUB-005, NFR-PRIV-001): what is collected, why, who
 * sees it, how long it is kept, cookies, security and how to ask for
 * changes.
 */
export default function Privacy() {
    return (
        <>
            <Head title="Kebijakan privasi" />

            <main className="mx-auto max-w-2xl px-5 pt-10 sm:pt-16">
                <Link
                    href={home()}
                    className="flex w-fit items-center gap-2 rounded-control"
                >
                    <img
                        src="/brand/terumbu-icon.svg"
                        alt=""
                        className="size-8"
                    />
                    <span className="text-subheading font-bold tracking-tight">
                        terumbu
                    </span>
                </Link>

                <h1 className="mt-10 text-title font-bold">
                    Kebijakan privasi
                </h1>
                <p className="mt-4 max-w-[62ch] text-subheading text-ink-muted">
                    Terumbu membantu studio arsitektur, interior dan kontraktor
                    menunjukkan kemajuan proyek kepada klien. Halaman ini
                    menjelaskan data apa yang dicatat dan bagaimana data itu
                    dijaga.
                </p>

                <div className="mt-10 grid gap-px overflow-hidden rounded-sheet border border-line bg-line">
                    {sections.map((section) => (
                        <section
                            key={section.title}
                            className="grid gap-3 bg-white p-6 sm:p-8"
                        >
                            <h2 className="text-heading font-bold">
                                {section.title}
                            </h2>
                            <div className="max-w-[62ch]">{section.body}</div>
                        </section>
                    ))}
                </div>
            </main>
        </>
    );
}
