<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Item;
use App\Models\Tax;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemsController extends Controller
{
    public const UNITS = ['pcs', 'box', 'dz', 'kg', 'g', 'mg', 'lb', 'm', 'cm', 'km', 'ft', 'in', 'ml'];

    public function index(Request $request)
    {
        $cid = CurrentCompany::id();
        $view = $request->query('view');
        if (! in_array($view, ['active', 'inactive', 'sales', 'purchases', 'services'], true)) {
            $view = null;
        }
        $q = trim((string) $request->query('q', ''));
        $all = Item::where('company_id', $cid)->orderBy('name')->get();
        $items = $all
            ->when($view === 'active', fn ($x) => $x->where('is_active', true))
            ->when($view === 'inactive', fn ($x) => $x->where('is_active', false))
            ->when($view === 'sales', fn ($x) => $x->where('sales_info', true))
            ->when($view === 'purchases', fn ($x) => $x->where('purchase_info', true))
            ->when($view === 'services', fn ($x) => $x->where('type', 'Service'))
            ->when($q !== '', fn ($x) => $x->filter(fn ($i) => str_contains(strtolower($i->name), strtolower($q)) || str_contains(strtolower((string) $i->name_ar), strtolower($q))))
            ->values();
        return view('app.items.index', [
            'items' => $items, 'view' => $view, 'q' => $q,
            'stats' => [
                'count' => $all->count(),
                'goods' => $all->where('type', 'Goods')->count(),
                'services' => $all->where('type', 'Service')->count(),
            ],
        ]);
    }

    private function formData(?Item $item): array
    {
        $cid = CurrentCompany::id();
        $accounts = Account::where('company_id', $cid)->orderBy('type')->orderBy('name')->get();
        return [
            'item' => $item,
            'units' => self::UNITS,
            'incomeAccounts' => $accounts->whereIn('type', ['Income', 'Other Income']),
            'expenseAccounts' => $accounts->whereIn('type', ['Expense', 'Cost of Goods Sold', 'Other Expense']),
            'taxes' => Tax::where('company_id', $cid)->orderBy('name')->get(),
            'vendors' => Contact::where('company_id', $cid)->whereIn('type', ['Supplier', 'Both'])->orderBy('name')->get(),
        ];
    }

    public function create()
    {
        return view('app.items.create', $this->formData(null));
    }

    public function store(Request $request)
    {
        $data = $this->validateItem($request);
        Item::create($data + ['company_id' => CurrentCompany::id()]);
        return redirect()->route('app.items.index')->with('success', "Item {$data['name']} added.");
    }

    public function show(int $id)
    {
        $cid = CurrentCompany::id();
        $item = Item::where('company_id', $cid)->findOrFail($id);
        $sources = [
            ['invoice_lines', 'invoice_id', 'invoices', 'Invoice'],
            ['bill_lines', 'bill_id', 'bills', 'Bill'],
            ['credit_note_lines', 'credit_note_id', 'credit_notes', 'Credit Note'],
            ['vendor_credit_lines', 'vendor_credit_id', 'vendor_credits', 'Vendor Credit'],
            ['quote_lines', 'quote_id', 'quotes', 'Quote'],
            ['delivery_challan_lines', 'delivery_challan_id', 'delivery_challans', 'Delivery Challan'],
        ];
        $docs = [];
        foreach ($sources as [$table, $fk, $parent, $label]) {
            if (! \Illuminate\Support\Facades\Schema::hasTable($table)) {
                continue;
            }
            $rows = DB::table($table)
                ->join($parent, $parent . '.id', '=', $table . '.' . $fk)
                ->where($parent . '.company_id', $cid)
                ->where($table . '.item_id', $id)
                ->orderByDesc($table . '.id')->limit(50)
                ->get([$table . '.quantity', $table . '.rate', $table . '.total_amount', $parent . '.number']);
            foreach ($rows as $r) {
                $docs[] = [
                    'kind' => $label, 'number' => $r->number,
                    'quantity' => $r->quantity, 'rate' => $r->rate,
                    'amount' => (float) $r->total_amount,
                ];
            }
        }
        return view('app.items.show', ['item' => $item, 'transactions' => $docs]);
    }

    public function edit(int $id)
    {
        $item = Item::where('company_id', CurrentCompany::id())->findOrFail($id);
        return view('app.items.edit', $this->formData($item));
    }

    public function update(Request $request, int $id)
    {
        $item = Item::where('company_id', CurrentCompany::id())->findOrFail($id);
        $item->update($this->validateItem($request));
        return redirect()->route('app.items.index')->with('success', 'Item updated successfully.');
    }

    public function destroy(int $id)
    {
        $item = Item::where('company_id', CurrentCompany::id())->findOrFail($id);
        $item->delete();
        return redirect()->route('app.items.index')->with('success', 'Item deleted.');
    }

    public function cloneItem(int $id)
    {
        $item = Item::where('company_id', CurrentCompany::id())->findOrFail($id);
        $copy = $item->replicate();
        $copy->name = $item->name . ' (Copy)';
        $copy->save();
        return redirect()->route('app.items.edit', $copy->id)->with('success', 'Item cloned. Adjust the copy and save.');
    }

    public function toggleActive(int $id)
    {
        $item = Item::where('company_id', CurrentCompany::id())->findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);
        return back()->with('success', $item->is_active ? 'Item marked active.' : 'Item marked inactive.');
    }

    private function validateItem(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'name_ar' => 'nullable|string|max:120',
            'type' => 'required|in:Goods,Service',
            'unit' => 'nullable|string|max:20',
            'selling_price' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:500',
            'purchase_description' => 'nullable|string|max:500',
            'sales_account_id' => 'nullable|integer',
            'purchase_account_id' => 'nullable|integer',
            'tax_id' => 'nullable|integer',
            'preferred_vendor_id' => 'nullable|integer',
        ]);
        $data['sales_info'] = $request->boolean('sales_info');
        $data['purchase_info'] = $request->boolean('purchase_info');
        $data['is_digital_service'] = $request->boolean('is_digital_service');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['selling_price'] = $data['selling_price'] ?? 0;
        return $data;
    }
}
