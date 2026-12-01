<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * The five transactional email templates. Each body is an HTML fragment that
 * is placed inside the branded mail layout at send time. The platform admin
 * can override the subject and body of each template from the Email Templates
 * pages; anything not overridden falls back to these defaults. {placeholders}
 * are replaced at send time. A stored body with no HTML in it is treated as
 * plain text by the mailer, so simple text templates keep working.
 */
class MailTemplates
{
    public static function definitions(): array
    {
        $h = "margin:0 0 10px;font-family:'Trebuchet MS',Tahoma,sans-serif;font-size:19px;color:#053523";
        $p = 'margin:0 0 12px;font-size:14px;line-height:1.65;color:#053523';
        $muted = 'margin:0;font-size:12.5px;line-height:1.6;color:#07492e';
        $btn = 'display:inline-block;background:#00a1e4;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:11px 24px;border-radius:10px';
        $row = 'padding:7px 0;border-bottom:1px solid #f7d774;font-size:13.5px;color:#053523';
        return [
            'otp' => [
                'label' => 'Registration OTP',
                'placeholders' => '{name}, {otp}',
                'subject' => 'Your Mizan verification code',
                'body' => '<h2 style="'.$h.'">Verify your email</h2>'
                    .'<p style="'.$p.'">Hello {name}, welcome to Mizan. Enter this code on the verification page to activate your workspace:</p>'
                    .'<div style="text-align:center;background:#f2fdf4;border:1px solid #f5b700;border-radius:12px;padding:16px 10px;margin:0 0 14px"><span style="font-family:\'Trebuchet MS\',Tahoma,sans-serif;font-size:30px;font-weight:bold;letter-spacing:8px;color:#053523">{otp}</span></div>'
                    .'<p style="'.$muted.'">This code expires in 10 minutes. If you did not create an account, you can safely ignore this email.</p>',
            ],
            'welcome' => [
                'label' => 'Welcome (after verification)',
                'placeholders' => '{name}, {company}',
                'subject' => 'Welcome to Mizan',
                'body' => '<h2 style="'.$h.'">Welcome to Mizan, {name}</h2>'
                    .'<p style="'.$p.'">Your account for <strong>{company}</strong> is verified and ready to use.</p>'
                    .'<p style="'.$p.'">From your dashboard you can create invoices with ZATCA e-invoicing, record expenses and payments, connect your bank accounts and prepare your VAT return, all in one place.</p>'
                    .'<p style="'.$muted.'">If you need help getting started, just reply to the support email on our website.</p>',
            ],
            'reset' => [
                'label' => 'Password reset',
                'placeholders' => '{name}, {link}',
                'subject' => 'Reset your Mizan password',
                'body' => '<h2 style="'.$h.'">Reset your password</h2>'
                    .'<p style="'.$p.'">Hello {name}, we received a request to reset the password for your Mizan account. Click the button below to choose a new one:</p>'
                    .'<p style="margin:0 0 14px;text-align:center"><a href="{link}" style="'.$btn.'">Reset my password</a></p>'
                    .'<p style="'.$muted.'">This link expires in 60 minutes. If the button does not work, copy this link into your browser: {link}</p>'
                    .'<p style="'.$muted.'">If you did not request a reset, ignore this email and your password stays unchanged.</p>',
            ],
            'invoice' => [
                'label' => 'Invoice email (PDF attached)',
                'placeholders' => '{customer}, {number}, {amount}, {due_date}, {company}',
                'subject' => 'Invoice {number} from {company}',
                'body' => '<h2 style="'.$h.'">Invoice {number}</h2>'
                    .'<p style="'.$p.'">Hello {customer}, your invoice from <strong>{company}</strong> is attached to this email as a PDF.</p>'
                    .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 14px">'
                    .'<tr><td style="'.$row.'">Invoice number</td><td style="'.$row.';text-align:right"><strong>{number}</strong></td></tr>'
                    .'<tr><td style="'.$row.'">Amount due</td><td style="'.$row.';text-align:right"><strong>{amount}</strong></td></tr>'
                    .'<tr><td style="'.$row.';border-bottom:none">Due date</td><td style="'.$row.';border-bottom:none;text-align:right"><strong>{due_date}</strong></td></tr>'
                    .'</table>'
                    .'<p style="'.$muted.'">Thank you for your business.</p>',
            ],
            'payment' => [
                'label' => 'Payment received',
                'placeholders' => '{customer}, {number}, {amount}, {balance}, {company}',
                'subject' => 'Payment received for invoice {number}',
                'body' => '<h2 style="'.$h.'">Payment received</h2>'
                    .'<p style="'.$p.'">Hello {customer}, <strong>{company}</strong> has received your payment. Thank you.</p>'
                    .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 14px">'
                    .'<tr><td style="'.$row.'">Invoice</td><td style="'.$row.';text-align:right"><strong>{number}</strong></td></tr>'
                    .'<tr><td style="'.$row.'">Amount paid</td><td style="'.$row.';text-align:right"><strong>{amount}</strong></td></tr>'
                    .'<tr><td style="'.$row.';border-bottom:none">Balance remaining</td><td style="'.$row.';border-bottom:none;text-align:right"><strong>{balance}</strong></td></tr>'
                    .'</table>'
                    .'<p style="'.$muted.'">This email is your payment confirmation. Please keep it for your records.</p>',
            ],
        ];
    }

    /** Sample values used by the admin live preview. */
    public static function samples(): array
    {
        return [
            'name' => 'Ahmed Al Noor',
            'otp' => '483920',
            'link' => 'https://mizan.example/reset-password?token=sample-token',
            'customer' => 'Riyadh Retail Co',
            'number' => 'INV-2086',
            'amount' => 'SAR 23,000.00',
            'due_date' => '15 Dec 2026',
            'balance' => 'SAR 0.00',
            'company' => 'Al Noor Trading LLC',
        ];
    }

    /** Stored override or the default, with placeholders replaced. */
    public static function render(string $key, array $vars): array
    {
        $defs = self::definitions();
        $subject = SiteSetting::where('key', "tpl_{$key}_subject")->value('value') ?: ($defs[$key]['subject'] ?? '');
        $body = SiteSetting::where('key', "tpl_{$key}_body")->value('value') ?: ($defs[$key]['body'] ?? '');
        $replace = [];
        foreach ($vars as $k => $v) {
            $replace['{'.$k.'}'] = (string) $v;
        }
        return [
            'subject' => strtr($subject, $replace),
            'body' => strtr($body, $replace),
        ];
    }
}
