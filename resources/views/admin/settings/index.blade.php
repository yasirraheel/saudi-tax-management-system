@extends('layouts.admin')
@section('title', 'Platform Settings - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>Platform settings</h2><p>Global settings for the whole Mizan platform.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')
        <div class="grid2">
          <div class="field"><label>Platform name</label><input class="input" type="text" name="platform" value="{{ $settings['platform_name'] ?? 'Mizan' }}"></div>
          <div class="field"><label>Support email</label><input class="input" type="email" name="support_email" value="{{ $settings['support_email'] ?? '' }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Default language</label><select name="language"><option>English</option><option>Arabic</option></select></div>
          <div class="field"><label>Trial length (days)</label><input class="input" type="number" name="trial_days" value="{{ $settings['trial_days'] ?? 14 }}" min="1"></div>
        </div>
        <div class="field"><label>Maintenance mode</label><select name="maintenance"><option>Off</option><option>On</option></select></div>
        <button class="btn btn-o" type="submit">Save settings</button>
      </form>
      </div>

      <div class="card form-card" style="margin-top:18px">
        <h3 style="margin-bottom:6px">Branding: logo and favicon</h3>
        <p style="color:var(--muted);margin:0 0 14px">These apply across the whole platform at once: the landing pages, the user app and this admin panel. If no favicon is uploaded, one is made from the platform name initial, for example M for Mizan.</p>
        <form method="POST" action="{{ route('admin.settings.branding') }}" enctype="multipart/form-data">
          @csrf
          <div class="grid2">
            <div class="field"><label>Logo (optional)</label>
              @if(!empty($settings['site_logo']))
                <div style="margin-bottom:10px"><img src="{{ asset($settings['site_logo']) }}" alt="Current logo" style="height:40px;max-width:200px;object-fit:contain;display:block">
                <label style="display:flex;gap:8px;align-items:center;margin-top:8px;font-weight:600"><input type="checkbox" name="remove_logo" value="1"> Remove the uploaded logo</label></div>
              @endif
              <input type="file" name="logo" accept="image/*">
            </div>
            <div class="field"><label>Favicon (optional)</label>
              @if(!empty($settings['site_favicon']))
                <div style="margin-bottom:10px"><img src="{{ asset($settings['site_favicon']) }}" alt="Current favicon" style="height:40px;width:40px;object-fit:contain;display:block">
                <label style="display:flex;gap:8px;align-items:center;margin-top:8px;font-weight:600"><input type="checkbox" name="remove_favicon" value="1"> Remove the uploaded favicon</label></div>
              @endif
              <input type="file" name="favicon" accept=".png,.ico,.svg,.jpg,.jpeg,image/*">
              <p style="color:var(--muted);font-size:12.5px;margin:6px 0 0">PNG, ICO or SVG. A square image works best.</p>
            </div>
          </div>
          <button class="btn btn-o" type="submit">Save branding</button>
        </form>
      </div>

@endsection
