@extends('layouts.auth', ['title' => 'Register - Hunar (हुनर)'])

@section('content')
  <div>
    <h2 style="font-size:1.7rem;margin-bottom:4px;">Create your Hunar account</h2>
    <p class="field-hint">Choose how you would like to join India's doorstep services marketplace.</p>

    @include('auth.partials.role-selector')

    <!-- CUSTOMER SINGLE-STEP FORM -->
    <div id="customer-section">
      @include('auth.partials.customer-form')
    </div>

    <!-- PROVIDER 6-STEP WIZARD -->
    <div id="provider-section" style="display:none;">
      <form id="provider-form" method="POST" action="{{ route('register.provider') }}" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="sr-only" aria-hidden="true" />

        <div id="provider-error-summary" class="error-summary" tabindex="-1" role="alert" aria-live="assertive"></div>

        <!-- Wizard Progress Bar -->
        <div class="wizard-progress" aria-live="polite">
          <div class="progress-track">
            <div id="wizard-progress-fill" class="progress-fill"></div>
          </div>
          <div class="step-labels" id="wizard-step-labels">
            <span class="is-active" data-label="1">1. Basics</span>
            <span data-label="2">2. Services</span>
            <span data-label="3">3. Cities</span>
            <span data-label="4">4. Hours</span>
            <span data-label="5">5. KYC</span>
            <span data-label="6">6. Review</span>
          </div>
        </div>

        @include('auth.partials.provider-step-1')
        @include('auth.partials.provider-step-2')
        @include('auth.partials.provider-step-3')
        @include('auth.partials.provider-step-4')
        @include('auth.partials.provider-step-5')
        @include('auth.partials.provider-step-6')

        <div class="wizard-nav">
          <button type="button" id="wizard-prev-btn" class="btn btn-outline" style="visibility:hidden;">&larr; Previous</button>
          <button type="button" id="wizard-next-btn" class="btn btn-saffron">Next Step &rarr;</button>
          <button type="submit" id="wizard-submit-btn" class="btn btn-primary" style="display:none;">Submit Application &rarr;</button>
        </div>
      </form>

      <!-- Success Screen -->
      <div id="provider-success-screen" class="success-screen" style="display:none;" role="status" aria-live="polite">
        <div style="font-size:2.5rem;color:var(--success);">✓</div>
        <h3 style="font-size:1.6rem;margin-top:8px;">Application Submitted!</h3>
        <p style="color:var(--text-secondary);margin-top:8px;">
          Your Hunar partner profile is now <strong>pending KYC verification</strong>. You will be notified once our team approves your documents.
        </p>
        <div id="provider-ref-badge" class="ref-badge">REF: PRO-000000</div>
        <div style="margin-top:16px;">
          <a href="{{ url('/') }}" class="btn btn-primary">Back to Hunar Home</a>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  window.__HUNAR_REG_DATA__ = {
    cities: @json($cities),
    categories: @json($categories),
    otpEnabled: @json($otpEnabled ?? true),
    otpSendUrl: "{{ route('otp.send') }}",
    otpVerifyUrl: "{{ route('otp.verify') }}"
  };
</script>
<script src="{{ asset('js/hunar-register.js') }}"></script>
@endpush
