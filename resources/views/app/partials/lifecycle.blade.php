@php($lc = \App\Support\Lifecycle::for($kind, $status, $overdue ?? false, $flag ?? null))
@if(count($lc['stages']))
<div class="lc" aria-label="Life cycle: {{ $status }}">
  @foreach($lc['stages'] as $i => $stage)
    @if($i > 0)<span class="lc-bar {{ $lc['current'] >= $i ? 'done' : '' }}"></span>@endif
    <span class="lc-step {{ $lc['current'] > $i ? 'done' : '' }} {{ $lc['current'] === $i ? 'now' : '' }} {{ $lc['current'] < $i ? 'todo' : '' }}">
      <span class="lc-dot">@if($lc['current'] > $i)<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg>@endif</span>
      <span class="lc-name">{{ $stage }}</span>
    </span>
  @endforeach
  @if($lc['overdue'])<span class="lc-flag">Overdue</span>@endif
  @if($lc['flag'])<span class="lc-flag">{{ $lc['flag'] }}</span>@endif
  @if($lc['terminal'])<span class="lc-flag">{{ $lc['terminal'] }}</span>@endif
</div>
@endif
