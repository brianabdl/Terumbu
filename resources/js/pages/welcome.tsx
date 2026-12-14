import { Head, Link, usePage } from '@inertiajs/react';
import {
    BadgeCheck,
    Box,
    Calculator,
    Camera,
    Plus,
    Repeat,
    ShieldCheck,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import {
    AnimatePresence,
    m,
    useReducedMotion,
    useScroll,
    useTransform,
} from 'motion/react';
import { useId, useState } from 'react';
import type { MouseEvent, ReactNode } from 'react';
import DemoPanel from '@/components/demo-panel';
import HeroTrackerCard from '@/components/landing/hero-tracker-card';
import {
    CountUp,
    DrawnRule,
    LandingMotion,
    Reveal,
    StaggerItem,
    StaggerList,
    WordReveal,
    reefEase,
} from '@/components/landing/motion';
import RevisionPinDemo from '@/components/landing/revision-pin-demo';
import {
    HeroBand,
    ScrollGridBand,
    ScrollLayFlat,
    ScrollParallax,
    ScrollSlide,
    ScrollSteps,
} from '@/components/landing/scroll-effects';
import SeasonalSnowfall from '@/components/landing/seasonal-snowfall';
import ReefMeter from '@/components/reef-meter';
import StatusBadge from '@/components/status-badge';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { dashboard, login, privacy, register } from '@/routes';
import { entry as trackerEntry } from '@/routes/tracker';

const evidence = [
    {
        figure: '56,5%',
        text: 'pembengkakan biaya di sebuah kontraktor besar Indonesia disebabkan oleh perubahan desain.',
        source: 'Ramadhan dkk., 2025',
        href: 'https://consensus.app/papers/details/w:7c46dcb9-41f3-4547-aa5d-83471c116039/',
    },
    {
        figure: '35,2%',
        text: 'kontrak konstruksi milik satu pemilik proyek di Indonesia berakhir sengketa, rata-rata 16 bulan sampai selesai.',
        source: 'Barnado dkk., 2024',
        href: 'https://consensus.app/papers/details/w:68c627d0-86c2-4b05-9b6a-fe2f64e432a0/',
    },
    {
        figure: '77%',
        text: 'proyek dalam satu studi kasus subkontraktor di Inggris mengalami pembayaran terlambat. Kontraktor kecil paling rentan.',
        source: 'Bolton dkk., 2022',
        href: 'https://consensus.app/papers/details/w:a5c7fcfe-8873-4b80-a3e4-fe423a57851c/',
    },
];

const steps = [
    {
        title: 'Catat proyek',
        text: 'Isi klien, nilai proyek, target selesai, dan tahap dari template studio. Proyek langsung mendapat kode seperti TRB-7K2M.',
    },
    {
        title: 'Kabari klien',
        text: 'Satu tombol membuka WhatsApp dengan pesan siap kirim berisi kode proyek. Klien membukanya tanpa membuat akun.',
    },
    {
        title: 'Disetujui dan tercatat',
        text: 'Klien menyetujui tahap atau menaruh pin revisi. Setiap keputusan tersimpan dengan tanggal, dan termin berikutnya jatuh tempo.',
    },
];

const features: { icon: LucideIcon; title: string; text: string }[] = [
    {
        icon: Box,
        title: 'Review desain 3D',
        text: 'Klien memutar dan memperbesar model dari ponsel, lalu menaruh pin tepat di bagian yang ingin diubah. Setiap versi punya catatan perubahan.',
    },
    {
        icon: Repeat,
        title: 'Batas putaran revisi',
        text: 'Jumlah putaran disepakati di awal dan terlihat oleh kedua pihak. Permintaan di luar batas tercatat sebagai pekerjaan tambahan.',
    },
    {
        icon: BadgeCheck,
        title: 'Persetujuan tercatat',
        text: 'Setiap tahap yang disetujui tersimpan bersama tanggal dan versi desainnya, jadi tidak ada lagi "kok saya tidak pernah setuju?".',
    },
    {
        icon: Wallet,
        title: 'Termin pembayaran',
        text: 'Termin jatuh tempo saat tahapnya disetujui. Studio dan klien melihat yang sudah dibayar, yang jatuh tempo, dan sisanya.',
    },
    {
        icon: Camera,
        title: 'Foto progres lapangan',
        text: 'Foto dan catatan bertanggal dari lokasi, dikelompokkan per tahap konstruksi, supaya progres yang dilaporkan bisa dibuktikan.',
    },
    {
        icon: Calculator,
        title: 'RAB dan realisasi',
        text: 'Estimasi biaya per pekerjaan tampil berdampingan dengan biaya sebenarnya, sehingga klien tahu ke mana uangnya pergi.',
    },
];

const questions = [
    {
        question: 'Apakah klien perlu membuat akun?',
        answer: 'Tidak. Klien membuka proyeknya dengan kode proyek dan nomor WhatsApp yang terdaftar. Cocok untuk klien yang jarang memasang aplikasi baru.',
    },
    {
        question: 'Apakah Terumbu memproses pembayaran?',
        answer: 'Tidak. Terumbu hanya mencatat pembayaran yang diterima studio. Uang tetap ditransfer seperti biasa, dan catatan yang salah dibatalkan dengan alasan, bukan dihapus.',
    },
    {
        question: 'Bagaimana kalau klien meminta revisi melebihi batas?',
        answer: 'Permintaan tetap bisa dikirim, tetapi otomatis ditandai sebagai pekerjaan tambahan. Studio bisa menjadikannya termin pembayaran baru.',
    },
    {
        question: 'Bisakah dipakai tanpa model 3D?',
        answer: 'Bisa. Pin revisi juga bekerja pada render, denah, dan gambar kerja biasa, jadi tahap tanpa model 3D tetap tercatat dengan rapi.',
    },
];

export default function Welcome() {
    const { auth, currentTeam } = usePage().props;
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';
    const isSignedIn = Boolean(auth.user);

    const startHref = isSignedIn ? dashboardUrl : register();
    const startLabel = isSignedIn ? 'Buka dashboard' : 'Daftarkan studio';

    return (
        <>
            <Head title="Proyek bangunan yang transparan untuk studio dan klien" />

            <LandingMotion>
                <div className="min-h-screen bg-white font-sans text-body text-ink antialiased">
                    <SeasonalSnowfall />
                    <a
                        href="#konten"
                        className={cn(
                            reefButton({ variant: 'inverse', size: 'sm' }),
                            'absolute top-3 left-3 z-10 -translate-y-24 focus-visible:translate-y-0',
                        )}
                    >
                        Lewati ke konten
                    </a>

                    <HeroBand>
                        <m.header
                            initial={{ opacity: 0, y: -12 }}
                            animate={{ opacity: 1, y: 0 }}
                            transition={{ duration: 0.6 }}
                            className="relative mx-auto flex max-w-landing items-center justify-between gap-4 px-5 py-5 sm:px-8"
                        >
                            <Link
                                href="/"
                                className="flex items-center gap-2.5 rounded-control focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-focus"
                            >
                                <img
                                    src="/brand/terumbu-icon-inverse.svg"
                                    alt=""
                                    className="size-8"
                                />
                                <span className="text-subheading font-bold tracking-tight">
                                    terumbu
                                </span>
                            </Link>

                            <nav
                                aria-label="Utama"
                                className="flex items-center gap-1 sm:gap-2"
                            >
                                <div className="hidden items-center gap-1 md:flex">
                                    <NavAnchor href="#cara-kerja">
                                        Cara kerja
                                    </NavAnchor>
                                    <NavAnchor href="#demo">Demo</NavAnchor>
                                    <NavAnchor href="#fitur">Fitur</NavAnchor>
                                    <NavAnchor href="#tanya-jawab">
                                        Tanya jawab
                                    </NavAnchor>
                                </div>
                                {isSignedIn ? (
                                    <Link
                                        href={dashboardUrl}
                                        className={reefButton({
                                            variant: 'inverse',
                                            size: 'sm',
                                        })}
                                    >
                                        Buka dashboard
                                    </Link>
                                ) : (
                                    <>
                                        <NavAnchor
                                            href={trackerEntry().url}
                                            asLink
                                        >
                                            Lacak proyek
                                        </NavAnchor>
                                        <NavAnchor href={login().url} asLink>
                                            Masuk
                                        </NavAnchor>
                                        <Link
                                            href={register()}
                                            className={cn(
                                                reefButton({
                                                    variant: 'inverse',
                                                    size: 'sm',
                                                }),
                                                'ml-1',
                                            )}
                                        >
                                            Daftar
                                        </Link>
                                    </>
                                )}
                            </nav>
                        </m.header>

                        <section
                            id="konten"
                            aria-labelledby="hero-title"
                            className="relative mx-auto grid max-w-landing items-center gap-14 px-5 pt-10 pb-20 sm:px-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:gap-20 lg:pt-16 lg:pb-28"
                        >
                            <div>
                                <h1
                                    id="hero-title"
                                    className="max-w-[15ch] text-title font-extrabold md:text-display"
                                >
                                    <WordReveal
                                        text="Klien tahu proyeknya sudah sampai mana, tanpa bertanya di WhatsApp."
                                        playOnLoad
                                        delay={0.15}
                                    />
                                </h1>
                                <HeroFade delay={0.75}>
                                    <p className="mt-6 max-w-[52ch] text-subheading text-white/80">
                                        Terumbu mencatat setiap tahap, revisi,
                                        persetujuan, dan pembayaran proyek
                                        bangunan di satu halaman yang bisa
                                        dibuka klien dari ponsel. Revisi
                                        ditandai langsung pada model 3D, bukan
                                        dijelaskan lewat chat.
                                    </p>
                                </HeroFade>
                                <HeroFade
                                    delay={0.9}
                                    className="mt-9 flex flex-wrap gap-3"
                                >
                                    <Link
                                        href={startHref}
                                        className={reefButton({
                                            variant: 'inverse',
                                        })}
                                    >
                                        {startLabel}
                                    </Link>
                                    <a
                                        href="#demo"
                                        onClick={scrollToSection}
                                        className={reefButton({
                                            variant: 'outline-inverse',
                                        })}
                                    >
                                        Coba pin revisi
                                    </a>
                                </HeroFade>
                                <HeroFade delay={1.05}>
                                    <p className="mt-10 max-w-[52ch] border-t border-white/15 pt-5 text-small text-white/70">
                                        Dibuat untuk studio arsitektur, studio
                                        interior, dan kontraktor rancang bangun
                                        skala kecil di Indonesia.
                                    </p>
                                </HeroFade>
                            </div>

                            <HeroCardStage>
                                <HeroTrackerCard />
                            </HeroCardStage>
                        </section>
                    </HeroBand>

                    <main>
                        <section
                            aria-labelledby="problem-title"
                            className="mx-auto grid max-w-landing gap-12 px-5 py-20 sm:px-8 md:py-28 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-20"
                        >
                            <div>
                                <h2
                                    id="problem-title"
                                    className="text-title font-bold"
                                >
                                    <WordReveal text="Proyek jarang bermasalah karena gambarnya. Biasanya karena catatannya." />
                                </h2>
                                <Reveal delay={0.3}>
                                    <p className="mt-5 max-w-prose text-ink-muted">
                                        Revisi diminta lewat chat, persetujuan
                                        lewat telepon, pembayaran lewat
                                        transfer. Saat ada selisih, tidak ada
                                        yang bisa menunjukkan apa yang sudah
                                        disepakati.
                                    </p>
                                    <p className="mt-4 max-w-prose text-ink-muted">
                                        Arsitektur termasuk 17 subsektor ekonomi
                                        kreatif Indonesia, dan sebagian besar
                                        studio serta kontraktornya berskala
                                        UMKM. Merekalah yang paling merasakan
                                        akibatnya.
                                    </p>
                                </Reveal>
                            </div>

                            <StaggerList
                                gap={0.18}
                                className="divide-y divide-line border-y border-line"
                            >
                                {evidence.map((item) => (
                                    <StaggerItem key={item.figure}>
                                        <ScrollSlide className="grid gap-x-8 gap-y-2 py-7 sm:grid-cols-[9rem_minmax(0,1fr)]">
                                            <p className="text-title font-extrabold tabular-nums">
                                                <CountUp value={item.figure} />
                                            </p>
                                            <div>
                                                <p>{item.text}</p>
                                                <a
                                                    href={item.href}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="mt-2 inline-block rounded-control text-small text-ink-muted underline decoration-line-strong underline-offset-4 hover:text-ink hover:decoration-ink focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus"
                                                >
                                                    {item.source}
                                                </a>
                                            </div>
                                        </ScrollSlide>
                                    </StaggerItem>
                                ))}
                            </StaggerList>
                        </section>

                        <section
                            id="cara-kerja"
                            aria-labelledby="steps-title"
                            className="bg-paper"
                        >
                            <div className="mx-auto max-w-landing px-5 py-20 sm:px-8 md:py-28">
                                <SectionIntro
                                    id="steps-title"
                                    title="Cara kerjanya"
                                >
                                    Tiga langkah yang sudah biasa dilakukan
                                    studio, kini tercatat dan bisa dilihat klien
                                    kapan saja.
                                </SectionIntro>

                                <ScrollSteps steps={steps} />
                            </div>
                        </section>

                        <section
                            id="demo"
                            aria-labelledby="demo-title"
                            className="mx-auto max-w-landing px-5 py-20 sm:px-8 md:py-28"
                        >
                            <SectionIntro
                                id="demo-title"
                                title="Revisi yang jelas, langsung di desainnya"
                            >
                                Tidak ada lagi "bagian depannya dibuat beda,
                                ya". Setiap permintaan menempel di bagian yang
                                dimaksud, punya diskusinya sendiri, dan memakai
                                jatah putaran revisi yang disepakati. Coba
                                sendiri pada contoh di bawah.
                            </SectionIntro>

                            <ScrollLayFlat className="mt-12">
                                <RevisionPinDemo />
                            </ScrollLayFlat>
                        </section>

                        <section
                            id="fitur"
                            aria-labelledby="features-title"
                            className="bg-paper"
                        >
                            <div className="mx-auto max-w-landing px-5 py-20 sm:px-8 md:py-28">
                                <SectionIntro
                                    id="features-title"
                                    title="Semua yang biasanya tercecer di chat"
                                >
                                    Dari sketsa pertama sampai serah terima,
                                    setiap keputusan punya tempat dan tanggal.
                                </SectionIntro>

                                <StaggerList
                                    gap={0.08}
                                    className="mt-14 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3"
                                >
                                    {features.map((feature, index) => (
                                        <StaggerItem key={feature.title}>
                                            <ScrollParallax
                                                distance={
                                                    [0, 64, 32][index % 3]
                                                }
                                            >
                                                <DrawnRule className="h-px bg-line-strong" />
                                                <feature.icon
                                                    aria-hidden="true"
                                                    className="mt-6 size-6"
                                                    strokeWidth={1.75}
                                                />
                                                <h3 className="mt-4 text-subheading font-bold">
                                                    {feature.title}
                                                </h3>
                                                <p className="mt-2 text-ink-muted">
                                                    {feature.text}
                                                </p>
                                            </ScrollParallax>
                                        </StaggerItem>
                                    ))}
                                </StaggerList>
                            </div>
                        </section>

                        <section
                            aria-labelledby="record-title"
                            className="mx-auto grid max-w-landing items-center gap-12 px-5 py-20 sm:px-8 md:py-28 lg:grid-cols-2 lg:gap-20"
                        >
                            <div>
                                <h2
                                    id="record-title"
                                    className="text-title font-bold"
                                >
                                    <WordReveal text="Reputasi yang tumbuh dari data proyek sendiri" />
                                </h2>
                                <Reveal delay={0.3}>
                                    <p className="mt-5 max-w-prose text-ink-muted">
                                        Setiap proyek yang selesai menambah
                                        profil studio yang terverifikasi: jumlah
                                        proyek, ketepatan waktu, persetujuan
                                        klien, dan rata-rata putaran revisi.
                                        Profil ini bisa dibagikan ke calon klien
                                        atau pemberi pinjaman, tanpa pernah
                                        menampilkan data pribadi klien.
                                    </p>
                                    <p className="mt-4 max-w-prose text-ink-muted">
                                        Seperti terumbu karang yang tumbuh dari
                                        polip kecil, rekam jejak studio dibangun
                                        dari satu tahap tercatat ke tahap
                                        berikutnya.
                                    </p>
                                </Reveal>
                            </div>

                            <ScrollLayFlat lean={18}>
                                <TrackRecordCard />
                            </ScrollLayFlat>
                        </section>

                        <section
                            id="tanya-jawab"
                            aria-labelledby="faq-title"
                            className="bg-paper"
                        >
                            <div className="mx-auto grid max-w-landing gap-10 px-5 py-20 sm:px-8 md:py-28 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-20">
                                <h2
                                    id="faq-title"
                                    className="text-title font-bold"
                                >
                                    <WordReveal text="Pertanyaan yang sering muncul" />
                                </h2>
                                <StaggerList
                                    as="div"
                                    gap={0.08}
                                    className="divide-y divide-line-strong border-y border-line-strong"
                                >
                                    {questions.map((item) => (
                                        <StaggerItem
                                            as="div"
                                            key={item.question}
                                        >
                                            <FaqItem
                                                question={item.question}
                                                answer={item.answer}
                                            />
                                        </StaggerItem>
                                    ))}
                                </StaggerList>
                            </div>
                        </section>

                        <ScrollGridBand labelledBy="cta-title">
                            <div className="mx-auto flex max-w-landing flex-col items-start gap-8 px-5 py-20 sm:px-8 md:flex-row md:items-end md:justify-between md:py-24">
                                <div>
                                    <h2
                                        id="cta-title"
                                        className="text-title font-bold"
                                    >
                                        <WordReveal text="Mulai dari satu proyek" />
                                    </h2>
                                    <Reveal delay={0.25}>
                                        <p className="mt-4 max-w-[52ch] text-white/80">
                                            Catat proyek pertama, kirim kodenya
                                            ke klien, dan lihat pertanyaan
                                            "sudah sampai mana?" berkurang
                                            dengan sendirinya.
                                        </p>
                                    </Reveal>
                                </div>
                                <Reveal
                                    delay={0.4}
                                    className="flex flex-wrap gap-3"
                                >
                                    <Link
                                        href={startHref}
                                        className={reefButton({
                                            variant: 'inverse',
                                        })}
                                    >
                                        {startLabel}
                                    </Link>
                                    {!isSignedIn && (
                                        <Link
                                            href={login()}
                                            className={reefButton({
                                                variant: 'outline-inverse',
                                            })}
                                        >
                                            Masuk
                                        </Link>
                                    )}
                                </Reveal>
                            </div>
                        </ScrollGridBand>
                    </main>

                    <DemoPanel className="mx-5 mb-10 max-w-landing sm:mx-8 xl:mx-auto" />

                    <footer className="mx-auto flex max-w-landing flex-col gap-4 px-5 py-10 text-small sm:flex-row sm:items-center sm:justify-between sm:px-8">
                        <div className="flex items-center gap-2">
                            <img
                                src="/brand/terumbu-icon.svg"
                                alt=""
                                className="size-6"
                            />
                            <span className="font-bold tracking-tight">
                                terumbu
                            </span>
                        </div>
                        <div className="grid gap-2 text-ink-muted sm:justify-items-end sm:text-right">
                            <p>
                                Karya peserta Techcomfest 2027 kategori Web
                                Application. Semua studio, klien, dan proyek di
                                halaman ini dan di demo fiktif.
                            </p>
                            <p className="flex flex-wrap gap-x-4 gap-y-1 sm:justify-end">
                                <Link
                                    href={trackerEntry()}
                                    className="font-semibold text-ink underline decoration-line-strong underline-offset-4"
                                >
                                    Lacak proyek
                                </Link>
                                <Link
                                    href={privacy()}
                                    className="font-semibold text-ink underline decoration-line-strong underline-offset-4"
                                >
                                    Kebijakan privasi
                                </Link>
                            </p>
                        </div>
                    </footer>
                </div>
            </LandingMotion>
        </>
    );
}

function SectionIntro({
    id,
    title,
    children,
}: {
    id: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <div className="max-w-2xl">
            <h2 id={id} className="text-title font-bold">
                <WordReveal text={title} />
            </h2>
            <Reveal delay={0.3}>
                <p className="mt-5 max-w-prose text-ink-muted">{children}</p>
            </Reveal>
        </div>
    );
}

function NavAnchor({
    href,
    asLink = false,
    children,
}: {
    href: string;
    asLink?: boolean;
    children: ReactNode;
}) {
    const className =
        'flex min-h-11 items-center rounded-control px-3 text-small font-semibold text-white/80 transition-colors duration-150 ease-reef hover:text-white focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus';

    if (asLink) {
        return (
            <Link href={href} className={className}>
                {children}
            </Link>
        );
    }

    return (
        <a href={href} onClick={scrollToSection} className={className}>
            {children}
        </a>
    );
}

/**
 * Glides to an in-page section instead of jumping, so the visitor sees the
 * sections they pass. Falls back to an instant jump for reduced motion.
 */
function scrollToSection(event: MouseEvent<HTMLAnchorElement>): void {
    const hash = event.currentTarget.hash;
    const section = document.getElementById(hash.slice(1));

    if (!section) {
        return;
    }

    event.preventDefault();

    const prefersReducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    section.scrollIntoView({
        behavior: prefersReducedMotion ? 'auto' : 'smooth',
        block: 'start',
    });
    window.history.pushState(null, '', hash);
}

function TrackRecordCard() {
    const stats = [
        { label: 'Proyek selesai', value: '14' },
        { label: 'Tepat waktu', value: '12 dari 14' },
        { label: 'Tahap disetujui klien', value: '86' },
        { label: 'Rata-rata putaran revisi', value: '1,8' },
    ];

    return (
        <div className="overflow-hidden rounded-sheet border border-line">
            <div className="flex flex-wrap items-center justify-between gap-3 p-6">
                <div className="flex items-center gap-3">
                    <span className="flex size-11 items-center justify-center rounded-full bg-ink font-bold text-white">
                        RL
                    </span>
                    <div>
                        <p className="font-bold">Studio Ruang Lapang</p>
                        <p className="text-small text-ink-muted">
                            Arsitektur dan interior, Malang
                        </p>
                    </div>
                </div>
                <span className="inline-flex items-center gap-1 rounded-full bg-success-soft px-2.5 py-1 text-small font-semibold text-success">
                    <ShieldCheck aria-hidden="true" className="size-4" />
                    Terverifikasi
                </span>
            </div>

            <StaggerList
                as="dl"
                gap={0.1}
                className="grid grid-cols-2 border-y border-line"
            >
                {stats.map((stat, index) => (
                    <StaggerItem
                        as="div"
                        key={stat.label}
                        className={cn(
                            'px-6 py-5',
                            index % 2 === 1 && 'border-l border-line',
                            index > 1 && 'border-t border-line',
                        )}
                    >
                        <dt className="text-small text-ink-muted">
                            {stat.label}
                        </dt>
                        <dd className="mt-1 text-heading font-bold tabular-nums">
                            <CountUp value={stat.value} />
                        </dd>
                    </StaggerItem>
                ))}
            </StaggerList>

            <div className="grid gap-3 p-6">
                <div className="flex items-center justify-between gap-3">
                    <p className="text-small font-semibold">
                        Renovasi dapur Sawojajar
                    </p>
                    <StatusBadge status="done" />
                </div>
                <ReefMeterOnView total={5} />
                <p className="mt-2 text-small text-ink-muted">
                    Contoh profil fiktif. Angka dihitung dari data proyek, bukan
                    diisi sendiri oleh studio.
                </p>
            </div>
        </div>
    );
}

/** Hero copy that fades up on page load, after the headline. */
function HeroFade({
    children,
    delay,
    className,
}: {
    children: ReactNode;
    delay: number;
    className?: string;
}) {
    return (
        <m.div
            className={className}
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.7, delay, ease: reefEase }}
        >
            {children}
        </m.div>
    );
}

/**
 * The tracker card slides in beside the headline, then drifts up slightly
 * slower than the page as it scrolls away.
 */
function HeroCardStage({ children }: { children: ReactNode }) {
    const { scrollY } = useScroll();
    const prefersReducedMotion = useReducedMotion();
    const drift = useTransform(
        scrollY,
        [0, 600],
        [0, prefersReducedMotion ? 0 : -90],
    );

    return (
        <m.div
            className="flex justify-center lg:justify-end"
            initial={{ opacity: 0, y: 48 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.9, delay: 0.35, ease: reefEase }}
        >
            <m.div style={{ y: drift }} className="w-full max-w-92">
                {children}
            </m.div>
        </m.div>
    );
}

/** The reef meter starts empty and fills stage by stage once it is seen. */
function ReefMeterOnView({ total }: { total: number }) {
    const [done, setDone] = useState(0);

    return (
        <m.div
            onViewportEnter={() => setDone(total)}
            viewport={{ once: true, amount: 0.8 }}
        >
            <ReefMeter done={done} total={total} size="sm" />
        </m.div>
    );
}

/** A question whose answer slides open and closed. */
function FaqItem({ question, answer }: { question: string; answer: string }) {
    const [isOpen, setIsOpen] = useState(false);
    const answerId = useId();

    return (
        <div>
            <h3>
                <button
                    type="button"
                    aria-expanded={isOpen}
                    aria-controls={answerId}
                    onClick={() => setIsOpen(!isOpen)}
                    className="flex min-h-16 w-full items-center justify-between gap-4 rounded-control py-4 text-left text-subheading font-semibold focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus"
                >
                    {question}
                    <m.span
                        aria-hidden="true"
                        animate={{ rotate: isOpen ? 45 : 0 }}
                        transition={{ duration: 0.25 }}
                        className="shrink-0"
                    >
                        <Plus className="size-5" />
                    </m.span>
                </button>
            </h3>
            <AnimatePresence initial={false}>
                {isOpen && (
                    <m.div
                        id={answerId}
                        initial={{ height: 0, opacity: 0 }}
                        animate={{ height: 'auto', opacity: 1 }}
                        exit={{ height: 0, opacity: 0 }}
                        transition={{ duration: 0.35, ease: reefEase }}
                        className="overflow-hidden"
                    >
                        <p className="max-w-prose pb-6 text-ink-muted">
                            {answer}
                        </p>
                    </m.div>
                )}
            </AnimatePresence>
        </div>
    );
}
