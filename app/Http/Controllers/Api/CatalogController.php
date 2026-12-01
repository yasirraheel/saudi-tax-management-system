<?php

namespace App\Http\Controllers\Api;

use App\Models\Contact;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Tax;
use App\Support\Poster;
use Illuminate\Http\Request;

/** Items, contacts, taxes and expenses over JSON. */
class CatalogController extends ApiController
{
    // ---- Items -----------------------------------------------------------

    public function items(Request $request)
    {
        $items = Item::where('company_id', $this->cid($request))->orderBy('name')->get();
        return response()->json(['data' => $items->map(fn ($i) => $this->itemArray($i))->all()]);
    }

    private function itemArray(Item $i): array
    {
        return ['id' => $i->id, 'name' => $i->name, 'sku' => $i->sku, 'description' => $i->description,
            'unit' => $i->unit, 'rate' => (float) $i->rate, 'tax_id' => $i->tax_id, 'tax_name' => $i->tax->name ?? null,
            'is_active' => (bool) $i->is_active];
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'sku' => 'nullable|string|max:60', 'description' => 'nullable|string|max:500',
            'unit' => 'nullable|string|max:20', 'rate' => 'required|numeric|min:0', 'tax_id' => 'nullable|exists:taxes,id',
        ]);
        $item = Item::create($data + ['company_id' => $this->cid($request)]);
        return response()->json(['data' => $this->itemArray($item)], 201);
    }

    public function updateItem(Request $request, int $id)
    {
        $item = Item::where('company_id', $this->cid($request))->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'sku' => 'nullable|string|max:60', 'description' => 'nullable|string|max:500',
            'unit' => 'nullable|string|max:20', 'rate' => 'required|numeric|min:0', 'tax_id' => 'nullable|exists:taxes,id',
            'is_active' => 'nullable|boolean',
        ]);
        $item->update($data);
        return response()->json(['data' => $this->itemArray($item->fresh())]);
    }

    public function destroyItem(Request $request, int $id)
    {
        Item::where('company_id', $this->cid($request))->findOrFail($id)->delete();
        return response()->json(['message' => 'Item deleted.']);
    }

    // ---- Contacts ---------------------------------------------------------

    public function contacts(Request $request)
    {
        $contacts = Contact::where('company_id', $this->cid($request))->orderBy('name')->get();
        return response()->json(['data' => $contacts->map(fn ($c) => $this->contactArray($c))->all()]);
    }

    private function contactArray(Contact $c): array
    {
        return ['id' => $c->id, 'name' => $c->name, 'type' => $c->type, 'email' => $c->email, 'phone' => $c->phone,
            'vat_number' => $c->vat_number, 'city' => $c->city, 'street' => $c->street, 'building_number' => $c->building_number,
            'district' => $c->district, 'postal_code' => $c->postal_code, 'notes' => $c->notes];
    }

    private function contactData(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120', 'type' => 'required|in:Customer,Supplier', 'email' => 'nullable|email',
            'phone' => 'nullable|string|max:30', 'vat_number' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:60', 'street' => 'nullable|string|max:120', 'building_number' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:60', 'postal_code' => 'nullable|string|max:10', 'notes' => 'nullable|string|max:500',
        ]);
    }

    public function storeContact(Request $request)
    {
        $contact = Contact::create($this->contactData($request) + ['company_id' => $this->cid($request)]);
        return response()->json(['data' => $this->contactArray($contact)], 201);
    }

    public function updateContact(Request $request, int $id)
    {
        $contact = Contact::where('company_id', $this->cid($request))->findOrFail($id);
        $contact->update($this->contactData($request));
        return response()->json(['data' => $this->contactArray($contact->fresh())]);
    }

    public function destroyContact(Request $request, int $id)
    {
        Contact::where('company_id', $this->cid($request))->findOrFail($id)->delete();
        return response()->json(['message' => 'Contact deleted.']);
    }

    // ---- Taxes --------------------------------------------------------------

    public function taxes(Request $request)
    {
        $taxes = Tax::where('company_id', $this->cid($request))->orderByDesc('is_default')->orderBy('name')->get();
        return response()->json(['data' => $taxes->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name, 'rate' => (float) $t->rate,
            'is_default' => (bool) $t->is_default, 'is_active' => (bool) $t->is_active,
        ])->all()]);
    }

    public function storeTax(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:60', 'rate' => 'required|numeric|min:0|max:100', 'is_default' => 'nullable|boolean']);
        $cid = $this->cid($request);
        if (! empty($data['is_default'])) {
            Tax::where('company_id', $cid)->update(['is_default' => false]);
        }
        $tax = Tax::create(['company_id' => $cid, 'name' => $data['name'], 'rate' => $data['rate'], 'is_default' => ! empty($data['is_default'])]);
        return response()->json(['data' => ['id' => $tax->id, 'name' => $tax->name, 'rate' => (float) $tax->rate, 'is_default' => (bool) $tax->is_default, 'is_active' => true]], 201);
    }

    public function updateTax(Request $request, int $id)
    {
        $tax = Tax::where('company_id', $this->cid($request))->findOrFail($id);
        $data = $request->validate(['name' => 'required|string|max:60', 'rate' => 'required|numeric|min:0|max:100', 'is_default' => 'nullable|boolean', 'is_active' => 'nullable|boolean']);
        if (! empty($data['is_default'])) {
            Tax::where('company_id', $this->cid($request))->where('id', '!=', $id)->update(['is_default' => false]);
        }
        $tax->update($data);
        return response()->json(['data' => ['id' => $tax->id, 'name' => $tax->name, 'rate' => (float) $tax->rate, 'is_default' => (bool) $tax->is_default, 'is_active' => (bool) $tax->is_active]]);
    }

    public function destroyTax(Request $request, int $id)
    {
        Tax::where('company_id', $this->cid($request))->findOrFail($id)->delete();
        return response()->json(['message' => 'Tax deleted.']);
    }

    // ---- Expenses -------------------------------------------------------------

    public function expenses(Request $request)
    {
        $expenses = Expense::where('company_id', $this->cid($request))->orderByDesc('date')->orderByDesc('id')->get();
        return response()->json(['data' => $expenses->map(fn ($e) => [
            'id' => $e->id, 'number' => $e->number, 'paid_to' => $e->paid_to, 'date' => $e->date?->format('Y-m-d'),
            'category' => $e->category, 'net' => (float) $e->net, 'vat' => (float) $e->vat_amount, 'gross' => (float) $e->gross,
            'tax_id' => $e->tax_id, 'status' => $e->status, 'checked' => $e->status !== 'VAT check',
        ])->all()]);
    }

    public function storeExpense(Request $request)
    {
        $cid = $this->cid($request);
        $data = $request->validate([
            'paid_to' => 'required|string|max:120', 'date' => 'required|date', 'category' => 'required|string|max:60',
            'gross' => 'required|numeric|min:0.01', 'tax_id' => 'nullable|exists:taxes,id',
        ]);
        $tax = ! empty($data['tax_id']) ? Tax::where('company_id', $cid)->find($data['tax_id']) : null;
        $rate = $tax ? (float) $tax->rate : 0;
        $gross = (float) $data['gross'];
        $net = $rate > 0 ? round($gross / (1 + $rate / 100), 2) : $gross;
        $number = 'EXP-'.(1043 + Expense::where('company_id', $cid)->count());
        $expense = Expense::create([
            'company_id' => $cid, 'number' => $number, 'paid_to' => $data['paid_to'], 'date' => $data['date'],
            'category' => $data['category'], 'net' => $net, 'vat_amount' => $gross - $net, 'tax_id' => $tax?->id,
            'gross' => $gross, 'status' => 'Posted',
        ]);
        Poster::expense($expense);
        return response()->json(['data' => ['id' => $expense->id, 'number' => $number, 'net' => $net, 'vat' => $gross - $net, 'gross' => $gross]], 201);
    }

    public function updateExpense(Request $request, string $number)
    {
        $cid = $this->cid($request);
        $expense = Expense::where('company_id', $cid)->where('number', $number)->firstOrFail();
        $data = $request->validate([
            'paid_to' => 'required|string|max:120', 'date' => 'required|date', 'category' => 'required|string|max:60',
            'gross' => 'required|numeric|min:0.01', 'tax_id' => 'nullable|exists:taxes,id',
        ]);
        $tax = ! empty($data['tax_id']) ? Tax::where('company_id', $cid)->find($data['tax_id']) : null;
        $rate = $tax ? (float) $tax->rate : 0;
        $gross = (float) $data['gross'];
        $net = $rate > 0 ? round($gross / (1 + $rate / 100), 2) : $gross;
        $expense->update(['paid_to' => $data['paid_to'], 'date' => $data['date'], 'category' => $data['category'],
            'net' => $net, 'vat_amount' => $gross - $net, 'tax_id' => $tax?->id, 'gross' => $gross]);
        Poster::expense($expense->fresh());
        return response()->json(['data' => ['id' => $expense->id, 'number' => $number]]);
    }

    public function checkExpense(Request $request, string $number)
    {
        $expense = Expense::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        if ($expense->status === 'VAT check') {
            $expense->update(['status' => 'Posted']);
        }
        return response()->json(['message' => "Expense {$number} checked and posted."]);
    }

    public function destroyExpense(Request $request, string $number)
    {
        $expense = Expense::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        Poster::unpost('expense', $expense->id);
        $expense->delete();
        return response()->json(['message' => "Expense {$number} deleted."]);
    }
}
