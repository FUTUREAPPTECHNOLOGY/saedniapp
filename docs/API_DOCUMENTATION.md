# Saadny API V1 - Flutter Integration Guide

**Base URL:** `https://yourdomain.com/api/v1`
**Auth:** Bearer Token (Sanctum) - sent in `Authorization: Bearer {token}` header
**Response Format:** All responses follow `{ status, message, data }`
**Currency:** SAR (Saudi Riyal) - `1 = 1 SAR`, decimals supported (e.g. `99.50`)
**Language:** Send `Accept-Language: ar` or `Accept-Language: en` header, or `?lang=ar` query param

---

## 🔐 Idempotency (REQUIRED for Payment Endpoints)

The following endpoints **require** an `Idempotency-Key` header to prevent double-charging:
- `POST /subscription`
- `POST /subscription/complete-payment`
- `POST /subscription/retry-payment`
- `POST /subscription/renew`
- `POST /bookings`
- `POST /bookings/{id}/rental/return`

### How to use

**1. Generate a unique key per logical operation** (UUID v4 recommended, 8–128 chars):
```dart
import 'package:uuid/uuid.dart';
final idempotencyKey = const Uuid().v4();
```

**2. Send it in the header:**
```
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000
```

**3. Reuse the SAME key for retries** (network timeout, unclear response, etc):
- First call succeeds → response cached for 24 hours
- Retry with same key + same body → returns cached response (no new charge)
- Retry with same key + different body → 422 `idempotency_key_mismatch`

### Response codes

| Code | Meaning | What to do |
|---|---|---|
| 200/201 | Success | Proceed normally |
| 400 | Key missing or invalid format | Generate a proper UUID and retry |
| 409 | Same key is currently processing | Wait 2-5 seconds and poll GET endpoint instead |
| 422 | Key reused with different body | Bug in app — generate a NEW key for a new operation |

### Header on replayed responses

When you get a cached response, look for `Idempotent-Replayed: true` in response headers — this confirms no new charge was made.

### Rule of thumb for Flutter

- Generate a new UUID when the user **taps a payment button**
- Keep that UUID in memory/state until the operation completes or the user starts a new one
- On network failure / timeout → retry with the **same** UUID
- On user navigating back and re-entering → generate a **new** UUID

---

## Payment Flow (Important for Flutter)

```
1. Flutter calls API → response includes `payment_url`
2. Flutter opens `payment_url` in WebView (InAppWebView recommended)
3. User pays on MyFatoorah page
4. MyFatoorah redirects to callback URL → backend verifies + fulfills
5. Flutter listens for WebView URL change to detect callback/error URL
6. Flutter calls the relevant GET endpoint to refresh status
```

**WebView Detection URLs:**
- Success: contains `/api/v1/payment/callback`
- Error: contains `/api/v1/payment/error`

When Flutter detects either URL → close WebView → refresh the resource (subscription/booking/rental).

---

## 1. Authentication

### 1.1 Send OTP
```
POST /auth/otp/send
No Auth Required
Rate Limit: 5/min
```
**Body:**
```json
{
    "phone": "0512345678"
}
```
**Response:**
```json
{
    "status": true,
    "message": "تم إرسال رمز التحقق",
    "data": null
}
```

---

### 1.2 Verify OTP
```
POST /auth/otp/verify
No Auth Required
Rate Limit: 10/min
```
**Body:**
```json
{
    "phone": "0512345678",
    "code": "123456",
    "device_name": "Samsung Galaxy S24"
}
```
**Response:**
```json
{
    "status": true,
    "message": "تم التحقق بنجاح",
    "data": {
        "token": "1|abc123...",
        "user": {
            "id": 1,
            "name": null,
            "phone": "0512345678",
            "email": null
        },
        "is_new": true
    }
}
```
> Save `token` — use it in all subsequent requests as `Authorization: Bearer {token}`
> `is_new` = true means first time user (may want to show profile setup screen)

---

### 1.3 Logout
```
POST /logout
Auth Required
```

---

## 2. Profile

### 2.1 Get Profile
```
GET /profile
Auth Required
```

### 2.2 Update Profile
```
PUT /profile
Auth Required
```
**Body:**
```json
{
    "name": "Ahmed Mohammed",
    "email": "ahmed@example.com",
    "locale": "ar"
}
```

### 2.3 Change Password
```
PUT /change-password
Auth Required
```
**Body:**
```json
{
    "current_password": "OldPass123",
    "password": "NewPass456",
    "password_confirmation": "NewPass456"
}
```

### 2.4 Update FCM Token
```
PUT /fcm-token
Auth Required
```
**Body:**
```json
{
    "fcm_token": "firebase_token_here"
}
```
> Call this on every app launch and when FCM token refreshes.

---

## 3. Lookups (No Auth Required)

### 3.1 Get Manufacturing Origins
```
GET /lookups/origins
```
**Response:**
```json
{
    "data": [
        { "id": 1, "name": "American" },
        { "id": 2, "name": "German" },
        { "id": 3, "name": "Korean" },
        { "id": 4, "name": "Chinese" }
    ]
}
```

### 3.2 Get Brands by Origin
```
GET /lookups/brands?origin_id=1
```
**Response:**
```json
{
    "data": [
        { "id": 1, "name": "Ford", "origin_id": 1 },
        { "id": 2, "name": "Chevrolet", "origin_id": 1 }
    ]
}
```

### 3.3 Get Models by Brand
```
GET /lookups/models?brand_id=1
```
**Response:**
```json
{
    "data": [
        { "id": 1, "name": "F-150", "brand_id": 1 },
        { "id": 2, "name": "Explorer", "brand_id": 1 }
    ]
}
```

> **Flow:** User selects Origin → loads Brands → selects Brand → loads Models → selects Model

---

## 4. Subscription Plans (No Auth Required)

### 4.1 Get All Plans
```
GET /subscription-plans
```
**Response:**
```json
{
    "data": [
        {
            "id": 1,
            "name": "Agency Plan",
            "type": "agency",
            "base_price": 5000.00,
            "towing_price": 500.00,
            "rental_car_price": 800.00,
            "inspection_fee": 200.00,
            "description": "..."
        }
    ]
}
```
> `base_price` = subscription only
> `towing_price` = add-on for free towing
> `rental_car_price` = add-on for discounted rental
> `inspection_fee` = one-time fee for immediate activation (car inspection)

---

## 5. Vehicle (One per User)

### 5.1 Get Vehicle
```
GET /vehicle
Auth Required
```

### 5.2 Create Vehicle
```
POST /vehicle
Auth Required
```
**Body:**
```json
{
    "manufacturer_origin_id": 1,
    "car_brand_id": 1,
    "car_model_id": 1,
    "year": 2023,
    "vehicle_type": "sedan",
    "vin": "1G1ZT53806F109186",
    "color": "Black"
}
```
**Validation:**
| Field | Rules |
|---|---|
| manufacturer_origin_id | required, exists |
| car_brand_id | required, exists, must belong to origin |
| car_model_id | required, exists, must belong to brand |
| year | required, 1990 to current+1 |
| vehicle_type | required, one of: `sedan`, `suv`, `pickup`, `van`, `truck`, `minibus` |
| vin | nullable, max 17 chars, unique |
| color | nullable, string |

### 5.3 Update Vehicle
```
PUT /vehicle
Auth Required
```
Same body as create.

### 5.4 Delete Vehicle
```
DELETE /vehicle
Auth Required
```

---

## 6. Subscription

### 6.1 Get Current Subscription
```
GET /subscription
Auth Required
```
**Response:**
```json
{
    "data": {
        "id": 1,
        "status": "active",
        "activation_type": "immediate",
        "plan": { "id": 1, "name": "Agency", "type": "agency" },
        "includes_towing": true,
        "includes_rental_car": false,
        "total_price": 5500.00,
        "inspection_fee_paid": true,
        "starts_at": "2026-04-01",
        "activated_at": "2026-04-01",
        "expires_at": "2027-04-01",
        "next_step": null
    }
}
```

**Subscription Statuses:**
| Status | Meaning |
|---|---|
| `pending` | 90-day delayed — waiting for activation date |
| `pending_inspection` | Immediate — waiting for car inspection |
| `inspected` | Car inspected — waiting for full payment |
| `active` | Subscription is live |
| `expired` | Past expiry date |
| `cancelled` | User cancelled |

**`next_step` field** (helpful for Flutter UI):
| Value | Meaning |
|---|---|
| `null` | No action needed |
| `"inspection"` | User needs to visit center for inspection |
| `"payment"` | User needs to complete subscription payment |
| `"wait"` | Subscription activating in X days |
| `"renew"` | Subscription expiring soon |

---

### 6.2 Subscribe (Immediate Activation)
```
POST /subscription
Auth Required | Rate Limit: 5/min
```
**Body:**
```json
{
    "plan_id": 1,
    "activation_type": "immediate",
    "includes_towing": true,
    "includes_rental_car": false
}
```
**Response includes `payment_url`** (for inspection fee):
```json
{
    "data": {
        "subscription": { "id": 1, "status": "pending_inspection", "..." },
        "payment_url": "https://sa.myfatoorah.com/pay/..."
    }
}
```

**Immediate Flow:**
```
1. POST /subscription (activation_type=immediate)
   → payment_url for inspection_fee (200 SAR)
   → Open in WebView

2. User pays inspection fee
   → Status: pending_inspection

3. User visits maintenance center
   → Admin inspects car
   → Status: inspected

4. POST /subscription/complete-payment
   → payment_url for full subscription price
   → Open in WebView

5. User pays subscription
   → Status: active (subscription starts now, expires in 1 year)
```

---

### 6.3 Subscribe (90-Day Delayed)
```
POST /subscription
Auth Required | Rate Limit: 5/min
```
**Body:**
```json
{
    "plan_id": 1,
    "activation_type": "delayed",
    "includes_towing": true,
    "includes_rental_car": true
}
```

**Delayed Flow:**
```
1. POST /subscription (activation_type=delayed)
   → payment_url for full subscription price
   → Open in WebView

2. User pays full price
   → Status: pending (90-day waiting period)

3. After 90 days (automatic)
   → Status: active (expires 1 year from activation)
```

---

### 6.4 Complete Payment (After Inspection)
```
POST /subscription/complete-payment
Auth Required | Rate Limit: 5/min
```
> Only works when status = `inspected`

**Response:** `{ subscription, payment_url }`

---

### 6.5 Retry Payment
```
POST /subscription/retry-payment
Auth Required | Rate Limit: 5/min
```
> Use when user closed WebView without completing payment. Does NOT create a new subscription.

**Response:** `{ subscription, payment_url }`

---

### 6.6 Renew Subscription
```
POST /subscription/renew
Auth Required | Rate Limit: 5/min
```
**Body:**
```json
{
    "plan_id": 1,
    "includes_towing": true,
    "includes_rental_car": false
}
```
> `plan_id` is optional — omit to keep same plan.

**Response:** `{ subscription, payment_url }`

---

### 6.7 Cancel Subscription
```
DELETE /subscription
Auth Required
```
> Cancellable statuses: `pending`, `pending_inspection`, `inspected`, `active`

---

## 7. Bookings

### 7.1 Get Available Dates
```
GET /bookings/available-dates
Auth Required
```
**Response:**
```json
{
    "data": [
        { "date": "2026-04-25", "available": true, "remaining": 15 },
        { "date": "2026-04-26", "available": true, "remaining": 20 },
        { "date": "2026-04-27", "available": false, "remaining": 0 }
    ]
}
```
> Shows next 30 days. Max 20 bookings per day.

---

### 7.2 Create Booking
```
POST /bookings
Auth Required | Rate Limit: 10/min
```
**Body:**
```json
{
    "scheduled_date": "2026-04-25",
    "time_period": "morning",
    "towing_requested": true,
    "rental_car_requested": false,
    "pickup_location": "King Fahd Road, Riyadh",
    "notes": "Please call before arriving"
}
```

**Validation:**
| Field | Rules |
|---|---|
| scheduled_date | required, date, must be available |
| time_period | required, `morning` (9am-4pm) or `evening` (4pm-9pm) |
| towing_requested | required, boolean |
| rental_car_requested | required, boolean |
| pickup_location | required if towing_requested=true |
| notes | nullable, string |

**Towing Pricing:**
| Condition | Cost |
|---|---|
| Subscription includes towing (free uses left) | 0 SAR (no payment_url) |
| Subscription includes towing (no free uses) | 150 SAR |
| No towing in subscription | 300 SAR |

**Response (when towing costs money):**
```json
{
    "data": {
        "booking": { "id": 1, "status": "pending", "towing_cost": 150.00, "..." },
        "payment_url": "https://sa.myfatoorah.com/pay/..."
    }
}
```

**Response (when towing is free or not requested):**
```json
{
    "data": {
        "booking": { "id": 1, "status": "pending", "towing_cost": 0, "..." }
    }
}
```
> No `payment_url` when towing_cost = 0.

---

### 7.3 Get All Bookings
```
GET /bookings
Auth Required
```

### 7.4 Get Booking Details
```
GET /bookings/{id}
Auth Required
```

### 7.5 Cancel Booking
```
DELETE /bookings/{id}/cancel
Auth Required
```
> Only cancellable when status: `pending` or `confirmed`

**Booking Statuses:**
| Status | Meaning |
|---|---|
| `pending` | Waiting for confirmation |
| `confirmed` | Confirmed by admin |
| `in_progress` | Car is being serviced |
| `completed` | Service done |
| `cancelled` | Cancelled |

---

## 8. Car Rental

### 8.1 Get Rental Status
```
GET /bookings/{id}/rental
Auth Required
```
**Response:**
```json
{
    "data": {
        "id": 1,
        "status": "active",
        "daily_rate": 85.00,
        "started_at": "2026-04-25T10:00:00Z",
        "returned_at": null,
        "total_days": null,
        "total_amount": null
    }
}
```

### 8.2 Start Rental
```
POST /bookings/{id}/rental/start
Auth Required
```
> Booking must have `rental_car_requested=true`

**Daily Rate:**
| Condition | Rate |
|---|---|
| Subscription includes rental package | 85 SAR/day |
| No rental package | 130 SAR/day |

### 8.3 Return Car
```
POST /bookings/{id}/rental/return
Auth Required
```
> Calculates: `total_days = ceil(hours / 24)`, minimum 1 day
> `total_amount = total_days * daily_rate`

**Response:**
```json
{
    "data": {
        "rental": {
            "id": 1,
            "status": "returned",
            "total_days": 3,
            "total_amount": 255.00
        },
        "payment_url": "https://sa.myfatoorah.com/pay/..."
    }
}
```

---

## 9. Reports

### 9.1 Get All Reports
```
GET /reports
Auth Required
```

### 9.2 Get Report Details
```
GET /reports/{id}
Auth Required
```
**Response:**
```json
{
    "data": {
        "id": 1,
        "status": "sent",
        "booking": { "id": 1, "scheduled_date": "2026-04-25" },
        "items": [
            {
                "id": 1,
                "part_name": "Engine Oil",
                "description": "Full synthetic oil change",
                "cost": 150.00,
                "covered": true
            }
        ],
        "total_cost": 150.00,
        "covered_amount": 150.00,
        "user_pays": 0.00
    }
}
```

### 9.3 Respond to Report
```
POST /reports/{id}/respond
Auth Required | Rate Limit: 10/min
```

**Approve:**
```json
{
    "approved": true
}
```

**Reject:**
```json
{
    "approved": false,
    "rejection_reason": "Report is incomplete"
}
```

**Report Statuses:**
| Status | Meaning |
|---|---|
| `draft` | Admin is preparing |
| `sent` | Sent to user — awaiting response |
| `approved` | User approved |
| `rejected` | User rejected (with reason) |

---

## 10. Notifications (via FCM)

The app sends FCM push notifications for:

| Event | Title (AR) | When |
|---|---|---|
| Payment success | تم استلام الدفعة | After successful payment |
| Payment failed | فشلت عملية الدفع | After failed payment |
| Subscription activated | اشتراكك أصبح نشطاً | When subscription goes active |
| Subscription expiring | اشتراكك على وشك الانتهاء | 30 days before expiry |
| Inspection completed | تم فحص سيارتك بنجاح | After admin completes inspection |

**FCM Data Payload Structure:**
```json
{
    "type": "payment_success",
    "payment_id": "123",
    "purpose": "subscription"
}
```
> Use `type` field to navigate to the correct screen in Flutter.

---

## Error Response Format

```json
{
    "status": false,
    "message": "Validation error message",
    "errors": {
        "phone": ["The phone field is required."]
    }
}
```

**Common HTTP Status Codes:**
| Code | Meaning |
|---|---|
| 200 | Success |
| 201 | Created |
| 400 | Bad request / validation error |
| 401 | Unauthenticated (token invalid/missing) |
| 403 | Forbidden (no permission) |
| 404 | Not found |
| 422 | Validation failed |
| 429 | Too many requests (rate limited) |
| 500 | Server error |

---

## Postman Collection

Import `docs/Saadny_API_V1.postman_collection.json` into Postman for ready-to-use requests.

The collection auto-saves the auth token when you call Verify OTP or Login.
