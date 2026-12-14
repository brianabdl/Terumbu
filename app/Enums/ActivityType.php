<?php

namespace App\Enums;

use App\Support\Rupiah;
use App\Support\Wib;
use Carbon\CarbonImmutable;

/**
 * The catalogue of project events (F13), named `noun.verb_past`. Each type
 * fixes its history category, whether the client sees it (ACT-005), and how
 * it reads as an Indonesian sentence from its snapshot (ACT-004). Steps add
 * their types as they introduce them.
 */
enum ActivityType: string
{
    case ProjectCreated = 'project.created';
    case ProjectTargetDateChanged = 'project.target_date_changed';
    case ProjectValueChanged = 'project.value_changed';
    case ProjectPutOnHold = 'project.put_on_hold';
    case ProjectResumed = 'project.resumed';
    case ProjectCompleted = 'project.completed';
    case ProjectCancelled = 'project.cancelled';
    case ProjectCodeRotated = 'project.code_rotated';
    case StageStarted = 'stage.started';
    case StageSubmitted = 'stage.submitted';
    case StageRevisionRequested = 'stage.revision_requested';
    case StageApproved = 'stage.approved';
    case StageCompleted = 'stage.completed';
    case StageUpdatePosted = 'stage.update_posted';
    case StagePlanChanged = 'stage.plan_changed';
    case TrackerOpened = 'tracker.opened';
    case VersionDraftUploaded = 'version.draft_uploaded';
    case VersionPublished = 'version.published';
    case WhatsappShareOpened = 'whatsapp.share_opened';
    case PinCreated = 'pin.created';
    case PinStatusChanged = 'pin.status_changed';
    case PinReopened = 'pin.reopened';
    case PinWithdrawn = 'pin.withdrawn';
    case PinMessagePosted = 'pin.message_posted';
    case AllowanceChanged = 'allowance.changed';
    case AdditionalWorkFlagged = 'additional_work.flagged';
    case AdditionalWorkDecided = 'additional_work.decided';
    case PaymentPlanChanged = 'payment_plan.changed';
    case InstalmentDue = 'instalment.due';
    case InstalmentCancelled = 'instalment.cancelled';
    case PaymentRecorded = 'payment.recorded';
    case PaymentVoided = 'payment.voided';
    case SiteUpdatePosted = 'site_update.posted';
    case SiteUpdateEdited = 'site_update.edited';
    case SiteUpdateHidden = 'site_update.hidden';
    case CostUpdated = 'cost.updated';
    case CostVisibilityChanged = 'cost.visibility_changed';

    public function category(): ActivityCategory
    {
        return match ($this) {
            self::ProjectCreated,
            self::ProjectTargetDateChanged,
            self::ProjectValueChanged,
            self::ProjectPutOnHold,
            self::ProjectResumed,
            self::ProjectCompleted,
            self::ProjectCancelled,
            self::ProjectCodeRotated,
            self::TrackerOpened,
            self::WhatsappShareOpened => ActivityCategory::Project,
            self::StageStarted,
            self::StageSubmitted,
            self::StageRevisionRequested,
            self::StageApproved,
            self::StageCompleted,
            self::StageUpdatePosted,
            self::StagePlanChanged => ActivityCategory::Stage,
            self::VersionDraftUploaded,
            self::VersionPublished,
            self::PinCreated,
            self::PinStatusChanged,
            self::PinReopened,
            self::PinWithdrawn,
            self::PinMessagePosted,
            self::AllowanceChanged,
            self::AdditionalWorkFlagged,
            self::AdditionalWorkDecided => ActivityCategory::Design,
            self::PaymentPlanChanged,
            self::InstalmentDue,
            self::InstalmentCancelled,
            self::PaymentRecorded,
            self::PaymentVoided => ActivityCategory::Payment,
            self::SiteUpdatePosted,
            self::SiteUpdateEdited,
            self::SiteUpdateHidden => ActivityCategory::Site,
            self::CostUpdated,
            self::CostVisibilityChanged => ActivityCategory::Project,
        };
    }

    public function isClientVisible(): bool
    {
        return match ($this) {
            self::ProjectCodeRotated,
            self::TrackerOpened,
            self::WhatsappShareOpened,
            self::VersionDraftUploaded,
            self::PinMessagePosted,
            self::SiteUpdateHidden,
            self::CostVisibilityChanged => false,
            default => true,
        };
    }

    /**
     * The event as a sentence, built only from what was stored with it.
     *
     * @param  array<string, mixed>  $data
     */
    public function sentence(string $actorName, array $data): string
    {
        return match ($this) {
            self::ProjectCreated => "{$actorName} membuat proyek {$data['title']}",
            self::ProjectTargetDateChanged => "{$actorName} mengubah target selesai dari "
                .self::date($data['old']).' ke '.self::date($data['new'])
                .self::reason($data),
            self::ProjectValueChanged => "{$actorName} mengubah nilai proyek dari "
                .Rupiah::format((int) $data['old']).' ke '.Rupiah::format((int) $data['new'])
                .self::reason($data),
            self::ProjectPutOnHold => "{$actorName} menunda proyek".self::reason($data),
            self::ProjectResumed => "{$actorName} melanjutkan proyek",
            self::ProjectCompleted => 'Proyek selesai',
            self::ProjectCancelled => "{$actorName} membatalkan proyek".self::reason($data),
            self::ProjectCodeRotated => "{$actorName} mengganti kode proyek",
            self::StageStarted => "{$actorName} memulai tahap {$data['stage']}",
            self::StageSubmitted => "{$actorName} meminta persetujuan untuk tahap {$data['stage']}",
            self::StageRevisionRequested => "{$actorName} meminta revisi tahap {$data['stage']}".self::note($data),
            self::StageApproved => isset($data['version'])
                ? "{$actorName} menyetujui {$data['stage']} versi {$data['version']}"
                : "{$actorName} menyetujui tahap {$data['stage']}",
            self::StageCompleted => "{$actorName} menyelesaikan tahap {$data['stage']}",
            self::StageUpdatePosted => "{$actorName} menambahkan kabar di tahap {$data['stage']}"
                .((int) ($data['photos'] ?? 0) > 0 ? " ({$data['photos']} foto)" : ''),
            self::StagePlanChanged => "{$actorName} mengubah rencana tahap: ".self::planChanges($data),
            self::TrackerOpened => "{$actorName} membuka halaman proyek",
            self::VersionDraftUploaded => "{$actorName} mengunggah draf desain untuk tahap {$data['stage']}",
            self::VersionPublished => "{$actorName} mengirim {$data['stage']} versi {$data['number']} untuk ditinjau"
                .(isset($data['round']) ? ' ('.(RoundType::tryFrom((string) $data['round'])?->label() ?? '').')' : '')
                .self::note($data),
            self::PinCreated => empty($data['general'])
                ? "{$actorName} menandai revisi #{$data['number']} di {$data['stage']} versi {$data['version']}".self::note($data)
                : "{$actorName} menulis catatan umum #{$data['number']} untuk {$data['stage']} versi {$data['version']}".self::note($data),
            self::PinStatusChanged => "{$actorName} mengubah revisi #{$data['number']} menjadi ".strtolower((string) $data['to']).self::reason($data),
            self::PinReopened => "{$actorName} membuka lagi revisi #{$data['number']}".self::note($data),
            self::PinWithdrawn => "{$actorName} menarik revisi #{$data['number']}",
            self::PinMessagePosted => "{$actorName} membalas revisi #{$data['number']}",
            self::AllowanceChanged => "{$actorName} mengubah jatah revisi {$data['stage']} dari {$data['old']} ke {$data['new']} putaran".self::reason($data),
            self::AdditionalWorkFlagged => "Revisi #{$data['number']} dicatat sebagai pekerjaan tambahan karena jatah revisi {$data['stage']} sudah habis",
            self::PaymentPlanChanged => "{$actorName} mengubah rencana pembayaran: ".self::paymentPlanChanges($data),
            self::InstalmentDue => "Termin {$data['label']} sebesar ".Rupiah::format((int) $data['amount']).' jatuh tempo '.self::date($data['due_date']),
            self::InstalmentCancelled => "{$actorName} membatalkan termin {$data['label']}".self::reason($data),
            self::PaymentRecorded => "{$actorName} mencatat pembayaran ".Rupiah::format((int) $data['amount'])." untuk termin {$data['label']}",
            self::PaymentVoided => "{$actorName} membatalkan pembayaran ".Rupiah::format((int) $data['amount'])." untuk termin {$data['label']}".self::reason($data),
            self::SiteUpdatePosted => "{$actorName} mengirim kabar lapangan untuk tahap {$data['stage']}"
                .((int) ($data['photos'] ?? 0) > 0 ? " ({$data['photos']} foto)" : ''),
            self::SiteUpdateEdited => "{$actorName} mengubah kabar lapangan tahap {$data['stage']}",
            self::CostUpdated => "{$actorName} memperbarui rincian biaya: {$data['items']} item, estimasi ".Rupiah::format((int) $data['estimate']),
            self::CostVisibilityChanged => "{$actorName} mengubah tampilan biaya untuk klien menjadi {$data['to']}",
            self::SiteUpdateHidden => "{$actorName} menyembunyikan kabar lapangan tahap {$data['stage']}".self::reason($data),
            self::AdditionalWorkDecided => match ($data['decision']) {
                'waived' => "{$actorName} menggratiskan pekerjaan tambahan revisi #{$data['number']}",
                'charged' => "{$actorName} menagih pekerjaan tambahan revisi #{$data['number']} sebesar ".Rupiah::format((int) ($data['amount'] ?? 0)),
                'declined' => "{$actorName} menolak pekerjaan tambahan revisi #{$data['number']}".self::reason($data),
                default => "{$actorName} memutuskan pekerjaan tambahan revisi #{$data['number']}",
            },
            self::WhatsappShareOpened => "{$actorName} membuka pesan WhatsApp ".(ShareTemplate::tryFrom((string) ($data['template'] ?? ''))?->label() ?? 'untuk klien'),
        };
    }

    /**
     * `menambah Uang muka; mengubah jumlah Termin 2; menghapus Pelunasan`.
     *
     * @param  array<string, mixed>  $data
     */
    private static function paymentPlanChanges(array $data): string
    {
        $changes = [];

        foreach (['added' => 'menambah', 'changed' => 'mengubah', 'removed' => 'menghapus'] as $key => $verb) {
            if (! empty($data[$key])) {
                $changes[] = "{$verb} ".implode(', ', (array) $data[$key]);
            }
        }

        return $changes === [] ? 'menyeimbangkan jumlah' : implode('; ', $changes);
    }

    /**
     * `menambah Pekerjaan kolam; menghapus RAB; mengubah urutan`.
     *
     * @param  array<string, mixed>  $data
     */
    private static function planChanges(array $data): string
    {
        $changes = [];

        if (! empty($data['added'])) {
            $changes[] = 'menambah '.implode(', ', (array) $data['added']);
        }

        if (! empty($data['removed'])) {
            $changes[] = 'menghapus '.implode(', ', (array) $data['removed']);
        }

        foreach ((array) ($data['renamed'] ?? []) as [$old, $new]) {
            $changes[] = "mengganti nama {$old} menjadi {$new}";
        }

        if (! empty($data['changed'])) {
            $changes[] = 'mengubah jenis atau persetujuan '.implode(', ', (array) $data['changed']);
        }

        if (! empty($data['reordered'])) {
            $changes[] = 'mengubah urutan';
        }

        if (! empty($data['due_dates'])) {
            $changes[] = "mengubah tenggat {$data['due_dates']} tahap";
        }

        return implode('; ', $changes);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function note(array $data): string
    {
        return isset($data['note']) && $data['note'] !== '' ? ": {$data['note']}" : '';
    }

    private static function date(mixed $value): string
    {
        return Wib::date(CarbonImmutable::parse((string) $value));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function reason(array $data): string
    {
        return isset($data['reason']) && $data['reason'] !== '' ? ": {$data['reason']}" : '';
    }
}
