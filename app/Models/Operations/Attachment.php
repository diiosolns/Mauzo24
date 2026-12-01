<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    use BelongsToBusiness;

    protected $table = 'attachments';

    protected $fillable = ['businessid', 'attachable_type', 'attachable_id', 'disk', 'path', 'original_name', 'mime', 'size', 'user_id'];
}
