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

    public function branding(Request $request)
    {
        $request->validate([
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg,webp|max:2048',
            'favicon' => 'nullable|file|mimes:png,ico,svg,jpg,jpeg|max:512',
        ]);
        $dir = public_path('branding');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        foreach (['logo' => 'site_logo', 'favicon' => 'site_favicon'] as $field => $key) {
            if ($request->boolean('remove_' . $field)) {
                $old = SiteSetting::val($key);
                if ($old && is_file(public_path($old))) {
                    @unlink(public_path($old));
                }
                SiteSetting::where('key', $key)->delete();
            }
            if ($request->hasFile($field)) {
                $old = SiteSetting::val($key);
                if ($old && is_file(public_path($old))) {
                    @unlink(public_path($old));
                }
                $file = $request->file($field);
                $name = $field . '-' . time() . '.' . strtolower($file->getClientOriginalExtension());
                $file->move($dir, $name);
                SiteSetting::updateOrCreate(['key' => $key], ['value' => 'branding/' . $name]);
            }
        }
        return redirect()->route('admin.settings.index')->with('success', 'Branding saved.');
    }
}
