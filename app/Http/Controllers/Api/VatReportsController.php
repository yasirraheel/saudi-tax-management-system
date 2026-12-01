<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\App\ReportsController;
use App\Models\VatReturn;
use App\Support\Poster;
use App\Support\VatCalculator;
use Illuminate\Http\Request;

/** VAT return (ZATCA 16 boxes) and the 14 reports over JSON. */
class VatReportsController extends ApiController
{
    public const REPORTS = [
        ['slug' => 'profit-and-loss', 'title' => 'Profit and Loss'],
        ['slug' => 'balance-sheet', 'title' => 'Balance Sheet'],
        ['slug' => 'trial-balance', 'title' => 'Trial Balance'],
        ['slug' => 'general-ledger', 'title' => 'General Ledger'],
        ['slug' => 'account-transactions', 'title' => 'Account Transactions'],
        ['slug' => 'vat-reconciliation', 'title' => 'VAT Reconciliation'],
        ['slug' => 'vat-audit', 'title' => 'VAT Audit Report'],
        ['slug' => 'receivables-aging', 'title' => 'Receivables Aging'],
        ['slug' => 'payables-aging', 'title' => 'Payables Aging'],
        ['slug' => 'sales-by-customer', 'title' => 'Sales by Customer'],
        ['slug' => 'sales-by-item', 'title' => 'Sales by Item'],
        ['slug' => 'purchases-by-vendor', 'title' => 'Purchases by Vendor'],
        ['slug' => 'expenses-by-category', 'title' => 'Expenses by Category'],
        ['slug' => 'cash-flow', 'title' => 'Cash Flow'],
    ];

    public function reports()
    {
        return response()->json(['data' => self::REPORTS]);
    }

    public function report(Request $request, string $slug)
    {
        abort_unless(collect(self::REPORTS)->contains('slug', $slug), 404);
        $data = (new ReportsController)->apiData($slug, $this->cid($request));
        return response()->json(['data' => $data]);
    }

    /** Live boxes for a period: ?start=2026-12-01&end=2026-12-31 */
    public function current(Request $request)
    {
        $cid = $this->cid($request);
        $start = $request->input('start', now()->startOfMonth()->toDateString());
        $end = $request->input('end', now()->endOfMonth()->toDateString());
        $saved = VatReturn::where('company_id', $cid)->whereDate('period_start', $start)->whereDate('period_end', $end)->first();
        $adjustments = $saved ? (json_decode($saved->details ?? '[]', true)['adjustments'] ?? []) : [];
        $corrections = $saved ? (float) $saved->corrections : 0.0;
        $result = VatCalculator::boxes($cid, $start, $end, $adjustments, $corrections);
        return response()->json(['data' => [
            'period_start' => $start, 'period_end' => $end, 'boxes' => $result['boxes'],
            'output_vat' => $result['output_vat'], 'input_vat' => $result['input_vat'], 'net_due' => $result['net_due'],
            'saved' => $saved ? ['id' => $saved->id, 'status' => $saved->status, 'net_due' => (float) $saved->net_due] : null,
        ]]);
    }

    public function saved(Request $request)
    {
        $returns = VatReturn::where('company_id', $this->cid($request))->orderByDesc('period_start')->get();
        return response()->json(['data' => $returns->map(fn ($r) => [
            'id' => $r->id, 'period_start' => $r->period_start?->format('Y-m-d'), 'period_end' => $r->period_end?->format('Y-m-d'),
            'status' => $r->status, 'output_vat' => (float) $r->output_vat, 'input_vat' => (float) $r->input_vat,
            'corrections' => (float) $r->corrections, 'net_due' => (float) $r->net_due,
        ])->all()]);
    }

    public function save(Request $request)
    {
        $cid = $this->cid($request);
        $data = $request->validate([
            'period_start' => 'required|date', 'period_end' => 'required|date|after_or_equal:period_start',
            'adjustments' => 'nullable|array', 'corrections' => 'nullable|numeric',
        ]);
        $result = VatCalculator::boxes($cid, $data['period_start'], $data['period_end'], $data['adjustments'] ?? [], (float) ($data['corrections'] ?? 0));
        $ret = VatReturn::updateOrCreate(
            ['company_id' => $cid, 'period_start' => $data['period_start'], 'period_end' => $data['period_end']],
            ['details' => json_encode(['boxes' => $result['boxes'], 'adjustments' => $data['adjustments'] ?? []]),
             'output_vat' => $result['output_vat'], 'input_vat' => $result['input_vat'],
             'corrections' => (float) ($data['corrections'] ?? 0), 'net_due' => $result['net_due'], 'status' => 'Draft']
        );
        return response()->json(['data' => ['id' => $ret->id, 'boxes' => $result['boxes'], 'net_due' => $result['net_due'], 'status' => $ret->status]]);
    }

    public function file(Request $request, int $id)
    {
        $ret = VatReturn::where('company_id', $this->cid($request))->findOrFail($id);
        if ($ret->status === 'Filed') {
            return response()->json(['message' => 'This return is already filed.'], 422);
        }
        $ret->update(['status' => 'Filed']);
        Poster::vatReturn($ret);
        return response()->json(['message' => 'VAT return marked as filed and the settlement journal posted.']);
    }

    public function reopen(Request $request, int $id)
    {
        $ret = VatReturn::where('company_id', $this->cid($request))->findOrFail($id);
        Poster::unpost('vat_return', $ret->id);
        $ret->update(['status' => 'Draft']);
        return response()->json(['message' => 'VAT return reopened.']);
    }
}
