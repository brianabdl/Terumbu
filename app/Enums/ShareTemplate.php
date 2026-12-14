<?php

namespace App\Enums;

/**
 * The ready-made WhatsApp messages to the client (F10 §4), written in the
 * studio's voice (WAS-007). Placeholders in braces are filled by
 * App\Support\ShareMessage.
 */
enum ShareTemplate: string
{
    case ProjectCreated = 'project_created';
    case VersionPublished = 'version_published';
    case ApprovalNeeded = 'approval_needed';
    case PaymentDue = 'payment_due';
    case SiteUpdate = 'site_update';
    case ProjectCompleted = 'project_completed';

    /**
     * What the message is about, for the internal history.
     */
    public function label(): string
    {
        return match ($this) {
            self::ProjectCreated => 'proyek baru',
            self::VersionPublished => 'versi desain baru',
            self::ApprovalNeeded => 'permintaan persetujuan',
            self::PaymentDue => 'termin jatuh tempo',
            self::SiteUpdate => 'kabar lapangan',
            self::ProjectCompleted => 'proyek selesai',
        };
    }

    public function text(): string
    {
        return match ($this) {
            self::ProjectCreated => "Halo {client}, proyek *{title}* sudah terdaftar di {studio}.\nPantau tahap, desain dan pembayaran di sini:\n{link}\nKode proyek: {code}\nMasuk dengan nomor WhatsApp ini.",
            self::VersionPublished => "Halo {client}, desain *{stage}* versi {n} untuk proyek {title} siap ditinjau.\nYang berubah: {note}\nPutar modelnya dan ketuk bagian yang ingin diubah:\n{link}",
            self::ApprovalNeeded => "Halo {client}, tahap *{stage}* proyek {title} menunggu persetujuan.\nLihat dan setujui di sini:\n{link}",
            self::PaymentDue => "Halo {client}, termin *{instalment}* sebesar {amount} untuk proyek {title} jatuh tempo {due_date}.\nRincian pembayaran:\n{link}",
            self::SiteUpdate => "Halo {client}, ada kabar lapangan baru untuk tahap *{stage}* proyek {title}.\nLihat fotonya di sini:\n{link}",
            self::ProjectCompleted => "Halo {client}, proyek *{title}* sudah selesai. Terima kasih sudah mempercayakan proyek ini kepada {studio}.\nRiwayat lengkap proyek tetap bisa dilihat di sini:\n{link}",
        };
    }
}
