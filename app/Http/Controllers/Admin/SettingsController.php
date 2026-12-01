<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        return view('admin.settings.index', ['settings' => SiteSetting::pluck('value', 'key')]);
    }

    public function update(Request $request)
    {
        foreach (['platform' => 'platform_name', 'support_email' => 'support_email', 'trial_days' => 'trial_days'] as $field => $key) {
            if ($request->has($field)) {
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $request->input($field)]);
            }
        }
        return redirect()->route('admin.settings.index')->with('success', 'Platform settings saved.');
    }
}
