<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Contact;
use App\Models\Invoice;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class ContactsController extends Controller
{
    public function index(Request $request)
    {
        $cid = CurrentCompany::id();
        $type = $request->query('type');
        if (! in_array($type, ['Customer', 'Supplier'], true)) {
            $type = null;
        }
        $contacts = Contact::where('company_id', $cid)
            ->when($type === 'Customer', fn ($q) => $q->whereIn('type', ['Customer', 'Both']))
            ->when($type === 'Supplier', fn ($q) => $q->whereIn('type', ['Supplier', 'Both']))
            ->orderBy('name')->get()->map(function ($c) use ($cid) {
            $balance = $c->type === 'Supplier'
                ? -1 * Bill::where('company_id', $cid)->where('contact_id', $c->id)->sum('gross')
                : Invoice::where('company_id', $cid)->where('contact_id', $c->id)->sum('gross');
            return ['name' => $c->name, 'type' => $c->type, 'vat' => $c->vat_number, 'email' => $c->email, 'balance' => $balance];
        });
        return view('app.contacts.index', ['contacts' => $contacts, 'type' => $type]);
    }

    public function create(Request $request)
    {
        $preset = $request->query('type');
        return view('app.contacts.create', ['presetType' => in_array($preset, ['Customer', 'Supplier', 'Both'], true) ? $preset : 'Customer']);
    }

    public function store(Request $request)
    {
        Contact::create([
            'company_id' => CurrentCompany::id(), 'name' => $request->input('name'),
            'type' => $request->input('type', 'Customer'), 'vat_number' => $request->input('vat'),
            'email' => $request->input('email'), 'phone' => $request->input('phone'),
            'city' => $request->input('city'), 'street' => $request->input('street'),
            'building_number' => $request->input('building_number'), 'district' => $request->input('district'),
            'postal_code' => $request->input('postal_code'),
        ]);
        return redirect()->route('app.contacts.index')->with('success', 'Contact added successfully.');
    }

    public function edit(string $name)
    {
        $contact = Contact::where('company_id', CurrentCompany::id())->where('name', $name)->firstOrFail();
        return view('app.contacts.edit', ['contact' => $contact]);
    }

    public function update(Request $request, string $name)
    {
        $contact = Contact::where('company_id', CurrentCompany::id())->where('name', $name)->firstOrFail();
        $contact->update(['name' => $request->input('name'), 'type' => $request->input('type'), 'vat_number' => $request->input('vat'), 'email' => $request->input('email'), 'phone' => $request->input('phone'), 'city' => $request->input('city'), 'street' => $request->input('street'), 'building_number' => $request->input('building_number'), 'district' => $request->input('district'), 'postal_code' => $request->input('postal_code')]);
        return redirect()->route('app.contacts.index')->with('success', 'Contact updated successfully.');
    }

    public function destroy(string $name)
    {
        $contact = Contact::where('company_id', CurrentCompany::id())->where('name', $name)->firstOrFail();
        $contact->delete();
        return redirect()->route('app.contacts.index')->with('success', 'Contact deleted.');
    }
}
