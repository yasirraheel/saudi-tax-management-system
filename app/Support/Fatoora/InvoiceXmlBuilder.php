<?php

namespace App\Support\Fatoora;

/**
 * Builds the ZATCA UBL 2.1 XML for an invoice (388) or a credit note (381).
 * The output intentionally has NO UBLExtensions, NO cac:Signature and NO QR
 * AdditionalDocumentReference: the invoice hash is computed over exactly this
 * shape, and FatooraService injects those three pieces after hashing/signing.
 *
 * Input is a plain array so real documents and compliance samples share the code:
 * root, typeCode, typeName, number, uuid, issueDate, issueTime, icv, pih,
 * supplier{name,vat,cr,street,building,district,city,postal},
 * customer{name,vat,street,building,district,city,postal},
 * lines[{name,qty,rate,discountPct,net,tax,total,taxRate,taxCategory}],
 * subtotals[{rate,category,taxable,tax}], net, vat, gross, discountTotal,
 * taxMode (exclusive|inclusive), billingReference (invoice number, credit notes),
 * reason (credit notes).
 */
class InvoiceXmlBuilder
{
    private const NS = 'xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2" xmlns:ext="urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2"';

    public static function transactionName(string $kind, string $transactionType): string
    {
        $base = $kind === 'standard' ? '01' : '02';
        return $base
            .($transactionType === 'nominal' ? '1' : '0')
            .($transactionType === 'export' ? '1' : '0')
            .($transactionType === 'summary' ? '1' : '0')
            .'00';
    }

    public static function taxCategory(float $rate, ?string $taxName): string
    {
        if ($rate > 0) {
            return 'S';
        }
        return ($taxName && stripos($taxName, 'zero') !== false) ? 'Z' : 'E';
    }

    public static function build(array $d): string
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $m = fn ($v) => number_format((float) $v, 2, '.', '');
        $isCredit = $d['root'] === 'CreditNote';
        $rootNs = $isCredit
            ? 'urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2'
            : 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
        $x = [];
        $x[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $x[] = '<'.$d['root'].' xmlns="'.$rootNs.'" '.self::NS.'>';
        $x[] = '<cbc:ProfileID>reporting:1.0</cbc:ProfileID>';
        $x[] = '<cbc:ID>'.$e($d['number']).'</cbc:ID>';
        $x[] = '<cbc:UUID>'.$e($d['uuid']).'</cbc:UUID>';
        $x[] = '<cbc:IssueDate>'.$e($d['issueDate']).'</cbc:IssueDate>';
        $x[] = '<cbc:IssueTime>'.$e($d['issueTime']).'</cbc:IssueTime>';
        $x[] = '<cbc:InvoiceTypeCode name="'.$e($d['typeName']).'">'.$d['typeCode'].'</cbc:InvoiceTypeCode>';
        $x[] = '<cbc:DocumentCurrencyCode>SAR</cbc:DocumentCurrencyCode>';
        $x[] = '<cbc:TaxCurrencyCode>SAR</cbc:TaxCurrencyCode>';
        if ($isCredit && ! empty($d['reason'])) {
            $x[] = '<cbc:Note>'.$e($d['reason']).'</cbc:Note>';
        }
        if ($isCredit && ! empty($d['billingReference'])) {
            $x[] = '<cac:BillingReference><cac:InvoiceDocumentReference><cbc:ID>'.$e($d['billingReference']).'</cbc:ID></cac:InvoiceDocumentReference></cac:BillingReference>';
            $x[] = '<cac:DiscrepancyResponse><cbc:ReferenceID>'.$e($d['billingReference']).'</cbc:ReferenceID><cbc:Description>'.$e($d['reason'] ?: 'Credit note').'</cbc:Description></cac:DiscrepancyResponse>';
        }
        $x[] = '<cac:AdditionalDocumentReference><cbc:ID>ICV</cbc:ID><cbc:UUID>'.$d['icv'].'</cbc:UUID></cac:AdditionalDocumentReference>';
        $x[] = '<cac:AdditionalDocumentReference><cbc:ID>PIH</cbc:ID><cac:Attachment><cbc:EmbeddedDocumentBinaryObject mimeCode="text/plain">'.$e($d['pih']).'</cbc:EmbeddedDocumentBinaryObject></cac:Attachment></cac:AdditionalDocumentReference>';
        $x[] = self::party('AccountingSupplierParty', $d['supplier'], true, $e);
        $x[] = self::party('AccountingCustomerParty', $d['customer'], false, $e);
        if (! $isCredit) {
            $x[] = '<cac:Delivery><cbc:ActualDeliveryDate>'.$e($d['issueDate']).'</cbc:ActualDeliveryDate></cac:Delivery>';
            $x[] = '<cac:PaymentMeans><cbc:PaymentMeansCode>30</cbc:PaymentMeansCode></cac:PaymentMeans>';
        }
        $x[] = '<cac:TaxTotal><cbc:TaxAmount currencyID="SAR">'.$m($d['vat']).'</cbc:TaxAmount>';
        foreach ($d['subtotals'] as $s) {
            $x[] = '<cac:TaxSubtotal><cbc:TaxableAmount currencyID="SAR">'.$m($s['taxable']).'</cbc:TaxableAmount>'
                .'<cbc:TaxAmount currencyID="SAR">'.$m($s['tax']).'</cbc:TaxAmount>'
                .'<cac:TaxCategory><cbc:ID>'.$s['category'].'</cbc:ID><cbc:Percent>'.$m($s['rate']).'</cbc:Percent>'
                .($s['category'] === 'E' ? '<cbc:TaxExemptionReason>Exempt from VAT</cbc:TaxExemptionReason>' : '')
                .'<cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:TaxCategory></cac:TaxSubtotal>';
        }
        $x[] = '</cac:TaxTotal>';
        $x[] = '<cac:LegalMonetaryTotal>'
            .'<cbc:LineExtensionAmount currencyID="SAR">'.$m($d['net']).'</cbc:LineExtensionAmount>'
            .'<cbc:TaxExclusiveAmount currencyID="SAR">'.$m($d['net']).'</cbc:TaxExclusiveAmount>'
            .'<cbc:TaxInclusiveAmount currencyID="SAR">'.$m($d['gross']).'</cbc:TaxInclusiveAmount>'
            .((float) ($d['discountTotal'] ?? 0) > 0 ? '<cbc:AllowanceTotalAmount currencyID="SAR">'.$m($d['discountTotal']).'</cbc:AllowanceTotalAmount>' : '')
            .'<cbc:PayableAmount currencyID="SAR">'.$m($d['gross']).'</cbc:PayableAmount>'
            .'</cac:LegalMonetaryTotal>';
        $lineTag = $isCredit ? 'CreditNoteLine' : 'InvoiceLine';
        $qtyTag = $isCredit ? 'CreditedQuantity' : 'InvoicedQuantity';
        $n = 0;
        foreach ($d['lines'] as $l) {
            $n++;
            $qty = rtrim(rtrim(number_format((float) $l['qty'], 3, '.', ''), '0'), '.') ?: '0';
            $allowance = '';
            if (($d['taxMode'] ?? 'exclusive') === 'exclusive' && (float) $l['discountPct'] > 0) {
                $base = round((float) $l['qty'] * (float) $l['rate'], 2);
                $disc = round($base - (float) $l['net'], 2);
                if ($disc > 0) {
                    $allowance = '<cac:AllowanceCharge><cbc:ChargeIndicator>false</cbc:ChargeIndicator>'
                        .'<cbc:MultiplierFactorNumeric>'.$m($l['discountPct']).'</cbc:MultiplierFactorNumeric>'
                        .'<cbc:Amount currencyID="SAR">'.$m($disc).'</cbc:Amount>'
                        .'<cbc:BaseAmount currencyID="SAR">'.$m($base).'</cbc:BaseAmount></cac:AllowanceCharge>';
                }
            }
            $price = ($d['taxMode'] ?? 'exclusive') === 'exclusive'
                ? $m($l['rate'])
                : rtrim(rtrim(number_format((float) $l['qty'] > 0 ? (float) $l['net'] / (float) $l['qty'] : 0, 4, '.', ''), '0'), '.');
            $x[] = '<cac:'.$lineTag.'><cbc:ID>'.$n.'</cbc:ID>'
                .'<cbc:'.$qtyTag.' unitCode="PCE">'.$qty.'</cbc:'.$qtyTag.'>'
                .'<cbc:LineExtensionAmount currencyID="SAR">'.$m($l['net']).'</cbc:LineExtensionAmount>'
                .'<cac:TaxTotal><cbc:TaxAmount currencyID="SAR">'.$m($l['tax']).'</cbc:TaxAmount><cbc:RoundingAmount currencyID="SAR">'.$m($l['total']).'</cbc:RoundingAmount></cac:TaxTotal>'
                .'<cac:Item><cbc:Name>'.$e($l['name'] ?: 'Item').'</cbc:Name>'
                .'<cac:ClassifiedTaxCategory><cbc:ID>'.$l['taxCategory'].'</cbc:ID><cbc:Percent>'.$m($l['taxRate']).'</cbc:Percent>'
                .($l['taxCategory'] === 'E' ? '<cbc:TaxExemptionReason>Exempt from VAT</cbc:TaxExemptionReason>' : '')
                .'<cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:ClassifiedTaxCategory></cac:Item>'
                .'<cac:Price><cbc:PriceAmount currencyID="SAR">'.$price.'</cbc:PriceAmount>'.$allowance.'</cac:Price>'
                .'</cac:'.$lineTag.'>';
        }
        $x[] = '</'.$d['root'].'>';
        return implode("\n", $x);
    }

    private static function party(string $wrap, array $p, bool $supplier, callable $e): string
    {
        $m = fn ($v) => $v;
        $out = '<cac:'.$wrap.'><cac:Party>';
        if ($supplier && ! empty($p['cr'])) {
            $out .= '<cac:PartyIdentification><cbc:ID schemeID="CRN">'.$e($p['cr']).'</cbc:ID></cac:PartyIdentification>';
        }
        $address = '';
        if (! empty($p['street'])) {
            $address .= '<cbc:StreetName>'.$e($p['street']).'</cbc:StreetName>';
        }
        if (! empty($p['building'])) {
            $address .= '<cbc:BuildingNumber>'.$e($p['building']).'</cbc:BuildingNumber>';
        }
        if (! empty($p['district'])) {
            $address .= '<cbc:CitySubdivisionName>'.$e($p['district']).'</cbc:CitySubdivisionName>';
        }
        if (! empty($p['city'])) {
            $address .= '<cbc:CityName>'.$e($p['city']).'</cbc:CityName>';
        }
        if (! empty($p['postal'])) {
            $address .= '<cbc:PostalZone>'.$e($p['postal']).'</cbc:PostalZone>';
        }
        $out .= '<cac:PostalAddress>'.$address.'<cac:Country><cbc:IdentificationCode>SA</cbc:IdentificationCode></cac:Country></cac:PostalAddress>';
        if (! empty($p['vat'])) {
            $out .= '<cac:PartyTaxScheme><cbc:CompanyID>'.$e($p['vat']).'</cbc:CompanyID><cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:PartyTaxScheme>';
        }
        $out .= '<cac:PartyLegalEntity><cbc:RegistrationName>'.$e($p['name'] ?: 'NA').'</cbc:RegistrationName></cac:PartyLegalEntity>';
        return $out.'</cac:Party></cac:'.$wrap.'>';
    }
}
