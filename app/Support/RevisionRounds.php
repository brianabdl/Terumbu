<?php

namespace App\Support;

use App\Enums\PinStatus;
use App\Enums\RoundType;
use App\Models\DesignVersion;
use App\Models\RevisionPin;
use App\Models\Stage;
use Illuminate\Support\Collection;

/**
 * Revision rounds of one design stage (F05, 02 §4): how many are agreed,
 * used and left, and what publishing the next version would do.
 */
final class RevisionRounds
{
    /**
     * @return array{allowance: int, used: int, left: int, additional: int, label: string}
     */
    public static function for(Stage $stage): array
    {
        $types = $stage->designVersions()->whereNotNull('round_type')->pluck('round_type');
        $allowance = (int) $stage->revision_allowance;
        $used = $types->filter(fn ($type) => $type === RoundType::Round)->count();
        $additional = $types->filter(fn ($type) => $type === RoundType::Additional)->count();

        return [
            'allowance' => $allowance,
            'used' => $used,
            'left' => max(0, $allowance - $used),
            'additional' => $additional,
            'label' => "Revisi: {$used} dari {$allowance} terpakai".($additional > 0 ? " + {$additional} tambahan" : ''),
        ];
    }

    /**
     * The client pins a new version would answer: done, not yet answered,
     * placed on an earlier version, never internal (DRV-023).
     *
     * @return Collection<int, RevisionPin>
     */
    public static function pinsToAnswer(Stage $stage, ?DesignVersion $except = null): Collection
    {
        return $stage->revisionPins()
            ->where('status', PinStatus::Done)
            ->where('is_internal', false)
            ->whereNull('answered_in_version_id')
            ->when($except, fn ($query) => $query->where('design_version_id', '!=', $except->id))
            ->get();
    }

    /**
     * What the version being published is, from the pins it answers.
     *
     * @param  Collection<int, RevisionPin>  $answered
     */
    public static function typeFor(int $number, Collection $answered): ?RoundType
    {
        if ($number === 1) {
            return null;
        }

        return match (true) {
            $answered->isEmpty() => RoundType::Studio,
            $answered->contains(fn (RevisionPin $pin) => ! $pin->is_additional_work) => RoundType::Round,
            default => RoundType::Additional,
        };
    }

    /**
     * The impact shown before publishing (RVA-004).
     */
    public static function impact(Stage $stage): string
    {
        $answered = self::pinsToAnswer($stage);
        $rounds = self::for($stage);
        $type = self::typeFor(((int) $stage->designVersions()->max('number')) + 1, $answered);
        $count = $answered->count();

        return match ($type) {
            null => 'Versi pertama tidak memakai putaran revisi.',
            RoundType::Studio => 'Versi ini tidak menjawab pin klien, jadi tidak memakai putaran revisi dan tampil sebagai Perbaikan dari studio.',
            RoundType::Additional => "Versi ini menjawab {$count} pin pekerjaan tambahan, jadi tampil sebagai Putaran tambahan dan tidak mengurangi jatah revisi.",
            RoundType::Round => "Versi ini menjawab {$count} pin dan memakai 1 putaran revisi. Sisa setelah ini: ".max(0, $rounds['left'] - 1)." dari {$rounds['allowance']}.",
        };
    }
}
