@extends('layouts.app')
@section('title', 'Reports - Mizan')
@section('content')

      <div class="page-head"><div><h2>Reports</h2><p>Every report is built from your live entries. Pick a folder, open a report, or download it as a PDF.</p></div></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Revenue (net)</div><div class="val num">SAR {{ number_format($rev) }}</div><div class="sub">Sales, less credit notes</div></div>
        <div class="kpi"><div class="lbl">Net profit</div><div class="val num">SAR {{ number_format($net) }}</div><div class="sub">After costs and expenses</div></div>
        <div class="kpi"><div class="lbl">Reports available</div><div class="val num">{{ $liveCount }}</div><div class="sub">All with PDF download</div></div>
      </div>

      <div class="rep-shell">
        <aside class="rep-folders card">
          <div class="field" style="margin-bottom:12px"><input type="search" id="repSearch" placeholder="Search reports" autocomplete="off"></div>
          @foreach($folders as $folder)
            <a class="rep-folder {{ $folder['name'] === $active ? 'on' : '' }}" href="{{ route('app.reports.index', ['folder' => $folder['name']]) }}">{{ $folder['name'] }}<span class="rep-count">{{ collect($folder['reports'])->where('na', null)->count() }}</span></a>
          @endforeach
        </aside>
        <div class="rep-list card">
          @foreach($folders as $folder)
            @if($folder['name'] === $active)
              <h3 style="margin-bottom:6px">{{ $folder['name'] }}</h3>
              @foreach($folder['reports'] as $rep)
                <div class="rep-row" data-title="{{ strtolower($rep['title']) }}">
                  <div class="rep-row-main">
                    <b>{{ $rep['title'] }}</b>
                    <span>{{ $rep['desc'] }}</span>
                    @if($rep['na'])<span class="rep-na">{{ $rep['na'] }}</span>@endif
                  </div>
                  @if(isset($figures[$rep['slug']]))<div class="rep-fig"><b class="num">{{ $figures[$rep['slug']][0] }}</b><span>{{ $figures[$rep['slug']][1] }}</span></div>@endif
                  @if(!$rep['na'])
                    <div class="rep-actions"><a class="btn btn-blue" href="{{ route('app.reports.show', $rep['slug']) }}">Open report</a><a class="btn btn-line" href="{{ route('app.reports.pdf', $rep['slug']) }}">PDF</a></div>
                  @else
                    <div class="rep-actions"><span class="tag warn">Not available yet</span></div>
                  @endif
                </div>
              @endforeach
            @endif
          @endforeach
          <p class="rep-none" id="repNone" hidden>No report in this folder matches your search.</p>
        </div>
      </div>
      <script>
      (function(){
        var input = document.getElementById('repSearch');
        if (!input) return;
        input.addEventListener('input', function(){
          var q = input.value.trim().toLowerCase();
          var visible = 0;
          document.querySelectorAll('.rep-row').forEach(function(row){
            var hit = q === '' || row.getAttribute('data-title').indexOf(q) !== -1;
            row.style.display = hit ? '' : 'none';
            if (hit) visible++;
          });
          var none = document.getElementById('repNone');
          if (none) none.hidden = visible !== 0;
        });
      })();
      </script>

      @include('app.partials.module-guide', ['guide' => 'reports'])
@endsection
