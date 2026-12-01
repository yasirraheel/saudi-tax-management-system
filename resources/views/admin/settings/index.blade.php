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

@endsection
