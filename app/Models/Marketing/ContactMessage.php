<?php

namespace App\Models\Marketing;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** A message sent from the public contact form. Read and handled in Platform → Messages. */
class ContactMessage extends Model
{
    public const NEW = 'new';

    public const HANDLED = 'handled';

    protected $fillable = ['name', 'phone', 'email', 'business_name', 'subject', 'message', 'locale', 'ip', 'user_agent', 'status', 'handled_by', 'handled_at', 'notes'];

    protected $casts = ['handled_at' => 'datetime'];

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function subjectLabel(): string
    {
        return __(config('marketing.contact_subjects.'.$this->subject, 'Something else'));
    }

    /** Digits-only number for wa.me / tel: links (Tanzanian 07… numbers become 2557…). */
    public function whatsappNumber(): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $this->phone);
        if ($d === '') {
            return null;
        }

        return str_starts_with($d, '0') ? '255'.substr($d, 1) : $d;
    }
}
