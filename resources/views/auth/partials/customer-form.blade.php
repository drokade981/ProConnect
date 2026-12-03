<form id="customer-form" method="POST" action="{{ route('register.customer') }}" novalidate>
  @csrf
  <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="sr-only" aria-hidden="true" />

  <div id="customer-error-summary" class="error-summary" tabindex="-1" role="alert" aria-live="assertive"></div>

  <div class="form-grid">
    <div class="field">
      <label for="cust_full_name">Full Name <span class="req">*</span></label>
      <input id="cust_full_name" name="full_name" type="text" class="input" required placeholder="e.g. Aarav Sharma" autocomplete="name" />
      <span class="field-error" data-error-for="full_name"></span>
    </div>

    <div class="field">
      <label for="cust_phone">Mobile Number (+91) <span class="req">*</span></label>
      <div class="otp-row">
        <input id="cust_phone" name="phone" type="tel" inputmode="numeric" maxlength="14" class="input" required placeholder="10-digit mobile (e.g. 9876543210)" />
        @if ($otpEnabled ?? true)
          <button type="button" class="btn btn-saffron js-send-otp" data-prefix="cust">Send OTP</button>
        @endif
      </div>
      <span class="field-error" data-error-for="phone"></span>
      @if ($otpEnabled ?? true)
        <div id="cust-otp-box" class="otp-box">
          <label for="cust_otp_code" style="font-size:0.8rem;font-weight:700;">Enter 6-digit OTP</label>
          <div class="otp-row" style="margin-top:6px;">
            <input id="cust_otp_code" type="text" inputmode="numeric" maxlength="6" class="input" placeholder="123456" />
            <button type="button" class="btn btn-primary js-verify-otp" data-prefix="cust">Verify OTP</button>
          </div>
          <span class="field-error" data-error-for="otp_code"></span>
        </div>
        <div id="cust-otp-verified" class="otp-verified-pill">✓ Mobile number verified</div>
      @endif
    </div>

    <div class="form-grid form-grid-2">
      <div class="field">
        <label for="cust_email">Email (Optional)</label>
        <input id="cust_email" name="email" type="email" class="input" placeholder="you@example.com" autocomplete="email" />
        <span class="field-error" data-error-for="email"></span>
      </div>

      <div class="field">
        <label for="cust_language">Preferred Language <span class="req">*</span></label>
        <select id="cust_language" name="language" class="select" required>
          <option value="en">English</option>
          <option value="hi">हिन्दी (Hindi)</option>
          <option value="mr">मराठी (Marathi)</option>
          <option value="gu">ગુજરાતી (Gujarati)</option>
          <option value="ta">தமிழ் (Tamil)</option>
          <option value="te">తెలుగు (Telugu)</option>
          <option value="bn">বাংলা (Bengali)</option>
        </select>
        <span class="field-error" data-error-for="language"></span>
      </div>
    </div>

    <div class="form-grid form-grid-2">
      <div class="field">
        <label for="cust_city_id">City <span class="req">*</span></label>
        <select id="cust_city_id" name="city_id" class="select" required>
          <option value="">-- Select your city --</option>
          @foreach ($cities as $city)
            <option value="{{ $city->id }}">{{ $city->name }} ({{ $city->state }})</option>
          @endforeach
        </select>
        <span class="field-error" data-error-for="city_id"></span>
      </div>

      <div class="field">
        <label for="cust_pincode">Pincode <span class="req">*</span></label>
        <input id="cust_pincode" name="pincode" type="text" inputmode="numeric" maxlength="6" class="input" required placeholder="6-digit pincode (e.g. 560038)" />
        <span class="field-error" data-error-for="pincode"></span>
      </div>
    </div>

    <div class="field">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
        <label for="cust_address_line1">House / Flat / Street Address <span class="req">*</span></label>
        <button type="button" id="cust-locate-btn" class="btn btn-outline" style="min-height:36px;padding:4px 12px;font-size:0.78rem;">Use my current location</button>
      </div>
      <input id="cust_address_line1" name="address_line1" type="text" class="input" required placeholder="Flat 402, Sunshine Heights, Indiranagar" />
      <span class="field-error" data-error-for="address_line1"></span>
    </div>

    <div class="form-grid form-grid-2">
      <div class="field">
        <label for="cust_address_line2">Area / Locality (Optional)</label>
        <input id="cust_address_line2" name="address_line2" type="text" class="input" placeholder="100 Feet Road" />
      </div>
      <div class="field">
        <label for="cust_landmark">Landmark (Optional)</label>
        <input id="cust_landmark" name="landmark" type="text" class="input" placeholder="Near Metro Station" />
      </div>
    </div>

    <input type="hidden" id="cust_latitude" name="latitude" value="" />
    <input type="hidden" id="cust_longitude" name="longitude" value="" />

    <div class="field">
      <label for="cust_referral_code">Referral Code (Optional)</label>
      <input id="cust_referral_code" name="referral_code" type="text" value="{{ $referralCode ?? '' }}" class="input" placeholder="e.g. HNRABC123" />
      <span class="field-error" data-error-for="referral_code"></span>
    </div>

    <div>
      <label class="checkbox-row">
        <input id="cust_terms" name="terms" type="checkbox" value="1" required />
        <span>I agree to the Hunar Terms of Service and Privacy Policy. <span class="req">*</span></span>
      </label>
      <span class="field-error" data-error-for="terms"></span>
    </div>

    <button type="submit" id="cust-submit-btn" class="btn btn-primary" style="width:100%;">
      Create Customer Account &rarr;
    </button>
  </div>
</form>

