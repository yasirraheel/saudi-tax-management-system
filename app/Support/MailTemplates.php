<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * The five transactional email templates. The platform admin can override the
 * subject and body of each one from the Email Server page; anything not
 * overridden falls back to these defaults. Bodies are plain text, the branded
 * HTML wrapper is added by the mail layout. {placeholders} are replaced at
 * send time.
 */
class MailTemplates
{
    public static function definitions(): array
    {
        return [
            'otp' => [
                'label' => 'Registration OTP',
                'placeholders' => '{name}, {otp}',
                'subject' => 'Your Mizan verification code',
                'body' => "Hello {name},\n\nWelcome to Mizan. Your verification code is:\n\n{otp}\n\nThis code expires in 10 minutes. If you did not create an account, you can safely ignore this email.",
            ],
            'welcome' => [
                'label' => 'Welcome (after verification)',
                'placeholders' => '{name}, {company}',
                'subject' => 'Welcome to Mizan',
                'body' => "Hello {name},\n\nYour account for {company} is verified and ready to use. Sign in to create your first invoice, record expenses and stay on top of your VAT return.\n\nThe Mizan team",
            ],
            'reset' => [
                'label' => 'Password reset',
                'placeholders' => '{name}, {link}',
                'subject' => 'Reset your Mizan password',
                'body' => "Hello {name},\n\nWe received a request to reset your password. Open the link below to choose a new one:\n\n{link}\n\nThis link expires in 60 minutes. If you did not request a reset, ignore this email and your password stays unchanged.",
            ],
            'invoice' => [
                'label' => 'Invoice email (PDF attached)',
                'placeholders' => '{customer}, {number}, {amount}, {due_date}, {company}',
                'subject' => 'Invoice {number} from {company}',
                'body' => "Hello {customer},\n\nYour invoice {number} for {amount} is attached to this email as a PDF.\nDue date: {due_date}\n\nThank you for your business.\n{company}",
            ],
            'payment' => [
                'label' => 'Payment received',
                'placeholders' => '{customer}, {number}, {amount}, {balance}, {company}',
                'subject' => 'Payment received for invoice {number}',
                'body' => "Hello {customer},\n\nWe have received your payment of {amount} for invoice {number}.\nBalance remaining: {balance}\n\nThank you.\n{company}",
            ],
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
