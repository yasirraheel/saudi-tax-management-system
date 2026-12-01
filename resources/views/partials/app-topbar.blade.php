
    <div class="top">
      <div class="search"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span data-i18n="search_ph">{{ request()->is('admin*') ? 'Search tenants, users' : 'Search invoices, contacts' }}</span><kbd>Ctrl K</kbd></div>
      <div class="sp"></div>
      @if (!request()->is('admin*'))
      <a class="btn btn-o btn-sm" href="{{ route('app.sales.create') }}" data-i18n="add_income">+ Add Income</a>
      <a class="btn btn-line btn-sm" href="{{ route('app.expenses.create') }}" data-i18n="add_expense">+ Add Expense</a>
      @endif
      <div class="lang-switch" role="group" aria-label="Language"><button data-lang="en" class="on">EN</button><button data-lang="ar">عربي</button></div>
      <button class="theme-btn" data-theme-toggle aria-label="Toggle dark or light theme"><svg class="ic-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 13.2A8.2 8.2 0 1 1 10.8 4 6.6 6.6 0 0 0 20 13.2z"/></svg><svg class="ic-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M4.9 4.9l1.7 1.7M17.4 17.4l1.7 1.7M19.1 4.9l-1.7 1.7M6.6 17.4l-1.7 1.7"/></svg><svg class="ic-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8.5"/><path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor" stroke="none"/></svg></button>
      <span class="avatar" title="{{ $ownerName ?? '' }}">{{ $ownerInitials ?? 'AS' }}</span>
      @if (request()->is('admin*') && auth('admin')->check())
      <form method="POST" action="{{ route('admin.logout') }}" style="margin:0">@csrf<button class="btn btn-line btn-sm" type="submit">Sign out</button></form>
      @elseif (auth('web')->check())
      <form method="POST" action="{{ route('logout') }}" style="margin:0">@csrf<button class="btn btn-line btn-sm" type="submit">Sign out</button></form>
      @endif
    </div>
