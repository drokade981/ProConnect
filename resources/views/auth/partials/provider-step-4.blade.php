<div class="wizard-step" data-step="4">
  <h3 style="font-size:1.25rem;margin-bottom:4px;">Step 4: Weekly Availability</h3>
  <p class="field-hint" style="margin-bottom:14px;">Select the days you are available to accept bookings.</p>

  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
    <div id="pro-weekday-chips" class="chips-wrap" role="group" aria-label="Weekdays"></div>
    <button type="button" id="btn-same-hours" class="btn btn-outline" style="min-height:38px;padding:6px 12px;font-size:0.8rem;">
      Same hours for all selected days
    </button>
  </div>
  <span class="field-error" data-error-for="availability"></span>

  <div id="pro-availability-rows" class="form-grid" style="margin-top:12px;"></div>

  <div class="subbox" style="margin-top:18px;">
    <label class="checkbox-row">
      <input type="checkbox" name="emergency_available" id="pro_emergency" value="1" />
      <span><strong>Accept emergency / same-hour calls</strong> (higher priority dispatch)</span>
    </label>
    <label class="checkbox-row">
      <input type="checkbox" name="travel_other_cities" id="pro_travel" value="1" />
      <span><strong>Willing to travel to nearby cities</strong> for large projects</span>
    </label>
  </div>
</div>

