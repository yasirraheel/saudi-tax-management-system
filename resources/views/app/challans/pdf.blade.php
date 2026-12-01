<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
body{font-family:Tahoma,sans-serif;color:#053523;font-size:13px;margin:36px}
h1{font-family:'Trebuchet MS',sans-serif;font-size:22px;margin:0}
h2{font-family:'Trebuchet MS',sans-serif;font-size:15px;margin:0 0 4px}
.mut{color:#5b7a6a}.bar{height:5px;background:#00a1e4;margin:14px 0 20px}
table{width:100%;border-collapse:collapse;margin-top:14px}
th{background:#f2fdf4;text-align:left;padding:8px;border-bottom:2px solid #00a1e4}
td{padding:8px;border-bottom:1px solid #dcefe2}
.num{text-align:right}.tot td{border-bottom:none;padding:4px 8px}
.grand{font-size:15px;font-weight:bold}
.meta{width:100%}.meta td{border:none;padding:2px 0}
</style></head><body>
<table class="meta"><tr>
<td><h1>{{ $company->name ?? 'Mizan' }}</h1><div class="mut">{{ $company->city ?? '' }}@if(!empty($company->vat_number)) · VAT {{ $company->vat_number }}@endif</div></td>
<td class="num"><h2>DELIVERY CHALLAN</h2><div class="mut">{{ $challan->number }}<br>{{ $challan->date->format('d M Y') }}<br>Status: {{ $challan->status }}</div></td>
</tr></table>
<div class="bar"></div>
<div><b>Deliver to:</b> {{ $challan->contact->name ?? '' }}@if($challan->reference)<br><span class="mut">Reference: {{ $challan->reference }}</span>@endif</div>
<table>
<tr><th>Item details</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Tax</th><th class="num">Amount</th></tr>
@foreach($challan->lines as $line)
<tr><td><b>{{ $line->item->name ?? '' }}</b>@if($line->description)<br><span class="mut">{{ $line->description }}</span>@endif</td><td class="num">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td><td class="num">SAR {{ number_format($line->rate, 2) }}</td><td class="num">{{ rtrim(rtrim(number_format($line->tax_rate, 2), '0'), '.') }}%</td><td class="num">SAR {{ number_format($line->total_amount, 2) }}</td></tr>
@endforeach
</table>
<table class="tot" style="width:45%;margin-left:55%">
<tr><td>Sub Total</td><td class="num">SAR {{ number_format($challan->net, 2) }}</td></tr>
<tr><td>VAT</td><td class="num">SAR {{ number_format($challan->vat_amount, 2) }}</td></tr>
<tr class="grand"><td>Total (SAR)</td><td class="num">SAR {{ number_format($challan->gross, 2) }}</td></tr>
</table>
@if($challan->notes)<p><b>Notes:</b> {{ $challan->notes }}</p>@endif
<p class="mut" style="margin-top:28px">Received in good condition: ______________________ &nbsp;&nbsp; Signature and stamp</p>
</body></html>
