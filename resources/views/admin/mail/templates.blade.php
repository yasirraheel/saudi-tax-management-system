@extends('layouts.admin')
@section('title', 'Email Templates - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>Email templates</h2><p>Every email the platform sends, with its own design. Open one to edit the subject and the HTML body and see a live preview before you save.</p></div></div>

      <div class="card">
        @foreach($items as $key => $tpl)
        <div class="tpl-row">
          <div style="flex:1;min-width:0">
            <div style="font-weight:800">{{ $tpl['label'] }} @if($tpl['custom'])<span class="chip chip-c">Customised</span>@else<span class="chip chip-n">Default</span>@endif</div>
            <div style="color:var(--muted);font-size:12.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $tpl['subject'] }}</div>
            <div style="color:var(--muted);font-size:12px">Placeholders: {{ $tpl['placeholders'] }}</div>
          </div>
          <a class="btn btn-o btn-sm" href="{{ route('admin.mail.templates.edit', $key) }}">Edit and preview</a>
        </div>
        @endforeach
      </div>

@endsection
