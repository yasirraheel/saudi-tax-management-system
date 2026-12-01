@extends('layouts.app')
@section('title', 'Reports - Mizan')
@section('content')

      <div class="page-head"><div><h2>Reports</h2><p>Every report is built from your live entries. Open one to read it, or download it as a PDF.</p></div></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Revenue (net)</div><div class="val num">SAR {{ number_format($rev) }}</div><div class="sub">Sales this period</div></div>
        <div class="kpi"><div class="lbl">Net profit</div><div class="val num">SAR {{ number_format($net) }}</div><div class="sub">After costs and expenses</div></div>
        <div class="kpi"><div class="lbl">Reports available</div><div class="val num">7</div><div class="sub">All with PDF download</div></div>
      </div>
      <div class="feats" style="margin-top:20px">
        @foreach($cards as $c)
        <div class="feat rep-card">
          <h3>{{ $c['title'] }}</h3>
          <p>{{ $c['desc'] }}</p>
          <div class="rep-fig"><b class="num">{{ $c['figure'] }}</b><span>{{ $c['label'] }}</span></div>
          <div class="rep-actions"><a class="btn btn-blue" href="{{ route('app.reports.show', $c['slug']) }}">Open report</a><a class="btn btn-line" href="{{ route('app.reports.pdf', $c['slug']) }}">PDF</a></div>
        </div>
        @endforeach
      </div>


      @include('app.partials.module-guide', ['guide' => 'reports'])
@endsection
