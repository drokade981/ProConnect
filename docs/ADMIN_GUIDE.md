# HunarApp — Admin Panel Guide

This guide covers how administrators and support staff use the **HunarApp Admin Console** (`/admin`) to manage users, providers/KYC, service catalog & pricing, cities, banners, bookings, support tickets, and platform settings.

---

## 1. Accessing the Admin Console
- Sign in with an account that has the `admin` (or `support`) role.
- Click **Admin Console** in the navigation bar or visit `/admin`.
- Non-admin users are blocked (`403 Forbidden`).

---

## 2. Executive Dashboard (`/admin`)
The dashboard displays platform KPIs, pending verification items, and global platform controls:
- **OTP Verification Toggle**: Enable or disable OTP verification during customer/provider registration (`POST /admin/settings/otp/toggle`).
- **Referral & Credit Program Limits** (`POST /admin/settings/referral`):
  - **Max Credits Per Service Request**: Increase or decrease the maximum referral credits a customer can redeem on a single booking (default: `10`).
  - **Referral Sign-Up Bonus (Points)**: Configure how many credit points a referrer earns when a referred user registers (default: `50`).

---

## 3. Users & Account Management (`/admin/users`)
- Browse and search all registered users (customers, providers, staff).
- Click a user to view their profile and activity (`/admin/users/{id}`).
- **Block / Unblock** accounts (`toggle-block`), **change user roles** (`update-role`), or **delete** accounts.

---

## 4. Providers & KYC Verification (`/admin/providers`)
- View all service providers and filter by verification status (`/admin/providers`).
- Open a provider's detail page (`/admin/providers/{id}`) to:
  - View and download uploaded KYC/license documents.
  - **Approve or Reject** individual documents (`verify-doc`).
  - Update the provider's overall verification status (`update-status`).

---

## 5. Services Catalog & Pricing (`/admin/services`)
- **Categories**:
  - Add new service categories (`storeCategory`).
  - Toggle category active/inactive status (`toggleCategory`).
- **Services**:
  - Add new services under categories (`storeService`).
  - Toggle service active/inactive status (`toggleService`). *(Note: A service cannot be activated while its parent category is inactive.)*
  - **Edit Price**: Click the **edit icon** next to a service's price to unlock the price input, enter the new base price, and save (`updatePrice`). Saving a price or toggling a service automatically clears the Redis service cache so customers immediately see updated prices.

---

## 6. Cities & Spotlight Banners
- **Cities (`/admin/cities`)**: Add new serviceable cities and toggle cities active/inactive.
- **Spotlight Banners (`/admin/banners`)**: Create promotional banners for the landing page, toggle visibility, or delete banners.

---

## 7. Bookings & Dispatch (`/admin/bookings`)
- Monitor all customer bookings across the platform, inspect payment/assignment status, and manually update a booking's status when needed (`POST /admin/bookings/{id}/status`).

---

## 8. Support Tickets & Disputes (`/admin/tickets`)
- Review customer/provider support tickets and disputes, update ticket status, and record resolution notes (`POST /admin/tickets/{id}`).
