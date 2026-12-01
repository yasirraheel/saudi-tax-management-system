<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
body{font-family:Tahoma,sans-serif;color:#053523;font-size:13px;margin:36px}
h1{font-family:'Trebuchet MS',sans-serif;font-size:22px;margin:0}
h2{font-family:'Trebuchet MS',sans-serif;font-size:15px;margin:0 0 4px}
.mut{color:#5b7a6a}.bar{height:5px;background:#04e762;margin:14px 0 20px}
table{width:100%;border-collapse:collapse;margin-top:14px}
th{background:#f2fdf4;text-align:left;padding:8px;border-bottom:2px solid #04e762}
td{padding:8px;border-bottom:1px solid #dcefe2}
.num{text-align:right}.tot td{border-bottom:none;padding:4px 8px}
.grand{font-size:15px;font-weight:bold}
.meta{width:100%}.meta td{border:none;padding:2px 0}
</style></head><body>
<table class="meta"><tr>
<td><h1>{{ $company->name ?? 'Mizan' }}</h1><div class="mut">{{ $company->city ?? '' }}@if(!empty($company->vat_number)) · VAT {{ $company->vat_number }}@endif</div></td>
<td class="num"><h2>QUOTATION</h2><div class="mut">{{ $quote->number }}<br>{{ $quote->date->format('d M Y') }}@if($quote->expiry_date)<br>Valid until {{ $quote->expiry_date->format('d M Y') }}@endif</div></td>
</tr></table>
<div class="bar"></div>
<div><b>Prepared for:</b> {{ $quote->contact->name ?? '' }}@if($quote->reference)<br><span class="mut">Reference: {{ $quote->reference }}</span>@endif</div>
<table>
<tr><th>Item details</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Tax</th><th class="num">Amount</th></tr>
@foreach($quote->lines as $line)
<tr><td><b>{{ $line->item->name ?? '' }}</b>@if($line->description)<br><span class="mut">{{ $line->description }}</span>@endif</td><td class="num">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td><td class="num">SAR {{ number_format($line->rate, 2) }}</td><td class="num">{{ rtrim(rtrim(number_format($line->tax_rate, 2), '0'), '.') }}%</td><td class="num">SAR {{ number_format($line->total_amount, 2) }}</td></tr>
@endforeach
</table>
<table class="tot" style="width:45%;margin-left:55%">
<tr><td>Sub Total</td><td class="num">SAR {{ number_format($quote->net, 2) }}</td></tr>
<tr><td>VAT</td><td class="num">SAR {{ number_format($quote->vat_amount, 2) }}</td></tr>
<tr class="grand"><td>Total (SAR)</td><td class="num">SAR {{ number_format($quote->gross, 2) }}</td></tr>
</table>
@if($quote->notes)<p><b>Notes:</b> {{ $quote->notes }}</p>@endif
<p class="mut" style="margin-top:28px">This quotation is an estimate only. It is not a tax invoice.</p>
</body></html>
