@extends('layouts.admin')
@section('title', 'Site Content - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>Site content</h2><p>The landing page text is managed here, nothing is hard coded in the templates.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('admin.content.update') }}">
        @csrf
        @method('PUT')
        <div class="field"><label>Hero headline</label><input class="input" type="text" name="hero_title" value="{{ $settings['hero_title'] ?? '' }}"></div>
        <div class="field"><label>Hero text</label><textarea class="input" name="hero_text" rows="3">{{ $settings['hero_text'] ?? '' }}</textarea></div>
        <div class="field"><label>Announcement line</label><input class="input" type="text" name="announcement" value="{{ $settings['announcement'] ?? '' }}"></div>
        <div class="field"><label>Footer about text</label><textarea class="input" name="footer_about" rows="3">{{ $settings['footer_about'] ?? '' }}</textarea></div>
        <button class="btn btn-o" type="submit">Save content</button>
      </form>
      </div>

@endsection
