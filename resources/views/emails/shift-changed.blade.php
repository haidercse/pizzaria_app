@php
    $name = trim(strtok($shift->employee->name ?? '', ' ')) ?: 'there';
    $place = fn ($p) => $p ? ucfirst($p) : '—';
    $timeChanged = ! $isNew && ($old['start'] !== $new['start'] || $old['end'] !== $new['end']);
    $placeChanged = ! $isNew && $old['place'] !== $new['place'];
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;padding:24px 12px;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                    style="max-width:480px;background:#ffffff;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background:{{ $isNew ? '#198754' : '#2563eb' }};padding:18px 24px;color:#ffffff;">
                            <div style="font-size:13px;opacity:.85;">{{ config('app.name') }}</div>
                            <div style="font-size:20px;font-weight:bold;margin-top:4px;">
                                {{ $isNew ? 'New shift assigned' : 'Your shift has been changed' }}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px 24px 8px;font-size:15px;line-height:1.5;">
                            Hi {{ $name }},<br>
                            @if ($isNew)
                                you have a new shift:
                            @else
                                your shift has been updated by the manager:
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 24px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                                style="border:1px solid #e5e7eb;border-radius:10px;font-size:15px;">
                                <tr>
                                    <td style="padding:12px 14px;color:#6b7280;width:90px;">Date</td>
                                    <td style="padding:12px 14px;font-weight:bold;">{{ $date->format('l, d F Y') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 14px;color:#6b7280;border-top:1px solid #e5e7eb;">Time</td>
                                    <td style="padding:12px 14px;border-top:1px solid #e5e7eb;">
                                        @if ($timeChanged)
                                            <span style="color:#9ca3af;text-decoration:line-through;">{{ $old['start'] }} – {{ $old['end'] }}</span><br>
                                        @endif
                                        <strong>{{ $new['start'] }} – {{ $new['end'] }}</strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 14px;color:#6b7280;border-top:1px solid #e5e7eb;">Location</td>
                                    <td style="padding:12px 14px;border-top:1px solid #e5e7eb;">
                                        @if ($placeChanged)
                                            <span style="color:#9ca3af;text-decoration:line-through;">{{ $place($old['place']) }}</span><br>
                                        @endif
                                        <strong>{{ $place($new['place']) }}</strong>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:20px 24px 26px;">
                            <a href="{{ $link }}"
                                style="display:inline-block;background:#111827;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:11px 22px;border-radius:999px;">
                                View my shifts
                            </a>
                        </td>
                    </tr>
                </table>
                <div style="font-size:12px;color:#9ca3af;margin-top:14px;">
                    This is an automatic message, please do not reply.
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
