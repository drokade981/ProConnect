# HunarApp — Customer (User) Guide

Welcome to **HunarApp**! This guide explains how customers can register, search and book home/professional services, track or cancel bookings, earn referral credits, and manage notifications.

---

## 1. Registration & Login
- **Register**: Visit `/register` and select the **Customer** tab.
  - Enter your full name, phone number, email, city, pincode, and address.
  - Complete **OTP verification** (if enabled by the platform admin).
  - *(Optional)* If a friend shared a referral link (`/register?ref=CODE`), the referral code is automatically pre-filled.
- **Login**: Visit `/login` to sign in to your account.

---

## 2. Light & Dark Theme
- Use the **Light / Dark** theme toggle button in the top navigation bar to switch between light and dark mode at any time. Your preference is saved across pages.

---

## 3. Searching & Booking a Service
1. Go to **Book Service** (`/book`) from the navigation bar.
2. **Search & Filter**: Use the search bar (e.g., *plumber, AC repair, salon*) or select a category to filter available services.
3. **Select a Service & View Charges**:
   - Click any service card to select it.
   - The **Booking Summary & Charges** panel on the right immediately shows:
     - **Service Charge** (based on selected quantity and city)
     - **GST (18%)**
     - **Referral Credits Discount** (if you have credits and check **Redeem referral credits**)
     - **Total Payable**
4. **Schedule, Address & Payment**:
   - Choose your **Quantity**, **Scheduled Date & Time**, and either a saved address or enter a new address.
   - Select a **Payment Method**:
     - **Pay Online** (`UPI / Card / Netbanking / Wallet`): Payment is captured immediately when placing the booking.
     - **Cash on Delivery (COD)**: Pay cash directly to the professional after the service is completed.
5. Click **Confirm Booking & Notify Pros** to dispatch your request to nearby verified professionals.

---

## 4. Tracking Bookings & Completion OTP
- Go to **My Bookings** (`/my-bookings`) to see all your bookings, current status (`searching`, `accepted`, `in_progress`, `completed`, `cancelled`), payment status, and assigned professional.
- Click **View Details** on any booking to open `/bookings/{id}` with full breakdown, status history, and professional contact info.
- **Completion OTP**: For active bookings, a 4-digit **Completion OTP** is displayed. Share this OTP with the professional only after the work is completed so they can mark the job as finished.

---

## 5. Cancelling a Booking
- You can cancel a booking from **My Bookings** (`/my-bookings`) or the **Booking Details** page (`/bookings/{id}`) **only if**:
  - No provider has accepted the request yet (`searching`), **or**
  - A provider accepted (`accepted`) but has **not started** the service yet.
- Once the provider starts the service (`in_progress`) or completes it (`completed`), cancellation is disabled.
- When you cancel an eligible booking:
  - Any **Online payment** is automatically marked as **refunded**.
  - Any **redeemed referral credits** used on that booking are automatically credited back to your wallet.

---

## 6. Notifications
- Click the **bell icon** or go to `/notifications` to view real-time updates (booking placed, provider accepted, service started, service completed, booking cancelled, referral bonus earned).
- Clicking any booking notification redirects you straight to that booking's detail page (`/bookings/{id}`).
- Use **Mark All as Read** to clear unread indicators.

---

## 7. Refer & Earn (Credit Points)
- Open **Refer & Earn** (`/referrals`) from the navigation bar.
- Copy and share your personal referral link (`/register?ref=YOUR_CODE`).
- When a new user registers using your link, you earn **50 credit points** (or the current bonus configured by admin).
- You can redeem credits on future bookings (`1 credit = ₹1 discount`), up to the per-booking maximum limit set by the admin (default `10` credits per booking).

---

## 8. Profile Management
- Visit `/profile` to update your personal information, password, or manage your account.
