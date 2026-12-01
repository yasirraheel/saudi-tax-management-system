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
            'cr_number' => $request->input('cr_number'), 'street' => $request->input('street'),
            'building_number' => $request->input('building_number'), 'district' => $request->input('district'),
            'postal_code' => $request->input('postal_code'),
            'fatoora_env' => $request->input('fatoora_env', 'sandbox'),
            'fatoora_egs_name' => $request->input('fatoora_egs_name'),
            'fatoora_short_address' => $request->input('fatoora_short_address'),
            'fatoora_business_category' => $request->input('fatoora_business_category'),
        ]);
        return redirect()->route('app.settings.index')->with('success', 'Settings saved successfully.');
    }
}
