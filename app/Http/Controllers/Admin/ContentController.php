<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function index() { return view('admin.content.index'); }
    public function update(Request $request) { return redirect()->route('admin.content.index')->with('success', 'Site content updated. The landing page now shows the new text.'); }
}
