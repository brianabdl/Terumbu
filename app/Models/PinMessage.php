<?php

namespace App\Models;

use App\Enums\ActorType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One message in a pin's discussion (DRV-017).
 *
 * @property int $id
 * @property int $revision_pin_id
 * @property ActorType $author_type
 * @property int|null $author_id
 * @property string $author_name
 * @property string $body
 * @property string|null $image_path
 * @property string|null $thumbnail_path
 * @property Carbon $created_at
 */
#[Fillable(['revision_pin_id', 'author_type', 'author_id', 'author_name', 'body', 'image_path', 'thumbnail_path', 'created_at'])]
class PinMessage extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<RevisionPin, $this>
     */
    public function revisionPin(): BelongsTo
    {
        return $this->belongsTo(RevisionPin::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'author_type' => ActorType::class,
            'created_at' => 'datetime',
        ];
    }
}
