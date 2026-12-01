<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class ItemsController extends Controller
{
    public function index()
    {
        $items = Item::where('company_id', CurrentCompany::id())->orderBy('name')->get();
        return view('app.items.index', [
            'items' => $items,
            'stats' => [
                'count' => $items->count(),
                'goods' => $items->where('type', 'Goods')->count(),
                'services' => $items->where('type', 'Service')->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('app.items.create');
    }

    public function store(Request $request)
    {
        $data = $this->validateItem($request);
        Item::create($data + ['company_id' => CurrentCompany::id()]);
        return redirect()->route('app.items.index')->with('success', "Item {$data['name']} added.");
    }

    public function edit(int $id)
    {
        return view('app.items.edit', ['item' => Item::where('company_id', CurrentCompany::id())->findOrFail($id)]);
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

    private function validateItem(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'name_ar' => 'nullable|string|max:120',
            'type' => 'required|in:Goods,Service',
            'unit' => 'nullable|string|max:20',
            'selling_price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:500',
            'purchase_description' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ]);
    }
}
