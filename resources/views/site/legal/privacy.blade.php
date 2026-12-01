@extends('layouts.site')
@section('title', 'Privacy Policy - Mizan')
@section('content')
<div class="wrap"><div class="sec legal" style="padding-bottom:34px"><span class="kick">Legal</span>
<h2>Privacy Policy</h2>
<p>Last updated: 1 December 2026. Operated by Mizan, Riyadh, Saudi Arabia.</p>

<h3>1. What we collect</h3>
<p>We collect the account details you give us (name, email, company details and VAT number), the financial records you enter or import into Mizan (invoices, bills, expenses, bank statements and attachments), and basic technical data needed to run the service securely.</p>
<h3>2. How we use it</h3>
<p>Your data is used only to provide the service: keeping your books, preparing your VAT return, producing your reports, and supporting your account. We do not sell your data, and we do not use your financial records for advertising.</p>
<h3>3. Tenant isolation</h3>
<p>Every company on Mizan is a separate tenant. Your records are never visible to another company, and access inside your company follows the roles you assign.</p>
<h3>4. Storage and security</h3>
<p>Data is stored on secured servers with encryption in transit, private file storage for uploads, and a full audit trail of financial changes: who made each change, and when.</p>
<h3>5. Your rights</h3>
<p>You can export your complete data at any time, and you can ask for your account and company data to be deleted. Deletion requests are completed within 30 days, except records we must keep by law.</p>
<h3>6. Contact</h3>
<p>For any privacy question, contact us through the <a href="{{ route('contact') }}">contact page</a>.</p>

</div></div>
@endsection
