<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>{{ $title ?? 'Join Hunar (हुनर)' }}</title>

  <!-- Apply saved theme before first paint -->
  <script>
    (function () {
      try {
        var t = localStorage.getItem('hunar_theme');
        if (t === 'light' || t === 'dark') {
          document.documentElement.setAttribute('data-theme', t);
        }
      } catch (e) {}
    })();
  </script>

  <!-- Google Fonts: Baloo 2 & Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />

  @vite(['resources/js/auth.js'])
  <link rel="stylesheet" href="{{ asset('css/hunar-auth.css') }}" />
</head>
<body>
  <header class="auth-header">
    <a href="{{ url('/') }}" class="brand-link" aria-label="Back to Hunar home">
      <div class="logo-mark" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 32 32" fill="none">
          <rect x="6" y="8" width="5" height="19" rx="2.5" fill="#FFFFFF" />
          <rect x="21" y="13" width="5" height="14" rx="2.5" fill="#FFFFFF" />
          <rect x="9" y="16" width="14" height="4.5" rx="2.2" fill="#FF9F1C" />
          <path d="M8.5 1.5L9.5 4L12 5L9.5 6L8.5 8.5L7.5 6L5 5L7.5 4L8.5 1.5Z" fill="#FF9F1C" />
        </svg>
      </div>
      <div>
        <span class="brand-title">Hunar</span>
        <span style="font-size:0.75rem;font-weight:700;color:var(--saffron-deep);margin-left:4px;">हुनर</span>
      </div>
    </a>

    <div class="header-right">
      <a href="{{ url('/') }}" class="home-link">&larr; Home</a>
      @if (Route::has('login'))
        <a href="{{ route('login') }}" class="home-link">Login</a>
      @endif
      <button type="button" id="auth-theme-toggle" class="theme-btn" aria-label="Switch theme">
        <span id="auth-theme-icon" aria-hidden="true">◐</span>
        <span id="auth-theme-label">Theme</span>
      </button>
    </div>
  </header>

  <main class="auth-split">
    <!-- Left Brand Panel -->
    <aside class="brand-panel" aria-label="Hunar benefits">
      <div>
        <span class="panel-badge" id="panel-badge">Hunar Marketplace</span>
        <h1>Skilled hands, at your door.</h1>
        <p id="panel-subtitle">Join India's trusted local services network — verified professionals, upfront pricing, and reliable doorstep support.</p>

        <div id="panel-benefits" class="benefit-cards" aria-live="polite">
          <div class="benefit-card">
            <span>✓</span>
            <span>Background-checked, trained specialists</span>
          </div>
          <div class="benefit-card">
            <span>✓</span>
            <span>Transparent fixed rate cards in ₹</span>
          </div>
          <div class="benefit-card">
            <span>✓</span>
            <span>Fast arrival &amp; warranty on repair jobs</span>
          </div>
        </div>
      </div>

      <div class="panel-footer">
        Protected by 256-bit encryption · Private KYC storage · Made for India
      </div>
    </aside>

    <!-- Right Form Panel -->
    <section class="form-panel" aria-label="Registration form">
      <div class="form-shell">
        @yield('content')
      </div>
    </section>
  </main>

  @stack('scripts')
</body>
</html>

