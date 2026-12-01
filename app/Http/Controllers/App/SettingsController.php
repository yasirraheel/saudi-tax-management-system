<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index() { return view('app.settings.index'); }
    public function update(Request $request) { return redirect()->route('app.settings.index')->with('success', 'Settings saved successfully.'); }
}
