<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Phase 10 — output helpers for legacy views that build HTML inside JavaScript template literals.
 *
 * Blade's {{ }} escapes < > & " ' but NOT the characters that end or interpolate a template
 * literal (` and ${ }), so a product named "${alert(1)}" would run as code. inTemplate() escapes
 * those too, as HTML entities: the browser turns them back into the original text when the
 * row is inserted with insertAdjacentHTML.
 */
final class Html
{
    public static function inTemplate(mixed $value): HtmlString
    {
        return new HtmlString(str_replace(['\\', '`', '$'], ['&#92;', '&#96;', '&#36;'], e((string) $value)));
    }
}
