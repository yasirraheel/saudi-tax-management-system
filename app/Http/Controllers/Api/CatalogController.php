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
        return ['id' => $i->id, 'name' => $i->name, 'name_ar' => $i->name_ar, 'type' => $i->type,
            'description' => $i->description, 'purchase_description' => $i->purchase_description,
            'unit' => $i->unit, 'rate' => (float) $i->selling_price, 'selling_price' => (float) $i->selling_price,
            'cost_price' => $i->cost_price !== null ? (float) $i->cost_price : null,
            'sales_info' => (bool) $i->sales_info, 'purchase_info' => (bool) $i->purchase_info,
            'sales_account_id' => $i->sales_account_id, 'purchase_account_id' => $i->purchase_account_id,
            'tax_id' => $i->tax_id, 'tax_name' => $i->tax->name ?? null,
            'preferred_vendor_id' => $i->preferred_vendor_id,
            'is_digital_service' => (bool) $i->is_digital_service,
            'is_active' => (bool) $i->is_active];
    }

    private function itemData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'name_ar' => 'nullable|string|max:120',
            'type' => 'nullable|in:Goods,Service', 'description' => 'nullable|string|max:500',
            'purchase_description' => 'nullable|string|max:500',
            'unit' => 'nullable|string|max:20', 'rate' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0', 'cost_price' => 'nullable|numeric|min:0',
            'sales_account_id' => 'nullable|integer', 'purchase_account_id' => 'nullable|integer',
            'tax_id' => 'nullable|exists:taxes,id', 'preferred_vendor_id' => 'nullable|integer',
            'sales_info' => 'nullable|boolean', 'purchase_info' => 'nullable|boolean',
            'is_digital_service' => 'nullable|boolean', 'is_active' => 'nullable|boolean',
        ]);
        if (! isset($data['selling_price']) && isset($data['rate'])) {
            $data['selling_price'] = $data['rate'];
        }
        unset($data['rate']);
        $data['type'] = $data['type'] ?? 'Service';
        $data['selling_price'] = $data['selling_price'] ?? 0;
        return $data;
    }

    public function storeItem(Request $request)
    {
        $item = Item::create($this->itemData($request) + ['company_id' => $this->cid($request)]);
        return response()->json(['data' => $this->itemArray($item)], 201);
    }

    public function updateItem(Request $request, int $id)
    {
        $item = Item::where('company_id', $this->cid($request))->findOrFail($id);
        $item->update($this->itemData($request));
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
        return ['id' => $c->id, 'name' => $c->name, 'display_name' => $c->display_name, 'type' => $c->type,
            'entity_type' => $c->entity_type, 'salutation' => $c->salutation, 'first_name' => $c->first_name,
            'last_name' => $c->last_name, 'email' => $c->email, 'phone' => $c->phone, 'mobile' => $c->mobile,
            'skype' => $c->skype, 'designation' => $c->designation, 'department' => $c->department,
            'website' => $c->website, 'vat_number' => $c->vat_number, 'tax_treatment' => $c->tax_treatment,
            'supply_place' => $c->supply_place, 'buyer_id_type' => $c->buyer_id_type, 'buyer_id_value' => $c->buyer_id_value,
            'currency' => $c->currency, 'ledger_account_id' => $c->ledger_account_id,
            'opening_balance' => (float) $c->opening_balance, 'payment_terms' => $c->payment_terms,
            'portal_enabled' => (bool) $c->portal_enabled, 'language' => $c->language,
            'remarks' => $c->remarks, 'notes' => $c->remarks, 'tags' => $c->tags, 'status' => $c->status,
            'outstanding' => $c->outstanding(), 'unused_credits' => $c->unusedCredits(),
            'attention' => $c->attention, 'country' => $c->country, 'city' => $c->city, 'street' => $c->street,
            'building_number' => $c->building_number, 'additional_number' => $c->additional_number,
            'district' => $c->district, 'state' => $c->state, 'postal_code' => $c->postal_code,
            'address_phone' => $c->address_phone, 'fax' => $c->fax,
            'shipping_attention' => $c->shipping_attention, 'shipping_country' => $c->shipping_country,
            'shipping_building_number' => $c->shipping_building_number, 'shipping_street' => $c->shipping_street,
            'shipping_additional_number' => $c->shipping_additional_number, 'shipping_district' => $c->shipping_district,
            'shipping_city' => $c->shipping_city, 'shipping_state' => $c->shipping_state,
            'shipping_postal_code' => $c->shipping_postal_code, 'shipping_phone' => $c->shipping_phone,
            'shipping_fax' => $c->shipping_fax,
            'persons' => $c->persons->map(fn ($p) => ['id' => $p->id, 'salutation' => $p->salutation,
                'first_name' => $p->first_name, 'last_name' => $p->last_name, 'email' => $p->email,
                'work_phone' => $p->work_phone, 'mobile' => $p->mobile])->all()];
    }

    private function contactData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'display_name' => 'nullable|string|max:120',
            'type' => 'required|in:Customer,Supplier,Both', 'entity_type' => 'nullable|in:Business,Individual',
            'salutation' => 'nullable|string|max:10', 'first_name' => 'nullable|string|max:60',
            'last_name' => 'nullable|string|max:60', 'email' => 'nullable|email',
            'phone' => 'nullable|string|max:30', 'mobile' => 'nullable|string|max:30',
            'skype' => 'nullable|string|max:60', 'designation' => 'nullable|string|max:60',
            'department' => 'nullable|string|max:60', 'website' => 'nullable|string|max:120',
            'vat_number' => 'nullable|string|max:20', 'tax_treatment' => 'nullable|string|max:30',
            'supply_place' => 'nullable|string|max:40', 'buyer_id_type' => 'nullable|string|max:10',
            'buyer_id_value' => 'nullable|string|max:40', 'currency' => 'nullable|string|max:8',
            'ledger_account_id' => 'nullable|integer', 'opening_balance' => 'nullable|numeric',
            'payment_terms' => 'nullable|string|max:40', 'portal_enabled' => 'nullable|boolean',
            'language' => 'nullable|string|max:40', 'remarks' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:500', 'tags' => 'nullable|string|max:255',
            'attention' => 'nullable|string|max:120', 'country' => 'nullable|string|max:60',
            'city' => 'nullable|string|max:60', 'street' => 'nullable|string|max:120',
            'building_number' => 'nullable|string|max:20', 'additional_number' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:60', 'state' => 'nullable|string|max:60',
            'postal_code' => 'nullable|string|max:10', 'address_phone' => 'nullable|string|max:30',
            'fax' => 'nullable|string|max:30',
            'shipping_attention' => 'nullable|string|max:120', 'shipping_country' => 'nullable|string|max:60',
            'shipping_city' => 'nullable|string|max:60', 'shipping_street' => 'nullable|string|max:120',
            'shipping_building_number' => 'nullable|string|max:20', 'shipping_additional_number' => 'nullable|string|max:20',
            'shipping_district' => 'nullable|string|max:60', 'shipping_state' => 'nullable|string|max:60',
            'shipping_postal_code' => 'nullable|string|max:10', 'shipping_phone' => 'nullable|string|max:30',
            'shipping_fax' => 'nullable|string|max:30',
        ]);
        if (isset($data['notes']) && ! isset($data['remarks'])) {
            $data['remarks'] = $data['notes'];
        }
        unset($data['notes']);
        return $data;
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
