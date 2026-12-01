<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $report['title'] }} - {{ $report['company'] }}</title>
<style>
  body{font-family: DejaVu Sans, Tahoma, sans-serif; color:#14231b; font-size:12px; margin:36px 40px}
  .brand{color:#00a1e4; font-weight:bold; font-size:20px}
  .brand small{display:block; color:#6b7a70; font-size:9px; letter-spacing:2px; font-weight:normal}
  h1{font-size:20px; margin:18px 0 2px}
  .sub{color:#55645a; margin:0 0 4px}
  .meta{color:#55645a; border-bottom:2px solid #04e762; padding-bottom:10px; margin-bottom:14px}
  h3{font-size:13px; margin:16px 0 6px}
  table{width:100%; border-collapse:collapse; margin-bottom:8px}
  th{background:#eef6f0; text-align:left; padding:7px 9px; border:1px solid #d7e4da; font-size:11px}
  td{padding:7px 9px; border:1px solid #d7e4da}
  .num{text-align:right}
  .note{background:#f2fbf4; border:1px solid #bfe8cc; padding:9px 11px; border-radius:6px}
  .foot{margin-top:26px; color:#8a978d; font-size:10px; border-top:1px solid #d7e4da; padding-top:8px}
</style></head><body>
  <div class="brand">Mizan<small>SAUDI ACCOUNTING AND VAT</small></div>
  <h1>{{ $report['title'] }}</h1>
  <p class="sub">{{ $report['subtitle'] }}</p>
  <p class="meta">{{ $report['company'] }} · {{ $report['period'] }} · Generated {{ $report['generated'] }}</p>
  @foreach($report['sections'] as $sec)
    @if(!empty($sec['heading']))<h3>{{ $sec['heading'] }}</h3>@endif
    <table>
      <tr>@foreach($sec['headers'] as $h)<th class="{{ $loop->first ? '' : 'num' }}">{{ $h }}</th>@endforeach</tr>
      @foreach($sec['rows'] as $row)
        @php $bold = end($row) === 'b'; if ($bold) { array_pop($row); } @endphp
        <tr>@foreach($row as $cell)<td class="{{ $loop->first ? '' : 'num' }}">@if($bold)<b>{{ $cell }}</b>@else{{ $cell }}@endif</td>@endforeach</tr>
      @endforeach
    </table>
    @if(!empty($sec['note']))<p class="note">{{ $sec['note'] }}</p>@endif
  @endforeach
  <p class="foot">Prepared with Mizan. Figures come from the live ledger of {{ $report['company'] }}. VAT returns are prepared in Mizan and submitted on the ZATCA portal.</p>
</body></html>
