<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * A binary glTF 2.0 file, judged by its header rather than its name, of at
 * most 20 MB (DRV-001, D-012, NFR-FILE-001).
 */
class ValidGlb implements ValidationRule
{
    public const string MESSAGE = 'File harus berformat GLB (glTF biner), maksimal 20 MB.';

    public const int MAX_BYTES = 20 * 1024 * 1024;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid() || $value->getSize() > self::MAX_BYTES || ! self::hasGlbHeader($value)) {
            $fail(self::MESSAGE);
        }
    }

    /**
     * `glTF`, version 2, and a declared length equal to the file's size.
     */
    private static function hasGlbHeader(UploadedFile $file): bool
    {
        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 12);
        fclose($handle);

        if ($header === false || strlen($header) < 12) {
            return false;
        }

        /** @var array{magic: string, version: int, length: int} $fields */
        $fields = unpack('a4magic/Vversion/Vlength', $header);

        return $fields['magic'] === 'glTF' && $fields['version'] === 2 && $fields['length'] === $file->getSize();
    }
}
