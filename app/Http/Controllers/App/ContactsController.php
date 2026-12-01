<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Bill;
use App\Models\DeliveryChallan;
use App\Models\Contact;
use App\Models\ContactAddress;
use App\Models\CreditNote;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\VendorCredit;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactsController extends Controller
{
    public const SALUTATIONS = ['Mr.', 'Mrs.', 'Ms.', 'Miss', 'Dr.'];
    public const PAYMENT_TERMS = ['Due on Receipt', 'Due end of month', 'Due end of next month', 'Net 15', 'Net 30', 'Net 45', 'Net 60'];
    public const GCC = ['Saudi Arabia', 'UAE', 'Bahrain', 'Kuwait', 'Oman', 'Qatar'];
    public const BUYER_ID_TYPES = ['NAT', 'TIN', 'IQA', 'PAS', 'CRN', 'MOM', 'MLS', 'SAG', 'GCC', 'OTH', '700'];
    public const TAX_TREATMENTS = ['VAT Registered', 'Non VAT Registered'];
    public const CURRENCIES = ['SAR', 'USD', 'EUR', 'GBP', 'AED', 'KWD', 'BHD', 'OMR', 'QAR', 'EGP', 'INR', 'PKR'];
    public const LANGUAGES = ['English', 'Arabic', 'Arabic (Egyptian)', 'Bulgarian', 'Chinese Simplified', 'Chinese Traditional', 'Croatian', 'Deutsch', 'Filipino', 'French', 'French Canada', 'Greek', 'Gujarati', 'Hindi', 'Indonesian', 'Italian', 'Japanese', 'Kannada', 'Korean', 'Malay', 'Marathi', 'Dutch', 'Polish', 'Portuguese', 'Spanish', 'Swedish', 'Tamil', 'Telugu', 'Thai', 'Vietnamese'];

    private function find(string $name): Contact
    {
        return Contact::where('company_id', CurrentCompany::id())->where('name', $name)->firstOrFail();
    }

    public function index(Request $request)
    {
        $cid = CurrentCompany::id();
        $type = $request->query('type');
        if (! in_array($type, ['Customer', 'Supplier'], true)) {
            $type = null;
        }
        $view = $request->query('view');
        if (! in_array($view, ['active', 'inactive', 'overdue', 'unpaid'], true)) {
            $view = null;
        }
        $q = trim((string) $request->query('q', ''));

        $contacts = Contact::where('company_id', $cid)
            ->when($type === 'Customer', fn ($x) => $x->whereIn('type', ['Customer', 'Both']))
            ->when($type === 'Supplier', fn ($x) => $x->whereIn('type', ['Supplier', 'Both']))
            ->when($view === 'active', fn ($x) => $x->where('status', 'Active'))
            ->when($view === 'inactive', fn ($x) => $x->where('status', 'Inactive'))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', "%{$q}%")->orWhere('display_name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->orderBy('name')->get()
            ->map(function ($c) {
                return [
                    'id' => $c->id, 'name' => $c->name, 'display' => $c->display_name ?: $c->name,
                    'type' => $c->type, 'vat' => $c->vat_number, 'email' => $c->email,
                    'phone' => $c->phone, 'status' => $c->status ?? 'Active',
                    'balance' => $c->outstanding(),
                    'overdue' => $this->hasOverdue($c),
                ];
            })
            ->when($view === 'overdue', fn ($rows) => $rows->filter(fn ($r) => $r['overdue'])->values())
            ->when($view === 'unpaid', fn ($rows) => $rows->filter(fn ($r) => $r['balance'] > 0)->values());

        return view('app.contacts.index', ['contacts' => $contacts, 'type' => $type, 'view' => $view, 'q' => $q]);
    }

    private function hasOverdue(Contact $c): bool
    {
        $cid = $c->company_id;
        $today = now()->toDateString();
        if ($c->isCustomerSide()) {
            return Invoice::where('company_id', $cid)->where('contact_id', $c->id)
                ->whereNotIn('status', ['Paid', 'Draft', 'Void'])->whereDate('due_date', '<', $today)
                ->get()->contains(fn ($i) => $i->balanceDue() > 0);
        }
        return Bill::where('company_id', $cid)->where('contact_id', $c->id)
            ->whereNotIn('status', ['Paid', 'Draft', 'Void'])->whereDate('due_date', '<', $today)
            ->get()->contains(fn ($b) => $b->balanceDue() > 0);
    }

    private function formData(?Contact $contact, ?string $presetType): array
    {
        $cid = CurrentCompany::id();
        return [
            'contact' => $contact,
            'presetType' => $presetType,
            'accounts' => Account::where('company_id', $cid)->orderBy('type')->orderBy('name')->get(),
            'salutations' => self::SALUTATIONS,
            'paymentTerms' => self::PAYMENT_TERMS,
            'gcc' => self::GCC,
            'buyerIdTypes' => self::BUYER_ID_TYPES,
            'taxTreatments' => self::TAX_TREATMENTS,
            'currencies' => self::CURRENCIES,
            'languages' => self::LANGUAGES,
        ];
    }

    public function create(Request $request)
    {
        $preset = $request->query('type');
        $preset = in_array($preset, ['Customer', 'Supplier', 'Both'], true) ? $preset : 'Customer';
        return view('app.contacts.create', $this->formData(null, $preset));
    }

    public function store(Request $request)
    {
        $contact = Contact::create($this->payload($request) + ['company_id' => CurrentCompany::id()]);
        $this->syncPersons($request, $contact);
        return redirect()->route('app.contacts.show', $contact->name)->with('success', 'Contact added successfully.');
    }

    public function show(string $name)
    {
        $contact = $this->find($name);
        $cid = $contact->company_id;
        $invoices = Invoice::where('company_id', $cid)->where('contact_id', $contact->id)->orderByDesc('date')->get();
        $bills = Bill::where('company_id', $cid)->where('contact_id', $contact->id)->orderByDesc('date')->get();
        $payments = Payment::where('company_id', $cid)->where('contact_id', $contact->id)->orderByDesc('date')->get();
        $quotes = Quote::where('company_id', $cid)->where('contact_id', $contact->id)->orderByDesc('date')->get();
        $challans = DeliveryChallan::where('company_id', $cid)->where('contact_id', $contact->id)->orderByDesc('date')->get();
        $creditNotes = CreditNote::where('company_id', $cid)->where('contact_id', $contact->id)->orderByDesc('date')->get();
        $vendorCredits = VendorCredit::where('company_id', $cid)->where('contact_id', $contact->id)->orderByDesc('date')->get();
        $expenses = Schema::hasColumn('expenses', 'contact_id')
            ? Expense::where('company_id', $cid)->where('contact_id', $contact->id)->orderByDesc('date')->get()
            : collect();

        // Statement of account: one running-balance ledger.
        $rows = [];
        if ((float) $contact->opening_balance != 0.0) {
            $rows[] = ['date' => $contact->created_at?->toDateString() ?? now()->toDateString(), 'label' => 'Opening balance', 'debit' => (float) $contact->opening_balance, 'credit' => 0.0];
        }
        foreach ($invoices as $i) {
            $rows[] = ['date' => $i->date->toDateString(), 'label' => 'Invoice ' . $i->number, 'debit' => (float) $i->gross, 'credit' => 0.0];
        }
        foreach ($bills as $b) {
            $rows[] = ['date' => $b->date->toDateString(), 'label' => 'Bill ' . $b->number, 'debit' => (float) $b->gross, 'credit' => 0.0];
        }
        foreach ($creditNotes as $c) {
            $rows[] = ['date' => $c->date->toDateString(), 'label' => 'Credit Note ' . $c->number, 'debit' => 0.0, 'credit' => (float) $c->gross];
        }
        foreach ($vendorCredits as $c) {
            $rows[] = ['date' => $c->date->toDateString(), 'label' => 'Vendor Credit ' . $c->number, 'debit' => 0.0, 'credit' => (float) $c->gross];
        }
        foreach ($payments as $p) {
            $rows[] = ['date' => $p->date->toDateString(), 'label' => ($p->type === 'received' ? 'Payment received' : 'Payment made') . ($p->reference ? ' · ' . $p->reference : ''), 'debit' => 0.0, 'credit' => (float) $p->amount];
        }
        usort($rows, fn ($a, $b) => strcmp($a['date'], $b['date']));
        $run = 0.0;
        foreach ($rows as &$r) {
            $run += $r['debit'] - $r['credit'];
            $r['balance'] = round($run, 2);
        }
        unset($r);

        return view('app.contacts.show', [
            'contact' => $contact, 'invoices' => $invoices, 'bills' => $bills, 'payments' => $payments,
            'quotes' => $quotes, 'challans' => $challans, 'creditNotes' => $creditNotes,
            'vendorCredits' => $vendorCredits, 'expenses' => $expenses, 'statement' => $rows,
            'outstanding' => $contact->outstanding(), 'unusedCredits' => $contact->unusedCredits(),
        ]);
    }

    public function edit(string $name)
    {
        $contact = $this->find($name);
        return view('app.contacts.edit', $this->formData($contact, null));
    }

    public function update(Request $request, string $name)
    {
        $contact = $this->find($name);
        $contact->update($this->payload($request));
        $this->syncPersons($request, $contact);
        return redirect()->route('app.contacts.show', $contact->name)->with('success', 'Contact updated successfully.');
    }

    public function destroy(string $name)
    {
        $contact = $this->find($name);
        $contact->delete();
        return redirect()->route('app.contacts.index')->with('success', 'Contact deleted.');
    }

    public function toggleStatus(string $name)
    {
        $contact = $this->find($name);
        $contact->update(['status' => ($contact->status ?? 'Active') === 'Active' ? 'Inactive' : 'Active']);
        return back()->with('success', 'Contact marked ' . strtolower($contact->status) . '.');
    }

    public function bulk(Request $request)
    {
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        $action = $request->input('bulk_action');
        if ($ids && in_array($action, ['activate', 'inactivate', 'delete'], true)) {
            $q = Contact::where('company_id', CurrentCompany::id())->whereIn('id', $ids);
            if ($action === 'delete') {
                $q->delete();
            } else {
                $q->update(['status' => $action === 'activate' ? 'Active' : 'Inactive']);
            }
            return back()->with('success', count($ids) . ' contact(s) updated.');
        }
        return back()->with('error', 'Select at least one contact and an action.');
    }

    public function addressStore(Request $request, string $name)
    {
        $contact = $this->find($name);
        ContactAddress::create([
            'company_id' => $contact->company_id, 'contact_id' => $contact->id,
            'label' => $request->input('label'), 'attention' => $request->input('attention'),
            'country' => $request->input('country'), 'building_number' => $request->input('building_number'),
            'street' => $request->input('street'), 'additional_number' => $request->input('additional_number'),
            'district' => $request->input('district'), 'city' => $request->input('city'),
            'state' => $request->input('state'), 'zip' => $request->input('zip'),
            'phone' => $request->input('phone'), 'fax' => $request->input('fax'),
        ]);
        return back()->with('success', 'Additional address added.');
    }

    public function addressDestroy(string $name, int $addressId)
    {
        $contact = $this->find($name);
        ContactAddress::where('contact_id', $contact->id)->where('id', $addressId)->delete();
        return back()->with('success', 'Address removed.');
    }

    public function export(Request $request): StreamedResponse
    {
        $cid = CurrentCompany::id();
        $type = $request->query('type');
        $rows = Contact::where('company_id', $cid)
            ->when($type === 'Customer', fn ($x) => $x->whereIn('type', ['Customer', 'Both']))
            ->when($type === 'Supplier', fn ($x) => $x->whereIn('type', ['Supplier', 'Both']))
            ->orderBy('name')->get();
        $filename = 'contacts-' . now()->format('Ymd-His') . '.csv';
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Display Name', 'Type', 'Entity Type', 'VAT Number', 'Email', 'Work Phone', 'Mobile', 'Tax Treatment', 'Place of Supply', 'Payment Terms', 'Currency', 'Opening Balance', 'Status', 'City', 'District', 'Street', 'Building Number', 'Additional Number', 'Postal Code']);
            foreach ($rows as $c) {
                fputcsv($out, [$c->name, $c->display_name, $c->type, $c->entity_type, $c->vat_number, $c->email, $c->phone, $c->mobile, $c->tax_treatment, $c->supply_place, $c->payment_terms, $c->currency, $c->opening_balance, $c->status, $c->city, $c->district, $c->street, $c->building_number, $c->additional_number, $c->postal_code]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|max:2048']);
        $cid = CurrentCompany::id();
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = null;
        $created = 0;
        $skipped = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if ($header === null) {
                $header = array_map(fn ($h) => strtolower(trim((string) $h)), $row);
                continue;
            }
            $data = array_combine($header, array_pad($row, count($header), null));
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                $skipped++;
                continue;
            }
            if (Contact::where('company_id', $cid)->where('name', $name)->exists()) {
                $skipped++;
                continue;
            }
            $type = in_array($data['type'] ?? '', ['Customer', 'Supplier', 'Both'], true) ? $data['type'] : 'Customer';
            Contact::create([
                'company_id' => $cid, 'name' => $name, 'display_name' => $data['display name'] ?? $name,
                'type' => $type, 'vat_number' => $data['vat number'] ?? null,
                'email' => $data['email'] ?? null, 'phone' => $data['work phone'] ?? null,
                'mobile' => $data['mobile'] ?? null, 'city' => $data['city'] ?? null,
                'district' => $data['district'] ?? null, 'street' => $data['street'] ?? null,
                'building_number' => $data['building number'] ?? null, 'postal_code' => $data['postal code'] ?? null,
                'tax_treatment' => ! empty($data['vat number']) ? 'VAT Registered' : 'Non VAT Registered',
            ]);
            $created++;
        }
        fclose($handle);
        return back()->with('success', "Import finished: {$created} contact(s) added, {$skipped} skipped.");
    }

    private function payload(Request $request): array
    {
        $custom = [];
        $keys = (array) $request->input('cf_key', []);
        $values = (array) $request->input('cf_value', []);
        foreach ($keys as $i => $k) {
            $k = trim((string) $k);
            if ($k !== '') {
                $custom[$k] = (string) ($values[$i] ?? '');
            }
        }
        $name = trim((string) $request->input('name'));

        return [
            'name' => $name,
            'display_name' => $request->input('display_name') ?: $name,
            'type' => $request->input('type', 'Customer'),
            'entity_type' => $request->input('entity_type', 'Business'),
            'salutation' => $request->input('salutation'),
            'first_name' => $request->input('first_name'),
            'last_name' => $request->input('last_name'),
            'vat_number' => $request->input('vat'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'mobile' => $request->input('mobile'),
            'skype' => $request->input('skype'),
            'designation' => $request->input('designation'),
            'department' => $request->input('department'),
            'website' => $request->input('website'),
            'social_x' => $request->input('social_x'),
            'social_facebook' => $request->input('social_facebook'),
            'tax_treatment' => $request->input('tax_treatment'),
            'supply_place' => $request->input('supply_place'),
            'buyer_id_type' => $request->input('buyer_id_type'),
            'buyer_id_value' => $request->input('buyer_id_value'),
            'currency' => $request->input('currency', 'SAR'),
            'ledger_account_id' => $request->input('ledger_account_id') ?: null,
            'opening_balance' => (float) $request->input('opening_balance', 0),
            'payment_terms' => $request->input('payment_terms', 'Due on Receipt'),
            'portal_enabled' => $request->boolean('portal_enabled'),
            'language' => $request->input('language', 'English'),
            'remarks' => $request->input('remarks'),
            'tags' => $request->input('tags'),
            'custom_fields' => $custom ?: null,
            // Billing address (the original Fatoora columns plus extras).
            'attention' => $request->input('attention'),
            'country' => $request->input('country', 'Saudi Arabia'),
            'building_number' => $request->input('building_number'),
            'street' => $request->input('street'),
            'additional_number' => $request->input('additional_number'),
            'district' => $request->input('district'),
            'city' => $request->input('city'),
            'state' => $request->input('state'),
            'postal_code' => $request->input('postal_code'),
            'address_phone' => $request->input('address_phone'),
            'fax' => $request->input('fax'),
            // Shipping address.
            'shipping_attention' => $request->input('shipping_attention'),
            'shipping_country' => $request->input('shipping_country'),
            'shipping_building_number' => $request->input('shipping_building_number'),
            'shipping_street' => $request->input('shipping_street'),
            'shipping_additional_number' => $request->input('shipping_additional_number'),
            'shipping_district' => $request->input('shipping_district'),
            'shipping_city' => $request->input('shipping_city'),
            'shipping_state' => $request->input('shipping_state'),
            'shipping_postal_code' => $request->input('shipping_postal_code'),
            'shipping_phone' => $request->input('shipping_phone'),
            'shipping_fax' => $request->input('shipping_fax'),
        ];
    }

    private function syncPersons(Request $request, Contact $contact): void
    {
        $contact->persons()->delete();
        $first = (array) $request->input('person_first', []);
        $last = (array) $request->input('person_last', []);
        $sal = (array) $request->input('person_salutation', []);
        $email = (array) $request->input('person_email', []);
        $phone = (array) $request->input('person_phone', []);
        $mobile = (array) $request->input('person_mobile', []);
        foreach ($first as $i => $f) {
            $f = trim((string) $f);
            $l = trim((string) ($last[$i] ?? ''));
            $e = trim((string) ($email[$i] ?? ''));
            if ($f === '' && $l === '' && $e === '') {
                continue;
            }
            $contact->persons()->create([
                'company_id' => $contact->company_id,
                'salutation' => $sal[$i] ?? null,
                'first_name' => $f ?: null, 'last_name' => $l ?: null,
                'email' => $e ?: null,
                'work_phone' => trim((string) ($phone[$i] ?? '')) ?: null,
                'mobile' => trim((string) ($mobile[$i] ?? '')) ?: null,
            ]);
        }
    }
}
