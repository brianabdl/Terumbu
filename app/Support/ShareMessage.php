<?php

namespace App\Support;

use App\Enums\ShareTemplate;
use App\Models\Project;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Fills a WhatsApp template for one project (F10). Every message carries
 * the tracker link and the code (WAS-003); a placeholder left unfilled is
 * a bug, so it throws instead of sending braces to a client (AC-F10-02).
 */
final class ShareMessage
{
    public const int MAX_NOTE = 200;

    /**
     * @param  array<string, string|int>  $values  Template-specific values: stage, n, note, instalment, amount, due_date.
     */
    public static function text(ShareTemplate $template, Project $project, array $values = []): string
    {
        $replacements = [
            'client' => $project->client->name,
            'title' => $project->title,
            'studio' => $project->team->name,
            'code' => $project->code,
            'link' => route('tracker.show', ['code' => $project->code]),
            ...$values,
        ];

        if (isset($replacements['note'])) {
            $replacements['note'] = Str::limit((string) $replacements['note'], self::MAX_NOTE, '…');
        }

        $text = preg_replace_callback(
            '/\{(\w+)\}/',
            fn (array $match) => array_key_exists($match[1], $replacements)
                ? (string) $replacements[$match[1]]
                : throw new InvalidArgumentException("Missing share value [{$match[1]}] for {$template->value}."),
            $template->text(),
        );

        return (string) $text;
    }
}
