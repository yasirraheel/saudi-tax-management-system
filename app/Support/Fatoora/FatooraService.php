<?php

namespace App\Support\Fatoora;

use App\Models\Company;
use App\Models\CreditNote;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orchestrates Fatoora for real documents: assigns the UUID, the ICV counter and
 * the PIH hash chain link (per company, under a row lock so the chain can never
 * fork), builds the UBL XML, hashes it the ZATCA way, signs it when a CSID
 * certificate is available, and sends it (clearance for standard invoices,
 * reporting for simplified ones) once a production CSID exists.
 */
class FatooraService
{
    /** PIH of the very first document in a chain: base64 of the hex SHA-256 of the character "0" (BR-KSA-26). */
    public const GENESIS_PIH = 'NWZlY2ViNjZmZmM4NmYzOGQ5NTI3ODZjNmQ2OTZjNzljMmRiYzIzOWRkNGU5MWI0NjcyOWQ3M2EyN2ZiNTdlOQ==';

    public static function finalizeInvoice(Invoice $invoice): void
    {
        if ($invoice->status !== 'Draft') {
            self::finalize($invoice, false);
        }
    }

    public static function finalizeCreditNote(CreditNote $note): void
    {
        self::finalize($note, true);
    }

    private static function finalize(Invoice|CreditNote $doc, bool $isCredit): void
    {
        if ($doc->fatoora_uuid) {
            return;
        }
        DB::transaction(function () use ($doc, $isCredit) {
            $company = Company::where('id', $doc->company_id)->lockForUpdate()->firstOrFail();
            $icv = (int) $company->fatoora_icv + 1;
            $pih = $company->fatoora_last_hash ?: self::GENESIS_PIH;
            $data = self::documentData($doc, $isCredit, $company, $icv, $pih);
            $xml = InvoiceXmlBuilder::build($data);
            $hash = self::hashXml($xml);
            $signed = self::signAndQr($xml, $company, $data, $hash, $isCredit ? 'CreditNote' : 'Invoice');
            $doc->forceFill([
                'fatoora_uuid' => $data['uuid'], 'fatoora_icv' => $icv, 'fatoora_pih' => $pih,
                'fatoora_hash' => $hash, 'fatoora_qr' => $signed['qr'], 'fatoora_xml' => $signed['xml'],
                'fatoora_status' => $signed['status'],
            ])->save();
            $company->forceFill(['fatoora_icv' => $icv, 'fatoora_last_hash' => $hash])->save();
        });
    }

    /** The ZATCA invoice hash: canonical XML with UBLExtensions, Signature and the QR reference removed. */
    public static function hashXml(string $xml): string
    {
        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->loadXML($xml);
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $xp->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $xp->registerNamespace('ext', 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2');
        foreach (iterator_to_array($xp->query('//ext:UBLExtensions')) as $n) {
            $n->parentNode->removeChild($n);
        }
        foreach (iterator_to_array($xp->query('//cac:Signature')) as $n) {
            $n->parentNode->removeChild($n);
        }
        foreach (iterator_to_array($xp->query("//cac:AdditionalDocumentReference[cbc:ID='QR']")) as $n) {
            $n->parentNode->removeChild($n);
        }
        return base64_encode(hash('sha256', $dom->C14N(), true));
    }

    /**
     * Signs the XML when a CSID certificate and the private key are available and
     * injects UBLExtensions, cac:Signature and the QR reference. Without a
     * certificate the document still gets its Phase 1 QR (tags 1 to 5).
     * Returns ['xml' => ..., 'qr' => ..., 'status' => 'Signed'|'Generated'].
     */
    public static function signAndQr(string $xml, Company $company, array $data, string $hash, string $root): array
    {
        $timestamp = $data['issueDate'].'T'.$data['issueTime'].'+03:00';
        $amounts = [number_format((float) $data['gross'], 2, '.', ''), number_format((float) $data['vat'], 2, '.', '')];
        $token = $company->fatoora_production_token ?: $company->fatoora_compliance_token;
        if (! $token || ! $company->fatoora_private_key) {
            $qr = Tlv::phase1($company->name, (string) $company->vat_number, $timestamp, $amounts[0], $amounts[1]);
            return ['xml' => self::injectQr($xml, $qr), 'qr' => $qr, 'status' => 'Generated'];
        }

        $cert = Signer::certificateInfo($token);
        $signingTime = now('UTC')->format('Y-m-d\TH:i:s\Z');
        $props = '<xades:SignedProperties Id="xadesSignedProperties" xmlns:xades="http://uri.etsi.org/01903/v1.3.2#" xmlns:ds="http://www.w3.org/2000/09/xmldsig#">'
            .'<xades:SignedSignatureProperties><xades:SigningTime>'.$signingTime.'</xades:SigningTime>'
            .'<xades:SigningCertificate><xades:Cert>'
            .'<xades:CertDigest><ds:DigestMethod Algorithm="http://www.w3.org/2001/04/xmlenc#sha256"/><ds:DigestValue>'.$cert['digest'].'</ds:DigestValue></xades:CertDigest>'
            .'<xades:IssuerSerial><ds:X509IssuerName>'.htmlspecialchars($cert['issuerName'], ENT_XML1).'</ds:X509IssuerName><ds:X509SerialNumber>'.$cert['serial'].'</ds:X509SerialNumber></xades:IssuerSerial>'
            .'</xades:Cert></xades:SigningCertificate></xades:SignedSignatureProperties></xades:SignedProperties>';
        $xpaths = '';
        foreach (['ext:UBLExtensions', 'cac:Signature', "cac:AdditionalDocumentReference[cbc:ID='QR']"] as $path) {
            $xpaths .= '<ds:Transform Algorithm="http://www.w3.org/2002/06/xmldsig-filter2"><ds:XPath Filter="subtract" xmlns:dsig-xpath="http://www.w3.org/2002/06/xmldsig-filter2">/'.$root.'/'.$path.'</ds:XPath></ds:Transform>';
        }
        $signedInfo = '<ds:SignedInfo>'
            .'<ds:CanonicalizationMethod Algorithm="http://www.w3.org/2006/12/xml-c14n11"/>'
            .'<ds:SignatureMethod Algorithm="http://www.w3.org/2001/04/xmldsig-more#ecdsa-sha256"/>'
            .'<ds:Reference Id="invoiceSignedData" URI=""><ds:Transforms>'.$xpaths.'<ds:Transform Algorithm="http://www.w3.org/2006/12/xml-c14n11"/></ds:Transforms>'
            .'<ds:DigestMethod Algorithm="http://www.w3.org/2001/04/xmlenc#sha256"/><ds:DigestValue>'.$hash.'</ds:DigestValue></ds:Reference>'
            .'<ds:Reference Type="http://www.w3.org/2000/09/xmldsig#SignatureProperties" URI="#xadesSignedProperties">'
            .'<ds:DigestMethod Algorithm="http://www.w3.org/2001/04/xmlenc#sha256"/><ds:DigestValue>__PROPS_DIGEST__</ds:DigestValue></ds:Reference>'
            .'</ds:SignedInfo>';
        $ublExt = '<ext:UBLExtensions><ext:UBLExtension><ext:ExtensionURI>urn:oasis:names:specification:ubl:dsig:enveloped:xades</ext:ExtensionURI><ext:ExtensionContent>'
            .'<sig:UBLDocumentSignatures xmlns:sig="urn:oasis:names:specification:ubl:schema:xsd:SignatureAggregateComponents-2" xmlns:sac="urn:oasis:names:specification:ubl:schema:xsd:SignatureAggregateComponents-2" xmlns:sbc="urn:oasis:names:specification:ubl:schema:xsd:SignatureBasicComponents-2">'
            .'<sac:SignatureInformation><cbc:ID>urn:oasis:names:specification:ubl:signature:1</cbc:ID>'
            .'<sbc:ReferencedSignatureID>urn:oasis:names:specification:ubl:signature:'.$root.'</sbc:ReferencedSignatureID>'
            .'<ds:Signature Id="signature" xmlns:ds="http://www.w3.org/2000/09/xmldsig#">'
            .$signedInfo
            .'<ds:SignatureValue></ds:SignatureValue>'
            .'<ds:KeyInfo><ds:X509Data><ds:X509Certificate>'.trim($token).'</ds:X509Certificate></ds:X509Data></ds:KeyInfo>'
            .'<ds:Object><xades:QualifyingProperties Target="signature" xmlns:xades="http://uri.etsi.org/01903/v1.3.2#">'.$props.'</xades:QualifyingProperties></ds:Object>'
            .'</ds:Signature></sac:SignatureInformation></sig:UBLDocumentSignatures>'
            .'</ext:ExtensionContent></ext:UBLExtension></ext:UBLExtensions>';
        $xml = str_replace('<cbc:ProfileID>', $ublExt.'<cbc:ProfileID>', $xml);

        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->loadXML($xml);
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');
        $xp->registerNamespace('xades', 'http://uri.etsi.org/01903/v1.3.2#');
        $propsNode = $xp->query('//xades:SignedProperties')->item(0);
        $propsDigest = base64_encode(hash('sha256', $propsNode->C14N(), true));
        $xml = str_replace('__PROPS_DIGEST__', $propsDigest, $dom->saveXML());

        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->loadXML($xml);
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');
        $infoNode = $xp->query('//ds:SignedInfo')->item(0);
        $signatureRaw = Signer::sign($company->fatoora_private_key, $infoNode->C14N());
        $xp->query('//ds:SignatureValue')->item(0)->textContent = base64_encode($signatureRaw);
        $xml = $dom->saveXML();

        $qr = Tlv::phase2($company->name, (string) $company->vat_number, $timestamp, $amounts[0], $amounts[1],
            $hash, $signatureRaw, Signer::publicPoint($company->fatoora_private_key), Signer::certificateSignature($token));
        $xml = self::injectQr($xml, $qr);
        $sigRef = '<cac:Signature><cbc:ID>urn:oasis:names:specification:ubl:signature:'.$root.'</cbc:ID><cbc:SignatureMethod>urn:oasis:names:specification:ubl:dsig:enveloped:xades</cbc:SignatureMethod></cac:Signature>';
        $xml = str_replace('<cac:AccountingSupplierParty>', $sigRef.'<cac:AccountingSupplierParty>', $xml);
        return ['xml' => $xml, 'qr' => $qr, 'status' => 'Signed'];
    }

    private static function injectQr(string $xml, string $qr): string
    {
        $ref = '<cac:AdditionalDocumentReference><cbc:ID>QR</cbc:ID><cac:Attachment><cbc:EmbeddedDocumentBinaryObject mimeCode="text/plain">'.$qr.'</cbc:EmbeddedDocumentBinaryObject></cac:Attachment></cac:AdditionalDocumentReference>';
        return str_replace('<cac:AccountingSupplierParty>', $ref.'<cac:AccountingSupplierParty>', $xml);
    }

    /** Send a finalized document to ZATCA with the production CSID. */
    public static function send(Invoice|CreditNote $doc): array
    {
        $company = Company::findOrFail($doc->company_id);
        if (! $company->fatoora_production_token) {
            return ['ok' => false, 'status' => 0, 'body' => 'No production CSID yet. Finish the Fatoora onboarding in Settings first.'];
        }
        if (! $doc->fatoora_uuid || ! $doc->fatoora_xml) {
            return ['ok' => false, 'status' => 0, 'body' => 'This document has no Fatoora XML yet.'];
        }
        $kind = self::kindOf($doc);
        $result = $kind === 'standard'
            ? ZatcaClient::clearance($company, $doc->fatoora_hash, $doc->fatoora_uuid, $doc->fatoora_xml)
            : ZatcaClient::reporting($company, $doc->fatoora_hash, $doc->fatoora_uuid, $doc->fatoora_xml);
        $updates = ['fatoora_response' => mb_substr(is_string($result['body']) ? $result['body'] : json_encode($result['body']), 0, 4000)];
        if ($result['ok']) {
            $updates['fatoora_status'] = $kind === 'standard' ? 'Cleared' : 'Reported';
            $cleared = is_array($result['body']) ? ($result['body']['clearedInvoice'] ?? null) : null;
            if ($cleared) {
                $clearedXml = base64_decode($cleared);
                if ($clearedXml && str_contains($clearedXml, '<cbc:ID>QR</cbc:ID>')) {
                    $updates['fatoora_xml'] = $clearedXml;
                    if (preg_match('/<cbc:ID>QR<\/cbc:ID>.*?<cbc:EmbeddedDocumentBinaryObject[^>]*>([^<]+)</s', $clearedXml, $mm)) {
                        $updates['fatoora_qr'] = trim($mm[1]);
                    }
                }
            }
        } else {
            $updates['fatoora_status'] = 'Failed';
        }
        $doc->forceFill($updates)->save();
        return $result;
    }

    /** Render a QR payload as PNG bytes (used on show pages and in the invoice PDF). */
    public static function qrPngBytes(string $qr): string
    {
        $options = new \chillerlan\QRCode\QROptions([
            'outputType' => \chillerlan\QRCode\QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel' => \chillerlan\QRCode\QRCode::ECC_M,
            'scale' => 6,
            'imageTransparent' => false,
        ]);
        $out = (new \chillerlan\QRCode\QRCode($options))->render($qr);
        if (str_starts_with($out, 'data:')) {
            return base64_decode(substr($out, strpos($out, ',') + 1));
        }
        return $out;
    }

    public static function kindOf(Invoice|CreditNote $doc): string
    {
        if ($doc instanceof Invoice && ($doc->invoice_kind ?? 'auto') !== 'auto') {
            return $doc->invoice_kind;
        }
        $doc->loadMissing('contact');
        return $doc->contact && $doc->contact->vat_number ? 'standard' : 'simplified';
    }

    private static function documentData(Invoice|CreditNote $doc, bool $isCredit, Company $company, int $icv, string $pih): array
    {
        $doc->loadMissing(['contact', 'lines.tax', 'lines.item']);
        $kind = self::kindOf($doc);
        $issueTime = ($doc->created_at ? $doc->created_at->copy() : now())->setTimezone('Asia/Riyadh')->format('H:i:s');
        $lines = [];
        $subtotals = [];
        $discountTotal = 0.0;
        foreach ($doc->lines as $l) {
            $category = InvoiceXmlBuilder::taxCategory((float) $l->tax_rate, $l->tax->name ?? null);
            $lines[] = [
                'name' => $l->item->name ?? $l->description, 'qty' => (float) $l->quantity, 'rate' => (float) $l->rate,
                'discountPct' => (float) $l->discount_pct, 'net' => (float) $l->net_amount, 'tax' => (float) $l->tax_amount,
                'total' => (float) $l->total_amount, 'taxRate' => (float) $l->tax_rate, 'taxCategory' => $category,
            ];
            $key = ((string) (float) $l->tax_rate).'|'.$category;
            $subtotals[$key] ??= ['rate' => (float) $l->tax_rate, 'category' => $category, 'taxable' => 0.0, 'tax' => 0.0];
            $subtotals[$key]['taxable'] += (float) $l->net_amount;
            $subtotals[$key]['tax'] += (float) $l->tax_amount;
            if (($doc->tax_mode ?? 'exclusive') === 'exclusive' && (float) $l->discount_pct > 0) {
                $discountTotal += round(round((float) $l->quantity * (float) $l->rate, 2) - (float) $l->net_amount, 2);
            }
        }
        $c = $doc->contact;
        return [
            'root' => $isCredit ? 'CreditNote' : 'Invoice',
            'typeCode' => $isCredit ? 381 : 388,
            'typeName' => InvoiceXmlBuilder::transactionName($kind, $doc->transaction_type ?? 'standard'),
            'number' => $doc->number,
            'uuid' => (string) Str::uuid(),
            'issueDate' => $doc->date->format('Y-m-d'),
            'issueTime' => $issueTime,
            'icv' => $icv,
            'pih' => $pih,
            'supplier' => [
                'name' => $company->name, 'vat' => $company->vat_number, 'cr' => $company->cr_number,
                'street' => $company->street, 'building' => $company->building_number, 'district' => $company->district,
                'city' => $company->city, 'postal' => $company->postal_code,
            ],
            'customer' => [
                'name' => $c->name ?? '', 'vat' => $c->vat_number ?? null,
                'street' => $c->street ?? null, 'building' => $c->building_number ?? null, 'district' => $c->district ?? null,
                'city' => $c->city ?? null, 'postal' => $c->postal_code ?? null,
            ],
            'lines' => $lines,
            'subtotals' => array_values($subtotals),
            'net' => (float) $doc->net, 'vat' => (float) $doc->vat_amount, 'gross' => (float) $doc->gross,
            'discountTotal' => $discountTotal,
            'taxMode' => $doc->tax_mode ?? 'exclusive',
            'billingReference' => $isCredit ? ($doc->invoice->number ?? null) : null,
            'reason' => $isCredit ? $doc->reason : null,
        ];
    }

    /**
     * The three compliance sample documents (standard invoice, simplified invoice,
     * standard credit note) on their own little hash chain starting at the genesis
     * PIH, signed with the compliance certificate. Nothing is saved to the database.
     */
    public static function complianceSamples(Company $company): array
    {
        $base = [
            'supplier' => [
                'name' => $company->name, 'vat' => $company->vat_number, 'cr' => $company->cr_number,
                'street' => $company->street ?: 'King Fahd Road', 'building' => $company->building_number ?: '1234',
                'district' => $company->district ?: 'Al Olaya', 'city' => $company->city ?: 'Riyadh',
                'postal' => $company->postal_code ?: '12212',
            ],
            'issueDate' => now('Asia/Riyadh')->format('Y-m-d'),
            'issueTime' => now('Asia/Riyadh')->format('H:i:s'),
            'taxMode' => 'exclusive',
            'discountTotal' => 0.0,
        ];
        $line = fn ($name, $qty, $rate) => [
            'name' => $name, 'qty' => $qty, 'rate' => $rate, 'discountPct' => 0.0,
            'net' => round($qty * $rate, 2), 'tax' => round($qty * $rate * 0.15, 2),
            'total' => round($qty * $rate * 1.15, 2), 'taxRate' => 15.0, 'taxCategory' => 'S',
        ];
        $sub = fn ($net) => [['rate' => 15.0, 'category' => 'S', 'taxable' => $net, 'tax' => round($net * 0.15, 2)]];
        $docs = [
            ['label' => 'Standard invoice', 'root' => 'Invoice', 'typeCode' => 388, 'kind' => 'standard',
                'number' => 'SAMPLE-INV-1', 'customer' => ['name' => 'Sample Trading Co', 'vat' => '310122393500003', 'street' => 'Tahlia Street', 'building' => '55', 'district' => 'Al Malaz', 'city' => 'Riyadh', 'postal' => '11411'],
                'lines' => [$line('Sample service', 1, 1000)], 'subtotals' => $sub(1000), 'net' => 1000.0, 'vat' => 150.0, 'gross' => 1150.0],
            ['label' => 'Simplified invoice', 'root' => 'Invoice', 'typeCode' => 388, 'kind' => 'simplified',
                'number' => 'SAMPLE-INV-2', 'customer' => ['name' => 'Walk-in customer', 'vat' => null],
                'lines' => [$line('Sample item', 1, 100)], 'subtotals' => $sub(100), 'net' => 100.0, 'vat' => 15.0, 'gross' => 115.0],
            ['label' => 'Standard credit note', 'root' => 'CreditNote', 'typeCode' => 381, 'kind' => 'standard',
                'number' => 'SAMPLE-CN-1', 'customer' => ['name' => 'Sample Trading Co', 'vat' => '310122393500003', 'street' => 'Tahlia Street', 'building' => '55', 'district' => 'Al Malaz', 'city' => 'Riyadh', 'postal' => '11411'],
                'lines' => [$line('Sample service', 1, 1000)], 'subtotals' => $sub(1000), 'net' => 1000.0, 'vat' => 150.0, 'gross' => 1150.0,
                'billingReference' => 'SAMPLE-INV-1', 'reason' => 'Goods or services refund'],
        ];
        $out = [];
        $pih = self::GENESIS_PIH;
        $icv = 0;
        foreach ($docs as $d) {
            $icv++;
            $data = array_merge($base, $d, [
                'uuid' => (string) Str::uuid(), 'icv' => $icv, 'pih' => $pih,
                'typeName' => InvoiceXmlBuilder::transactionName($d['kind'], 'standard'),
            ]);
            $xml = InvoiceXmlBuilder::build($data);
            $hash = self::hashXml($xml);
            $signed = self::signAndQr($xml, $company, $data, $hash, $d['root']);
            $out[] = ['label' => $d['label'], 'hash' => $hash, 'uuid' => $data['uuid'], 'xml' => $signed['xml']];
            $pih = $hash;
        }
        return $out;
    }
}
