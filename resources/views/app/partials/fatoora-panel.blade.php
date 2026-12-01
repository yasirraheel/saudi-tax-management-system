@if($doc->fatoora_uuid)
<div class="card" style="margin-top:16px">
  <h3 style="margin-top:0">Fatoora e-invoicing</h3>
  <div style="display:flex;gap:18px;flex-wrap:wrap;align-items:flex-start">
    @if($doc->fatoora_qr)<img src="{{ $qrUrl }}" alt="ZATCA QR code" style="width:132px;height:132px;border:1px solid var(--line);border-radius:10px">@endif
    <div style="flex:1;min-width:240px">
      <p style="margin:0 0 6px">Status <span class="chip {{ in_array($doc->fatoora_status, ['Cleared', 'Reported']) ? 'chip-c' : 'chip-n' }}">{{ $doc->fatoora_status }}</span></p>
      <p style="margin:0 0 4px;color:var(--muted);font-size:13px">UUID <span style="font-family:monospace;color:var(--ink)">{{ $doc->fatoora_uuid }}</span></p>
      <p style="margin:0 0 4px;color:var(--muted);font-size:13px">ICV {{ $doc->fatoora_icv }} · Invoice hash <span style="font-family:monospace;color:var(--ink)">{{ \Illuminate\Support\Str::limit($doc->fatoora_hash, 28, '...') }}</span></p>
      @if($doc->fatoora_status === 'Failed' && $doc->fatoora_response)<p style="color:var(--muted);font-size:13px;margin:6px 0 0">{{ \Illuminate\Support\Str::limit($doc->fatoora_response, 240) }}</p>@endif
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;align-items:center">
        <a class="act-btn" href="{{ $xmlUrl }}">Download XML</a>
        @if(! in_array($doc->fatoora_status, ['Cleared', 'Reported']))
        <form method="POST" action="{{ $sendUrl }}" style="display:inline">@csrf<button type="submit" class="act-btn green">Send to ZATCA</button></form>
        @endif
      </div>
      <p style="color:var(--muted);font-size:12.5px;margin:10px 0 0">Sending needs the production CSID from Settings. Standard invoices are cleared by ZATCA, simplified invoices are reported.</p>
    </div>
  </div>
</div>
@endif
