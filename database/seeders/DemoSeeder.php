<?php

namespace Database\Seeders;

use App\Actions\Costs\ChangeCostVisibility;
use App\Actions\Costs\SaveCostItems;
use App\Actions\Designs\ChangeRevisionAllowance;
use App\Actions\Designs\PublishDesignVersion;
use App\Actions\Designs\UploadDesignVersion;
use App\Actions\Payments\RecordPayment;
use App\Actions\Payments\SavePaymentPlan;
use App\Actions\Payments\VoidPayment;
use App\Actions\Pins\ChangePinStatus;
use App\Actions\Pins\PlacePin;
use App\Actions\Pins\PostPinMessage;
use App\Actions\Projects\ChangeProjectSchedule;
use App\Actions\Projects\ChangeProjectStatus;
use App\Actions\Projects\CreateProject;
use App\Actions\Stages\ChangeStageStatus;
use App\Actions\Stages\PostStageUpdate;
use App\Actions\Teams\CreateTeam;
use App\Enums\CostVisibility;
use App\Enums\PinStatus;
use App\Enums\StageKind;
use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\DesignVersion;
use App\Models\Payment;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\Stage;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use GdImage;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * The fixed demo world for judges and the demo video (F15). Every studio,
 * person, number and address is fictional (DEM-009, `.ai/rules/seeders.md`).
 * Names, emails and project codes never change between seeds (DEM-007);
 * dates are counted back from today so late, due and overdue states stay
 * true whenever it is run.
 *
 * Everything is built through the same actions the app uses, with the
 * clock moved back, so the history reads like a real project.
 */
class DemoSeeder extends Seeder
{
    public const string STUDIO = 'Studio Ruang Lapang';

    public const string SECOND_STUDIO = 'Studio Kayu Manis';

    /** @var array<int, string> */
    private array $temporaryFiles = [];

    private CarbonImmutable $now;

    public function run(): void
    {
        $this->now = CarbonImmutable::now()->setTime(3, 0);

        try {
            [$studio, $sri, $budi, $dewi] = $this->mainStudio();

            $this->justCreated($studio, $sri);
            $this->designInReview($studio, $sri, $dewi);
            $this->allowanceUsedUp($studio, $sri, $dewi);
            $this->underConstruction($studio, $sri, $budi, $dewi);
            $this->late($studio, $budi, $dewi);
            $this->onHold($studio, $sri, $dewi);
            $this->completed($studio, $sri, $dewi);
            $this->cancelled($studio, $sri);

            $studio->update([
                'profile_published_at' => $this->now->subDays(20),
                'profile_headline' => 'Studio arsitektur rumah tinggal di Malang. Setiap tahap, revisi dan pembayaran tercatat untuk klien.',
            ]);

            $this->secondStudio();
        } finally {
            $this->travel(null);

            foreach ($this->temporaryFiles as $file) {
                @unlink($file);
            }
        }
    }

    /**
     * @return array{0: Team, 1: User, 2: User, 3: User}
     */
    private function mainStudio(): array
    {
        $sri = $this->user('Sri Wulandari', 'sri@ruanglapang.test');
        $budi = $this->user('Budi Santoso', 'budi@ruanglapang.test');
        $dewi = $this->user('Dewi Lestari', 'dewi@ruanglapang.test');

        $studio = $this->at(400, fn () => app(CreateTeam::class)->handle($sri, [
            'name' => self::STUDIO,
            'category' => 'architecture',
            'city' => 'Malang',
            'whatsapp_number' => '+6281200000099',
        ]));
        $studio->update(['is_demo' => true]);
        $studio->memberships()->create(['user_id' => $budi->id, 'role' => TeamRole::Admin]);
        $studio->memberships()->create(['user_id' => $dewi->id, 'role' => TeamRole::Member]);
        $budi->switchTeam($studio);
        $dewi->switchTeam($studio);

        return [$studio, $sri, $budi, $dewi];
    }

    private function secondStudio(): void
    {
        $rina = $this->user('Rina Kusuma', 'rina@kayumanis.test');
        $studio = $this->at(200, fn () => app(CreateTeam::class)->handle($rina, [
            'name' => self::SECOND_STUDIO,
            'category' => 'interior',
            'city' => 'Yogyakarta',
            'whatsapp_number' => '+6281200000098',
        ]));
        $studio->update(['is_demo' => true]);

        $project = $this->project($studio, $rina, 30, 'TRB-KM2A', 'Interior rumah Seruni', 'Agus Pratama', '+6281200000031', 'interior', 'Yogyakarta', 180_000_000, 120);
        $stage = $this->stage($project, 1);
        $this->at(28, fn () => app(ChangeStageStatus::class)->start($stage, $rina));
    }

    /** (a) Just created, nothing shared yet. */
    private function justCreated(Team $studio, User $sri): void
    {
        $this->project($studio, $sri, 0, 'TRB-DM2A', 'Rumah tinggal Kenanga', 'Yusuf Hidayat', '+6281200000011', 'new_house', 'Batu', 650_000_000, 300);
    }

    /** (b) Desain 3D v2 in review with open, in-progress, done and declined pins. */
    private function designInReview(Team $studio, User $sri, User $dewi): void
    {
        $project = $this->project($studio, $sri, 70, 'TRB-DM2B', 'Rumah tinggal Cempaka', 'Hendra Wijaya', '+6281200000012', 'new_house', 'Malang', 500_000_000, 220);
        $client = $project->client;

        $this->plan($project, $sri, 69, [['Uang muka', 30, null], ['Desain disetujui', 20, 3], ['Struktur selesai', 30, 6], ['Serah terima', 20, 8]]);
        $this->pay($project, 'Uang muka', 150_000_000, 66, $sri);

        $this->runStage($project, 1, $dewi, $client, 68, 62, note: 'Pengukuran lahan selesai. Batas tanah sudah dipatok bersama klien.');
        $this->runStage($project, 2, $dewi, $client, 61, 52);

        $design = $this->stage($project, 3);
        $this->at(50, fn () => app(ChangeStageStatus::class)->start($design, $dewi));
        $v1 = $this->publishModel($design, $dewi, 40, null, 'house-cempaka-v1');

        $pin1 = $this->pin($v1, $client, 38, 'Atap dibuat lebih landai, seperti rumah tetangga di foto.', ['0.20m 7.70m 1.80m', '0m 0.77m 0.64m'], '-30deg 62deg 72%');
        $pin2 = $this->pin($v1, $client, 38, 'Kanopi carport dibuat lebih lebar supaya muat dua mobil.', ['6.20m 3.16m 0.40m', '0m 1m 0m'], '40deg 70deg 72%');
        $this->status($pin1, PinStatus::InProgress, $dewi, 37);
        $this->message($pin1, $dewi, 37, 'Kemiringan kami turunkan dari 40 ke 25 derajat. Kami kirim di versi berikutnya.');
        $this->status($pin1, PinStatus::Done, $dewi, 33);
        $this->status($pin2, PinStatus::Declined, $dewi, 34, 'Lebar lahan di sisi kanan hanya cukup untuk satu mobil sesuai KDB.');

        $v2 = $this->publishModel($design, $dewi, 30, 'Atap dibuat lebih landai (25 derajat). Kanopi carport tetap, lihat alasan di revisi #2.');

        $pin3 = $this->pin($v2, $client, 6, 'Jendela kamar atas diperlebar supaya lebih terang.', ['0.40m 4.80m 2.74m', '0m 0m 1m'], '-10deg 75deg 70%');
        $pin4 = $this->pin($v2, $client, 6, 'Pintu depan memakai kayu yang lebih gelap.', ['0m 1.20m 2.42m', '0m 0m 1m'], '0deg 80deg 60%');
        $pin5 = $this->pin($v2, $client, 5, 'Warna dinding luar dibuat lebih hangat, krem muda.', null, '-30deg 62deg 72%');
        $pin6 = $this->pin($v2, $client, 5, 'Pohon di depan diganti yang tidak terlalu rimbun.', ['-6.60m 3.00m 5.09m', '-0.35m 0.13m 0.93m'], '-45deg 70deg 80%');
        $this->status($pin4, PinStatus::InProgress, $dewi, 4);
        $this->message($pin4, $dewi, 4, 'Kami siapkan dua pilihan warna kayu. Mana yang lebih cocok, jati gelap atau walnut?');
        $this->message($pin4, $client, 4, 'Jati gelap saja, supaya sama dengan kusen.');
        $this->status($pin5, PinStatus::Done, $dewi, 3);
        $this->status($pin6, PinStatus::Declined, $dewi, 3, 'Pohon mangga itu sudah ada di lahan dan ingin dipertahankan pemilik lama sesuai kesepakatan jual beli.');
        unset($pin3);

        $this->at(2, fn () => app(PlacePin::class)->handle($v2, $dewi, [
            'note' => 'Cek ulang tinggi plafon teras sebelum gambar kerja.',
            'point' => ['type' => 'model', 'position' => '0m 2.88m 2.75m', 'normal' => '0m -1m 0m'],
            'camera' => ['type' => 'model', 'orbit' => '0deg 85deg 50%', 'target' => 'auto auto auto', 'fov' => '30deg'],
        ]));

        $this->at(1, fn () => app(PostStageUpdate::class)->handle($this->stage($project, 1), $dewi, 'Hasil uji tanah sudah keluar: tanah keras di kedalaman 1,2 meter.', [$this->sitePhoto(3, 'Uji tanah')]));
    }

    /** (c) The revision allowance is used up and an additional-work pin waits for a decision. */
    private function allowanceUsedUp(Team $studio, User $sri, User $dewi): void
    {
        $project = $this->project($studio, $sri, 90, 'TRB-DM2C', 'Renovasi rumah Melati', 'Siti Rahmawati', '+6281200000013', 'renovation', 'Malang', 280_000_000, 200);
        $client = $project->client;

        $this->runStage($project, 1, $dewi, $client, 88, 84);
        $this->runStage($project, 2, $dewi, $client, 83, 75);

        $design = $this->stage($project, 3);
        $this->at(74, fn () => app(ChangeStageStatus::class)->start($design, $dewi));
        $this->at(74, fn () => app(ChangeRevisionAllowance::class)->handle($design, 1, 'Renovasi kecil, disepakati satu putaran revisi di kontrak.', $sri));
        $v1 = $this->publishModel($design, $dewi, 60, null);
        $pin = $this->pin($v1, $client, 58, 'Dapur dibuat terbuka ke ruang makan.', ['-3.84m 1.50m 0m', '-1m 0m 0m'], '-90deg 75deg 70%');
        $this->status($pin, PinStatus::Done, $dewi, 52);
        $v2 = $this->publishModel($design, $dewi, 45, 'Dinding dapur dibongkar, dapur terbuka ke ruang makan.');

        $this->at(10, fn () => app(PlacePin::class)->handle($v2, $client, [
            'note' => 'Tambah satu kamar mandi di lantai atas.',
            'point' => ['type' => 'model', 'position' => '-2.00m 7.04m 1.50m', 'normal' => '0m 0.91m 0.42m'],
            'camera' => ['type' => 'model', 'orbit' => '-60deg 55deg 75%', 'target' => 'auto auto auto', 'fov' => '30deg'],
            'confirm_additional' => true,
        ]));
    }

    /** (d) Under construction: site updates, costs with actuals, paid, due and overdue instalments and a voided payment. */
    private function underConstruction(Team $studio, User $sri, User $budi, User $dewi): void
    {
        $project = $this->project($studio, $sri, 180, 'TRB-DM2D', 'Rumah tinggal Flamboyan', 'Rudi Hartono', '+6281200000014', 'new_house', 'Malang', 800_000_000, 160);
        $client = $project->client;

        $this->plan($project, $budi, 179, [['Uang muka', 30, null], ['Desain disetujui', 20, 3], ['RAB disetujui', 10, 5], ['Struktur selesai', 25, 6], ['Serah terima', 15, 8]]);
        $this->pay($project, 'Uang muka', 100_000_000, 176, $budi, voidAt: 175, reason: 'Salah catat jumlah, seharusnya Rp240.000.000.');
        $this->pay($project, 'Uang muka', 240_000_000, 175, $budi);

        $this->runStage($project, 1, $dewi, $client, 178, 172);
        $this->runStage($project, 2, $dewi, $client, 171, 150);
        $this->runStage($project, 3, $dewi, $client, 149, 100);
        $this->runStage($project, 4, $dewi, $client, 99, 40);
        $this->runStage($project, 5, $dewi, $client, 39, 3);

        $structure = $this->stage($project, 6);
        $this->at(2, fn () => app(ChangeStageStatus::class)->start($structure, $dewi));

        foreach ([[2, 'Pemasangan bowplank dan galian pondasi dimulai.', 2], [1, 'Pondasi batu kali sisi depan selesai.', 3], [0, 'Pembesian sloof sedang dikerjakan, cor besok pagi.', 2]] as [$daysAgo, $note, $photos]) {
            $this->at($daysAgo, fn () => app(PostStageUpdate::class)->handle(
                $structure,
                $dewi,
                $note,
                array_map(fn (int $number) => $this->sitePhoto($daysAgo * 10 + $number, 'Struktur'), range(1, $photos)),
            ));
        }

        $this->at(3, fn () => app(SaveCostItems::class)->handle($project, [
            ['category' => 'preparation', 'description' => 'Pembersihan lahan dan bowplank', 'estimated_amount' => 12_000_000, 'actual_amount' => 11_500_000],
            ['category' => 'structure', 'description' => 'Pondasi batu kali dan sloof', 'estimated_amount' => 95_000_000, 'actual_amount' => 99_200_000],
            ['category' => 'structure', 'description' => 'Kolom, balok dan pelat lantai 2', 'estimated_amount' => 160_000_000, 'actual_amount' => null],
            ['category' => 'architecture', 'description' => 'Dinding bata ringan dan plester', 'estimated_amount' => 85_000_000, 'actual_amount' => null],
            ['category' => 'architecture', 'description' => 'Atap baja ringan dan genteng', 'estimated_amount' => 70_000_000, 'actual_amount' => null],
            ['category' => 'mep', 'description' => 'Instalasi listrik dan air bersih', 'estimated_amount' => 48_000_000, 'actual_amount' => null],
            ['category' => 'interior', 'description' => 'Lantai granit dan kusen', 'estimated_amount' => 110_000_000, 'actual_amount' => null],
            ['category' => 'landscape', 'description' => 'Taman depan dan carport', 'estimated_amount' => 25_000_000, 'actual_amount' => null],
        ], $budi));
        $this->at(3, fn () => app(ChangeCostVisibility::class)->handle($project, CostVisibility::EstimateAndActual, $sri));
    }

    /** (e) Late: past its target date and still running. */
    private function late(Team $studio, User $budi, User $dewi): void
    {
        $project = $this->project($studio, $budi, 240, 'TRB-DM2E', 'Rumah tinggal Kenari', 'Bambang Sutrisno', '+6281200000015', 'new_house', 'Kota Batu', 550_000_000, -12);
        $client = $project->client;

        $this->runStage($project, 1, $dewi, $client, 238, 230);
        $this->runStage($project, 2, $dewi, $client, 229, 200);
        $this->runStage($project, 3, $dewi, $client, 199, 140);
        $this->runStage($project, 4, $dewi, $client, 139, 90);
        $this->at(85, fn () => app(ChangeStageStatus::class)->start($this->stage($project, 5), $dewi));
    }

    /** (f) On hold, with the reason the client reads. */
    private function onHold(Team $studio, User $sri, User $dewi): void
    {
        $project = $this->project($studio, $sri, 120, 'TRB-DM2F', 'Rumah tinggal Teratai', 'Lina Marlina', '+6281200000016', 'new_house', 'Malang', 720_000_000, 240);
        $client = $project->client;

        $this->runStage($project, 1, $dewi, $client, 118, 110);
        $this->runStage($project, 2, $dewi, $client, 109, 80);
        $this->at(20, fn () => app(ChangeProjectStatus::class)->putOnHold($project->refresh(), 'Menunggu persetujuan bangunan gedung (PBG) dari pemerintah kota.', $sri));
    }

    /** (g) Completed projects, enough for every profile figure (DEM-005). */
    private function completed(Team $studio, User $sri, User $dewi): void
    {
        $projects = [
            // Code, title, client, phone, type, city, value, started and finished days ago, target from today, extension.
            ['TRB-DM2G', 'Rumah tinggal Anggrek', 'Wahyu Saputra', '+6281200000017', 'new_house', 'Malang', 600_000_000, 380, 40, -30, 0],
            ['TRB-DM3G', 'Renovasi rumah Dahlia', 'Ratna Sari', '+6281200000018', 'renovation', 'Kota Batu', 240_000_000, 330, 120, -110, 0],
            ['TRB-DM4G', 'Interior rumah Mawar', 'Dodi Firmansyah', '+6281200000019', 'interior', 'Malang', 150_000_000, 300, 150, -190, 30],
        ];

        foreach ($projects as [$code, $title, $name, $phone, $type, $city, $value, $startedAgo, $finishedAgo, $target, $extendBy]) {
            $project = $this->project($studio, $sri, $startedAgo, $code, $title, $name, $phone, $type, $city, $value, $target);
            $span = intdiv($startedAgo - $finishedAgo, 8);

            if ($extendBy > 0) {
                $this->at($finishedAgo + 40, fn () => app(ChangeProjectSchedule::class)->changeTargetDate(
                    $project->refresh(),
                    $project->target_date->addDays($extendBy)->toDateString(),
                    'Material kusen terlambat dari pemasok.',
                    $sri,
                ));
            }

            foreach (range(1, 8) as $position) {
                $start = $startedAgo - 1 - ($position - 1) * $span;
                $this->runStage($project, $position, $dewi, $project->client, $start, max($finishedAgo, $start - $span + 1));
            }
        }
    }

    /** (h) Cancelled with a reason; read-only from then on. */
    private function cancelled(Team $studio, User $sri): void
    {
        $project = $this->project($studio, $sri, 150, 'TRB-DM2H', 'Rumah tinggal Bougenville', 'Andi Kurniawan', '+6281200000020', 'new_house', 'Malang', 450_000_000, 250);

        $this->runStage($project, 1, $sri, $project->client, 148, 140);
        $this->at(100, fn () => app(ChangeProjectStatus::class)->cancel($project->refresh(), 'Klien pindah tugas ke luar kota dan membatalkan pembangunan.', $sri));
    }

    private function user(string $name, string $email): User
    {
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make((string) config('terumbu.demo_password')),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        app(CreateTeam::class)->handle($user, ['name' => $name], isPersonal: true);

        return $user;
    }

    /**
     * A project created that many days ago, with its target that many days
     * from today (negative for the past) and a fixed code (DEM-007).
     */
    private function project(Team $studio, User $creator, int $daysAgo, string $code, string $title, string $clientName, string $phone, string $type, string $city, int $value, int $targetInDays): Project
    {
        $existing = Client::query()->where('team_id', $studio->id)->where('whatsapp_number', $phone)->first();

        $project = $this->at($daysAgo, fn () => app(CreateProject::class)->handle($studio, $creator, [
            ...($existing ? ['client_id' => $existing->id] : ['client_name' => $clientName, 'client_whatsapp' => $phone]),
            'title' => $title,
            'type' => $type,
            'address' => 'Jl. Contoh '.substr($code, -2).' No. '.(10 + $daysAgo % 30),
            'city' => $city,
            'value' => $value,
            'start_date' => $this->now->subDays($daysAgo)->toDateString(),
            'target_date' => $this->now->subDays($daysAgo)->addDays(max(30, $targetInDays + $daysAgo))->toDateString(),
            'stage_template_id' => $studio->stageTemplates()->value('id'),
        ]));

        $project->forceFill(['code' => $code])->save();

        return $project->refresh()->load('client');
    }

    private function stage(Project $project, int $position): Stage
    {
        return $project->stages()->where('position', $position)->firstOrFail();
    }

    /**
     * Runs one stage from start to finish the way the app would: design
     * stages through a published version, gated stages through the
     * client's approval, others by marking them done.
     */
    private function runStage(Project $project, int $position, User $member, Client $client, int $startAgo, int $finishAgo, ?string $note = null): void
    {
        $stage = $this->stage($project, $position);
        $finishAgo = min($finishAgo, $startAgo);
        $this->at($startAgo, fn () => app(ChangeStageStatus::class)->start($stage, $member));

        if ($note !== null) {
            $this->at($finishAgo, fn () => app(PostStageUpdate::class)->handle($stage, $member, $note, [$this->sitePhoto($position, $stage->name)]));
        }

        if ($stage->kind === StageKind::Construction) {
            $this->at($finishAgo, fn () => app(PostStageUpdate::class)->handle($stage, $member, "Pekerjaan {$stage->name} selesai dan sudah diperiksa.", [$this->sitePhoto($position + 20, $stage->name)]));
        }

        if ($stage->kind === StageKind::Design) {
            $this->publishImages($stage, $member, $finishAgo);
        } elseif ($stage->requires_approval) {
            $this->at($finishAgo, fn () => app(ChangeStageStatus::class)->submitForApproval($stage, $member));
        } else {
            $this->at($finishAgo, fn () => app(ChangeStageStatus::class)->markDone($stage, $member));

            return;
        }

        $this->at($finishAgo, function () use ($stage, $client) {
            $fresh = $stage->refresh()->load('project');

            app(ChangeStageStatus::class)->approve($fresh, $client, $fresh->approvalStatement(), '192.0.2.10', 'Mozilla/5.0 (Linux; Android 14) Contoh');
        });
    }

    /**
     * @param  string  $house  Demo house file name without extension, shared by `public/models` and `public/images/landing`.
     */
    private function publishModel(Stage $stage, User $member, int $daysAgo, ?string $note, string $house = 'house-cempaka'): DesignVersion
    {
        $draft = $this->at($daysAgo + 1, fn () => app(UploadDesignVersion::class)->handle($stage->load('project'), $member, [
            'kind' => 'model',
            'model' => $this->copy(public_path("models/{$house}.glb"), 'rumah.glb', 'model/gltf-binary'),
            'poster' => $this->copy(public_path("images/landing/{$house}.webp"), 'sampul.webp', 'image/webp'),
        ]));

        return $this->at($daysAgo, fn () => app(PublishDesignVersion::class)->handle($draft, $member, $note));
    }

    private function publishImages(Stage $stage, User $member, int $daysAgo): DesignVersion
    {
        $draft = $this->at($daysAgo, fn () => app(UploadDesignVersion::class)->handle($stage->load('project'), $member, [
            'kind' => 'images',
            'images' => [$this->copy(public_path('images/landing/house-cempaka.webp'), 'tampak.webp', 'image/webp')],
        ]));

        return $this->at($daysAgo, fn () => app(PublishDesignVersion::class)->handle($draft, $member, $stage->designVersions()->whereNotNull('number')->exists() ? 'Penyesuaian dari studio.' : null));
    }

    /**
     * @param  array{0: string, 1: string}|null  $point  Position and normal on the demo house.
     */
    private function pin(DesignVersion $version, Client $client, int $daysAgo, string $note, ?array $point, string $orbit): RevisionPin
    {
        return $this->at($daysAgo, fn () => app(PlacePin::class)->handle($version->refresh(), $client, [
            'note' => $note,
            'point' => $point === null ? null : ['type' => 'model', 'position' => $point[0], 'normal' => $point[1]],
            'camera' => ['type' => 'model', 'orbit' => $orbit, 'target' => 'auto auto auto', 'fov' => '30deg'],
        ]));
    }

    private function status(RevisionPin $pin, PinStatus $status, User $member, int $daysAgo, ?string $reason = null): void
    {
        $this->at($daysAgo, fn () => app(ChangePinStatus::class)->byStudio($pin->refresh()->load('stage'), $status, $member, $reason));
    }

    private function message(RevisionPin $pin, User|Client $author, int $daysAgo, string $body): void
    {
        $this->at($daysAgo, fn () => app(PostPinMessage::class)->handle($pin->refresh()->load('stage.project'), $author, $body));
    }

    /**
     * @param  array<int, array{0: string, 1: int, 2: int|null}>  $rows  Label, percent and the stage position that triggers it.
     */
    private function plan(Project $project, User $actor, int $daysAgo, array $rows): void
    {
        $amounts = array_map(fn (array $row) => intdiv($project->value * $row[1], 100), $rows);
        $amounts[count($amounts) - 1] += $project->value - array_sum($amounts);

        $this->at($daysAgo, fn () => app(SavePaymentPlan::class)->handle($project, array_map(fn (array $row, int $amount) => [
            'label' => $row[0],
            'amount' => $amount,
            'stage_id' => $row[2] === null ? null : $this->stage($project, $row[2])->id,
            'term_days' => 7,
        ], $rows, $amounts), $actor));
    }

    private function pay(Project $project, string $label, int $amount, int $daysAgo, User $actor, ?int $voidAt = null, ?string $reason = null): Payment
    {
        $instalment = $project->instalments()->where('label', $label)->firstOrFail();
        $payment = $this->at($daysAgo, fn () => app(RecordPayment::class)->handle($instalment, [
            'amount' => $amount,
            'paid_on' => $this->now->subDays($daysAgo)->toDateString(),
            'method' => 'transfer',
            'reference' => 'TRF-'.str_pad((string) ($daysAgo * 7), 6, '0', STR_PAD_LEFT),
        ], null, $actor));

        if ($voidAt !== null) {
            $this->at($voidAt, fn () => app(VoidPayment::class)->handle($payment, (string) $reason, $actor));
        }

        return $payment;
    }

    /**
     * Runs a step with the clock set to that many days ago, 10.00 WIB, so
     * every record and history entry carries a believable time.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $step
     * @return TResult
     */
    private function at(int $daysAgo, Closure $step): mixed
    {
        $this->travel($this->now->subDays($daysAgo));

        try {
            return $step();
        } finally {
            $this->travel(null);
        }
    }

    private function travel(?CarbonImmutable $moment): void
    {
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);
    }

    private function copy(string $source, string $name, string $mime): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'terumbu-demo-');
        copy($source, $path);
        $this->temporaryFiles[] = $path;

        return new UploadedFile($path, $name, $mime, null, true);
    }

    /**
     * A plain, clearly illustrative site photo drawn with GD: concrete tones,
     * a few block shapes and a label. No real place or person.
     */
    /**
     * @param  int<0, 255>  $red
     * @param  int<0, 255>  $green
     * @param  int<0, 255>  $blue
     */
    private function color(GdImage $image, int $red, int $green, int $blue): int
    {
        $color = imagecolorallocate($image, $red, $green, $blue);

        if ($color === false) {
            throw new RuntimeException('Could not allocate a colour for the demo photo.');
        }

        return $color;
    }

    private function sitePhoto(int $seed, string $label): UploadedFile
    {
        $image = imagecreatetruecolor(1200, 900);
        mt_srand($seed);
        $sky = $this->color($image, 200 - $seed % 30, 214, 226);
        $ground = $this->color($image, 150, 132, 110);
        imagefilledrectangle($image, 0, 0, 1200, 900, $sky);
        imagefilledrectangle($image, 0, 560, 1200, 900, $ground);

        for ($block = 0; $block < 6; $block++) {
            $x = mt_rand(40, 1000);
            $height = mt_rand(80, 300);
            $tone = mt_rand(120, 190);
            imagefilledrectangle($image, $x, 560 - $height, $x + mt_rand(80, 220), 560, $this->color($image, $tone, $tone, $tone - 8));
        }

        imagestring($image, 5, 30, 30, "Foto contoh: {$label}", $this->color($image, 11, 37, 69));

        $path = (string) tempnam(sys_get_temp_dir(), 'terumbu-photo-');
        imagejpeg($image, $path, 80);
        $this->temporaryFiles[] = $path;

        return new UploadedFile($path, "foto-{$seed}.jpg", 'image/jpeg', null, true);
    }
}
