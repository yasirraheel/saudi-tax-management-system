<?php

namespace App\Support\Fatoora;

use App\Models\Company;

/**
 * Key pair, CSR and ECDSA signing for ZATCA Fatoora.
 * Keys are secp256k1 as ZATCA requires. The CSR follows the ZATCA SDK shape:
 * subject C=SA, OU, O, CN, a certificateTemplateName extension (OID 1.3.6.1.4.1.311.20.2)
 * and a directoryName subjectAltName with SN, UID (VAT number), title (1100 = standard
 * and simplified invoices), registeredAddress and businessCategory. No other extensions,
 * or the gateway answers Invalid-CSR.
 */
class Signer
{
    /** openssl_pkey_new needs a readable openssl.cnf; static PHP builds do not find one on their own. */
    private static function configPath(): ?string
    {
        $candidates = [getenv('OPENSSL_CONF') ?: null, '/usr/lib/ssl/openssl.cnf', '/etc/ssl/openssl.cnf',
            '/usr/local/ssl/openssl.cnf', 'C:/xampp/php/extras/ssl/openssl.cnf', 'C:/laragon/bin/php/current/extras/ssl/openssl.cnf'];
        foreach ($candidates as $c) {
            if ($c && file_exists($c)) {
                return $c;
            }
        }
        return null;
    }

    public static function generatePrivateKey(): string
    {
        $options = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'secp256k1'];
        if ($cfg = self::configPath()) {
            $options['config'] = $cfg;
        }
        $key = openssl_pkey_new($options);
        if ($key === false) {
            throw new \RuntimeException('Could not generate the EC key pair: '.openssl_error_string());
        }
        openssl_pkey_export($key, $pem, null, $cfg ? ['config' => $cfg] : []);
        return $pem;
    }

    public static function templateName(string $env): string
    {
        return $env === 'simulation' ? 'PREZATCA-Code-Signing' : 'ZATCA-Code-Signing';
    }

    /** Build the CSR with the openssl CLI (PHP's openssl_csr_new cannot emit the ZATCA SAN). */
    public static function createCsr(Company $company, string $privateKeyPem): string
    {
        $dir = storage_path('app/fatoora-'.uniqid());
        mkdir($dir, 0700, true);
        try {
            file_put_contents($dir.'/key.pem', $privateKeyPem);
            $ascii = fn ($v, $fallback) => ($s = trim((string) preg_replace('/[^\x20-\x7E]/', '', (string) $v))) !== '' ? $s : $fallback;
            $config = implode("\n", [
                'oid_section = OIDs',
                '[ OIDs ]',
                'certificateTemplateName = 1.3.6.1.4.1.311.20.2',
                '[ req ]',
                'prompt = no',
                'default_md = sha256',
                'distinguished_name = dn',
                'req_extensions = req_ext',
                '[ dn ]',
                'C = SA',
                'OU = '.$ascii($company->city, 'Head Office'),
                'O = '.$ascii($company->name, 'Company'),
                'CN = '.$ascii($company->fatoora_egs_name, 'Mizan EGS '.$company->id),
                '[ req_ext ]',
                'certificateTemplateName = ASN1:PRINTABLESTRING:'.self::templateName($company->fatoora_env ?? 'sandbox'),
                'subjectAltName = dirName:alt_names',
                '[ alt_names ]',
                'SN = 1-Mizan|2-MizanApp|3-'.($company->fatoora_egs_serial ?: $company->id),
                'UID = '.$ascii($company->vat_number, '300000000000003'),
                'title = 1100',
                'registeredAddress = '.$ascii($company->fatoora_short_address ?: $company->postal_code, 'SA'),
                'businessCategory = '.$ascii($company->fatoora_business_category, 'General'),
                '',
            ]);
            file_put_contents($dir.'/csr.cnf', $config);
            $cmd = 'openssl req -new -key '.escapeshellarg($dir.'/key.pem').' -out '.escapeshellarg($dir.'/csr.pem')
                .' -config '.escapeshellarg($dir.'/csr.cnf').' 2>&1';
            $out = shell_exec($cmd);
            if (! file_exists($dir.'/csr.pem')) {
                throw new \RuntimeException('openssl could not build the CSR: '.trim((string) $out));
            }
            return file_get_contents($dir.'/csr.pem');
        } finally {
            @unlink($dir.'/key.pem');
            @unlink($dir.'/csr.cnf');
            @unlink($dir.'/csr.pem');
            @rmdir($dir);
        }
    }

    /** ECDSA sign (SHA-256). Returns the raw r||s signature (64 bytes), as XMLDSig and the QR expect. */
    public static function sign(string $privateKeyPem, string $data): string
    {
        $key = openssl_pkey_get_private($privateKeyPem);
        if ($key === false || ! openssl_sign($data, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Signing failed: '.openssl_error_string());
        }
        return self::derToRaw($der);
    }

    public static function verify(string $publicKeyPem, string $data, string $rawSignature): bool
    {
        $key = openssl_pkey_get_public($publicKeyPem);
        if ($key === false) {
            return false;
        }
        return openssl_verify($data, self::rawToDer($rawSignature), $key, OPENSSL_ALGO_SHA256) === 1;
    }

    public static function derToRaw(string $der): string
    {
        $pos = 0;
        $len = strlen($der);
        $readLen = function () use ($der, &$pos) {
            $l = ord($der[$pos++]);
            if ($l & 0x80) {
                $n = $l & 0x7F;
                $l = 0;
                for ($i = 0; $i < $n; $i++) {
                    $l = ($l << 8) | ord($der[$pos++]);
                }
            }
            return $l;
        };
        if (ord($der[$pos++]) !== 0x30) {
            throw new \RuntimeException('Bad ECDSA signature encoding.');
        }
        $readLen();
        $parts = [];
        for ($k = 0; $k < 2; $k++) {
            if (ord($der[$pos++]) !== 0x02) {
                throw new \RuntimeException('Bad ECDSA signature encoding.');
            }
            $l = $readLen();
            $v = substr($der, $pos, $l);
            $pos += $l;
            $parts[] = str_pad(ltrim($v, "\0"), 32, "\0", STR_PAD_LEFT);
        }
        return $parts[0].$parts[1];
    }

    public static function rawToDer(string $raw): string
    {
        $enc = function (string $v) {
            $v = ltrim($v, "\0");
            if ($v === '' || (ord($v[0]) & 0x80)) {
                $v = "\0".$v;
            }
            return "\x02".chr(strlen($v)).$v;
        };
        $body = $enc(substr($raw, 0, 32)).$enc(substr($raw, 32, 32));
        return "\x30".chr(strlen($body)).$body;
    }

    /** The uncompressed EC point (0x04 || X || Y) of a private key, for QR tag 8. */
    public static function publicPoint(string $privateKeyPem): string
    {
        $key = openssl_pkey_get_private($privateKeyPem);
        $details = $key ? openssl_pkey_get_details($key) : false;
        if (! $details || ! isset($details['ec']['x'], $details['ec']['y'])) {
            throw new \RuntimeException('Could not read the public key from the private key.');
        }
        return "\x04".str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT).str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
    }

    /** The binarySecurityToken ZATCA returns IS the certificate, base64 DER. */
    public static function tokenToPem(string $token): string
    {
        return "-----BEGIN CERTIFICATE-----\n".chunk_split(trim($token), 64, "\n")."-----END CERTIFICATE-----";
    }

    /** @return array{digest:string,issuer:string,serial:string} values the XAdES SignedProperties need. */
    public static function certificateInfo(string $token): array
    {
        $der = base64_decode(trim($token));
        $parsed = openssl_x509_parse(self::tokenToPem($token));
        return [
            'digest' => base64_encode(hash('sha256', $der, true)),
            'issuer' => $parsed['issuer'] ?? [],
            'serial' => (string) ($parsed['serialNumber'] ?? ''),
            'issuerName' => self::issuerName($parsed['issuer'] ?? []),
        ];
    }

    public static function issuerName(array $issuer): string
    {
        $parts = [];
        foreach (['C', 'OU', 'O', 'CN'] as $k) {
            if (! empty($issuer[$k])) {
                $parts[] = $k.'='.$issuer[$k];
            }
        }
        return implode(', ', $parts);
    }

    /** The CA signature bytes inside the certificate DER, for QR tag 9. */
    public static function certificateSignature(string $token): ?string
    {
        $der = base64_decode(trim($token));
        $pos = 0;
        $total = strlen($der);
        $header = function () use ($der, &$pos) {
            $tag = ord($der[$pos++]);
            $l = ord($der[$pos++]);
            if ($l & 0x80) {
                $n = $l & 0x7F;
                $l = 0;
                for ($i = 0; $i < $n; $i++) {
                    $l = ($l << 8) | ord($der[$pos++]);
                }
            }
            return [$tag, $l];
        };
        try {
            [, $outerLen] = $header();
            if ($outerLen > $total) {
                return null;
            }
            [, $tbsLen] = $header();
            $pos += $tbsLen;
            [, $algLen] = $header();
            $pos += $algLen;
            [$tag, $sigLen] = $header();
            if ($tag !== 0x03 || $sigLen < 2) {
                return null;
            }
            return substr($der, $pos + 1, $sigLen - 1);
        } catch (\Throwable) {
            return null;
        }
    }
}
