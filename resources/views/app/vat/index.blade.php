@extends('layouts.app')
@section('title', 'VAT Return - Mizan')
@section('content')

      <div class="page-head"><div><h2>VAT Return · {{ $period['label'] }}</h2><p>{{ $period['sub'] }} · Built from the period's documents, ZATCA box by box, the Zoho way. This app prepares the return; filing itself happens on the ZATCA portal.</p></div><div class="sp"></div>
        <form method="GET" action="{{ route('app.vat.index') }}" style="display:flex;gap:6px;align-items:center">
          <select name="month">@for($m = 1; $m <= 12; $m++)<option value="{{ $m }}" {{ ($period['month'] ?? now()->month) == $m ? 'selected' : '' }}>{{ \Illuminate\Support\Carbon::create(2000, $m, 1)->format('F') }}</option>@endfor</select>
          <select name="year">@for($y = now()->year - 1; $y <= now()->year + 1; $y++)<option value="{{ $y }}" {{ $period['year'] == $y ? 'selected' : '' }}>{{ $y }}</option>@endfor</select>
          <button class="btn btn-line btn-sm" type="submit">Month</button>
        </form>
        <form method="GET" action="{{ route('app.vat.index') }}" style="display:flex;gap:6px;align-items:center">
          <select name="quarter">@for($qq = 1; $qq <= 4; $qq++)<option value="{{ $qq }}" {{ ($period['quarter'] ?? 0) == $qq ? 'selected' : '' }}>Q{{ $qq }}</option>@endfor</select>
          <select name="year">@for($y = now()->year - 1; $y <= now()->year + 1; $y++)<option value="{{ $y }}" {{ $period['year'] == $y ? 'selected' : '' }}>{{ $y }}</option>@endfor</select>
          <button class="btn btn-line btn-sm" type="submit">Quarter</button>
        </form>
      </div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Output VAT (Box 13)</div><div class="val num">SAR {{ number_format($outputVat, 2) }}</div><div class="sub">VAT on your sales</div></div>
        <div class="kpi"><div class="lbl">Input VAT (Box 14)</div><div class="val num">SAR {{ number_format($inputVat, 2) }}</div><div class="sub">VAT on purchases and expenses</div></div>
        <div class="kpi"><div class="lbl">{{ $netDue >= 0 ? 'Net VAT due (Box 16)' : 'VAT credit carried forward' }}</div><div class="val num">SAR {{ number_format(abs($netDue), 2) }}</div><div class="sub">Status: {{ $saved?->status ?? 'Not saved yet' }}</div></div>
      </div>

      <div class="card"><h3 style="margin-top:0">The 16 boxes</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Box</th><th>Description</th><th>Amount</th><th>Adjustments</th><th>Total</th><th>VAT</th></tr>
        @foreach($boxes as $b)
        <tr @if(in_array($b['num'], [6, 12, 16])) style="font-weight:700" @endif>
          <td>{{ $b['num'] }}</td><td>{{ $b['label'] }}</td>
          <td class="num">{{ in_array($b['num'], [13, 14, 15, 16]) ? '' : 'SAR '.number_format($b['amount'], 2) }}</td>
          <td class="num">{{ ($b['doc_adj'] ?? 0) != 0 ? 'SAR '.number_format($b['doc_adj'], 2) : '' }}{{ ($b['manual_adj'] ?? 0) != 0 ? ' (manual '.number_format($b['manual_adj'], 2).')' : '' }}</td>
          <td class="num">{{ in_array($b['num'], [13, 14, 15, 16]) ? '' : 'SAR '.number_format($b['total'], 2) }}</td>
          <td class="num"><b>SAR {{ number_format($b['num'] === 16 ? abs($b['vat']) : $b['vat'], 2) }}</b></td>
        </tr>
        @endforeach
      </table></div>
      <p style="color:var(--muted);margin:12px 0 0">Adjustments inside a box are your credit notes and vendor credits. Boxes 2, 4, 8 and 9 stay at zero until documents carry GCC, export or import detail. Box 16 {{ $netDue >= 0 ? 'is payable to ZATCA' : 'is a credit that carries into the next period' }}.</p>
      </div>

      <div class="grid2" style="margin-top:16px">
        <div class="card"><h3 style="margin-top:0">Adjust a box</h3>
          @if(($saved?->status ?? '') === 'Filed')<p style="color:var(--muted)">This return is filed. Reopen it to change adjustments.</p>@else
          <form method="POST" action="{{ route('app.vat.adjust') }}">@csrf
            <input type="hidden" name="year" value="{{ $period['year'] }}">@if($period['quarter'])<input type="hidden" name="quarter" value="{{ $period['quarter'] }}">@else<input type="hidden" name="month" value="{{ $period['month'] }}">@endif
            <div class="field"><label>Box</label><select name="box">@foreach($adjustable as $n)<option value="{{ $n }}">Box {{ $n }} · {{ \App\Support\VatCalculator::BOX_LABELS[$n] }}</option>@endforeach<option value="15">Box 15 · Corrections from previous period (VAT only)</option></select></div>
            <div class="field"><label>Adjustment amount (SAR, negative to reduce)</label><input type="number" step="0.01" name="amount" required placeholder="e.g. -250 or 500"></div>
            <p style="color:var(--muted);font-size:13px">On rated boxes the VAT moves with the amount at your standard rate. Set 0 to clear an adjustment.</p>
            <button class="btn btn-green" type="submit">Save adjustment</button>
          </form>
          @endif
        </div>
        <div class="card"><h3 style="margin-top:0">Return actions</h3>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <form method="POST" action="{{ route('app.vat.save') }}">@csrf<input type="hidden" name="year" value="{{ $period['year'] }}">@if($period['quarter'])<input type="hidden" name="quarter" value="{{ $period['quarter'] }}">@else<input type="hidden" name="month" value="{{ $period['month'] }}">@endif<button class="btn btn-green" type="submit">Save return</button></form>
            <a class="btn btn-line" href="{{ route('app.vat.pdf', $period['quarter'] ? ['quarter' => $period['quarter'], 'year' => $period['year']] : ['month' => $period['month'], 'year' => $period['year']]) }}">Download PDF</a>
            @if($saved && $saved->status !== 'Filed')<form method="POST" action="{{ route('app.vat.file') }}">@csrf<input type="hidden" name="year" value="{{ $period['year'] }}">@if($period['quarter'])<input type="hidden" name="quarter" value="{{ $period['quarter'] }}">@else<input type="hidden" name="month" value="{{ $period['month'] }}">@endif<button class="btn btn-o" type="submit">Mark as filed</button></form>@endif
            @if($saved && $saved->status === 'Filed')<form method="POST" action="{{ route('app.vat.reopen') }}">@csrf<input type="hidden" name="year" value="{{ $period['year'] }}">@if($period['quarter'])<input type="hidden" name="quarter" value="{{ $period['quarter'] }}">@else<input type="hidden" name="month" value="{{ $period['month'] }}">@endif<button class="btn btn-line" type="submit">Reopen return</button></form>@endif
          </div>
          <p style="color:var(--muted)">Marking a return as filed posts the settlement journal: output and input VAT clear into VAT Payable for the net amount. Reopening removes that journal.</p>
        </div>
      </div>

      <div class="card" style="margin-top:16px"><h3 style="margin-top:0">Documents in this return</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Type</th><th>Number</th><th>Party</th><th>Net</th><th>VAT effect</th></tr>
        @forelse($documents as $d)
        <tr><td>{{ \Illuminate\Support\Carbon::parse($d['date'])->format('d M Y') }}</td><td>{{ $d['type'] }}</td><td><b>{{ $d['number'] }}</b></td><td>{{ $d['party'] }}</td><td class="num">SAR {{ number_format($d['net'], 2) }}</td><td class="num">{{ $d['vat'] >= 0 ? '+' : '-' }}SAR {{ number_format(abs($d['vat']), 2) }}</td></tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px">No documents fall in this period yet.</td></tr>
        @endforelse
      </table></div></div>

      <div class="card" style="margin-top:16px"><h3 style="margin-top:0">Saved returns</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Period</th><th>Output VAT</th><th>Input VAT</th><th>Net</th><th>Status</th></tr>
        @forelse($history as $h)
        <tr><td><b>{{ $h->period }}</b></td><td class="num">SAR {{ number_format($h->output_vat, 2) }}</td><td class="num">SAR {{ number_format($h->input_vat, 2) }}</td><td class="num">SAR {{ number_format($h->net_due, 2) }}</td><td><span class="chip {{ $h->status === 'Filed' ? 'chip-c' : 'chip-o' }}">{{ $h->status }}</span></td></tr>
        @empty
        <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px">No saved returns yet.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'vat'])
@endsection
