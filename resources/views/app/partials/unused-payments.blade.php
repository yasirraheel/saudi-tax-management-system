@if(isset($unusedPayments) && $unusedPayments->count() && $doc->balanceDue() > 0 && $doc->status !== 'Draft')
<div class="card" style="margin-top:18px">
  <h3>Unused payments available</h3>
  <p style="color:var(--muted)">{{ $doc->contact->display_name ?? $doc->contact->name ?? 'This contact' }} has payments with an unused part. Apply any of them to {{ $doc->number }} without moving money again.</p>
  <div class="tbl-wrap"><table class="data">
    <tr><th>Payment #</th><th>Date</th><th style="text-align:right">Unused amount</th><th style="text-align:right">Apply to {{ $doc->number }}</th></tr>
    @foreach($unusedPayments as $p)
    <tr>
      <td><b>{{ $p->number ?? $p->id }}</b></td>
      <td>{{ $p->date->format('d M Y') }}</td>
      <td class="num" style="text-align:right">SAR {{ number_format($p->unused(), 2) }}</td>
      <td style="text-align:right">
        <form method="POST" action="{{ route('app.payments.apply', $p->id) }}" style="display:flex;gap:8px;justify-content:flex-end;align-items:center">
          @csrf
          <input type="hidden" name="document" value="{{ $docKind }}:{{ $doc->id }}">
          <input type="number" step="0.01" min="0.01" max="{{ min($p->unused(), $doc->balanceDue()) }}" name="amount" value="{{ min($p->unused(), $doc->balanceDue()) }}" style="max-width:140px">
          <button class="btn btn-o btn-sm" type="submit">Apply</button>
        </form>
      </td>
    </tr>
    @endforeach
  </table></div>
</div>
@endif
