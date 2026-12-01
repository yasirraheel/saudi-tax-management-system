<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Sends mail through the platform SMTP server that the super admin configures
 * in the admin panel (stored in site_settings). Sends are direct, no queue.
 * When mail is not configured, configured() is false and callers skip sending
 * silently, so the app keeps working before any SMTP server exists.
 */
class SmtpMailer
{
    public static function settings(): array
    {
        $s = SiteSetting::pluck('value', 'key');
        $password = '';
        if (! empty($s['mail_password'])) {
            try {
                $password = Crypt::decryptString($s['mail_password']);
            } catch (\Throwable $e) {
                $password = '';
            }
        }
        return [
            'enabled' => ($s['mail_enabled'] ?? '0') === '1',
            'host' => $s['mail_host'] ?? '',
            'port' => (int) ($s['mail_port'] ?? 587),
            'username' => $s['mail_username'] ?? '',
            'password' => $password,
            'encryption' => $s['mail_encryption'] ?? 'tls',
            'from_address' => $s['mail_from_address'] ?? '',
            'from_name' => $s['mail_from_name'] ?? ($s['platform_name'] ?? 'Mizan'),
        ];
    }

    public static function configured(): bool
    {
        $s = self::settings();
        return $s['enabled'] && $s['host'] !== '' && $s['from_address'] !== '';
    }

    /** Save settings from the admin form. A blank password keeps the stored one. */
    public static function save(array $data): void
    {
        $map = [
            'mail_enabled' => ! empty($data['mail_enabled']) ? '1' : '0',
            'mail_host' => trim((string) ($data['mail_host'] ?? '')),
            'mail_port' => (string) ((int) ($data['mail_port'] ?? 587)),
            'mail_username' => trim((string) ($data['mail_username'] ?? '')),
            'mail_encryption' => in_array($data['mail_encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true) ? $data['mail_encryption'] : 'tls',
            'mail_from_address' => trim((string) ($data['mail_from_address'] ?? '')),
            'mail_from_name' => trim((string) ($data['mail_from_name'] ?? '')),
        ];
        foreach ($map as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        if (! empty($data['mail_password'])) {
            SiteSetting::updateOrCreate(['key' => 'mail_password'], ['value' => Crypt::encryptString($data['mail_password'])]);
        }
    }

    /** Turn an HTML fragment into a readable plain text version. */
    public static function toText(string $html): string
    {
        $text = str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</tr>', '</h2>', '</table>'], "\n", $html);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim($text);
    }

    /**
     * Send one email now. $bodyHtml is an HTML fragment for the mail layout;
     * a body with no HTML in it is treated as plain text. $attachments: list
     * of ['data' => bytes, 'name' => file, 'type' => mime].
     * Throws on failure so explicit sends (test, invoice) can show the error.
     */
    public static function send(string $to, string $subject, string $bodyHtml, array $attachments = []): void
    {
        $s = self::settings();
        $scheme = $s['encryption'] === 'ssl' ? 'smtps' : 'smtp';
        $options = $s['encryption'] === 'none' ? ['auto_tls' => false] : [];
        $dsn = new Dsn($scheme, $s['host'], $s['username'] !== '' ? $s['username'] : null, $s['password'] !== '' ? $s['password'] : null, $s['port'] > 0 ? $s['port'] : null, $options);
        $transport = (new EsmtpTransportFactory())->create($dsn);
        $mailer = new Mailer($transport);

        if (! str_contains($bodyHtml, '<')) {
            $bodyHtml = nl2br(e($bodyHtml));
        }
        $html = view('emails.layout', [
            'body' => $bodyHtml,
            'platform' => SiteSetting::where('key', 'platform_name')->value('value') ?: 'Mizan',
        ])->render();

        $email = (new Email())
            ->from(new Address($s['from_address'], $s['from_name'] !== '' ? $s['from_name'] : 'Mizan'))
            ->to($to)
            ->subject($subject)
            ->html($html)
            ->text(self::toText($bodyHtml));
        foreach ($attachments as $a) {
            $email->attach($a['data'], $a['name'], $a['type'] ?? 'application/pdf');
        }
        $mailer->send($email);
    }

    /** Render a stored template and send it. Throws on failure. */
    public static function sendTemplate(string $key, string $to, array $vars, array $attachments = []): void
    {
        $t = MailTemplates::render($key, $vars);
        self::send($to, $t['subject'], $t['body'], $attachments);
    }
}
