<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\VatReturn;
use App\Support\CurrentCompany;
use App\Support\Poster;
use App\Support\VatCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class VatController extends Controller
{
    /** Resolve the requested period: a month, or a quarter when asked. */
    private function period(Request $request): array
    {
        $year = (int) $request->input('year', now()->year);
        if ($request->filled('quarter')) {
            $q = max(1, min(4, (int) $request->input('quarter')));
            $start = Carbon::create($year, ($q - 1) * 3 + 1, 1)->startOfMonth();
            $end = (clone $start)->addMonths(2)->endOfMonth();
            return [
                'start' => $start->toDateString(), 'end' => $end->toDateString(),
                'label' => 'Q'.$q.' '.$year, 'year' => $year, 'quarter' => $q, 'month' => null,
                'sub' => $start->format('M Y').' to '.$end->format('M Y'),
            ];
        }
        $month = max(1, min(12, (int) $request->input('month', now()->month)));
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = (clone $start)->endOfMonth();
        return [
            'start' => $start->toDateString(), 'end' => $end->toDateString(),
            'label' => $start->format('F Y'), 'year' => $year, 'quarter' => null, 'month' => $month,
            'sub' => 'Monthly return · '.$start->format('d M Y').' to '.$end->format('d M Y'),
        ];
    }

    private function savedReturn(array $period): ?VatReturn
    {
        return VatReturn::where('company_id', CurrentCompany::id())
            ->whereDate('period_start', $period['start'])->whereDate('period_end', $period['end'])
            ->first();
    }

    private function upsertReturn(array $period): VatReturn
    {
        // Look up with whereDate first: the stored date carries a time
        // part, so an exact match lookup would create a duplicate row.
        return $this->savedReturn($period) ?? VatReturn::create([
            'company_id' => CurrentCompany::id(),
            'period_start' => $period['start'], 'period_end' => $period['end'],
            'period' => $period['label'], 'status' => 'Prepared',
        ]);
    }

    public function index(Request $request)
    {
        $cid = CurrentCompany::id();
        $period = $this->period($request);
        $saved = $this->savedReturn($period);
        $calc = VatCalculator::boxes($cid, $period['start'], $period['end'], $saved?->adjustments() ?? [], (float) ($saved?->corrections ?? 0));
        return view('app.vat.index', [
            'period' => $period,
            'boxes' => $calc['boxes'],
            'outputVat' => $calc['output_vat'],
            'inputVat' => $calc['input_vat'],
            'netDue' => $calc['net_due'],
            'saved' => $saved,
            'documents' => VatCalculator::documents($cid, $period['start'], $period['end']),
            'history' => VatReturn::where('company_id', $cid)->orderByDesc('period_start')->orderByDesc('id')->get(),
            'adjustable' => VatCalculator::ADJUSTABLE,
        ]);
    }

    public function adjust(Request $request)
    {
        $period = $this->period($request);
        $saved = $this->savedReturn($period);
        if ($saved && $saved->status === 'Filed') {
            return back()->with('error', 'This return is filed. Reopen it before changing adjustments.');
        }
        $data = $request->validate([
            'box' => 'required',
            'amount' => 'required|numeric',
        ]);
        $return = $this->upsertReturn($period);
        $details = $return->details ?? [];
        if ((string) $data['box'] === '15') {
            $return->corrections = (float) $data['amount'];
        } else {
            $box = (int) $data['box'];
            if (! in_array($box, VatCalculator::ADJUSTABLE, true)) {
                return back()->with('error', 'That box is a total and cannot be adjusted directly.');
            }
            $adjustments = $details['adjustments'] ?? [];
            if ((float) $data['amount'] == 0.0) {
                unset($adjustments[$box]);
            } else {
                $adjustments[$box] = (float) $data['amount'];
            }
            $details['adjustments'] = $adjustments;
            $return->details = $details;
        }
        $return->save();
        return back()->with('success', 'Adjustment saved. The boxes above already include it.');
    }

    public function save(Request $request)
    {
        $period = $this->period($request);
        $saved = $this->savedReturn($period);
        if ($saved && $saved->status === 'Filed') {
            return back()->with('error', 'This return is filed. Reopen it before saving changes.');
        }
        $return = $this->upsertReturn($period);
        $calc = VatCalculator::boxes(CurrentCompany::id(), $period['start'], $period['end'], $return->adjustments(), (float) $return->corrections);
        $details = $return->details ?? [];
        $details['boxes'] = $calc['boxes'];
        $return->details = $details;
        $return->output_vat = $calc['output_vat'];
        $return->input_vat = $calc['input_vat'];
        $return->net_due = $calc['net_due'];
        $return->period = $period['label'];
        $return->save();
        return back()->with('success', 'VAT return for '.$period['label'].' saved. You can download the PDF or mark it as filed.');
    }

    public function file(Request $request)
    {
        $period = $this->period($request);
        $return = $this->savedReturn($period);
        if (! $return) {
            return back()->with('error', 'Save the return first, then mark it as filed.');
        }
        // Refresh the snapshot so the journal always matches the screen.
        $calc = VatCalculator::boxes(CurrentCompany::id(), $period['start'], $period['end'], $return->adjustments(), (float) $return->corrections);
        $return->output_vat = $calc['output_vat'];
        $return->input_vat = $calc['input_vat'];
        $return->net_due = $calc['net_due'];
        $return->status = 'Filed';
        $return->save();
        Poster::vatReturn($return);
        return back()->with('success', 'Return marked as filed. The settlement journal moved output and input VAT into VAT Payable.');
    }

    public function reopen(Request $request)
    {
        $period = $this->period($request);
        $return = $this->savedReturn($period);
        if ($return) {
            Poster::unpost('vat_return', $return->id);
            $return->update(['status' => 'Prepared']);
        }
        return back()->with('success', 'Return reopened. Its settlement journal was removed.');
    }

    public function pdf(Request $request)
    {
        $period = $this->period($request);
        $saved = $this->savedReturn($period);
        $calc = VatCalculator::boxes(CurrentCompany::id(), $period['start'], $period['end'], $saved?->adjustments() ?? [], (float) ($saved?->corrections ?? 0));
        $report = [
            'company' => CurrentCompany::get()->name,
            'period' => $period, 'boxes' => $calc['boxes'],
            'outputVat' => $calc['output_vat'], 'inputVat' => $calc['input_vat'], 'netDue' => $calc['net_due'],
            'status' => $saved?->status ?? 'Not saved yet',
            'generated' => now()->format('d M Y'),
        ];
        return Pdf::loadView('app.vat.pdf', ['report' => $report])->setPaper('a4')
            ->download('vat-return-'.str_replace(' ', '-', strtolower($period['label'])).'.pdf');
    }
}
