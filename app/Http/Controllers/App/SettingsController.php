<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        return view('app.settings.index', ['company' => CurrentCompany::get()]);
    }

    public function update(Request $request)
    {
        CurrentCompany::get()->update([
            'name' => $request->input('company'), 'vat_number' => $request->input('vat'), 'city' => $request->input('city'),
        ]);
        return redirect()->route('app.settings.index')->with('success', 'Settings saved successfully.');
    }
}
