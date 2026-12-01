<?php

namespace App\Models\Reports;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/** A report e-mailed periodically. The period is relative (e.g. last_month) and evaluated at each run. */
class ReportSchedule extends Model
{
    protected $table = 'report_schedules';

    protected $fillable = ['businessid', 'user_id', 'report_key', 'filters', 'format', 'frequency', 'day_of_week', 'day_of_month', 'send_time', 'recipients',
        'is_active', 'next_run_at', 'last_run_at', 'last_status', 'last_error'];

    protected $casts = ['filters' => 'array', 'is_active' => 'bool', 'next_run_at' => 'datetime', 'last_run_at' => 'datetime', 'day_of_week' => 'int', 'day_of_month' => 'int'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<int, string> */
    public function recipientList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->recipients))));
    }

    /** Next run strictly after $after, in the application time zone. */
    public function computeNextRun(?CarbonImmutable $after = null): CarbonImmutable
    {
        $after ??= CarbonImmutable::now();
        [$h, $m] = array_map('intval', explode(':', $this->send_time ?: '07:00') + [0, 0]);
        $at = $after->setTime($h, $m);
        $next = match ($this->frequency) {
            'weekly' => $at->startOfWeek()->addDays(max(1, min(7, (int) ($this->day_of_week ?: 1))) - 1)->setTime($h, $m),
            'monthly' => $at->startOfMonth()->addDays(max(1, min(28, (int) ($this->day_of_month ?: 1))) - 1)->setTime($h, $m),
            default => $at,
        };
        while ($next->lte($after)) {
            $next = match ($this->frequency) {
                'weekly' => $next->addWeek(),
                'monthly' => $next->addMonthNoOverflow(),
                default => $next->addDay(),
            };
        }

        return $next;
    }

    public function describeTiming(): string
    {
        $days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

        return match ($this->frequency) {
            'weekly' => 'Every '.($days[$this->day_of_week ?: 1]).' at '.$this->send_time,
            'monthly' => 'Monthly on day '.($this->day_of_month ?: 1).' at '.$this->send_time,
            default => 'Daily at '.$this->send_time,
        };
    }
}
