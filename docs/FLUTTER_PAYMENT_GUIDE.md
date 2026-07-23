j# Saadny — Flutter Payment Integration Guide

## Overview

All payments use the **MyFatoorah Flutter SDK** (native checkout sheet — no WebView).

The backend returns a `session_id` → Flutter passes it to the SDK → SDK opens the payment sheet → MyFatoorah calls the backend callback automatically.

**Flutter never handles money or amounts directly. All prices are determined server-side.**

---

## How the SDK Works

```
1. Call API  →  get session_id
2. Pass session_id to MyFatoorah Flutter SDK
3. SDK opens native checkout sheet
4. User pays
5. MyFatoorah calls backend /payment/callback automatically
6. Backend fulfills the action + sends FCM push to user
7. Flutter listens to FCM or polls API to update UI
```

---

## Payment Types

There are **5 active payment types** in the system. Each has a different trigger and flow.

---

### 1. Inspection Fee (`inspection_fee`)

**When:** User subscribes with `activation_type: immediate`

**Trigger:** `POST /api/v1/subscriptions`

**Amount:** `plan.inspection_fee` (set server-side)

**Flow:**
```
POST /subscriptions (activation_type: immediate)
→ { subscription, session_id }

SDK opens checkout → User pays inspection fee

Backend callback:
  subscription.inspection_fee_paid = true
  status stays: pending_inspection

Admin inspects car in dashboard:
  ✅ Approve → sends FCM with session_id for subscription payment
  ❌ Reject  → sends FCM "inspection_rejected", subscription cancelled
```

**Response:**
```json
{
  "data": {
    "subscription": { "id": 1, "status": "pending_inspection", ... },
    "session_id": "SESSION_ID_HERE"
  }
}
```

**FCM after admin approves (inspection_completed):**
```json
{
  "type": "inspection_completed",
  "subscription_id": "1",
  "session_id": "NEW_SESSION_ID_FOR_SUBSCRIPTION_PAYMENT"
}
```
→ Flutter reads `session_id` from notification data and opens SDK directly.

**FCM after admin rejects (inspection_rejected):**
```json
{
  "type": "inspection_rejected",
  "subscription_id": "1",
  "reason": "السبب هنا أو null"
}
```
→ Flutter shows rejection message. User must create a new subscription.

---

### 2. Subscription Payment (`subscription`)

**When:** After admin approves inspection (IMMEDIATE flow) OR user retries

**Trigger A:** FCM notification `inspection_completed` contains `session_id` directly → open SDK
**Trigger B:** `POST /api/v1/subscriptions/{id}/complete-payment`
**Trigger C:** `POST /api/v1/subscriptions/{id}/retry-payment` (when status = `inspected`)

**Amount:** `subscription.total_price`

**Flow:**
```
FCM or API call → get session_id
SDK opens checkout → User pays

Backend callback:
  status: inspected → active
  FCM: "subscription_activated"
```

**Response (complete-payment / retry-payment):**
```json
{
  "data": {
    "subscription": { "id": 1, "status": "inspected", ... },
    "session_id": "SESSION_ID_HERE"
  }
}
```

---

### 3. Subscription Payment — DELAYED (`subscription`)

**When:** User subscribes with `activation_type: delayed`

**Trigger:** `POST /api/v1/subscriptions`

**Amount:** `subscription.total_price` (no inspection fee)

**Flow:**
```
POST /subscriptions (activation_type: delayed)
→ { subscription, session_id }

SDK opens checkout → User pays full price

Backend callback:
  status: pending → active immediately
  FCM: "subscription_activated"
```

**Note:** Despite the name "delayed", payment triggers immediate activation.

---

### 4. Renewal (`renewal`)

**When:** User renews an expired/active subscription

**Trigger:** `POST /api/v1/subscriptions/renew`

**Amount:** `subscription.total_price`

**Flow:**
```
POST /subscriptions/renew
→ { subscription, session_id }

SDK opens checkout → User pays

Backend callback:
  payment confirmed
  FCM: "payment_success"
```

---

### 5. Towing Payment (`booking_towing`)

**When:** User creates a booking with `towing_requested: true` and towing is NOT free

**Trigger:** `POST /api/v1/bookings`

**Towing pricing logic (server-side):**
| Condition | Cost | session_id returned? |
|-----------|------|----------------------|
| `subscription.hasFreeTowing()` | 0 | ❌ No |
| Subscriber, no free uses left | discounted price | ✅ Yes |
| No towing in subscription | full price | ✅ Yes |

**Flow:**
```
POST /bookings (towing_requested: true)
→ { booking, session_id? }   ← session_id only if cost > 0

If session_id present:
  SDK opens checkout → User pays towing fee
  Backend callback: booking.towing_paid = true
  FCM: "payment_success"

If no session_id:
  Towing is free — no payment needed
```

**Response when towing is paid:**
```json
{
  "data": {
    "booking": { ... },
    "session_id": "SESSION_ID_HERE"
  }
}
```

**Response when towing is free:**
```json
{
  "data": {
    "booking": { ... }
  }
}
```
→ Check if `session_id` exists before opening SDK.

---

### 6. Car Rental Payment (`rental`)

**When:** User returns the rental car

**Trigger:** `POST /api/v1/bookings/{id}/rental/return`

**Amount:** calculated server-side (`total_days × daily_rate`)

**Flow:**
```
POST /bookings/{id}/rental/return
→ { rental, session_id }

SDK opens checkout → User pays rental amount

Backend callback:
  rental.paid_at = now
  FCM: "rental_returned"
```

---

## Retry Payment

If user abandons the payment sheet, use:

**`POST /api/v1/subscriptions/{id}/retry-payment`**

Determines the correct amount and purpose automatically based on current status:

| Status | Pays | Purpose |
|--------|------|---------|
| `pending_inspection` | inspection_fee | `inspection_fee` |
| `inspected` | total_price | `subscription` |
| `pending` (delayed) | total_price | `subscription` |

**Response:**
```json
{
  "data": {
    "subscription": { ... },
    "session_id": "SESSION_ID_HERE",
    "reused": true,
    "paid": false
  }
}
```

- `reused: true` → same session reused (still valid)
- `paid: true` → already paid (no need to open SDK, update UI)

---

## FCM Notification Types Reference

| Type | When | Has session_id? |
|------|------|----------------|
| `inspection_completed` | Admin approved inspection | ✅ Yes → open SDK |
| `inspection_rejected` | Admin rejected inspection | ❌ No → show message |
| `subscription_activated` | Subscription is now active | ❌ No |
| `payment_success` | Any payment confirmed | ❌ No |
| `payment_failed` | Payment failed | ❌ No |
| `booking_created` | Booking created | ❌ No |
| `booking_confirmed` | Admin confirmed booking | ❌ No |
| `rental_returned` | Car returned, payment done | ❌ No |

---

## SDK Integration Checklist

```dart
// 1. Get session_id from API response or FCM notification data
final sessionId = response['session_id'];

// 2. Open MyFatoorah checkout
// (refer to MyFatoorah Flutter SDK docs for exact implementation)

// 3. On payment success → refresh subscription/booking from API
// Backend handles everything server-side via callback

// 4. Listen to FCM for status updates
// type: "subscription_activated" → navigate to active subscription screen
// type: "inspection_rejected"    → show rejection screen
// type: "inspection_completed"   → extract session_id and open SDK
```

---

## Important Notes

- **Never send `amount` in the request body** — all prices are server-side
- **Always include `Idempotency-Key` header** (UUID v4) on payment-initiating requests to prevent double-charging — reuse same key on retry
- **`session_id` has a TTL** (default 60 min) — if expired, call retry-payment to get a new one
- **`paid: true` in retry response** means payment already went through — skip SDK, update UI directly
- The backend callback and webhook handle all fulfillment — Flutter only needs to reflect the final state
