<?php

namespace App\Support\Fatoora;

/**
 * ZATCA QR code payload: Tag-Length-Value encoding, base64 wrapped.
 * Phase 1 uses tags 1 to 5 (seller name, VAT number, timestamp, total with VAT, VAT amount).
 * Phase 2 adds tags 6 to 9 (invoice hash, ECDSA signature, public key, certificate signature),
 * whose values are raw bytes rather than text.
 */
class Tlv
{
    /** @param array<int,string> $tags tag number => raw value bytes */
    public static function encode(array $tags): string
    {
        $out = '';
        foreach ($tags as $tag => $value) {
            $out .= chr($tag).chr(strlen($value)).$value;
        }
        return base64_encode($out);
    }

    public static function phase1(string $seller, string $vat, string $timestamp, string $total, string $vatAmount): string
    {
        return self::encode([1 => $seller, 2 => $vat, 3 => $timestamp, 4 => $total, 5 => $vatAmount]);
    }

    public static function phase2(string $seller, string $vat, string $timestamp, string $total, string $vatAmount, string $hashB64, string $signatureRaw, string $publicKeyRaw, ?string $certSignatureRaw): string
    {
        $tags = [1 => $seller, 2 => $vat, 3 => $timestamp, 4 => $total, 5 => $vatAmount,
            6 => base64_decode($hashB64), 7 => $signatureRaw, 8 => $publicKeyRaw];
        if ($certSignatureRaw !== null && $certSignatureRaw !== '') {
            $tags[9] = $certSignatureRaw;
        }
        return self::encode($tags);
    }

    /** Decode a base64 TLV payload back to tag => value, for verification and debugging. */
    public static function decode(string $b64): array
    {
        $bin = base64_decode($b64);
        $tags = [];
        $i = 0;
        $len = strlen($bin);
        while ($i + 2 <= $len) {
            $tag = ord($bin[$i]);
            $l = ord($bin[$i + 1]);
            $tags[$tag] = substr($bin, $i + 2, $l);
            $i += 2 + $l;
        }
        return $tags;
    }
}
