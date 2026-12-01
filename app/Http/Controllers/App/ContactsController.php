<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\DemoData;
use Illuminate\Http\Request;

class ContactsController extends Controller
{
    public function index() { return view('app.contacts.index', ['contacts' => DemoData::contacts()]); }
    public function create() { return view('app.contacts.create'); }
    public function store(Request $request) { return redirect()->route('app.contacts.index')->with('success', 'Contact added successfully.'); }
    public function edit(string $name) { return view('app.contacts.edit', ['contact' => DemoData::contacts()[0]]); }
    public function update(Request $request, string $name) { return redirect()->route('app.contacts.index')->with('success', 'Contact updated successfully.'); }
}
