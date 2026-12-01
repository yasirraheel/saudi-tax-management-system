@extends('layouts.app')
@section('title', $report['title'].' - Mizan')
@section('content')

      <div class="page-head"><div><h2>{{ $report['title'] }}</h2><p>{{ $report['subtitle'] }}</p></div>
        <div style="display:flex;gap:10px"><a class="btn btn-line" href="{{ route('app.reports.index') }}">All reports</a><a class="btn btn-green" href="{{ route('app.reports.pdf', $slug) }}">Download PDF</a></div></div>
      <div class="card">
        <div class="rep-meta"><b>{{ $report['company'] }}</b><span>{{ $report['period'] }}</span><span>Generated {{ $report['generated'] }}</span></div>
        @foreach($report['sections'] as $sec)
          @if(!empty($sec['heading']))<h3 style="margin:18px 0 8px">{{ $sec['heading'] }}</h3>@endif
          <div class="tbl-wrap"><table class="data">
            <tr>@foreach($sec['headers'] as $h)<th class="{{ $loop->first ? '' : 'num' }}">{{ $h }}</th>@endforeach</tr>
            @foreach($sec['rows'] as $row)
              @php $bold = end($row) === 'b'; if ($bold) { array_pop($row); } @endphp
              <tr>@foreach($row as $cell)<td class="{{ $loop->first ? '' : 'num' }}">@if($bold)<b>{{ $cell }}</b>@else{{ $cell }}@endif</td>@endforeach</tr>
            @endforeach
          </table></div>
          @if(!empty($sec['note']))<p class="rep-note">{{ $sec['note'] }}</p>@endif
        @endforeach
      </div>


      @include('app.partials.module-guide', ['guide' => 'reports'])
@endsection
