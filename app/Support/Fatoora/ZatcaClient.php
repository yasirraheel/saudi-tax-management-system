<?php

namespace App\Support\Fatoora;

use App\Models\Company;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for the ZATCA Fatoora gateways. Three environments share one host:
 * developer portal sandbox, simulation, and production core. Auth is HTTP Basic
 * with the CSID binarySecurityToken (already base64) as username and the issued
 * secret as password, plus the Accept-Version: V2 header everywhere.
 */
class ZatcaClient
{
    public static function baseUrl(string $env): string
    {
        return match ($env) {
            'production' => 'https://gw-fatoora.zatca.gov.sa/e-invoicing/core',
            'simulation' => 'https://gw-fatoora.zatca.gov.sa/e-invoicing/simulation',
            default => 'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal',
        };
    }

    private static function call(callable $fn): array
    {
        try {
            $r = $fn();
            $body = $r->json();
            return ['ok' => $r->successful(), 'status' => $r->status(), 'body' => is_array($body) ? $body : $r->body()];
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 0, 'body' => $e->getMessage()];
        }
    }

    /** Step 1 of onboarding: exchange a CSR and the Fatoora portal OTP for the compliance CSID. */
    public static function complianceCsid(Company $company, string $csrPem, string $otp): array
    {
        return self::call(fn () => Http::timeout(30)
            ->withHeaders(['OTP' => $otp, 'Accept-Version' => 'V2'])
            ->post(self::baseUrl($company->fatoora_env).'/compliance', ['csr' => base64_encode($csrPem)]));
    }

    /** Compliance check: send one signed sample document with the compliance CSID. */
    public static function complianceInvoice(Company $company, string $hash, string $uuid, string $xml): array
    {
        return self::call(fn () => Http::timeout(30)
            ->withBasicAuth($company->fatoora_compliance_token, $company->fatoora_compliance_secret)
            ->withHeaders(['Accept-Version' => 'V2'])
            ->post(self::baseUrl($company->fatoora_env).'/compliance/invoices', [
                'invoiceHash' => $hash, 'uuid' => $uuid, 'invoice' => base64_encode($xml),
            ]));
    }

    /** Step 3 of onboarding: turn the compliance request id into the production CSID. */
    public static function productionCsid(Company $company): array
    {
        return self::call(fn () => Http::timeout(30)
            ->withBasicAuth($company->fatoora_compliance_token, $company->fatoora_compliance_secret)
            ->withHeaders(['Accept-Version' => 'V2'])
            ->post(self::baseUrl($company->fatoora_env).'/production/csids', [
                'compliance_request_id' => $company->fatoora_compliance_request_id,
            ]));
    }

    /** Standard (B2B) invoices are cleared before they are issued to the buyer. */
    public static function clearance(Company $company, string $hash, string $uuid, string $xml): array
    {
        return self::call(fn () => Http::timeout(30)
            ->withBasicAuth($company->fatoora_production_token, $company->fatoora_production_secret)
            ->withHeaders(['Accept-Version' => 'V2', 'Clearance-Status' => '1'])
            ->post(self::baseUrl($company->fatoora_env).'/invoices/clearance/single', [
                'invoiceHash' => $hash, 'uuid' => $uuid, 'invoice' => base64_encode($xml),
            ]));
    }

    /** Simplified (B2C) invoices are reported after issue, within 24 hours. */
    public static function reporting(Company $company, string $hash, string $uuid, string $xml): array
    {
        return self::call(fn () => Http::timeout(30)
            ->withBasicAuth($company->fatoora_production_token, $company->fatoora_production_secret)
            ->withHeaders(['Accept-Version' => 'V2'])
            ->post(self::baseUrl($company->fatoora_env).'/invoices/reporting/single', [
                'invoiceHash' => $hash, 'uuid' => $uuid, 'invoice' => base64_encode($xml),
            ]));
    }
}
