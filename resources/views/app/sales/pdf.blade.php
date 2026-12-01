@php($kind = \App\Support\Fatoora\FatooraService::kindOf($invoice))
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { font-family: Tahoma, sans-serif; color: #053523; font-size: 12px; }
  h1 { font-family: "Trebuchet MS", Tahoma, sans-serif; font-size: 21px; margin: 0 0 2px; }
  h2 { font-family: "Trebuchet MS", Tahoma, sans-serif; font-size: 14px; margin: 0 0 4px; }
  .muted { color: #5b7267; }
  table { width: 100%; border-collapse: collapse; }
  .lines th { background: #f2fdf4; border-bottom: 2px solid #04e762; padding: 7px 8px; text-align: left; font-size: 11px; text-transform: uppercase; }
  .lines td { border-bottom: 1px solid #f7d774; padding: 7px 8px; }
  .num { text-align: right; }
  .totals td { padding: 4px 8px; }
  .grand { font-size: 14px; font-weight: bold; border-top: 2px solid #04e762; }
  .head { border-bottom: 3px solid #04e762; padding-bottom: 10px; margin-bottom: 14px; }
</style>
</head>
<body>
  <table class="head"><tr>
    <td>
      <h1>{{ $company->name }}</h1>
      <div class="muted">
        @if($company->street){{ $company->street }}@if($company->building_number), Building {{ $company->building_number }}@endif<br>@endif
        @if($company->district){{ $company->district }}, @endif{{ $company->city }}@if($company->postal_code) {{ $company->postal_code }}@endif, Saudi Arabia<br>
        VAT {{ $company->vat_number }}@if($company->cr_number) · CR {{ $company->cr_number }}@endif
      </div>
    </td>
    <td class="num" style="vertical-align:top">
      <h1>{{ $kind === 'standard' ? 'Tax Invoice' : 'Simplified Tax Invoice' }}</h1>
      <div class="muted">{{ $invoice->number }}<br>{{ $invoice->date->format('d M Y') }}</div>
    </td>
  </tr></table>

  <table style="margin-bottom:14px"><tr>
    <td style="width:50%;vertical-align:top">
      <h2>Billed to</h2>
      <b>{{ $invoice->contact->name ?? '' }}</b>
      <div class="muted">
        @if($invoice->contact && $invoice->contact->street){{ $invoice->contact->street }}@if($invoice->contact->building_number), Building {{ $invoice->contact->building_number }}@endif<br>@endif
        @if($invoice->contact && $invoice->contact->district){{ $invoice->contact->district }}, @endif{{ $invoice->contact->city ?? '' }}@if($invoice->contact && $invoice->contact->postal_code) {{ $invoice->contact->postal_code }}@endif
        @if($invoice->contact && $invoice->contact->vat_number)<br>VAT {{ $invoice->contact->vat_number }}@endif
      </div>
    </td>
    <td style="width:50%;vertical-align:top" class="num">
      <div class="muted">Due date<br><b style="color:#053523">{{ $invoice->due_date ? $invoice->due_date->format('d M Y') : '' }}</b></div>
      @if($invoice->fatoora_uuid)<div class="muted" style="margin-top:6px">UUID<br><span style="font-size:10px;color:#053523">{{ $invoice->fatoora_uuid }}</span></div>@endif
    </td>
  </tr></table>

  <table class="lines">
    <tr><th>Description</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">VAT</th><th class="num">Amount</th></tr>
    @foreach($invoice->lines as $l)
    <tr>
      <td>{{ $l->item->name ?? $l->description }}</td>
      <td class="num">{{ rtrim(rtrim(number_format($l->quantity, 3), '0'), '.') }}</td>
      <td class="num">{{ number_format($l->rate, 2) }}</td>
      <td class="num">{{ number_format($l->tax_amount, 2) }}</td>
      <td class="num">{{ number_format($l->line_total, 2) }}</td>
    </tr>
    @endforeach
  </table>

  <table style="margin-top:12px"><tr>
    <td style="width:55%;vertical-align:top">
      @if($qr)<img src="{{ $qr }}" style="width:120px;height:120px" alt="ZATCA QR">@endif
      @if($invoice->notes)<p class="muted">{{ $invoice->notes }}</p>@endif
    </td>
    <td style="width:45%;vertical-align:top">
      <table class="totals">
        <tr><td>Subtotal (net)</td><td class="num">SAR {{ number_format($invoice->net, 2) }}</td></tr>
        <tr><td>VAT</td><td class="num">SAR {{ number_format($invoice->vat_amount, 2) }}</td></tr>
        <tr class="grand"><td>Total</td><td class="num">SAR {{ number_format($invoice->gross, 2) }}</td></tr>
        <tr><td>Paid</td><td class="num">SAR {{ number_format($invoice->amount_paid, 2) }}</td></tr>
        <tr><td><b>Balance due</b></td><td class="num"><b>SAR {{ number_format($invoice->balanceDue(), 2) }}</b></td></tr>
      </table>
    </td>
  </tr></table>
</body>
</html>
