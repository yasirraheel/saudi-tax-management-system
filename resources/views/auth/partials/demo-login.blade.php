@if (config('app.env') !== 'production')
    {{-- Demo quick login for local testing only. Hidden automatically when
         APP_ENV=production, and to be removed before the public launch. --}}
    <div style="margin-top:22px;padding-top:18px;border-top:1px dashed var(--line)">
      <p style="margin:0 0 4px;font-weight:700;font-size:13px">Demo accounts</p>
      <p style="margin:0 0 12px;color:var(--muted);font-size:12.5px">For testing only. Click one and you are signed in straight away.</p>
      <div style="display:flex;flex-wrap:wrap;gap:8px">
        @foreach ($demoAccounts as $demo)
        <button type="button" class="btn btn-line btn-sm" data-demo-login data-email="{{ $demo[0] }}" data-password="password">{{ $demo[1] }}</button>
        @endforeach
      </div>
    </div>
    <script>
      document.querySelectorAll('[data-demo-login]').forEach(function (b) {
        b.addEventListener('click', function () {
          var f = document.querySelector('form');
          f.querySelector('input[name="email"]').value = b.getAttribute('data-email');
          f.querySelector('input[name="password"]').value = b.getAttribute('data-password');
          f.submit();
        });
      });
    </script>
@endif
