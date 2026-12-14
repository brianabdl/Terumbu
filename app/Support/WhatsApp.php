<?php

namespace App\Support;

/**
 * Indonesian WhatsApp numbers: read what people type, store E.164, show it
 * grouped or masked (NFR-L10N-004, NFR-PRIV-005).
 */
final class WhatsApp
{
    /**
     * Normalise `08…`, `628…` or `+628…`, with any spaces, dashes, dots or
     * brackets, to E.164 (`+628…`). Returns null when the input is not an
     * Indonesian mobile number.
     */
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $compact = preg_replace('/[\s\-().]/', '', $input);

        if (preg_match('/^(?:\+62|62|0)(8\d{8,11})$/', (string) $compact, $matches) !== 1) {
            return null;
        }

        return '+62'.$matches[1];
    }

    /**
     * Show a stored number grouped for reading: `+62 812-3456-7890`.
     */
    public static function display(string $e164): string
    {
        [$first, $second, $rest] = self::groups($e164);

        return "+62 {$first}-{$second}-{$rest}";
    }

    /**
     * Hide the middle digits for client-facing screens: `+62 812-••••-7890`.
     */
    public static function mask(string $e164): string
    {
        [$first, , $rest] = self::groups($e164);

        return '+62 '.$first.'-••••-'.substr($rest, -4);
    }

    /**
     * A `wa.me` link that opens a chat with the number, the message typed in
     * and ready to send (TRK-010, F10).
     */
    public static function chatUrl(string $e164, string $message): string
    {
        return 'https://wa.me/'.ltrim($e164, '+').'?text='.rawurlencode($message);
    }

    /**
     * Split the national part of a stored number into 3, 4 and the rest.
     *
     * @return array{string, string, string}
     */
    private static function groups(string $e164): array
    {
        $national = substr($e164, 3);

        return [substr($national, 0, 3), substr($national, 3, 4), substr($national, 7)];
    }
}
