<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Hunar (हुनर) — Skilled hands, at your door</title>
  <meta name="description" content="Hunar connects customers across India with verified local professionals: beauticians, plumbers, electricians, carpenters, cleaners, appliance technicians, doctors, engineers and labour." />

  <!-- Apply saved theme before first paint to prevent flash -->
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

  <link rel="icon" type="image/jpeg" href="{{ asset('images/hunar-logo.jpg') }}" />
  <link rel="stylesheet" href="{{ asset('css/hunar.css') }}" />
</head>
<body>

  <!-- 1. STICKY HEADER -->
  <header class="site-header">
    <div class="container header-inner">
      <a href="{{ url('/') }}" class="brand-logo" aria-label="Hunar home">
        <img src="{{ asset('images/hunar-logo.jpg') }}" alt="Hunar logo" class="logo-img" />
x`        <div class="logo-wordmark">
          <span class="logo-title">Hunar</span>
          <span class="logo-hindi">हुनर</span>
        </div>
      </a>

      <!-- City Selector -->
      <div class="city-picker">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
          <circle cx="12" cy="10" r="3" />
        </svg>
        <label for="city-select" class="sr-only">Select your city</label>
        <select id="city-select" class="city-select" aria-label="Select city"></select>
      </div>

      <!-- Header Search -->
      <div class="header-search">
        <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <circle cx="11" cy="11" r="8" />
          <line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <label for="header-search-input" class="sr-only">Search for a service</label>
        <input id="header-search-input" type="search" placeholder="Search for a service (e.g. AC, facial)" />
      </div>

      <!-- Header Navigation Actions -->
      <nav class="header-actions" aria-label="Primary navigation">
        <a href="#earn-with-hunar" class="nav-pro-link">Become a professional</a>

        <button type="button" id="theme-toggle" class="theme-toggle" aria-label="Switch theme">
          <svg id="icon-sun" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none" aria-hidden="true">
            <circle cx="12" cy="12" r="5" />
            <line x1="12" y1="1" x2="12" y2="3" /><line x1="12" y1="21" x2="12" y2="23" />
            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64" /><line x1="18.36" y1="18.36" x2="19.78" y2="19.78" />
            <line x1="1" y1="12" x2="3" y2="12" /><line x1="21" y1="12" x2="23" y2="12" />
            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36" /><line x1="18.36" y1="5.64" x2="19.78" y2="4.22" />
          </svg>
          <svg id="icon-moon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
          </svg>
          <svg id="icon-system" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="2" y="3" width="20" height="14" rx="2" ry="2" />
            <line x1="8" y1="21" x2="16" y2="21" /><line x1="12" y1="17" x2="12" y2="21" />
          </svg>
          <span id="theme-label" class="theme-label">System</span>
        </button>

        @auth
          @if (in_array(Auth::user()->role ?? '', ['admin', 'support']))
            <a href="{{ route('admin.dashboard') }}" class="btn btn-admin">Admin Console</a>
          @endif
          <a href="{{ url('/dashboard') }}" class="btn btn-primary">Dashboard</a>
        @else
          @if (Route::has('login'))
            <a href="{{ route('login') }}" class="btn btn-primary">Login</a>
          @endif
        @endauth
      </nav>
    </div>

    <!-- Sticky Search on Scroll (Mobile/Tablet) -->
    <div id="sticky-mobile-search" class="sticky-mobile-search">
      <div style="position: relative;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted)" aria-hidden="true">
          <circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <label for="mobile-search-input" class="sr-only">Search services</label>
        <input id="mobile-search-input" type="search" placeholder="Search for a service..." />
      </div>
    </div>
  </header>

  <main>
    <!-- 2. HERO SECTION -->
    <section class="hero" aria-labelledby="hero-heading">
      <div class="container hero-grid">
        <div>
          <div class="live-ticker" role="status" aria-live="polite">
            <span class="ticker-dot" aria-hidden="true"></span>
            <span>
              Delivering service in <strong id="hero-city-name">Bengaluru</strong> in
              <span class="rolling-digits" aria-label="44 minutes">
                <span class="digit-slot">
                  <span id="digit-tens" class="digit-reel">
                    <span>0</span><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span><span>6</span><span>7</span><span>8</span><span>9</span>
                  </span>
                </span>
                <span class="digit-slot">
                  <span id="digit-ones" class="digit-reel">
                    <span>0</span><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span><span>6</span><span>7</span><span>8</span><span>9</span>
                  </span>
                </span>
              </span>
              mins
            </span>
          </div>

          <h1 id="hero-heading" class="hero-title">
            Skilled hands,<br />
            <span class="accent">at your door.</span>
          </h1>
          <p class="hero-subtitle">
            Verified beauticians, plumbers, electricians, carpenters, cleaners, appliance technicians, doctors, engineers and skilled helpers across India.
          </p>

          <div class="hero-controls">
            <div class="location-bar">
              <div class="location-input-wrap">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--brand-coral); flex-shrink:0" aria-hidden="true">
                  <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" /><circle cx="12" cy="10" r="3" />
                </svg>
                <label for="location-input" class="sr-only">Your street or locality</label>
                <input id="location-input" type="text" placeholder="Enter your locality or flat / street..." />
              </div>
              <button type="button" id="btn-locate" class="btn-locate">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                  <circle cx="12" cy="12" r="3" /><path d="M12 2v3m0 14v3M2 12h3m14 0h3" />
                </svg>
                Use my location
              </button>
            </div>

            <div class="hero-search-box">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="color: var(--text-muted); flex-shrink:0" aria-hidden="true">
                <circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" />
              </svg>
              <label for="hero-search-input" class="sr-only">Search for a service</label>
              <input id="hero-search-input" type="search" placeholder="Search for AC repair, salon, deep cleaning, plumber..." autocomplete="off" />
              <a href="#most-booked" class="btn btn-saffron">Explore</a>
              <div id="hero-search-dropdown" class="search-results-dropdown" role="listbox" aria-label="Search suggestions"></div>
            </div>
          </div>
        </div>

        <!-- Hero Right Collage: 4 Rounded Tiles -->
        <div class="hero-collage" aria-label="Featured service categories">
          <a href="#row-beauty-wellness" class="collage-tile tile-beauty">
            <span class="tile-tag">At-Home Care</span>
            <div>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z" />
              </svg>
              <div class="tile-name">Beauty &amp; Salon</div>
            </div>
          </a>

          <a href="#row-plumbing" class="collage-tile tile-repair">
            <span class="tile-tag">30-Min Dispatch</span>
            <div>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />
              </svg>
              <div class="tile-name">Home Repairs</div>
            </div>
          </a>

          <a href="#row-cleaning" class="collage-tile tile-clean">
            <span class="tile-tag">Eco-Safe Kits</span>
            <div>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M14 4l6 6M17 7L7 17l-4-1 1-4L14 2M4 20h16" />
              </svg>
              <div class="tile-name">Deep Cleaning</div>
            </div>
          </a>

          <a href="#row-men-massage" class="collage-tile tile-wellness">
            <span class="tile-tag">Doctors &amp; Spa</span>
            <div>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
              </svg>
              <div class="tile-name">Wellness</div>
            </div>
          </a>
        </div>
      </div>
    </section>

    <!-- 3. CATEGORY GRID -->
    <section class="section" aria-labelledby="categories-heading">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 id="categories-heading" class="section-title">What do you need help with today?</h2>
            <p class="section-subtitle">Choose from 8 verified service verticals across your city</p>
          </div>
        </div>
        <div id="category-grid" class="category-grid"></div>
      </div>
    </section>

    <!-- 4. TRUST STRIP -->
    <section class="trust-strip" aria-label="Hunar service promises">
      <div class="container trust-grid">
        <div class="trust-item fade-up">
          <div class="trust-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" /><polyline points="22 4 12 14.01 9 11.01" />
            </svg>
          </div>
          <span class="trust-text">Trained &amp; experienced professionals</span>
        </div>

        <div class="trust-item fade-up">
          <div class="trust-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
            </svg>
          </div>
          <span class="trust-text">Background verified</span>
        </div>

        <div class="trust-item fade-up">
          <div class="trust-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M6 3h12M6 8h12M6 13l8.5 8M6 13h3a4 4 0 0 0 0-8" />
            </svg>
          </div>
          <span class="trust-text">Transparent fixed pricing</span>
        </div>

        <div class="trust-item fade-up">
          <div class="trust-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="8" r="7" /><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88" />
            </svg>
          </div>
          <span class="trust-text">Warranty on repair jobs</span>
        </div>
      </div>
    </section>

    <!-- 5. IN THE SPOTLIGHT (CAROUSEL) -->
    <section class="section" aria-labelledby="spotlight-heading">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 id="spotlight-heading" class="section-title">In the spotlight</h2>
            <p class="section-subtitle">Curated seasonal offers and rapid-arrival packages</p>
          </div>
        </div>

        <div id="spotlight-carousel" class="carousel-wrap">
          <div class="carousel-viewport">
            <div id="carousel-track" class="carousel-track"></div>
          </div>
          <div class="carousel-controls">
            <div id="carousel-dots" class="carousel-dots"></div>
            <div class="carousel-arrows">
              <button type="button" id="carousel-prev" class="carousel-arrow" aria-label="Previous spotlight banner">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6" /></svg>
              </button>
              <button type="button" id="carousel-next" class="carousel-arrow" aria-label="Next spotlight banner">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6" /></svg>
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 6. MOST BOOKED SERVICES -->
    <section id="most-booked" class="section" aria-labelledby="most-booked-heading">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 id="most-booked-heading" class="section-title">Most booked services</h2>
            <p class="section-subtitle">Top-rated doorstep bookings by neighbourhoods this week</p>
          </div>
        </div>
        <div id="most-booked-track" class="scroll-row" aria-live="polite"></div>
      </div>
    </section>

    <!-- 7. CATEGORY ROWS (Rendered dynamically via JS) -->
    <div id="category-rows-container"></div>

    <!-- 8. HOW IT WORKS -->
    <section class="section" aria-labelledby="how-it-works-heading">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 id="how-it-works-heading" class="section-title">How it works</h2>
            <p class="section-subtitle">From booking to completion in three effortless steps</p>
          </div>
        </div>
        <div class="steps-grid">
          <article class="step-card fade-up">
            <span class="step-number">1</span>
            <h3>Choose a service</h3>
            <p>Pick what you need from upfront rate cards, add-ons and preferred time slots — no hidden surprises.</p>
          </article>

          <article class="step-card fade-up">
            <span class="step-number">2</span>
            <h3>Get matched with a verified pro</h3>
            <p>Our dispatch matches the nearest background-checked Hunar specialist with live arrival tracking.</p>
          </article>

          <article class="step-card fade-up">
            <span class="step-number">3</span>
            <h3>Relax and pay securely</h3>
            <p>Enjoy guaranteed service quality with UPI, card, or cash on completion plus a repair warranty.</p>
          </article>
        </div>
      </div>
    </section>

    <!-- 9. CUSTOMER REVIEWS -->
    <section class="section" aria-labelledby="reviews-heading">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 id="reviews-heading" class="section-title">Loved by households across India</h2>
            <p class="section-subtitle">4.85 average rating across 1.2M+ completed doorstep visits</p>
          </div>
        </div>

        <div class="reviews-grid">
          <article class="review-card fade-up">
            <p class="review-quote">“The AC technician reached our Indiranagar flat in 35 minutes, used a proper jet-pump cover so zero water spilled, and fixed the cooling issue in one visit.”</p>
            <div class="reviewer">
              <div class="avatar-initials" style="background: linear-gradient(135deg, #1F2A6B, #7C5CFF);">AS</div>
              <div>
                <div class="reviewer-name">Ananya Sharma</div>
                <div class="reviewer-meta">Bengaluru · AC &amp; Appliance Repair</div>
              </div>
            </div>
          </article>

          <article class="review-card fade-up">
            <p class="review-quote">“Booked a full 2BHK deep clean before moving into Powai. The 3-person crew brought hospital-grade kits and left every kitchen tile spotless.”</p>
            <div class="reviewer">
              <div class="avatar-initials" style="background: linear-gradient(135deg, #14B8A6, #0D9488);">RK</div>
              <div>
                <div class="reviewer-name">Rohan Kulkarni</div>
                <div class="reviewer-meta">Mumbai · Home Deep Cleaning</div>
              </div>
            </div>
          </article>

          <article class="review-card fade-up">
            <p class="review-quote">“My mother needed a doctor consultation at home in Gurugram. The MBBS physician arrived right on time, checked vitals calmly and shared a clear digital prescription.”</p>
            <div class="reviewer">
              <div class="avatar-initials" style="background: linear-gradient(135deg, #FF4D9D, #FF9F1C);">PM</div>
              <div>
                <div class="reviewer-name">Priya Malhotra</div>
                <div class="reviewer-meta">Delhi NCR · Doctors at Home</div>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- 10. EARN WITH HUNAR -->
    <section id="earn-with-hunar" class="section" aria-labelledby="earn-heading">
      <div class="container">
        <div class="earn-banner fade-up">
          <div>
            <h2 id="earn-heading">Earn with Hunar</h2>
            <p>Are you a skilled beautician, technician, plumber, doctor, engineer or helper? Join 45,000+ verified professionals growing their income every week.</p>
            <a href="{{ Route::has('register') ? route('register') : '#top' }}" class="btn btn-saffron">Register now &rarr;</a>
          </div>

          <ul class="benefits-list">
            <li class="benefit-item">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#FF9F1C" stroke-width="2.2" aria-hidden="true"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" /></svg>
              <span>Fair, transparent commission on every job</span>
            </li>
            <li class="benefit-item">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#A3E635" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" /></svg>
              <span>Flexible hours — go online when you choose</span>
            </li>
            <li class="benefit-item">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14B8A6" stroke-width="2.2" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2" /><line x1="2" y1="10" x2="22" y2="10" /></svg>
              <span>Guaranteed weekly bank payouts</span>
            </li>
          </ul>
        </div>
      </div>
    </section>

    <!-- 11. APP DOWNLOAD SECTION (CSS BADGES + CSS PHONE MOCKUP) -->
    <section class="section" aria-labelledby="app-heading">
      <div class="container">
        <div class="app-section fade-up">
          <div>
            <h2 id="app-heading" class="section-title">Book, track &amp; manage on the Hunar app</h2>
            <p class="section-subtitle" style="margin-top: 8px; max-width: 500px;">
              Get live technician tracking, instant OTP job verification, digital invoices and exclusive app-only festive discounts.
            </p>
            <div class="store-badges">
              <a href="#app-heading" class="store-badge" aria-label="Download on the App Store">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                  <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.96 6.33c.67-.81 1.12-1.94 1-3.08-.96.04-2.13.64-2.82 1.45-.61.71-1.15 1.86-1 2.97 1.07.08 2.15-.53 2.82-1.34z" />
                </svg>
                <span>
                  <span class="store-badge-small">Download on the</span>
                  <span class="store-badge-main">App Store</span>
                </span>
              </a>

              <a href="#app-heading" class="store-badge" aria-label="Get it on Google Play">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                  <path d="M3 20.5v-17c0-.83.67-1.5 1.5-1.5.31 0 .61.1.86.28l14.1 8.5c.68.41.9 1.29.49 1.97-.12.2-.29.37-.49.49l-14.1 8.5c-.71.43-1.63.2-2.06-.51-.19-.31-.3-.67-.3-1.03z" />
                </svg>
                <span>
                  <span class="store-badge-small">Get it on</span>
                  <span class="store-badge-main">Google Play</span>
                </span>
              </a>
            </div>
          </div>

          <!-- Pure CSS Phone Mockup -->
          <div class="phone-mockup" aria-hidden="true">
            <div class="phone-screen">
              <div class="phone-notch"></div>
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-family:var(--font-heading);font-size:1rem;">Hunar</strong>
                <span class="phone-pill">Live · 34m</span>
              </div>
              <div class="phone-card">
                <div style="font-weight:700;">Foam-Jet AC Service</div>
                <div style="color:var(--text-muted);font-size:0.7rem;">Vikram Verma · ★ 4.9</div>
              </div>
              <div class="phone-card" style="background:linear-gradient(135deg,#1F2A6B,#7C5CFF);color:#FFF;border:none;">
                <div style="font-size:0.7rem;opacity:0.85;">Start PIN</div>
                <div style="font-family:var(--font-heading);font-size:1.3rem;font-weight:800;letter-spacing:0.18em;">4829</div>
              </div>
              <div class="phone-card">
                <div style="display:flex;justify-content:space-between;font-weight:700;">
                  <span>Total Payable</span>
                  <span>₹499</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 12. SEO TEXT BLOCK -->
    <section class="seo-block" aria-labelledby="seo-heading">
      <div class="container">
        <h2 id="seo-heading">Home services at your doorstep</h2>
        <p>
          Hunar (हुनर) brings India's most trusted skilled professionals directly to your home. Whether you need an urgent electrician in Bengaluru, deep home cleaning in Mumbai, a bridal salon session in Delhi NCR, an MBBS doctor house call, or civil engineering and skilled labour support, every booking includes upfront pricing and verified experts.
        </p>
        <ul class="seo-links">
          <li><a href="#row-appliance">AC Repair &amp; Gas Refill</a></li>
          <li><a href="#row-women-salon">Women's Salon at Home</a></li>
          <li><a href="#row-cleaning">Full Home Deep Cleaning</a></li>
          <li><a href="#row-home-repairs">Plumber Near Me</a></li>
          <li><a href="#row-home-repairs">Electrician on Call</a></li>
          <li><a href="#row-home-repairs">Carpenter Services</a></li>
          <li><a href="#row-men-massage">Men's Massage &amp; Grooming</a></li>
          <li><a href="#most-booked">Doctors at Home</a></li>
          <li><a href="#most-booked">Engineers &amp; Consultants</a></li>
          <li><a href="#most-booked">Skilled Labour &amp; Helpers</a></li>
        </ul>
      </div>
    </section>
  </main>

  <!-- 13. FOOTER -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <div class="brand-logo" style="margin-bottom: 12px;">
            <img src="{{ asset('images/hunar-logo.jpg') }}" alt="Hunar logo" class="logo-img" />
            <div class="logo-wordmark">
              <span class="logo-title" style="color:#FFFFFF;">Hunar</span>
              <span class="logo-hindi" style="color:#FF9F1C;">हुनर · Skilled hands, at your door</span>
            </div>
          </div>
          <p style="font-size: 0.85rem; color: #94A3B8; max-width: 280px;">
            Connecting Indian households with trained, background-verified local service specialists.
          </p>
          <div class="social-row">
            <a href="#top" class="social-btn" aria-label="Hunar on Instagram">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" /><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" /><line x1="17.5" y1="6.5" x2="17.51" y2="6.5" /></svg>
            </a>
            <a href="#top" class="social-btn" aria-label="Hunar on X">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4l16 16M20 4L4 20" /></svg>
            </a>
            <a href="#top" class="social-btn" aria-label="Hunar on LinkedIn">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z" /><rect x="2" y="9" width="4" height="12" /><circle cx="4" cy="4" r="2" /></svg>
            </a>
          </div>
        </div>

        <div>
          <h3 class="footer-heading">Company</h3>
          <ul class="footer-links">
            <li><a href="#how-it-works-heading">About Hunar</a></li>
            <li><a href="#categories-heading">Service Standards</a></li>
            <li><a href="#reviews-heading">Customer Stories</a></li>
            <li><a href="#seo-heading">Cities We Serve</a></li>
          </ul>
        </div>

        <div>
          <h3 class="footer-heading">For customers</h3>
          <ul class="footer-links">
            <li><a href="#most-booked">Most Booked</a></li>
            <li><a href="#row-cleaning">Cleaning &amp; Pest</a></li>
            <li><a href="#row-appliance">Appliance Care</a></li>
            <li><a href="{{ Route::has('login') ? route('login') : '#top' }}">My Bookings</a></li>
          </ul>
        </div>

        <div>
          <h3 class="footer-heading">For professionals</h3>
          <ul class="footer-links">
            <li><a href="#earn-with-hunar">Register as a Pro</a></li>
            <li><a href="#earn-with-hunar">Partner Benefits</a></li>
            <li><a href="#earn-with-hunar">Safety &amp; Training</a></li>
            <li><a href="{{ Route::has('register') ? route('register') : '#top' }}">Partner Sign Up</a></li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <span>&copy; {{ date('Y') }} Hunar Technologies Pvt. Ltd. All rights reserved.</span>
        <span>Made in India · Transparent Pricing &amp; Verified Hands</span>
      </div>
    </div>
  </footer>

  <!-- FLOATING CART BAR -->
  <div id="floating-cart" class="floating-cart" role="region" aria-label="Booking cart summary">
    <span id="cart-summary-text" class="cart-summary-text">0 items · ₹0</span>
    <button type="button" id="btn-view-cart" class="btn btn-saffron" style="padding: 7px 16px;">View cart</button>
  </div>

  <!-- CART MODAL -->
  <div id="cart-modal-backdrop" class="cart-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="cart-modal-title">
    <div class="cart-modal">
      <div class="cart-modal-header">
        <h2 id="cart-modal-title" style="font-size: 1.35rem;">Your Hunar Cart</h2>
        <button type="button" id="btn-close-cart" class="carousel-arrow" aria-label="Close cart">&times;</button>
      </div>
      <div id="cart-items-list" class="cart-items-list"></div>
      <div style="display:flex;justify-content:space-between;align-items:center;padding-top:10px;">
        <div>
          <div style="font-size:0.78rem;color:var(--text-muted);">Total Estimate</div>
          <strong id="cart-modal-total" style="font-size:1.25rem;font-family:var(--font-heading);">₹0</strong>
        </div>
        <a href="{{ Route::has('login') ? route('login') : '#top' }}" class="btn btn-primary">Proceed to Book &rarr;</a>
      </div>
    </div>
  </div>

  <!-- BACK TO TOP BUTTON -->
  <button type="button" id="back-to-top" class="back-to-top" aria-label="Back to top">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
      <polyline points="18 15 12 9 6 15" />
    </svg>
  </button>

  <script>
    window.__HUNAR_DATA__ = @json($hunarData ?? []);
  </script>
  <script src="{{ asset('js/hunar.js') }}"></script>
</body>
</html>
