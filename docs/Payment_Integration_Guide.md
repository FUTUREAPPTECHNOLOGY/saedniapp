# Saadny Payment Integration Guide (API V1)

This guide provides technical details for integrating payment flows in the Flutter mobile application.

## 1. General Payment Flow

1. **Initiate**: The App calls a "Store" or "Action" endpoint.
2. **Response**: If payment is required, the API returns a `payment_url`.
3. **Redirect**: The App opens the `payment_url` in a Webview or external browser.
4. **Fulfillment**: Once the user pays, our backend receives a Webhook from MyFatoorah and updates the entity status automatically.
5. **Callback**: The App should listen for the redirect back to the app (defined in `payment/callback` or deep links) and then refresh the entity status from the API.

---

## 2. Authentication
All authenticated requests must include the Bearer token:
`Authorization: Bearer {token}`

---

## 3. Payment Scenarios

### A. Subscriptions (New Purchase)
**Endpoint:** `POST /api/v1/subscriptions`
**Payload:**
```json
{
  "vehicle_id": 1,
  "subscription_plan_id": 1,
  "activation_type": "immediate" // or "delayed"
}
```
**Response (Success):**
```json
{
  "status": "success",
  "data": {
    "subscription": { ... },
    "payment_url": "https://demo.myfatoorah.com/..."
  }
}
```

### B. Booking with Towing (نش)
**Endpoint:** `POST /api/v1/bookings`
**Note:** If `towing_requested` is true and there is a cost (not covered by plan), a `payment_url` is returned.
**Response (Success):**
```json
{
  "status": "success",
  "data": {
    "booking": { ... },
    "payment_url": "https://demo.myfatoorah.com/..."
  }
}
```

### C. Car Rental Return (إرجاع السيارة البديلة)
**Endpoint:** `POST /api/v1/bookings/{id}/rental/return`
**Note:** Used when the user returns the car and needs to pay the total rental amount.
**Response (Success):**
```json
{
  "status": "success",
  "data": {
    "rental": { ... },
    "payment_url": "https://demo.myfatoorah.com/..."
  }
}
```

### D. Renewing Subscription (تجديد الاشتراك)
**Endpoint:** `POST /api/v1/subscriptions/renew`
**Payload:**
```json
{
  "subscription_id": 1
}
```
**Response (Success):**
```json
{
  "status": "success",
  "data": {
    "subscription": { ... },
    "payment_url": "https://demo.myfatoorah.com/..."
  }
}
```

### E. Retry Payment (إعادة المحاولة)
If a payment link expired or failed, use this to get a fresh link:
**Endpoint:** `POST /api/v1/subscriptions/{id}/retry-payment`
**Response (Success):**
```json
{
  "status": "success",
  "data": {
    "payment_url": "https://demo.myfatoorah.com/..."
  }
}
```

---

## 4. Important Status Fields
When the user returns from payment, the App should re-fetch the entity and check these fields:

- **Subscription**: `status` (should become `active` for Delayed, or `pending_inspection` for Immediate).
- **Booking**: `towing_paid` (boolean) - `true` means payment confirmed.
- **Car Rental**: `status` - should become `paid`.

---

## 5. Callback URLs
- **Success Redirect:** `{base_url}/api/v1/payment/callback`
- **Error Redirect:** `{base_url}/api/v1/payment/error`
*The App can detect these URLs in the Webview to close it and return to the entity screen.*
