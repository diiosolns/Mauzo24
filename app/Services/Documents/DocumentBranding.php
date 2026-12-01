<?php

namespace App\Services\Documents;

use App\Models\Business;
use App\Services\Operations\BusinessSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The business identity printed on documents: Document settings first, the
 * business profile as fallback. Logo and signature images live on the
 * private disk and are embedded as data URIs (PDF rendering never fetches
 * remote URLs).
 */
class DocumentBranding
{
    public const DISK = 'local';

    public function __construct(private BusinessSettings $settings) {}

    /** @return array<string, mixed> */
    public function for(string $businessid): array
    {
        $s = $this->settings->all($businessid);
        $b = Business::where('businessid', $businessid)->first();
        $address = $s['documents.address'] ?: collect([$b?->street, $b?->city, $b?->country])->filter(fn ($v) => $v && trim($v) !== '')->implode(', ');

        return [
            'name' => $s['documents.business_name'] ?: ($b?->name ?? ''),
            'address' => $address,
            'phone' => $s['documents.phone'] ?: ($b?->phone ?? ''),
            'email' => $s['documents.email'] ?: ($b?->email ?? ''),
            'website' => $b?->website ?? '',
            'tin' => $s['documents.tin'],
            'vrn' => $s['documents.vrn'],
            'bank_details' => $s['documents.bank_details'],
            'mobile_money_details' => $s['documents.mobile_money_details'],
            'signatory_name' => $s['documents.signatory_name'],
            'signatory_title' => $s['documents.signatory_title'],
            // Paths, not images: issued snapshots keep the path, and old image files are never
            // deleted, so an issued document always renders with the logo it was issued with.
            'logo_path' => $s['documents.logo_path'] ?: null,
            'signature_path' => $s['documents.signature_path'] ?: null,
        ];
    }

    public function storeImage(string $businessid, string $kind, UploadedFile $file): string
    {
        $path = $file->store('documents/'.$businessid.'/branding', self::DISK);
        $key = $kind === 'signature' ? 'documents.signature_path' : 'documents.logo_path';
        $this->settings->set($businessid, [$key => $path], auth()->id());   // previous file kept for issued documents

        return $path;
    }

    public function removeImage(string $businessid, string $kind): void
    {
        $key = $kind === 'signature' ? 'documents.signature_path' : 'documents.logo_path';
        $this->settings->set($businessid, [$key => ''], auth()->id());   // file kept for issued documents
    }

    public function dataUri(?string $path, ?string $businessid = null): ?string
    {
        if (! $path || ($businessid && ! str_starts_with($path, 'documents/'.$businessid.'/')) || ! Storage::disk(self::DISK)->exists($path)) {
            return null;
        }
        $bytes = Storage::disk(self::DISK)->get($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/png';

        return in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true) ? 'data:'.$mime.';base64,'.base64_encode($bytes) : null;
    }
}
