
<footer><div class="foot-in">
  <div style="max-width:300px"><a href="{{ route('home') }}" style="text-decoration:none"><div class="logo" style="color:#fff;margin-bottom:12px">@include('partials.logo')</div></a><p style="line-height:1.6" data-i18n="foot_about">Accounting and VAT preparation for small {{ $footerAbout ?? 'Saudi businesses and their accountants. Mizan prepares the return, submission stays on the ZATCA portal.' }}</p></div>
  <div><h4 data-i18n="foot_product">Product</h4><a href="{{ route('features') }}" data-i18n="nav_features">Features</a><a href="{{ route('pricing') }}" data-i18n="nav_pricing">Pricing</a><a href="{{ route('vat-guide') }}" data-i18n="ft_vatguide">VAT guide</a></div>
  <div><h4 data-i18n="foot_company">Company</h4><a href="{{ route('about') }}" data-i18n="ft_about">About</a><a href="{{ route('contact') }}" data-i18n="ft_contact">Contact</a><a href="{{ route('support') }}" data-i18n="ft_support">Support</a></div>
  <div><h4 data-i18n="foot_legal">Legal</h4><a href="{{ route('privacy') }}" data-i18n="ft_privacy">Privacy Policy</a><a href="{{ route('terms') }}" data-i18n="ft_terms">Terms of Service</a><a href="{{ route('refund') }}" data-i18n="ft_refund">Refund Policy</a><a href="{{ route('cookies') }}" data-i18n="ft_cookie">Cookie Policy</a></div>
</div></footer>
