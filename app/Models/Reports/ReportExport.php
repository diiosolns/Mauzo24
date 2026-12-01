<?php

namespace App\Models\Reports;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** One export request: the exact filters, its status and the protected file it produced. */
class ReportExport extends Model
{
    protected $table = 'report_exports';

    protected $fillable = ['uuid', 'scope', 'businessid', 'user_id', 'report_key', 'report_title', 'format', 'filters', 'status', 'row_count', 'file_path', 'file_size',
        'error', 'schedule_id', 'download_count', 'started_at', 'completed_at', 'downloaded_at', 'expires_at'];

    protected $casts = ['filters' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'downloaded_at' => 'datetime', 'expires_at' => 'datetime',
        'row_count' => 'int', 'file_size' => 'int', 'download_count' => 'int'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedule()
    {
        return $this->belongsTo(ReportSchedule::class, 'schedule_id');
    }

    public function isReady(): bool
    {
        return $this->status === 'completed' && $this->file_path && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['queued', 'running'], true);
    }

    public function filename(): string
    {
        $f = $this->filters ?? [];

        return preg_replace('/[^A-Za-z0-9._-]+/', '-', $this->report_key.'-'.($f['from'] ?? '').'-'.($f['to'] ?? '')).'.'.$this->format;
    }
}
