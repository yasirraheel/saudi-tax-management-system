@php
  $logoPath = \App\Models\SiteSetting::val('site_logo');
  $logoName = $logoName ?? \App\Models\SiteSetting::val('platform_name', 'Mizan');
  $logoTag = $logoTag ?? null;
@endphp
@if($logoPath)
  <img src="{{ asset($logoPath) }}" alt="{{ $logoName }}" style="height:38px;width:auto;max-width:200px;object-fit:contain;display:block">
@else
  <span class="logo-mark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4"><path d="M4 20V9M4 9l8-5 8 5v11"/><path d="M9 20v-6h6v6"/></svg></span><span>{{ $logoName }}@if($logoTag)<small @isset($logoTagStyle) style="{{ $logoTagStyle }}" @endisset>{{ $logoTag }}</small>@endif</span>
@endif
