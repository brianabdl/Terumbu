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
import ProblemCardDeck from '@/components/landing/problem-card-deck';
import RevisionPinDemo from '@/components/landing/revision-pin-demo';
import {
    HeroBand,
    ScrollGridBand,
    ScrollLayFlat,
    ScrollSteps,
} from '@/components/landing/scroll-effects';
import ReefMeter from '@/components/reef-meter';
import StatusBadge from '@/components/status-badge';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { dashboard, login, privacy, register } from '@/routes';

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
                            className="relative z-10 mx-auto flex max-w-landing items-center justify-between gap-2 px-4 py-4 sm:gap-4 sm:px-8 sm:py-5"
                        >
                            <Link
                                href="/"
                                className="flex shrink-0 items-center gap-2 rounded-control focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-focus sm:gap-2.5"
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
                                className="flex items-center gap-0.5 sm:gap-1"
                            >
                                <div className="hidden items-center gap-1 lg:flex">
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
                            className="mx-auto max-w-landing px-5 py-20 sm:px-8 md:py-28"
                        >
                            <div className="grid gap-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-center lg:gap-20">
                                <div>
                                    <h2
                                        id="problem-title"
                                        className="text-title font-bold"
                                    >
                                        <WordReveal text="Revisi di chat. Persetujuan lewat telepon. Buktinya mana?" />
                                    </h2>
                                    <Reveal delay={0.3}>
                                        <p className="mt-5 max-w-prose text-ink-muted">
                                            Klien minta perubahan lewat chat,
                                            persetujuan lewat telepon,
                                            pembayaran lewat transfer. Begitu
                                            ada selisih, masing-masing mengingat
                                            versi yang berbeda.
                                        </p>
                                        <p className="mt-4 max-w-prose text-ink-muted">
                                            Studio mengulang pekerjaan yang
                                            sudah dikira beres, margin menipis,
                                            dan hubungan dengan klien ikut
                                            panas. Padahal masalahnya belum
                                            tentu desainnya.
                                        </p>
                                        <p className="mt-8 max-w-prose border-t border-line pt-5">
                                            Terumbu menyimpan setiap keputusan
                                            di satu ruang kerja, jadi tidak ada
                                            lagi yang mengandalkan ingatan siapa
                                            pun.
                                        </p>
                                    </Reveal>
                                </div>

                                <Reveal delay={0.1}>
                                    <ProblemCardDeck />
                                </Reveal>
                            </div>
                        </section>

                        <section
                            id="cara-kerja"
                            aria-labelledby="steps-title"
                            className="border-y border-line bg-paper"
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
                            className="border-y border-line bg-paper"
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
                                    gap={0.1}
                                    className="mt-14 grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3"
                                >
                                    {features.map((feature) => (
                                        <StaggerItem
                                            key={feature.title}
                                            className="h-full"
                                        >
                                            <div className="flex h-full flex-col">
                                                <DrawnRule className="h-px bg-line-strong" />
                                                <div className="mt-6 flex items-center gap-4">
                                                    <span
                                                        aria-hidden="true"
                                                        className="flex size-11 shrink-0 items-center justify-center rounded-control border border-line bg-white"
                                                    >
                                                        <feature.icon
                                                            className="size-5"
                                                            strokeWidth={1.75}
                                                        />
                                                    </span>
                                                    <h3 className="text-subheading font-bold">
                                                        {feature.title}
                                                    </h3>
                                                </div>
                                                <p className="mt-4 max-w-[38ch] text-ink-muted">
                                                    {feature.text}
                                                </p>
                                            </div>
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
                            className="border-y border-line bg-paper"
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
                                    {questions.map((item, index) => (
                                        <StaggerItem
                                            as="div"
                                            key={item.question}
                                        >
                                            <FaqItem
                                                question={item.question}
                                                answer={item.answer}
                                                defaultOpen={index === 0}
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

                    <footer className="mx-auto max-w-landing px-5 pb-8 sm:px-8">
                        <div className="flex flex-col gap-6 border-t border-line pt-8 text-small sm:flex-row sm:items-start sm:justify-between sm:gap-10">
                            <div>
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
                                <p className="mt-2 max-w-[30ch] text-ink-muted">
                                    Ruang kerja proyek yang transparan untuk
                                    studio dan klien.
                                </p>
                            </div>
                            <div className="grid gap-2 text-ink-muted sm:max-w-xl sm:justify-items-end sm:text-right">
                                <p>
                                    Karya peserta Techcomfest 2027 kategori Web
                                    Application. Semua studio, klien, dan proyek
                                    di halaman ini dan di demo fiktif.
                                </p>
                                <p className="flex flex-wrap gap-x-5 sm:justify-end">
                                    <Link
                                        href={privacy()}
                                        className="inline-flex min-h-11 items-center rounded-control font-semibold text-ink underline decoration-line-strong underline-offset-4 transition-colors duration-150 ease-reef hover:decoration-ink"
                                    >
                                        Kebijakan privasi
                                    </Link>
                                </p>
                            </div>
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
    className,
    children,
}: {
    href: string;
    asLink?: boolean;
    className?: string;
    children: ReactNode;
}) {
    const classes = cn(
        'flex min-h-11 items-center rounded-control px-3 text-small font-semibold text-white/80 transition-colors duration-150 ease-reef hover:text-white focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus',
        className,
    );

    if (asLink) {
        return (
            <Link href={href} className={classes}>
                {children}
            </Link>
        );
    }

    return (
        <a href={href} onClick={scrollToSection} className={classes}>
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
        <div className="relative">
            <div
                aria-hidden="true"
                className="absolute inset-0 translate-x-2.5 translate-y-2.5 rounded-sheet border border-line bg-paper"
            />
            <div className="relative overflow-hidden rounded-sheet border border-line bg-white">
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
                        Contoh profil fiktif. Angka dihitung dari data proyek,
                        bukan diisi sendiri oleh studio.
                    </p>
                </div>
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

/** A question whose answer slides open and closed. The first one opens on arrival. */
function FaqItem({
    question,
    answer,
    defaultOpen = false,
}: {
    question: string;
    answer: string;
    defaultOpen?: boolean;
}) {
    const [isOpen, setIsOpen] = useState(defaultOpen);
    const answerId = useId();

    return (
        <div>
            <h3>
                <button
                    type="button"
                    aria-expanded={isOpen}
                    aria-controls={answerId}
                    onClick={() => setIsOpen(!isOpen)}
                    className="group flex min-h-16 w-full items-center justify-between gap-4 rounded-control py-4 text-left text-subheading font-semibold transition-colors duration-150 ease-reef hover:text-ink-hover focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus"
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
