<div class="wizard-step is-active" data-step="1">
  <h3 style="font-size:1.25rem;margin-bottom:4px;">Step 1: Basic Details</h3>
  <p class="field-hint" style="margin-bottom:16px;">Tell us who you are and verify your mobile number.</p>

  <div class="form-grid">
    <div class="field">
      <label for="pro_full_name">Full Name <span class="req">*</span></label>
      <input id="pro_full_name" name="full_name" type="text" class="input" required placeholder="e.g. Vikram Verma" />
      <span class="field-error" data-error-for="full_name"></span>
    </div>

    <div class="field">
      <label for="pro_phone">Mobile Number (+91) <span class="req">*</span></label>
      <div class="otp-row">
        <input id="pro_phone" name="phone" type="tel" inputmode="numeric" maxlength="14" class="input" required placeholder="10-digit mobile" />
        @if ($otpEnabled ?? true)
          <button type="button" class="btn btn-saffron js-send-otp" data-prefix="pro">Send OTP</button>
        @endif
      </div>
      <span class="field-error" data-error-for="phone"></span>
      @if ($otpEnabled ?? true)
        <div id="pro-otp-box" class="otp-box">
          <label for="pro_otp_code" style="font-size:0.8rem;font-weight:700;">Enter 6-digit OTP</label>
          <div class="otp-row" style="margin-top:6px;">
            <input id="pro_otp_code" type="text" inputmode="numeric" maxlength="6" class="input" placeholder="123456" />
            <button type="button" class="btn btn-primary js-verify-otp" data-prefix="pro">Verify OTP</button>
          </div>
          <span class="field-error" data-error-for="otp_code"></span>
        </div>
        <div id="pro-otp-verified" class="otp-verified-pill">✓ Mobile number verified</div>
      @endif
    </div>

    <div class="form-grid form-grid-2">
      <div class="field">
        <label for="pro_email">Email (Optional)</label>
        <input id="pro_email" name="email" type="email" class="input" placeholder="pro@example.com" />
        <span class="field-error" data-error-for="email"></span>
      </div>

      <div class="field">
        <label for="pro_dob">Date of Birth (18+ required) <span class="req">*</span></label>
        <input id="pro_dob" name="dob" type="date" class="input" max="{{ now()->subYears(18)->format('Y-m-d') }}" required />
        <span class="field-error" data-error-for="dob"></span>
      </div>
    </div>

    <div class="form-grid form-grid-2">
      <div class="field">
        <label for="pro_gender">Gender (Optional)</label>
        <select id="pro_gender" name="gender" class="select">
          <option value="">-- Prefer not to say --</option>
          <option value="male">Male</option>
          <option value="female">Female</option>
          <option value="other">Other</option>
        </select>
        <span class="field-error" data-error-for="gender"></span>
      </div>

      <div class="field">
        <label for="pro_photo">Profile Photo (JPG/PNG, min 200x200) <span class="req">*</span></label>
        <div class="photo-preview-wrap">
          <div id="pro-photo-preview" class="photo-preview">Photo</div>
          <input id="pro_photo" name="photo" type="file" accept="image/jpeg,image/png" class="input" required />
        </div>
        <span class="field-error" data-error-for="photo"></span>
      </div>
    </div>
  </div>
</div>

