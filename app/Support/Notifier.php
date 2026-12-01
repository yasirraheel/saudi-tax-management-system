<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

/**
 * Every notification email the system sends, in one place. Background
 * notifications (OTP, welcome, payment received) never break the action that
 * triggered them: failures are logged. Explicit sends (invoice email) return
 * a result so the user sees what happened.
 */
class Notifier
{
    public static function otp(User $user): void
    {
        if (! SmtpMailer::configured()) {
            return;
        }
        try {
            $code = EmailOtp::issue($user->email);
            SmtpMailer::sendTemplate('otp', $user->email, ['name' => $user->name, 'otp' => $code]);
        } catch (\Throwable $e) {
            Log::warning('OTP email failed: '.$e->getMessage());
        }
    }

    public static function welcome(User $user): void
    {
        if (! SmtpMailer::configured()) {
            return;
        }
        try {
            SmtpMailer::sendTemplate('welcome', $user->email, [
                'name' => $user->name,
                'company' => $user->company->name ?? '',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Welcome email failed: '.$e->getMessage());
        }
    }

    public static function resetLink(User $user, string $link): void
    {
        if (! SmtpMailer::configured()) {
            return;
        }
        try {
            SmtpMailer::sendTemplate('reset', $user->email, ['name' => $user->name, 'link' => $link]);
        } catch (\Throwable $e) {
            Log::warning('Reset email failed: '.$e->getMessage());
        }
    }

    /** Email an invoice PDF to the customer. Returns [ok, message]. */
    public static function invoice(Invoice $invoice, ?string $to = null): array
    {
        if (! SmtpMailer::configured()) {
            return [false, 'Email is not configured yet. The super admin can set the SMTP server in the admin panel.'];
        }
        $invoice->loadMissing(['contact', 'lines.tax', 'lines.item', 'company']);
        $to = $to ?: ($invoice->contact->email ?? null);
        if (! $to) {
            return [false, 'This customer has no email address on their contact record.'];
        }
        try {
            \App\Support\Fatoora\FatooraService::finalizeInvoice($invoice);
            $invoice->refresh();
            $qr = $invoice->fatoora_qr ? 'data:image/png;base64,'.base64_encode(\App\Support\Fatoora\FatooraService::qrPngBytes($invoice->fatoora_qr)) : null;
            $pdf = Pdf::loadView('app.sales.pdf', ['invoice' => $invoice, 'company' => $invoice->company, 'qr' => $qr])
                ->setPaper('a4')->output();
            SmtpMailer::sendTemplate('invoice', $to, [
                'customer' => $invoice->contact->name ?? 'Customer',
                'number' => $invoice->number,
                'amount' => 'SAR '.number_format((float) $invoice->gross, 2),
                'due_date' => $invoice->due_date ? $invoice->due_date->format('d M Y') : '-',
                'company' => $invoice->company->name ?? '',
            ], [['data' => $pdf, 'name' => 'invoice-'.$invoice->number.'.pdf', 'type' => 'application/pdf']]);
            return [true, "Invoice {$invoice->number} emailed to {$to}."];
        } catch (\Throwable $e) {
            Log::warning('Invoice email failed: '.$e->getMessage());
            return [false, 'Email failed: '.$e->getMessage()];
        }
    }

    /** Tell the customer a payment on their invoice was recorded. Silent on failure. */
    public static function paymentReceived(Payment $payment): void
    {
        if (! SmtpMailer::configured() || ! $payment->invoice_id) {
            return;
        }
        try {
            $payment->loadMissing(['invoice.contact', 'invoice.company']);
            $invoice = $payment->invoice;
            $email = $invoice?->contact?->email;
            if (! $invoice || ! $email) {
                return;
            }
            SmtpMailer::sendTemplate('payment', $email, [
                'customer' => $invoice->contact->name ?? 'Customer',
                'number' => $invoice->number,
                'amount' => 'SAR '.number_format((float) $payment->amount, 2),
                'balance' => 'SAR '.number_format((float) $invoice->balanceDue(), 2),
                'company' => $invoice->company->name ?? '',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Payment email failed: '.$e->getMessage());
        }
    }
}
