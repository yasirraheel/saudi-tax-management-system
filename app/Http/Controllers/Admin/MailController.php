<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\MailTemplates;
use App\Support\SmtpMailer;
use Illuminate\Http\Request;

/** Super admin: SMTP server settings, and the email templates module. */
class MailController extends Controller
{
    public function index()
    {
        $s = SmtpMailer::settings();
        $s['password_set'] = SiteSetting::where('key', 'mail_password')->value('value') ? true : false;
        return view('admin.mail.index', ['s' => $s, 'configured' => SmtpMailer::configured()]);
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
                '<h2 style="margin:0 0 10px;font-family:\'Trebuchet MS\',Tahoma,sans-serif;font-size:19px;color:#053523">Your email server works</h2><p style="margin:0;font-size:14px;line-height:1.65;color:#053523">Hello, this is a test email from your Mizan platform. If you received it, your SMTP server settings are working.</p>'
            );
            return back()->with('success', 'Test email sent to '.$data['test_email'].'. Check the inbox (and the spam folder).');
        } catch (\Throwable $e) {
            return back()->with('error', 'Test email failed: '.$e->getMessage());
        }
    }

    /* ---------------- Email templates module ---------------- */

    public function templates()
    {
        $items = [];
        foreach (MailTemplates::definitions() as $key => $def) {
            $items[$key] = [
                'label' => $def['label'],
                'placeholders' => $def['placeholders'],
                'subject' => SiteSetting::where('key', "tpl_{$key}_subject")->value('value') ?: $def['subject'],
                'custom' => SiteSetting::where('key', "tpl_{$key}_body")->value('value') ? true : false,
            ];
        }
        return view('admin.mail.templates', ['items' => $items]);
    }

    public function editTemplate(string $key)
    {
        $defs = MailTemplates::definitions();
        abort_unless(isset($defs[$key]), 404);
        $tpl = [
            'label' => $defs[$key]['label'],
            'placeholders' => $defs[$key]['placeholders'],
            'subject' => SiteSetting::where('key', "tpl_{$key}_subject")->value('value') ?: $defs[$key]['subject'],
            'body' => SiteSetting::where('key', "tpl_{$key}_body")->value('value') ?: $defs[$key]['body'],
            'default_subject' => $defs[$key]['subject'],
            'default_body' => $defs[$key]['body'],
        ];
        return view('admin.mail.edit-template', ['key' => $key, 'tpl' => $tpl, 'samples' => MailTemplates::samples()]);
    }

    public function updateTemplate(Request $request, string $key)
    {
        $defs = MailTemplates::definitions();
        abort_unless(isset($defs[$key]), 404);
        $data = $request->validate([
            'subject' => 'required|string|max:200',
            'body' => 'required|string|max:20000',
        ]);
        if ($request->has('reset')) {
            SiteSetting::whereIn('key', ["tpl_{$key}_subject", "tpl_{$key}_body"])->delete();
            return redirect()->route('admin.mail.templates.edit', $key)->with('success', 'Template restored to the default.');
        }
        SiteSetting::updateOrCreate(['key' => "tpl_{$key}_subject"], ['value' => $data['subject']]);
        SiteSetting::updateOrCreate(['key' => "tpl_{$key}_body"], ['value' => $data['body']]);
        return redirect()->route('admin.mail.templates.edit', $key)->with('success', 'Template saved.');
    }

    /** Renders the real mail layout with sample data, for the live preview. */
    public function previewTemplate(Request $request)
    {
        $body = (string) $request->input('body', '');
        $replace = [];
        foreach (MailTemplates::samples() as $k => $v) {
            $replace['{'.$k.'}'] = $v;
        }
        $body = strtr($body, $replace);
        if (! str_contains($body, '<')) {
            $body = nl2br(e($body));
        }
        if ($request->boolean('edit')) {
            // Edit mode: the body region becomes directly editable in the
            // preview frame, and the sample values get locked by the editor
            // script so the placeholders survive the save.
            $style = '<style>'
                .'#tplBody{outline:none;border-radius:8px}'
                .'#tplBody:hover{box-shadow:0 0 0 2px #33b5ec inset}'
                .'#tplBody:focus{box-shadow:0 0 0 2px #00a1e4 inset}'
                .'.ph{background:#f5b700;border-radius:5px;padding:0 3px;cursor:not-allowed}'
                .'</style>';
            $body = $style.'<div id="tplBody" contenteditable="true" spellcheck="false">'.$body.'</div>';
        }
        $html = view('emails.layout', [
            'body' => $body,
            'platform' => SiteSetting::where('key', 'platform_name')->value('value') ?: 'Mizan',
        ])->render();
        return response($html)->header('Content-Type', 'text/html');
    }
}
