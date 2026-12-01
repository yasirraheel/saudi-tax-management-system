@extends('layouts.site')
@section('title', 'Refund Policy - Mizan')
@section('content')
<div class="wrap"><div class="sec legal" style="padding-bottom:34px"><span class="kick">Legal</span>
<h2>Refund Policy</h2>
<p>Last updated: 1 December 2026. Operated by Mizan, Riyadh, Saudi Arabia.</p>

<h3>1. Free trial</h3>
<p>Every plan starts with a 14 day free trial. No card is required and no charge is made during the trial.</p>
<h3>2. Monthly plans</h3>
<p>If you cancel a monthly plan, it stays active until the end of the paid period and is not renewed. We refund the current month in full if you cancel within 7 days of the charge and have not used the service beyond the trial limits.</p>
<h3>3. Annual plans</h3>
<p>Annual plans can be refunded within 30 days of purchase, minus the value of the months used at the monthly rate.</p>
<h3>4. How to ask</h3>
<p>Refund requests go through the <a href="{{ route('contact') }}">contact page</a> from the account owner email. Approved refunds are returned to the original payment method within 10 working days.</p>

</div></div>
@endsection
