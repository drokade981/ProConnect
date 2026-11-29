/* ==========================================================================
   Hunar (हुनर) — Vanilla JS Marketplace Interactions & Data
   ========================================================================== */

(() => {
  'use strict';

  // ------------------------------------------------------------------------
  // 1. Database-Driven Data Payload (injected from Laravel via window.__HUNAR_DATA__)
  // ------------------------------------------------------------------------
  const DB_DATA = window.__HUNAR_DATA__ || {};
  const DEFAULT_CITY = DB_DATA.defaultCity || 'Bengaluru';
  const CITIES = DB_DATA.cities || {};

  // Inline SVG icon library (emoji-free)
  const ICONS = {
    sparkles: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/><path d="M5 19l.9 2.1L8 22l-2.1.9L5 25l-.9-2.1L2 22l2.1-.9L5 19z" transform="translate(0 -3)"/></svg>`,
    scissors: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>`,
    broom: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4l6 6"/><path d="M17 7L7 17l-4-1 1-4L14 2"/><path d="M4 20h16"/></svg>`,
    wind: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.59 4.59A2 2 0 1 1 11 8H2"/><path d="M12.59 19.41A2 2 0 1 0 14 16H2"/><path d="M17.73 7.73A2.5 2.5 0 1 1 19.5 12H2"/></svg>`,
    wrench: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>`,
    stethoscope: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4v5a4 4 0 0 0 8 0V4"/><path d="M8 13v3a5 5 0 0 0 10 0v-3"/><circle cx="18" cy="11" r="2"/></svg>`,
    compass: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>`,
    users: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>`,
    star: `<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 22 12 18.56 5.82 22 7 14.14l-5-4.87 6.91-1.01L12 2z"/></svg>`,
    clock: `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>`,
  };

  const CATEGORIES = Array.isArray(DB_DATA.categories) ? DB_DATA.categories : [];
  const SPOTLIGHT_BANNERS = Array.isArray(DB_DATA.banners) ? DB_DATA.banners : [];
  const SERVICES = Array.isArray(DB_DATA.services) ? DB_DATA.services : [];
  const CATEGORY_ROWS = Array.isArray(DB_DATA.categoryRows) ? DB_DATA.categoryRows : [];

  // ------------------------------------------------------------------------
  // 2. Theme Switcher (Light / Dark / System)
  // ------------------------------------------------------------------------
  const THEME_STORAGE_KEY = 'hunar_theme';
  const THEME_MODES = ['system', 'light', 'dark'];
  const themeToggleBtn = document.getElementById('theme-toggle');
  const themeLabelEl = document.getElementById('theme-label');
  const themeIconSun = document.getElementById('icon-sun');
  const themeIconMoon = document.getElementById('icon-moon');
  const themeIconSystem = document.getElementById('icon-system');

  function getSavedTheme() {
    try {
      const saved = localStorage.getItem(THEME_STORAGE_KEY);
      return THEME_MODES.includes(saved) ? saved : 'system';
    } catch (e) {
      return 'system';
    }
  }

  function applyTheme(mode) {
    const root = document.documentElement;
    if (mode === 'light' || mode === 'dark') {
      root.setAttribute('data-theme', mode);
    } else {
      root.removeAttribute('data-theme');
    }

    try {
      localStorage.setItem(THEME_STORAGE_KEY, mode);
    } catch (e) {
      // Ignore storage errors in private browsing
    }

    if (themeToggleBtn) {
      const labels = { system: 'System', light: 'Light', dark: 'Dark' };
      const nextMode = THEME_MODES[(THEME_MODES.indexOf(mode) + 1) % THEME_MODES.length];
      themeToggleBtn.setAttribute('aria-label', `Theme: ${labels[mode]}. Switch to ${labels[nextMode]} theme`);
      if (themeLabelEl) themeLabelEl.textContent = labels[mode];
      if (themeIconSun) themeIconSun.style.display = mode === 'light' ? 'block' : 'none';
      if (themeIconMoon) themeIconMoon.style.display = mode === 'dark' ? 'block' : 'none';
      if (themeIconSystem) themeIconSystem.style.display = mode === 'system' ? 'block' : 'none';
    }
  }

  let currentTheme = getSavedTheme();
  applyTheme(currentTheme);

  if (themeToggleBtn) {
    themeToggleBtn.addEventListener('click', () => {
      const idx = THEME_MODES.indexOf(currentTheme);
      currentTheme = THEME_MODES[(idx + 1) % THEME_MODES.length];
      applyTheme(currentTheme);
    });
  }

  // ------------------------------------------------------------------------
  // 3. City Selector & Rolling Digits ETA Ticker
  // ------------------------------------------------------------------------
  const citySelect = document.getElementById('city-select');
  const heroCityName = document.getElementById('hero-city-name');
  const digitTens = document.getElementById('digit-tens');
  const digitOnes = document.getElementById('digit-ones');
  const locationInput = document.getElementById('location-input');
  const locateBtn = document.getElementById('btn-locate');

  function populateCities() {
    if (!citySelect) return;
    citySelect.innerHTML = '';
    Object.keys(CITIES).forEach((city) => {
      const opt = document.createElement('option');
      opt.value = city;
      opt.textContent = city;
      if (city === DEFAULT_CITY) opt.selected = true;
      citySelect.appendChild(opt);
    });
  }

  function updateRollingDigits(number) {
    const str = String(number).padStart(2, '0');
    const tens = parseInt(str[0], 10);
    const ones = parseInt(str[1], 10);
    if (digitTens) digitTens.style.transform = `translateY(-${tens * 10}%)`;
    if (digitOnes) digitOnes.style.transform = `translateY(-${ones * 10}%)`;
  }

  function setCity(city) {
    const info = CITIES[city] || CITIES[DEFAULT_CITY];
    if (heroCityName) heroCityName.textContent = city;
    updateRollingDigits(info.eta);
  }

  populateCities();
  setCity(DEFAULT_CITY);

  // Subtle live ticker pulse every 7s
  let tickerFlip = false;
  setInterval(() => {
    const selectedCity = citySelect ? citySelect.value : DEFAULT_CITY;
    const baseEta = (CITIES[selectedCity] || CITIES[DEFAULT_CITY]).eta;
    tickerFlip = !tickerFlip;
    updateRollingDigits(tickerFlip ? baseEta - 1 : baseEta);
  }, 7000);

  if (citySelect) {
    citySelect.addEventListener('change', (e) => {
      setCity(e.target.value);
    });
  }

  if (locateBtn && locationInput) {
    locateBtn.addEventListener('click', () => {
      const selectedCity = citySelect ? citySelect.value : DEFAULT_CITY;
      const fallbackArea = (CITIES[selectedCity] || CITIES[DEFAULT_CITY]).sampleArea;
      const originalText = locateBtn.textContent.trim();
      locateBtn.textContent = 'Locating...';

      if ('geolocation' in navigator) {
        navigator.geolocation.getCurrentPosition(
          () => {
            locationInput.value = fallbackArea;
            locateBtn.textContent = 'Location set';
            setTimeout(() => { locateBtn.textContent = originalText; }, 1600);
          },
          () => {
            locationInput.value = fallbackArea;
            locateBtn.textContent = originalText;
          },
          { timeout: 3000 }
        );
      } else {
        locationInput.value = fallbackArea;
        locateBtn.textContent = originalText;
      }
    });
  }

  // ------------------------------------------------------------------------
  // 4. Render Category Grid
  // ------------------------------------------------------------------------
  const categoryGridEl = document.getElementById('category-grid');
  if (categoryGridEl) {
    categoryGridEl.innerHTML = CATEGORIES.map((cat) => `
      <a href="#${cat.targetRow}" class="category-tile fade-up" style="background: ${cat.bg}">
        <div class="cat-icon-box" style="background-color: ${cat.iconBg}">
          ${ICONS[cat.icon] || ICONS.sparkles}
        </div>
        <div>
          <div class="cat-name">${cat.name}</div>
          <span class="arrival-badge">
            ${ICONS.clock}
            avg arrival: ${cat.arrival} mins
          </span>
        </div>
      </a>
    `).join('');
  }

  // ------------------------------------------------------------------------
  // 5. Spotlight Carousel (Autoplay, Arrows, Dots, Swipe, Pause on Hover)
  // ------------------------------------------------------------------------
  const carouselTrack = document.getElementById('carousel-track');
  const carouselDots = document.getElementById('carousel-dots');
  const carouselPrev = document.getElementById('carousel-prev');
  const carouselNext = document.getElementById('carousel-next');
  const carouselWrap = document.getElementById('spotlight-carousel');

  if (carouselTrack && carouselDots) {
    carouselTrack.innerHTML = SPOTLIGHT_BANNERS.map((slide) => `
      <article class="promo-slide" style="background: ${slide.bg}">
        <div>
          <span class="promo-tag">${slide.tag}</span>
          <h3 class="promo-title" style="margin-top: 10px;">${slide.title}</h3>
          <p class="promo-desc" style="margin-top: 6px;">${slide.desc}</p>
        </div>
        <a href="${slide.target}" class="promo-cta">${slide.cta} &rarr;</a>
      </article>
    `).join('');

    carouselDots.innerHTML = SPOTLIGHT_BANNERS.map((_, i) => `
      <button type="button" class="carousel-dot ${i === 0 ? 'is-active' : ''}" data-slide="${i}" aria-label="Go to banner ${i + 1}"></button>
    `).join('');

    let activeSlide = 0;
    let autoplayTimer = null;

    function getSlidesPerView() {
      return window.innerWidth >= 768 ? 2 : 1;
    }

    function updateCarousel() {
      const perView = getSlidesPerView();
      const maxIndex = Math.max(0, SPOTLIGHT_BANNERS.length - perView);
      if (activeSlide > maxIndex) activeSlide = 0;
      if (activeSlide < 0) activeSlide = maxIndex;

      const offsetPct = (100 / perView) * activeSlide;
      carouselTrack.style.transform = `translateX(-${offsetPct}%)`;

      carouselDots.querySelectorAll('.carousel-dot').forEach((dot, i) => {
        dot.classList.toggle('is-active', i === activeSlide);
      });
    }

    function startAutoplay() {
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      stopAutoplay();
      autoplayTimer = setInterval(() => {
        const maxIndex = Math.max(0, SPOTLIGHT_BANNERS.length - getSlidesPerView());
        activeSlide = activeSlide >= maxIndex ? 0 : activeSlide + 1;
        updateCarousel();
      }, 4500);
    }

    function stopAutoplay() {
      if (autoplayTimer) clearInterval(autoplayTimer);
    }

    if (carouselPrev) {
      carouselPrev.addEventListener('click', () => {
        activeSlide -= 1;
        updateCarousel();
      });
    }

    if (carouselNext) {
      carouselNext.addEventListener('click', () => {
        activeSlide += 1;
        updateCarousel();
      });
    }

    carouselDots.addEventListener('click', (e) => {
      const dot = e.target.closest('.carousel-dot');
      if (!dot) return;
      activeSlide = parseInt(dot.dataset.slide, 10) || 0;
      updateCarousel();
    });

    // Touch swipe support
    let touchStartX = 0;
    carouselTrack.addEventListener('touchstart', (e) => {
      touchStartX = e.changedTouches[0].screenX;
      stopAutoplay();
    }, { passive: true });

    carouselTrack.addEventListener('touchend', (e) => {
      const diff = e.changedTouches[0].screenX - touchStartX;
      if (Math.abs(diff) > 40) {
        activeSlide += diff < 0 ? 1 : -1;
        updateCarousel();
      }
      startAutoplay();
    }, { passive: true });

    if (carouselWrap) {
      carouselWrap.addEventListener('mouseenter', stopAutoplay);
      carouselWrap.addEventListener('mouseleave', startAutoplay);
      carouselWrap.addEventListener('focusin', stopAutoplay);
      carouselWrap.addEventListener('focusout', startAutoplay);
    }

    window.addEventListener('resize', updateCarousel);
    updateCarousel();
    startAutoplay();
  }

  // ------------------------------------------------------------------------
  // 6 & 7. Cart State, Skeleton Shimmer & Service Rows
  // ------------------------------------------------------------------------
  const cart = new Map(); // serviceId -> quantity
  const floatingCart = document.getElementById('floating-cart');
  const cartSummaryText = document.getElementById('cart-summary-text');
  const viewCartBtn = document.getElementById('btn-view-cart');
  const cartModalBackdrop = document.getElementById('cart-modal-backdrop');
  const cartCloseBtn = document.getElementById('btn-close-cart');
  const cartItemsList = document.getElementById('cart-items-list');
  const cartModalTotal = document.getElementById('cart-modal-total');

  function formatINR(amount) {
    return `₹${amount.toLocaleString('en-IN')}`;
  }

  function createServiceCardHTML(svc) {
    const qty = cart.get(svc.id) || 0;
    const actionHtml = qty > 0
      ? `<div class="qty-stepper" data-service-id="${svc.id}">
           <button type="button" class="qty-btn" data-action="dec" aria-label="Decrease quantity of ${svc.name}">-</button>
           <span>${qty}</span>
           <button type="button" class="qty-btn" data-action="inc" aria-label="Increase quantity of ${svc.name}">+</button>
         </div>`
      : `<button type="button" class="btn-add" data-action="add" data-service-id="${svc.id}">Add</button>`;

    return `
      <article class="service-card" data-card-id="${svc.id}">
        <div>
          <div class="service-visual" style="background: ${svc.gradient}">
            ${ICONS[svc.icon] || ICONS.sparkles}
            <span class="service-badge-dur">${svc.duration}</span>
          </div>
          <h3 class="service-title" style="margin-top: 12px;">${svc.name}</h3>
          <div class="service-meta">
            <span class="rating-pill">${ICONS.star} ${svc.rating}</span>
            <span>(${svc.reviews} reviews)</span>
          </div>
        </div>
        <div class="service-footer">
          <span class="service-price">Starts at ${formatINR(svc.price)}</span>
          <div class="card-action-slot" data-slot-id="${svc.id}">${actionHtml}</div>
        </div>
      </article>
    `;
  }

  function syncCardButtons(serviceId) {
    const qty = cart.get(serviceId) || 0;
    const svc = SERVICES.find((s) => s.id === serviceId);
    if (!svc) return;

    document.querySelectorAll(`[data-slot-id="${serviceId}"]`).forEach((slot) => {
      slot.innerHTML = qty > 0
        ? `<div class="qty-stepper" data-service-id="${svc.id}">
             <button type="button" class="qty-btn" data-action="dec" aria-label="Decrease quantity of ${svc.name}">-</button>
             <span>${qty}</span>
             <button type="button" class="qty-btn" data-action="inc" aria-label="Increase quantity of ${svc.name}">+</button>
           </div>`
        : `<button type="button" class="btn-add" data-action="add" data-service-id="${svc.id}">Add</button>`;
    });
  }

  function updateCartUI() {
    let totalItems = 0;
    let totalPrice = 0;

    cart.forEach((qty, id) => {
      const svc = SERVICES.find((s) => s.id === id);
      if (svc && qty > 0) {
        totalItems += qty;
        totalPrice += svc.price * qty;
      }
    });

    if (floatingCart && cartSummaryText) {
      if (totalItems > 0) {
        const label = totalItems === 1 ? '1 item' : `${totalItems} items`;
        cartSummaryText.textContent = `${label} · ${formatINR(totalPrice)}`;
        floatingCart.classList.add('is-visible');
      } else {
        floatingCart.classList.remove('is-visible');
      }
    }

    if (cartItemsList && cartModalTotal) {
      if (totalItems === 0) {
        cartItemsList.innerHTML = `<p style="color: var(--text-muted); font-size: 0.9rem;">Your booking cart is empty. Add a service to get started.</p>`;
        cartModalTotal.textContent = formatINR(0);
      } else {
        let rowsHtml = '';
        cart.forEach((qty, id) => {
          const svc = SERVICES.find((s) => s.id === id);
          if (!svc || qty <= 0) return;
          rowsHtml += `
            <div class="cart-item-row">
              <div>
                <div style="font-weight: 700; font-size: 0.92rem;">${svc.name}</div>
                <div style="font-size: 0.78rem; color: var(--text-muted);">${svc.duration} · ${formatINR(svc.price)} each</div>
              </div>
              <div class="qty-stepper" data-service-id="${svc.id}">
                <button type="button" class="qty-btn" data-action="dec" aria-label="Decrease ${svc.name}">-</button>
                <span>${qty}</span>
                <button type="button" class="qty-btn" data-action="inc" aria-label="Increase ${svc.name}">+</button>
              </div>
            </div>
          `;
        });
        cartItemsList.innerHTML = rowsHtml;
        cartModalTotal.textContent = formatINR(totalPrice);
      }
    }
  }

  function handleCartAction(serviceId, action) {
    const current = cart.get(serviceId) || 0;
    let next = current;
    if (action === 'add' || action === 'inc') next = current + 1;
    if (action === 'dec') next = Math.max(0, current - 1);

    if (next === 0) {
      cart.delete(serviceId);
    } else {
      cart.set(serviceId, next);
    }

    syncCardButtons(serviceId);
    updateCartUI();
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    const action = btn.dataset.action;
    if (!['add', 'inc', 'dec'].includes(action)) return;
    const holder = btn.closest('[data-service-id]') || btn;
    const serviceId = holder.dataset.serviceId;
    if (serviceId) handleCartAction(serviceId, action);
  });

  if (viewCartBtn && cartModalBackdrop) {
    viewCartBtn.addEventListener('click', () => {
      updateCartUI();
      cartModalBackdrop.classList.add('is-open');
    });
  }

  if (cartCloseBtn && cartModalBackdrop) {
    cartCloseBtn.addEventListener('click', () => {
      cartModalBackdrop.classList.remove('is-open');
    });
    cartModalBackdrop.addEventListener('click', (e) => {
      if (e.target === cartModalBackdrop) cartModalBackdrop.classList.remove('is-open');
    });
  }

  // Render Skeleton Shimmer -> Populate Most Booked & Category Rows
  const mostBookedTrack = document.getElementById('most-booked-track');
  const categoryRowsContainer = document.getElementById('category-rows-container');

  function renderSkeletons(container, count = 4) {
    if (!container) return;
    container.innerHTML = Array.from({ length: count })
      .map(() => `<div class="skeleton-card" aria-hidden="true"></div>`)
      .join('');
  }

  function renderAllServiceRows() {
    if (mostBookedTrack) {
      const topServices = SERVICES.filter((s) => s.mostBooked);
      mostBookedTrack.innerHTML = topServices.map(createServiceCardHTML).join('');
    }

    if (categoryRowsContainer) {
      categoryRowsContainer.innerHTML = CATEGORY_ROWS.map((row) => {
        const items = SERVICES.filter((s) => s.category === row.key);
        return `
          <section class="section fade-up is-inview" id="${row.id}" aria-labelledby="${row.id}-heading">
            <div class="container">
              <div class="section-header">
                <div>
                  <h2 class="section-title" id="${row.id}-heading">${row.title}</h2>
                  <p class="section-subtitle">${row.subtitle}</p>
                </div>
                <a href="#most-booked" class="see-all-link">See all &rarr;</a>
              </div>
              <div class="scroll-row">
                ${items.map(createServiceCardHTML).join('')}
              </div>
            </div>
          </section>
        `;
      }).join('');
    }
  }

  renderSkeletons(mostBookedTrack, 5);
  setTimeout(renderAllServiceRows, 320);

  // ------------------------------------------------------------------------
  // 8. Search Filtering (Header, Sticky Mobile, Hero Search)
  // ------------------------------------------------------------------------
  const heroSearchInput = document.getElementById('hero-search-input');
  const heroSearchDropdown = document.getElementById('hero-search-dropdown');
  const headerSearchInput = document.getElementById('header-search-input');
  const mobileSearchInput = document.getElementById('mobile-search-input');

  function showSearchDropdown(query) {
    if (!heroSearchDropdown) return;
    const q = query.trim().toLowerCase();
    if (!q) {
      heroSearchDropdown.classList.remove('is-open');
      heroSearchDropdown.innerHTML = '';
      return;
    }

    const matches = SERVICES.filter((s) => s.name.toLowerCase().includes(q) || s.category.toLowerCase().includes(q)).slice(0, 6);
    if (matches.length === 0) {
      heroSearchDropdown.innerHTML = `<div class="search-result-item"><span>No services found for "${query}"</span></div>`;
    } else {
      heroSearchDropdown.innerHTML = matches.map((s) => `
        <div class="search-result-item">
          <div>
            <strong>${s.name}</strong>
            <div style="font-size: 0.78rem; color: var(--text-muted);">${s.duration} · ★ ${s.rating}</div>
          </div>
          <button type="button" class="btn-add" data-action="add" data-service-id="${s.id}">Add · ${formatINR(s.price)}</button>
        </div>
      `).join('');
    }
    heroSearchDropdown.classList.add('is-open');
  }

  if (heroSearchInput) {
    heroSearchInput.addEventListener('input', (e) => showSearchDropdown(e.target.value));
    document.addEventListener('click', (e) => {
      if (!e.target.closest('.hero-search-box') && heroSearchDropdown) {
        heroSearchDropdown.classList.remove('is-open');
      }
    });
  }

  [headerSearchInput, mobileSearchInput].forEach((inputEl) => {
    if (!inputEl) return;
    inputEl.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && heroSearchInput) {
        e.preventDefault();
        heroSearchInput.value = inputEl.value;
        heroSearchInput.focus();
        showSearchDropdown(inputEl.value);
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  });

  // ------------------------------------------------------------------------
  // 9. Sticky Mobile Search, Back to Top & Fade-Up Observer
  // ------------------------------------------------------------------------
  const stickyMobileSearch = document.getElementById('sticky-mobile-search');
  const backToTopBtn = document.getElementById('back-to-top');

  window.addEventListener('scroll', () => {
    const y = window.scrollY || window.pageYOffset;
    if (stickyMobileSearch) stickyMobileSearch.classList.toggle('is-visible', y > 260);
    if (backToTopBtn) backToTopBtn.classList.toggle('is-visible', y > 480);
  }, { passive: true });

  if (backToTopBtn) {
    backToTopBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!prefersReduced && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries, obs) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-inview');
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });

    document.querySelectorAll('.fade-up').forEach((el) => observer.observe(el));
  } else {
    document.querySelectorAll('.fade-up').forEach((el) => el.classList.add('is-inview'));
  }
})();

