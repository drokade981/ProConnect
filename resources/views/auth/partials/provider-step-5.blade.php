<div class="wizard-step" data-step="5">
  <h3 style="font-size:1.25rem;margin-bottom:4px;">Step 5: Identity KYC &amp; Payout Details</h3>
  <p class="field-hint" style="margin-bottom:16px;">Your ID &amp; bank details are encrypted and stored in private storage for admin verification only.</p>

  <div class="form-grid">
    <div class="form-grid form-grid-2">
      <div class="field">
        <label for="pro_id_type">Government ID Type <span class="req">*</span></label>
        <select id="pro_id_type" name="id_type" class="select" required>
          <option value="aadhaar">Aadhaar Card (12 digits)</option>
          <option value="pan">PAN Card (e.g. ABCDE1234F)</option>
          <option value="driving_licence">Driving Licence</option>
          <option value="voter_id">Voter ID (EPIC)</option>
        </select>
        <span class="field-error" data-error-for="id_type"></span>
      </div>

      <div class="field">
        <label for="pro_id_number">ID Number <span class="req">*</span></label>
        <input id="pro_id_number" name="id_number" type="text" class="input" required placeholder="Enter ID number" />
        <span class="field-error" data-error-for="id_number"></span>
      </div>
    </div>

    <div class="field">
      <label for="pro_id_file">Upload ID Document (PDF/JPG/PNG, max 4MB) <span class="req">*</span></label>
      <input id="pro_id_file" name="id_file" type="file" accept=".pdf,image/jpeg,image/png" class="input" required />
      <span class="field-error" data-error-for="id_file"></span>
    </div>

    <div class="subbox">
      <h4 style="font-size:1rem;margin-bottom:10px;">Payout Account (Bank Details or UPI)</h4>
      <div class="form-grid form-grid-2">
        <div class="field">
          <label for="pro_account_holder">Account Holder Name</label>
          <input id="pro_account_holder" name="account_holder" type="text" class="input" placeholder="As per bank passbook" />
          <span class="field-error" data-error-for="account_holder"></span>
        </div>

        <div class="field">
          <label for="pro_ifsc">IFSC Code</label>
          <input id="pro_ifsc" name="ifsc" type="text" maxlength="11" class="input" placeholder="e.g. HDFC0001234" />
          <span class="field-error" data-error-for="ifsc"></span>
        </div>
      </div>

      <div class="form-grid form-grid-2" style="margin-top:12px;">
        <div class="field">
          <label for="pro_account_number">Bank Account Number</label>
          <input id="pro_account_number" name="account_number" type="text" inputmode="numeric" class="input" placeholder="9-18 digits" />
          <span id="pro-account-masked-hint" class="field-hint"></span>
          <span class="field-error" data-error-for="account_number"></span>
        </div>

        <div class="field">
          <label for="pro_account_number_confirmation">Confirm Account Number</label>
          <input id="pro_account_number_confirmation" name="account_number_confirmation" type="password" inputmode="numeric" class="input" placeholder="Re-enter account number" />
          <span class="field-error" data-error-for="account_number_confirmation"></span>
        </div>
      </div>

      <div class="field" style="margin-top:12px;">
        <label for="pro_upi_id">Or UPI ID (Required if Bank Account not provided)</label>
        <input id="pro_upi_id" name="upi_id" type="text" class="input" placeholder="e.g. vikram@okhdfcbank" />
        <span class="field-error" data-error-for="upi_id"></span>
      </div>
    </div>

    <div>
      <label class="checkbox-row">
        <input id="pro_consent_bg" name="consent_background_check" type="checkbox" value="1" required />
        <span>I consent to Hunar performing a background and KYC verification check. <span class="req">*</span></span>
      </label>
      <span class="field-error" data-error-for="consent_background_check"></span>

      <label class="checkbox-row">
        <input id="pro_terms" name="terms" type="checkbox" value="1" required />
        <span>I agree to the Hunar Partner Terms of Service and Payout Policy. <span class="req">*</span></span>
      </label>
      <span class="field-error" data-error-for="terms"></span>
    </div>
  </div>
</div>

