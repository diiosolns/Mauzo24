<!DOCTYPE html>
<html><head><meta charset="utf-8"></head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1e2530; background: #f5f6fa; margin: 0; padding: 24px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 6px;">
<tr><td style="padding: 24px 28px;">
    <p style="font-size: 16px; font-weight: bold; margin: 0 0 4px;">{{ $organisation }}</p>
    <p style="font-size: 15px; margin: 0 0 14px;">{{ $export->report_title }}</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="font-size: 13px; margin-bottom: 14px;">
        @foreach ($filters as $k => $v)<tr><td style="color: #667085; padding: 2px 14px 2px 0;">{{ $k }}</td><td>{{ $v }}</td></tr>@endforeach
    </table>
    @if ($kpis)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size: 13px; border-collapse: collapse;">
        @foreach ($kpis as $k)
            <tr><td style="padding: 6px 0; border-bottom: 1px solid #eef0f3; color: #667085;">{{ $k['label'] }}</td>
                <td style="padding: 6px 0; border-bottom: 1px solid #eef0f3; text-align: right; font-weight: bold;">{{ is_numeric($k['value']) ? (($k['type'] ?? '') === 'percent' ? number_format((float) $k['value'], 1).'%' : (($k['type'] ?? '') === 'int' ? number_format((int) $k['value']) : number_format((float) $k['value'], 2))) : $k['value'] }}</td></tr>
        @endforeach
    </table>
    @endif
    <p style="font-size: 12px; color: #667085; margin: 18px 0 0;">
        {{ $attached ? __('The full report is attached (').strtoupper($export->format).', '.number_format((int) $export->row_count).' rows).' : __('The file is too large to attach; download it from Reports → Export history in Mauzo24.') }}
        {{ __('This is a scheduled report; it can be changed or stopped in Mauzo24 under Reports → Scheduled reports.') }}
    </p>
</td></tr></table>
</body></html>
