<?php

namespace App\Models\Platform;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PlatformAnnouncement extends Model
{
    protected $table = 'platform_announcements';

    protected $fillable = ['title', 'body', 'audience', 'level', 'recipients_count', 'created_by', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
