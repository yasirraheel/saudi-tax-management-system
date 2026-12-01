<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\MailTemplates;
use App\Support\SmtpMailer;
use Illuminate\Http\Request;

/** Super admin: SMTP server settings, email templates and a test send. */
class MailController extends Controller
{
    public function index()
    {
        $s = SmtpMailer::settings();
        $s['password_set'] = SiteSetting::where('key', 'mail_password')->value('value') ? true : false;
        $templates = [];
        foreach (MailTemplates::definitions() as $key => $def) {
            $templates[$key] = [
                'label' => $def['label'],
                'placeholders' => $def['placeholders'],
                'subject' => SiteSetting::where('key', "tpl_{$key}_subject")->value('value') ?: $def['subject'],
                'body' => SiteSetting::where('key', "tpl_{$key}_body")->value('value') ?: $def['body'],
            ];
        }
        return view('admin.mail.index', ['s' => $s, 'templates' => $templates, 'configured' => SmtpMailer::configured()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'mail_enabled' => 'nullable',
            'mail_host' => 'nullable|string|max:120',
            'mail_port' => 'nullable|integer|min:1|max:65535',
            'mail_username' => 'nullable|string|max:160',
            'mail_password' => 'nullable|string|max:200',
            'mail_encryption' => 'required|in:tls,ssl,none',
            'mail_from_address' => 'nullable|email|max:160',
            'mail_from_name' => 'nullable|string|max:80',
        ]);
        $data['mail_enabled'] = $request->has('mail_enabled');
        SmtpMailer::save($data);
        return redirect()->route('admin.mail.index')->with('success', 'Email server settings saved.');
    }

    public function updateTemplates(Request $request)
    {
        foreach (array_keys(MailTemplates::definitions()) as $key) {
            if ($request->has("tpl_{$key}_subject")) {
                SiteSetting::updateOrCreate(['key' => "tpl_{$key}_subject"], ['value' => (string) $request->input("tpl_{$key}_subject")]);
            }
            if ($request->has("tpl_{$key}_body")) {
                SiteSetting::updateOrCreate(['key' => "tpl_{$key}_body"], ['value' => (string) $request->input("tpl_{$key}_body")]);
            }
        }
        return redirect()->route('admin.mail.index')->with('success', 'Email templates saved.');
    }

    public function test(Request $request)
    {
        $data = $request->validate(['test_email' => 'required|email']);
        if (! SmtpMailer::configured()) {
            return back()->with('error', 'Email is not configured yet. Save the SMTP settings first and make sure sending is enabled.');
        }
        try {
            SmtpMailer::send(
                $data['test_email'],
                'Mizan test email',
                "Hello,\n\nThis is a test email from your Mizan platform. If you received it, your SMTP server settings are working.\n\nThe Mizan team"
            );
            return back()->with('success', 'Test email sent to '.$data['test_email'].'. Check the inbox (and the spam folder).');
        } catch (\Throwable $e) {
            return back()->with('error', 'Test email failed: '.$e->getMessage());
        }
    }
}
