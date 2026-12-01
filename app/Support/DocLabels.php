<?php

namespace App\Support;

/**
 * Document wording for SCREENS in the viewer's language (Phase 8). Printed documents keep using the
 * document's own language (DocumentRenderer), so a PDF never changes with who opens it.
 */
final class DocLabels
{
    /** @return array<string, string> */
    public static function all(): array
    {
        return (array) config('documents.labels.'.app()->getLocale(), []) + (array) config('documents.labels.en', []);
    }

    public static function get(string $key): string
    {
        return self::all()[$key] ?? __(ucfirst(str_replace('_', ' ', $key)));
    }
}
