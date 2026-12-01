<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function index()
    {
        return view('admin.content.index', ['settings' => SiteSetting::pluck('value', 'key')]);
    }

    public function update(Request $request)
    {
        foreach (['hero_title', 'hero_text', 'announcement', 'footer_about'] as $key) {
            if ($request->has($key)) {
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $request->input($key)]);
            }
        }
        return redirect()->route('admin.content.index')->with('success', 'Site content updated. The landing page now shows the new text.');
    }
}
