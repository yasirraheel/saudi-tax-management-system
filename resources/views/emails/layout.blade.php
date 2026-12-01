<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $platform }}</title>
</head>
<body style="margin:0;padding:0;background:#f2fdf4;font-family:Tahoma,Arial,sans-serif;color:#053523;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2fdf4;padding:24px 0;">
    <tr>
      <td align="center">
        <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#fdfffd;border:1px solid #f7d774;border-radius:14px;overflow:hidden;">
          <tr>
            <td style="background:#053523;padding:18px 24px;">
              <span style="display:inline-block;background:#04e762;color:#053523;font-family:'Trebuchet MS',Tahoma,sans-serif;font-weight:bold;font-size:19px;padding:5px 12px;border-radius:9px;">M</span>
              <span style="font-family:'Trebuchet MS',Tahoma,sans-serif;font-size:19px;font-weight:bold;color:#fdfffd;vertical-align:middle;">{{ $platform }}</span>
            </td>
          </tr>
          <tr>
            <td style="height:3px;background:#f5b700;font-size:0;line-height:0;">&nbsp;</td>
          </tr>
          <tr>
            <td style="padding:24px;font-size:14px;line-height:1.65;color:#053523;">
              {!! nl2br(e($body)) !!}
            </td>
          </tr>
          <tr>
            <td style="padding:14px 24px;border-top:1px solid #f7d774;font-size:11.5px;color:#07492e;">
              This email was sent by {{ $platform }}, the Saudi accounting and VAT platform. Please do not reply to this email.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
