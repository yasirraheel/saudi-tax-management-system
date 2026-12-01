<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Support\CurrentCompany;
use App\Support\Fatoora\FatooraService;
use App\Support\Fatoora\Signer;
use App\Support\Fatoora\ZatcaClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FatooraController extends Controller
{
    /** Step 0: create the EGS key pair and the CSR that ZATCA will stamp. */
    public function keys()
    {
        $company = CurrentCompany::get();
        if (! $company->fatoora_egs_serial) {
            $company->fatoora_egs_serial = (string) Str::uuid();
        }
        $company->fatoora_private_key = Signer::generatePrivateKey();
        $company->fatoora_csr = Signer::createCsr($company, $company->fatoora_private_key);
        $company->save();
        return back()->with('success', 'New key pair and CSR generated. Any earlier CSID was issued for the old key, so run the onboarding steps again with this CSR.');
    }

    /** Step 1: CSR + OTP from the Fatoora portal -> compliance CSID. */
    public function compliance(Request $request)
    {
        $data = $request->validate(['otp' => 'required|string|max:12']);
        $company = CurrentCompany::get();
        if (! $company->fatoora_csr) {
            if (! $company->fatoora_egs_serial) {
                $company->fatoora_egs_serial = (string) Str::uuid();
            }
            $company->fatoora_private_key = $company->fatoora_private_key ?: Signer::generatePrivateKey();
            $company->fatoora_csr = Signer::createCsr($company, $company->fatoora_private_key);
            $company->save();
        }
        $r = ZatcaClient::complianceCsid($company, $company->fatoora_csr, $data['otp']);
        if ($r['ok'] && is_array($r['body']) && ! empty($r['body']['binarySecurityToken'])) {
            $company->forceFill([
                'fatoora_compliance_token' => $r['body']['binarySecurityToken'],
                'fatoora_compliance_secret' => $r['body']['secret'] ?? null,
                'fatoora_compliance_request_id' => (string) ($r['body']['requestID'] ?? ''),
            ])->save();
            return back()->with('success', 'Compliance CSID received. Now run the compliance check with the sample documents.');
        }
        return back()->with('error', 'ZATCA refused the compliance CSID request (HTTP '.$r['status'].'): '.self::bodyText($r['body']));
    }

    /** Step 2: send the three sample documents to the compliance endpoint. */
    public function complianceCheck()
    {
        $company = CurrentCompany::get();
        if (! $company->fatoora_compliance_token) {
            return back()->with('error', 'Get the compliance CSID first (step 1).');
        }
        $lines = [];
        $allOk = true;
        foreach (FatooraService::complianceSamples($company) as $sample) {
            $r = ZatcaClient::complianceInvoice($company, $sample['hash'], $sample['uuid'], $sample['xml']);
            $allOk = $allOk && $r['ok'];
            $lines[] = $sample['label'].': HTTP '.$r['status'].($r['ok'] ? ' accepted' : ' - '.self::bodyText($r['body']));
        }
        return back()->with($allOk ? 'success' : 'error', 'Compliance check results. '.implode(' | ', $lines));
    }

    /** Step 3: compliance request id -> production CSID, the one real invoices use. */
    public function production()
    {
        $company = CurrentCompany::get();
        if (! $company->fatoora_compliance_request_id) {
            return back()->with('error', 'Get the compliance CSID first (step 1).');
        }
        $r = ZatcaClient::productionCsid($company);
        if ($r['ok'] && is_array($r['body']) && ! empty($r['body']['binarySecurityToken'])) {
            $company->forceFill([
                'fatoora_production_token' => $r['body']['binarySecurityToken'],
                'fatoora_production_secret' => $r['body']['secret'] ?? null,
            ])->save();
            return back()->with('success', 'Production CSID received. Invoices can now be cleared and reported to ZATCA.');
        }
        return back()->with('error', 'ZATCA refused the production CSID request (HTTP '.$r['status'].'): '.self::bodyText($r['body']));
    }

    public function sendInvoice(string $number)
    {
        $invoice = Invoice::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return $this->send($invoice, 'app.sales.show', $number);
    }

    public function sendCreditNote(string $number)
    {
        $note = CreditNote::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return $this->send($note, 'app.credit-notes.show', $number);
    }

    private function send(Invoice|CreditNote $doc, string $route, string $number)
    {
        if ($doc instanceof Invoice) {
            FatooraService::finalizeInvoice($doc);
        } else {
            FatooraService::finalizeCreditNote($doc);
        }
        $doc->refresh();
        $r = FatooraService::send($doc);
        if ($r['ok']) {
            return redirect()->route($route, $number)->with('success', 'ZATCA accepted the document (HTTP '.$r['status'].'). Status: '.$doc->fresh()->fatoora_status.'.');
        }
        return redirect()->route($route, $number)->with('error', 'ZATCA did not accept the document (HTTP '.$r['status'].'): '.self::bodyText($r['body']));
    }

    public function xmlInvoice(string $number)
    {
        $invoice = Invoice::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return $this->xml($invoice, $number);
    }

    public function xmlCreditNote(string $number)
    {
        $note = CreditNote::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return $this->xml($note, $number);
    }

    private function xml(Invoice|CreditNote $doc, string $number)
    {
        if (! $doc->fatoora_xml) {
            return back()->with('error', 'No Fatoora XML yet for this document.');
        }
        return response($doc->fatoora_xml, 200, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => 'attachment; filename="'.$number.'.xml"',
        ]);
    }

    public function qrInvoice(string $number)
    {
        $invoice = Invoice::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return $this->qr($invoice);
    }

    public function qrCreditNote(string $number)
    {
        $note = CreditNote::where('company_id', CurrentCompany::id())->where('number', $number)->firstOrFail();
        return $this->qr($note);
    }

    private function qr(Invoice|CreditNote $doc)
    {
        if (! $doc->fatoora_qr) {
            abort(404);
        }
        return response(FatooraService::qrPngBytes($doc->fatoora_qr), 200, ['Content-Type' => 'image/png']);
    }

    private static function bodyText($body): string
    {
        if (is_string($body)) {
            return mb_substr($body, 0, 300);
        }
        $errors = $body['validationResults']['errorMessages'] ?? null;
        if (is_array($errors) && $errors) {
            return mb_substr(implode(' ', array_map(fn ($e) => ($e['code'] ?? '').' '.($e['message'] ?? ''), $errors)), 0, 300);
        }
        return mb_substr(json_encode($body), 0, 300);
    }
}
