/* ==========================================================================
   Hunar (हुनर) — Registration, OTP & 6-Step Provider Wizard (Vanilla JS)
   ========================================================================== */

(() => {
  'use strict';

  const REG_DATA = window.__HUNAR_REG_DATA__ || { cities: [], categories: [], otpEnabled: true };
  const OTP_ENABLED = REG_DATA.otpEnabled !== false;
  const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const DRAFT_KEY = 'hunar_reg_draft';
  const THEME_KEY = 'hunar_theme';

  // ------------------------------------------------------------------------
  // 1. Theme Switcher (System / Light / Dark)
  // ------------------------------------------------------------------------
  const themeBtn = document.getElementById('auth-theme-toggle');
  const themeLabel = document.getElementById('auth-theme-label');
  const THEME_MODES = ['system', 'light', 'dark'];

  function getSavedTheme() {
    try {
      const v = localStorage.getItem(THEME_KEY);
      return THEME_MODES.includes(v) ? v : 'system';
    } catch (e) {
      return 'system';
    }
  }

  function applyTheme(mode) {
    if (mode === 'light' || mode === 'dark') {
      document.documentElement.setAttribute('data-theme', mode);
    } else {
      document.documentElement.removeAttribute('data-theme');
    }
    try { localStorage.setItem(THEME_KEY, mode); } catch (e) {}
    if (themeLabel) {
      themeLabel.textContent = mode.charAt(0).toUpperCase() + mode.slice(1);
    }
  }

  let currentTheme = getSavedTheme();
  applyTheme(currentTheme);
  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      currentTheme = THEME_MODES[(THEME_MODES.indexOf(currentTheme) + 1) % THEME_MODES.length];
      applyTheme(currentTheme);
    });
  }

  // ------------------------------------------------------------------------
  // 2. Role Switcher + Dynamic Brand Panel Benefits
  // ------------------------------------------------------------------------
  const roleBtnCustomer = document.getElementById('role-btn-customer');
  const roleBtnProvider = document.getElementById('role-btn-provider');
  const customerSection = document.getElementById('customer-section');
  const providerSection = document.getElementById('provider-section');
  const panelBadge = document.getElementById('panel-badge');
  const panelSubtitle = document.getElementById('panel-subtitle');
  const panelBenefits = document.getElementById('panel-benefits');

  const ROLE_COPY = {
    customer: {
      badge: 'For Customers',
      subtitle: 'Book verified local specialists in minutes — transparent pricing and guaranteed quality at your doorstep.',
      benefits: [
        'Background-checked, trained specialists',
        'Transparent fixed rate cards in ₹',
        'Fast arrival & warranty on repair jobs',
      ],
    },
    provider: {
      badge: 'For Professionals',
      subtitle: 'Join 45,000+ skilled partners across India earning steady weekly income with zero lead-buying fees.',
      benefits: [
        'Fair, transparent commission on every job',
        'Flexible hours — go online when you choose',
        'Guaranteed weekly bank & UPI payouts',
      ],
    },
  };

  function selectRole(role) {
    const isProvider = role === 'provider';
    if (roleBtnCustomer) {
      roleBtnCustomer.classList.toggle('is-selected', !isProvider);
      roleBtnCustomer.setAttribute('aria-checked', String(!isProvider));
    }
    if (roleBtnProvider) {
      roleBtnProvider.classList.toggle('is-selected', isProvider);
      roleBtnProvider.setAttribute('aria-checked', String(isProvider));
    }
    if (customerSection) customerSection.style.display = isProvider ? 'none' : 'block';
    if (providerSection) providerSection.style.display = isProvider ? 'block' : 'none';

    const copy = ROLE_COPY[role] || ROLE_COPY.customer;
    if (panelBadge) panelBadge.textContent = copy.badge;
    if (panelSubtitle) panelSubtitle.textContent = copy.subtitle;
    if (panelBenefits) {
      panelBenefits.innerHTML = copy.benefits
        .map((b) => `<div class="benefit-card"><span>✓</span><span>${b}</span></div>`)
        .join('');
    }
  }

  if (roleBtnCustomer) roleBtnCustomer.addEventListener('click', () => selectRole('customer'));
  if (roleBtnProvider) roleBtnProvider.addEventListener('click', () => selectRole('provider'));

  // ------------------------------------------------------------------------
  // 3. Helpers: Phone Normalisation & Error Mapping
  // ------------------------------------------------------------------------
  function normalizePhone(raw) {
    return String(raw || '').replace(/[\s\-]+/g, '').replace(/^\+?91/, '');
  }

  function clearErrors(container) {
    if (!container) return;
    container.querySelectorAll('.field-error').forEach((el) => { el.textContent = ''; });
    container.querySelectorAll('.has-error').forEach((el) => el.classList.remove('has-error'));
    const summary = container.querySelector('.error-summary');
    if (summary) {
      summary.classList.remove('is-visible');
      summary.innerHTML = '';
    }
  }

  function showFormErrors(container, errorsObj) {
    if (!container) return;
    clearErrors(container);
    const summary = container.querySelector('.error-summary');
    const summaryItems = [];

    Object.entries(errorsObj || {}).forEach(([field, msgs]) => {
      const msg = Array.isArray(msgs) ? msgs[0] : String(msgs);
      summaryItems.push(`<li>${msg}</li>`);

      const errEl = container.querySelector(`[data-error-for="${field}"]`);
      if (errEl) {
        errEl.textContent = msg;
        const input = errEl.previousElementSibling;
        if (input && (input.classList.contains('input') || input.classList.contains('select'))) {
          input.classList.add('has-error');
        }
      }
    });

    if (summary && summaryItems.length > 0) {
      summary.innerHTML = `<strong>Please fix the following before continuing:</strong><ul>${summaryItems.join('')}</ul>`;
      summary.classList.add('is-visible');
      summary.focus();
    }
  }

  // ------------------------------------------------------------------------
  // 4. OTP Send & Verify
  // ------------------------------------------------------------------------
  const otpVerified = { cust: false, pro: false };

  document.querySelectorAll('.js-send-otp').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const prefix = btn.dataset.prefix;
      const phoneInput = document.getElementById(`${prefix}_phone`);
      const otpBox = document.getElementById(`${prefix}-otp-box`);
      const scope = btn.closest('form');
      clearErrors(scope);

      const phone = normalizePhone(phoneInput?.value);
      if (!/^[6-9][0-9]{9}$/.test(phone)) {
        showFormErrors(scope, { phone: ['Enter a valid 10-digit Indian mobile number starting with 6-9.'] });
        return;
      }

      btn.disabled = true;
      const orig = btn.textContent;
      btn.textContent = 'Sending...';

      try {
        const res = await fetch(REG_DATA.otpSendUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
          },
          body: JSON.stringify({ phone }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
          showFormErrors(scope, data.errors || { phone: [data.message || 'Unable to send OTP.'] });
          return;
        }
        if (otpBox) otpBox.classList.add('is-visible');
        otpVerified[prefix] = false;
      } catch (e) {
        showFormErrors(scope, { phone: ['Network error while sending OTP.'] });
      } finally {
        btn.disabled = false;
        btn.textContent = orig;
      }
    });
  });

  document.querySelectorAll('.js-verify-otp').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const prefix = btn.dataset.prefix;
      const phoneInput = document.getElementById(`${prefix}_phone`);
      const otpInput = document.getElementById(`${prefix}_otp_code`);
      const otpBox = document.getElementById(`${prefix}-otp-box`);
      const verifiedPill = document.getElementById(`${prefix}-otp-verified`);
      const scope = btn.closest('form');
      clearErrors(scope);

      const phone = normalizePhone(phoneInput?.value);
      const code = String(otpInput?.value || '').trim();
      if (!/^\d{6}$/.test(code)) {
        showFormErrors(scope, { otp_code: ['OTP must be a 6-digit code.'] });
        return;
      }

      btn.disabled = true;
      const orig = btn.textContent;
      btn.textContent = 'Verifying...';

      try {
        const res = await fetch(REG_DATA.otpVerifyUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
          },
          body: JSON.stringify({ phone, otp_code: code }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
          showFormErrors(scope, data.errors || { otp_code: [data.message || 'OTP verification failed.'] });
          return;
        }
        otpVerified[prefix] = true;
        if (otpBox) otpBox.classList.remove('is-visible');
        if (verifiedPill) verifiedPill.classList.add('is-visible');
      } catch (e) {
        showFormErrors(scope, { otp_code: ['Network error verifying OTP.'] });
      } finally {
        btn.disabled = false;
        btn.textContent = orig;
      }
    });
  });

  // ------------------------------------------------------------------------
  // 5. Customer Registration Form
  // ------------------------------------------------------------------------
  const customerForm = document.getElementById('customer-form');
  const custLocateBtn = document.getElementById('cust-locate-btn');

  window.addEventListener('DOMContentLoaded', () => {
    if (window.jQuery && typeof window.jQuery.fn.select2 === 'function') {
      window.jQuery('#cust_city_id').select2({
        placeholder: '-- Select your city --',
        allowClear: true,
        width: '100%',
      });
    }
  });

  if (custLocateBtn) {
    custLocateBtn.addEventListener('click', () => {
      const line1 = document.getElementById('cust_address_line1');
      const latEl = document.getElementById('cust_latitude');
      const lngEl = document.getElementById('cust_longitude');
      if ('geolocation' in navigator) {
        navigator.geolocation.getCurrentPosition(
          (pos) => {
            if (latEl) latEl.value = pos.coords.latitude.toFixed(6);
            if (lngEl) lngEl.value = pos.coords.longitude.toFixed(6);
            if (line1 && !line1.value) line1.value = 'Current GPS Location Captured';
          },
          () => {
            if (line1 && !line1.value) line1.value = 'Indiranagar, 100 Feet Road';
          },
          { timeout: 3000 }
        );
      }
    });
  }

  if (customerForm) {
    customerForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearErrors(customerForm);

      const errors = {};
      const fullName = document.getElementById('cust_full_name').value.trim();
      const phone = normalizePhone(document.getElementById('cust_phone').value);
      const cityId = document.getElementById('cust_city_id').value;
      const pincode = document.getElementById('cust_pincode').value.trim();
      const address1 = document.getElementById('cust_address_line1').value.trim();
      const terms = document.getElementById('cust_terms').checked;

      if (fullName.length < 2) errors.full_name = ['Please enter your full name (min 2 characters).'];
      if (!/^[6-9][0-9]{9}$/.test(phone)) errors.phone = ['Enter a valid 10-digit Indian mobile number starting with 6-9.'];
      else if (OTP_ENABLED && !otpVerified.cust) errors.phone = ['Please verify your mobile number with OTP before registering.'];
      if (!cityId) errors.city_id = ['Please select your city.'];
      if (!/^\d{6}$/.test(pincode)) errors.pincode = ['Pincode must be exactly 6 digits.'];
      if (!address1) errors.address_line1 = ['Please enter your street / flat address.'];
      if (!terms) errors.terms = ['You must accept the Hunar Terms of Service.'];

      if (Object.keys(errors).length > 0) {
        showFormErrors(customerForm, errors);
        return;
      }

      const submitBtn = document.getElementById('cust-submit-btn');
      submitBtn.disabled = true;
      const origText = submitBtn.textContent;
      submitBtn.textContent = 'Creating Account...';

      try {
        const res = await fetch(customerForm.action, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
          body: new FormData(customerForm),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
          showFormErrors(customerForm, data.errors || { full_name: [data.message || 'Registration failed.'] });
          return;
        }
        window.location.href = data.redirect || '/dashboard';
      } catch (err) {
        showFormErrors(customerForm, { full_name: ['Network error during registration.'] });
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = origText;
      }
    });
  }

  // ------------------------------------------------------------------------
  // 6. Provider 6-Step Wizard
  // ------------------------------------------------------------------------
  const providerForm = document.getElementById('provider-form');
  if (!providerForm) return;

  let currentStep = 1;
  const TOTAL_STEPS = 6;
  const selectedCategoryIds = new Set();
  const selectedCityIds = new Set();
  const selectedWeekdays = new Set([1, 2, 3, 4, 5, 6]); // Mon-Sat default

  const progressFill = document.getElementById('wizard-progress-fill');
  const prevBtn = document.getElementById('wizard-prev-btn');
  const nextBtn = document.getElementById('wizard-next-btn');
  const submitBtn = document.getElementById('wizard-submit-btn');

  // Photo live preview
  const photoInput = document.getElementById('pro_photo');
  const photoPreview = document.getElementById('pro-photo-preview');
  if (photoInput && photoPreview) {
    photoInput.addEventListener('change', () => {
      const file = photoInput.files?.[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (ev) => {
        photoPreview.innerHTML = `<img src="${ev.target.result}" alt="Profile preview" style="width:100%;height:100%;object-fit:cover;" />`;
      };
      reader.readAsDataURL(file);
    });
  }

  // Step 2: Categories & Sub-services
  const catSearch = document.getElementById('pro-cat-search');
  const catChipsEl = document.getElementById('pro-category-chips');
  const selectedServicesContainer = document.getElementById('pro-selected-services-container');

  function renderCategoryChips(filter = '') {
    if (!catChipsEl) return;
    const q = filter.trim().toLowerCase();
    catChipsEl.innerHTML = REG_DATA.categories
      .filter((c) => c.name.toLowerCase().includes(q))
      .map((c) => {
        const active = selectedCategoryIds.has(c.id);
        return `<button type="button" class="chip-btn ${active ? 'is-selected' : ''}" data-cat-id="${c.id}">
          ${c.name}${c.requires_license ? ' (Licence)' : ''}
        </button>`;
      }).join('');
  }

  function renderSelectedServicesBoxes() {
    if (!selectedServicesContainer) return;
    const list = Array.from(selectedCategoryIds);
    selectedServicesContainer.innerHTML = list.map((catId, idx) => {
      const cat = REG_DATA.categories.find((c) => c.id === catId);
      if (!cat) return '';
      const subs = (cat.services || []).map((s) => `
        <label class="checkbox-row">
          <input type="checkbox" name="services[${idx}][sub_services][]" value="${s.id}" checked />
          <span>${s.name}</span>
        </label>
      `).join('');

      const licenseBlock = cat.requires_license ? `
        <div class="form-grid form-grid-2" style="margin-top:10px;">
          <div class="field">
            <label for="lic_num_${idx}">Licence / Registration Number <span class="req">*</span></label>
            <input id="lic_num_${idx}" name="services[${idx}][license_number]" type="text" class="input" required placeholder="e.g. MCI-REG-2021-8841" />
            <span class="field-error" data-error-for="services.${idx}.license_number"></span>
          </div>
          <div class="field">
            <label for="lic_file_${idx}">Upload Licence (PDF/JPG/PNG) <span class="req">*</span></label>
            <input id="lic_file_${idx}" name="services[${idx}][license_file]" type="file" accept=".pdf,image/jpeg,image/png" class="input" required />
            <span class="field-error" data-error-for="services.${idx}.license_file"></span>
          </div>
        </div>
      ` : '';

      return `
        <div class="subbox" data-cat-box="${cat.id}">
          <input type="hidden" name="services[${idx}][category_id]" value="${cat.id}" />
          <div style="font-weight:800;font-size:1rem;margin-bottom:8px;">${cat.name}</div>
          <div style="margin-bottom:10px;">
            <div style="font-size:0.8rem;font-weight:700;color:var(--text-muted);margin-bottom:4px;">Sub-services offered <span class="req">*</span></div>
            ${subs}
            <span class="field-error" data-error-for="services.${idx}.sub_services"></span>
          </div>
          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="exp_${idx}">Experience (months) <span class="req">*</span></label>
              <input id="exp_${idx}" name="services[${idx}][experience_months]" type="number" min="0" max="600" value="24" class="input" required />
              <span class="field-error" data-error-for="services.${idx}.experience_months"></span>
            </div>
            <div class="field">
              <label for="price_${idx}">Pricing Preference <span class="req">*</span></label>
              <select id="price_${idx}" name="services[${idx}][pricing_model]" class="select" required>
                <option value="fixed">Fixed Rate Card</option>
                <option value="hourly">Hourly Rate</option>
                <option value="quote">Quote on Inspection</option>
              </select>
            </div>
          </div>
          ${licenseBlock}
        </div>
      `;
    }).join('');
  }

  if (catChipsEl) {
    renderCategoryChips();
    catChipsEl.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-cat-id]');
      if (!btn) return;
      const id = Number(btn.dataset.catId);
      if (selectedCategoryIds.has(id)) selectedCategoryIds.delete(id);
      else selectedCategoryIds.add(id);
      renderCategoryChips(catSearch?.value || '');
      renderSelectedServicesBoxes();
      saveDraft();
    });
  }
  if (catSearch) {
    catSearch.addEventListener('input', (e) => renderCategoryChips(e.target.value));
  }

  // Step 3: Cities, Radius Slider & Pincodes
  const citySearch = document.getElementById('pro-city-search');
  const cityChipsEl = document.getElementById('pro-city-chips');
  const selectedAreasContainer = document.getElementById('pro-selected-areas-container');

  function renderCityChips(filter = '') {
    if (!cityChipsEl) return;
    const q = filter.trim().toLowerCase();
    const list = REG_DATA.cities.filter((c) => c.name.toLowerCase().includes(q)).slice(0, q ? 30 : 10);
    cityChipsEl.innerHTML = list.map((c) => {
      const active = selectedCityIds.has(c.id);
      return `<button type="button" class="chip-btn ${active ? 'is-selected' : ''}" data-city-id="${c.id}">${c.name}</button>`;
    }).join('');
  }

  function renderSelectedAreasBoxes() {
    if (!selectedAreasContainer) return;
    const list = Array.from(selectedCityIds);
    selectedAreasContainer.innerHTML = list.map((cityId, idx) => {
      const city = REG_DATA.cities.find((c) => c.id === cityId);
      if (!city) return '';
      return `
        <div class="subbox">
          <input type="hidden" name="areas[${idx}][city_id]" value="${city.id}" />
          <div style="font-weight:800;margin-bottom:8px;">${city.name} (${city.state})</div>
          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="radius_${idx}">Travel Radius: <strong id="radius_val_${idx}">15</strong> km</label>
              <input id="radius_${idx}" name="areas[${idx}][radius_km]" type="range" min="1" max="50" value="15" oninput="document.getElementById('radius_val_${idx}').textContent=this.value" />
            </div>
            <div class="field">
              <label for="pins_${idx}">Preferred Pincodes (comma separated, optional)</label>
              <input id="pins_${idx}" name="areas[${idx}][pincodes]" type="text" class="input" placeholder="e.g. 560038, 560001" />
              <span class="field-error" data-error-for="areas.${idx}.pincodes.0"></span>
            </div>
          </div>
        </div>
      `;
    }).join('');
  }

  if (cityChipsEl) {
    renderCityChips();
    cityChipsEl.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-city-id]');
      if (!btn) return;
      const id = Number(btn.dataset.cityId);
      if (selectedCityIds.has(id)) selectedCityIds.delete(id);
      else selectedCityIds.add(id);
      renderCityChips(citySearch?.value || '');
      renderSelectedAreasBoxes();
      saveDraft();
    });
  }
  if (citySearch) {
    citySearch.addEventListener('input', (e) => renderCityChips(e.target.value));
  }

  // Step 4: Weekly Availability
  const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  const weekdayChipsEl = document.getElementById('pro-weekday-chips');
  const availabilityRowsEl = document.getElementById('pro-availability-rows');
  const sameHoursBtn = document.getElementById('btn-same-hours');

  function renderWeekdayChips() {
    if (!weekdayChipsEl) return;
    weekdayChipsEl.innerHTML = WEEKDAYS.map((day, idx) => {
      const active = selectedWeekdays.has(idx);
      return `<button type="button" class="chip-btn ${active ? 'is-selected' : ''}" data-day="${idx}">${day}</button>`;
    }).join('');
  }

  function renderAvailabilityRows() {
    if (!availabilityRowsEl) return;
    const days = Array.from(selectedWeekdays).sort((a, b) => a - b);
    availabilityRowsEl.innerHTML = days.map((day, idx) => `
      <div class="subbox" style="margin-top:0;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <input type="hidden" name="availability[${idx}][weekday]" value="${day}" />
        <strong style="min-width:54px;">${WEEKDAYS[day]}</strong>
        <div style="display:flex;align-items:center;gap:8px;">
          <input type="time" name="availability[${idx}][start_time]" value="09:00" class="input js-start-time" style="width:130px;" required />
          <span>to</span>
          <input type="time" name="availability[${idx}][end_time]" value="19:00" class="input js-end-time" style="width:130px;" required />
        </div>
        <span class="field-error" data-error-for="availability.${idx}.end_time"></span>
      </div>
    `).join('');
  }

  if (weekdayChipsEl) {
    renderWeekdayChips();
    renderAvailabilityRows();
    weekdayChipsEl.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-day]');
      if (!btn) return;
      const day = Number(btn.dataset.day);
      if (selectedWeekdays.has(day)) selectedWeekdays.delete(day);
      else selectedWeekdays.add(day);
      renderWeekdayChips();
      renderAvailabilityRows();
      saveDraft();
    });
  }

  if (sameHoursBtn) {
    sameHoursBtn.addEventListener('click', () => {
      const firstStart = availabilityRowsEl?.querySelector('.js-start-time')?.value || '09:00';
      const firstEnd = availabilityRowsEl?.querySelector('.js-end-time')?.value || '19:00';
      availabilityRowsEl?.querySelectorAll('.js-start-time').forEach((el) => { el.value = firstStart; });
      availabilityRowsEl?.querySelectorAll('.js-end-time').forEach((el) => { el.value = firstEnd; });
    });
  }

  // Mask bank account number hint on blur
  const acctInput = document.getElementById('pro_account_number');
  const acctMaskHint = document.getElementById('pro-account-masked-hint');
  if (acctInput && acctMaskHint) {
    acctInput.addEventListener('blur', () => {
      const v = acctInput.value.replace(/\s+/g, '');
      acctMaskHint.textContent = v.length >= 4 ? `Masked: ${'X'.repeat(Math.max(0, v.length - 4))}${v.slice(-4)}` : '';
    });
  }

  // Save non-sensitive draft progress in localStorage (NEVER store OTP, ID numbers, or bank details)
  function saveDraft() {
    try {
      const draft = {
        full_name: document.getElementById('pro_full_name')?.value || '',
        email: document.getElementById('pro_email')?.value || '',
        dob: document.getElementById('pro_dob')?.value || '',
        gender: document.getElementById('pro_gender')?.value || '',
        categories: Array.from(selectedCategoryIds),
        cities: Array.from(selectedCityIds),
        weekdays: Array.from(selectedWeekdays),
      };
      localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
    } catch (e) {}
  }

  function validateStep(step) {
    clearErrors(providerForm);
    const errors = {};

    if (step === 1) {
      const name = document.getElementById('pro_full_name').value.trim();
      const phone = normalizePhone(document.getElementById('pro_phone').value);
      const dob = document.getElementById('pro_dob').value;
      const photo = document.getElementById('pro_photo').files?.length;

      if (name.length < 2) errors.full_name = ['Please enter your full name.'];
      if (!/^[6-9][0-9]{9}$/.test(phone)) errors.phone = ['Enter a valid 10-digit Indian mobile number.'];
      else if (OTP_ENABLED && !otpVerified.pro) errors.phone = ['Please verify your mobile number with OTP first.'];
      if (!dob) errors.dob = ['Date of birth is required (18+ years).'];
      if (!photo) errors.photo = ['Please upload a profile photo.'];
    } else if (step === 2) {
      if (selectedCategoryIds.size === 0) errors.services = ['Please select at least one service category.'];
    } else if (step === 3) {
      if (selectedCityIds.size === 0) errors.areas = ['Please select at least one service city.'];
    } else if (step === 4) {
      if (selectedWeekdays.size === 0) errors.availability = ['Please select at least one available day.'];
    } else if (step === 5) {
      const idType = document.getElementById('pro_id_type').value;
      const idNum = document.getElementById('pro_id_number').value.trim().toUpperCase();
      const idFile = document.getElementById('pro_id_file').files?.length;
      const acct = document.getElementById('pro_account_number').value.trim();
      const acctConf = document.getElementById('pro_account_number_confirmation').value.trim();
      const ifsc = document.getElementById('pro_ifsc').value.trim().toUpperCase();
      const upi = document.getElementById('pro_upi_id').value.trim();
      const consentBg = document.getElementById('pro_consent_bg').checked;
      const terms = document.getElementById('pro_terms').checked;

      if (!idNum) errors.id_number = ['Please enter your ID number.'];
      else if (idType === 'pan' && !/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(idNum)) {
        errors.id_number = ['Enter a valid 10-character PAN (e.g. ABCDE1234F).'];
      }
      if (!idFile) errors.id_file = ['Please upload your ID document.'];
      if (!acct && !upi) errors.upi_id = ['Provide either a Bank Account or a UPI ID.'];
      if (acct && acct !== acctConf) errors.account_number_confirmation = ['Account numbers do not match.'];
      if (acct && !/^[A-Z]{4}0[A-Z0-9]{6}$/.test(ifsc)) errors.ifsc = ['Enter a valid 11-character IFSC code.'];
      if (!consentBg) errors.consent_background_check = ['Background check consent is required.'];
      if (!terms) errors.terms = ['Partner terms must be accepted.'];
    }

    if (Object.keys(errors).length > 0) {
      showFormErrors(providerForm, errors);
      return false;
    }
    return true;
  }

  function renderReviewSummary() {
    const el = document.getElementById('pro-review-summary');
    if (!el) return;
    const catNames = Array.from(selectedCategoryIds)
      .map((id) => REG_DATA.categories.find((c) => c.id === id)?.name)
      .filter(Boolean)
      .join(', ');
    const cityNames = Array.from(selectedCityIds)
      .map((id) => REG_DATA.cities.find((c) => c.id === id)?.name)
      .filter(Boolean)
      .join(', ');

    el.innerHTML = `
      <div><strong>Name:</strong> ${document.getElementById('pro_full_name').value}</div>
      <div><strong>Mobile:</strong> +91 ${normalizePhone(document.getElementById('pro_phone').value)} ${OTP_ENABLED ? '(Verified)' : ''}</div>
      <div><strong>Service Categories:</strong> ${catNames || 'None'}</div>
      <div><strong>Service Cities:</strong> ${cityNames || 'None'}</div>
      <div><strong>Available Days:</strong> ${Array.from(selectedWeekdays).map((d) => WEEKDAYS[d]).join(', ')}</div>
      <div><strong>KYC Document:</strong> ${document.getElementById('pro_id_type').value.toUpperCase()}</div>
    `;
  }

  function updateWizardUI() {
    document.querySelectorAll('.wizard-step').forEach((el) => {
      el.classList.toggle('is-active', Number(el.dataset.step) === currentStep);
    });
    document.querySelectorAll('#wizard-step-labels span').forEach((el) => {
      el.classList.toggle('is-active', Number(el.dataset.label) === currentStep);
    });
    if (progressFill) progressFill.style.width = `${(currentStep / TOTAL_STEPS) * 100}%`;
    if (prevBtn) prevBtn.style.visibility = currentStep === 1 ? 'hidden' : 'visible';
    if (nextBtn) nextBtn.style.display = currentStep === TOTAL_STEPS ? 'none' : 'inline-flex';
    if (submitBtn) submitBtn.style.display = currentStep === TOTAL_STEPS ? 'inline-flex' : 'none';
    if (currentStep === 6) renderReviewSummary();
  }

  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      if (currentStep > 1) {
        currentStep -= 1;
        updateWizardUI();
      }
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      if (!validateStep(currentStep)) return;
      saveDraft();
      if (currentStep < TOTAL_STEPS) {
        currentStep += 1;
        updateWizardUI();
      }
    });
  }

  providerForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearErrors(providerForm);
    submitBtn.disabled = true;
    const origText = submitBtn.textContent;
    submitBtn.textContent = 'Submitting Application...';

    try {
      const res = await fetch(providerForm.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        body: new FormData(providerForm),
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        showFormErrors(providerForm, data.errors || { full_name: [data.message || 'Submission failed.'] });
        return;
      }

      try { localStorage.removeItem(DRAFT_KEY); } catch (err) {}
      providerForm.style.display = 'none';
      const successScreen = document.getElementById('provider-success-screen');
      const refBadge = document.getElementById('provider-ref-badge');
      if (refBadge) refBadge.textContent = `REF: ${data.reference_id || 'PRO-PENDING'}`;
      if (successScreen) successScreen.style.display = 'block';
    } catch (err) {
      showFormErrors(providerForm, { full_name: ['Network error while submitting application.'] });
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = origText;
    }
  });

  updateWizardUI();
})();

