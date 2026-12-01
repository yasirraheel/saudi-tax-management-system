<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #14261e; }
h1 { font-size: 19px; margin: 0 0 2px; } .muted { color: #5c6f66; }
table { width: 100%; border-collapse: collapse; margin-top: 14px; }
th, td { border: 1px solid #cfd8d2; padding: 6px 8px; text-align: left; }
th { background: #eef4f0; } td.num, th.num { text-align: right; }
.total { font-weight: bold; background: #f6faf7; }
.kpis { margin-top: 12px; } .kpis td { border: 0; padding: 2px 8px 2px 0; }
</style></head><body>
<h1>VAT Return · {{ $report['period']['label'] }}</h1>
<p class="muted">{{ $report['company'] }} · {{ $report['period']['sub'] }} · Status: {{ $report['status'] }} · Generated {{ $report['generated'] }}<br>
Prepared by Mizan for filing on the ZATCA portal. This document is a preparation summary, not a ZATCA filing.</p>
<table class="kpis"><tr>
<td><b>Output VAT</b><br>SAR {{ number_format($report['outputVat'], 2) }}</td>
<td><b>Input VAT</b><br>SAR {{ number_format($report['inputVat'], 2) }}</td>
<td><b>{{ $report['netDue'] >= 0 ? 'Net VAT due' : 'VAT credit carried forward' }}</b><br>SAR {{ number_format(abs($report['netDue']), 2) }}</td>
</tr></table>
<table>
<tr><th>Box</th><th>Description</th><th class="num">Amount</th><th class="num">Adjustments</th><th class="num">Total</th><th class="num">VAT</th></tr>
@foreach($report['boxes'] as $b)
<tr @if(in_array($b['num'], [6, 12, 16])) class="total" @endif>
<td>{{ $b['num'] }}</td><td>{{ $b['label'] }}</td>
<td class="num">{{ in_array($b['num'], [13, 14, 15, 16]) ? '' : number_format($b['amount'], 2) }}</td>
<td class="num">{{ ($b['doc_adj'] ?? 0) != 0 ? number_format($b['doc_adj'], 2) : '' }}{{ ($b['manual_adj'] ?? 0) != 0 ? ' (manual '.number_format($b['manual_adj'], 2).')' : '' }}</td>
<td class="num">{{ in_array($b['num'], [13, 14, 15, 16]) ? '' : number_format($b['total'], 2) }}</td>
<td class="num">{{ number_format($b['num'] === 16 ? abs($b['vat']) : $b['vat'], 2) }}</td>
</tr>
@endforeach
</table>
</body></html>
