<?php

namespace App\Models\Documents;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DocumentDelivery extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'document_deliveries';

    protected $fillable = ['businessid', 'document_id', 'channel', 'recipient', 'subject', 'status', 'error', 'link_expires_at', 'user_id'];

    protected $casts = ['link_expires_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
