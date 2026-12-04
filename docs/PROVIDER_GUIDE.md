# HunarApp — Service Provider Guide

This guide explains how professionals register on **HunarApp**, complete KYC verification, accept incoming job requests, start and complete bookings with OTP, and manage notifications.

---

## 1. Provider Registration & KYC
1. Visit `/register` and switch to the **Provider** tab.
2. Fill in your personal details (name, phone, email, date of birth — must be 18+, gender, profile photo) and verify your **OTP** (when enabled).
3. **Services & Experience**:
   - Select the service categories and sub-services you offer, your experience in months, and pricing model.
   - Upload a valid license file & license number for regulated categories (such as medical/clinical services).
4. **Service Areas**:
   - Choose your operating city, service radius (km), and serviceable 6-digit pincodes.
5. **KYC & Payout Details**:
   - Provide your PAN, bank account details, and IFSC code for verification and payouts.
6. After registration, an admin reviews your documents before your account is marked **Approved**.

---

## 2. Light & Dark Theme
- Use the **Light / Dark** theme toggle in the top navigation bar to switch between light and dark themes.

---

## 3. Viewing & Accepting Job Requests
- Go to **Job Requests** (`/provider/requests`) from the navigation bar.
- Incoming customer requests matching your services and city appear as offers.
- On a request, you can:
  - **Accept Request**: Assigns the booking to you (`accepted`). **First-accept wins** — all other providers' pending offers for that booking are automatically cancelled.
  - **Decline**: Rejects the offer without affecting other providers.
- *(Note: Provider accounts are dedicated to fulfilling jobs and cannot place customer bookings. Visiting `/book` or `/my-bookings` automatically redirects you to `/provider/requests`.)*

---

## 4. Starting & Completing a Service
Open the accepted booking's detail page (`/bookings/{id}`):
1. **Start Service**: When you arrive at the customer's location and begin work, click **Start Service**. The booking status changes from `accepted` to `in_progress`, and the customer is notified.
2. **Complete Service (OTP Verification)**:
   - Once the work is finished, ask the customer for their 4-digit **Completion OTP**.
   - Enter the OTP and click **Complete Service**.
   - The booking status changes to `completed`.
   - If the customer chose **Cash on Delivery (COD)**, collect the cash payment — completing the service marks the COD payment as **captured/paid**.

---

## 5. Notifications
- Click the **bell icon** or visit `/notifications` to view incoming job alerts, acceptance confirmations, completion confirmations, and customer cancellation notices.
- Clicking any booking notification takes you directly to that booking's detail page (`/bookings/{id}`).
- Use **Mark All as Read** to mark all notifications as read.

---

## 6. Profile Management
- Visit `/profile` to update your account details or password.
