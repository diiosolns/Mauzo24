<!DOCTYPE html>
<html><head><meta charset="utf-8"></head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1e2530; background: #f5f6fa; margin: 0; padding: 24px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; margin: 0 auto; background: #fff; border-radius: 6px;">
    <tr><td style="padding: 24px 28px;">
        <p style="font-size: 16px; font-weight: bold; margin: 0 0 16px;">{{ $businessName }}</p>
        <div style="font-size: 14px; line-height: 1.55; white-space: pre-line;">{{ $body }}</div>
        <p style="margin: 22px 0;">
            <a href="{{ $link }}" style="background: #1f3a68; color: #fff; text-decoration: none; padding: 10px 18px; border-radius: 4px; font-size: 14px;">{{ __('Download') }} {{ $document->displayNumber() }} {{ __('(PDF)') }}</a>
        </p>
        <p style="font-size: 12px; color: #667085; margin: 0;">{{ __('The download link is personal and expires automatically. The PDF is also attached.') }}</p>
    </td></tr>
</table>
</body></html>
