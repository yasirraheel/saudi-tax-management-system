@php $faviconVersion = substr(md5((string) \App\Models\SiteSetting::val('site_favicon', '') . '|' . (string) \App\Models\SiteSetting::val('platform_name', 'Mizan')), 0, 8); @endphp
<link rel="icon" href="{{ route('favicon', ['v' => $faviconVersion]) }}">
<link rel="shortcut icon" href="{{ route('favicon', ['v' => $faviconVersion]) }}">
