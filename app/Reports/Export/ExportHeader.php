<?php

namespace App\Reports\Export;

use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Services\Documents\DocumentBranding;

/** What every exported report states at the top: who, what, which filters, when, by whom. */
final class ExportHeader
{
    public function __construct(
        public readonly string $organisation,
        public readonly ?string $address,
        public readonly ?string $logo,
        public readonly string $title,
        public readonly array $filters,
        public readonly string $generatedAt,
        public readonly string $generatedBy,
        public readonly ?string $note,
        public readonly string $currency,
    ) {}

    public static function for(Report $r, ReportContext $c, User $user): self
    {
        if ($c->businessid) {
            $brand = app(DocumentBranding::class)->for($c->businessid);
            $name = $brand['name'] ?: ($c->business()?->name ?? $c->businessid);
            $address = trim(implode(' · ', array_filter([$brand['address'], $brand['phone'], $brand['tin'] ? 'TIN '.$brand['tin'] : null])));
            $logo = app(DocumentBranding::class)->dataUri($brand['logo_path'] ?? null, $c->businessid);
        } else {
            $name = (string) (app(\App\Services\Platform\PlatformSettings::class)->get('branding.platform_name') ?: config('app.name', 'Mauzo24'));
            $address = 'Platform report';
            $logo = null;
        }

        return new self($name, $address ?: null, $logo, $r->title, $r->describe($c), now()->format('d M Y H:i'), $user->name.($user->phone ? ' ('.$user->phone.')' : ''),
            $r->note, $c->currency());
    }
}
