@extends('layouts.admin')
@section('title', 'Site Content - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>Site content</h2><p>The landing page text is managed here, nothing is hard coded in the templates.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('admin.content.update') }}">
        @csrf
        @method('PUT')
        <div class="field"><label>Hero headline</label><input class="input" type="text" name="hero_title" value="Clean books. A VAT return that is always ready."></div>
        <div class="field"><label>Hero text</label><textarea class="input" name="hero_text" rows="3">Record income and expenses in seconds, in Arabic or English. Mizan builds a proper double entry ledger behind the scenes and keeps your ZATCA VAT return ready from your real transactions.</textarea></div>
        <div class="field"><label>Announcement line</label><input class="input" type="text" name="announcement" value="Built for Saudi businesses"></div>
        <div class="field"><label>Footer about text</label><textarea class="input" name="footer_about" rows="3">Accounting and VAT preparation for small Saudi businesses and their accountants. Mizan prepares the return, submission stays on the ZATCA portal.</textarea></div>
        <button class="btn btn-o" type="submit">Save content</button>
      </form>
      </div>

@endsection
