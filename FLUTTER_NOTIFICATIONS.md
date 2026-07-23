# FCM Push Notification Handling Guide

All FCM messages from this backend send a **data-only payload** (no notification payload).
Flutter must handle them via `FirebaseMessaging.onMessage`, `onMessageOpenedApp`, and `getInitialMessage`.

Every message has a `type` field in `data`. Use it to route the user to the correct screen.

---

## Notification Types & Navigation

### 1. `subscription_activated`
**When:** Subscription becomes active (after payment or after inspection).

**Data:**
```json
{
  "type": "subscription_activated",
  "subscription_id": "1",
  "vehicle_id": "1"
}
```

**Action:** Navigate to subscription details screen.
```
GET /api/v1/subscriptions/{subscription_id}
```

---

### 2. `inspection_completed`
**When:** Admin marks vehicle inspection as complete — user must now pay to activate subscription.

**Data:**
```json
{
  "type": "inspection_completed",
  "subscription_id": "1",
  "vehicle_id": "1"
}
```

**Action:** Navigate to subscription details and trigger payment.
```
GET  /api/v1/subscriptions/{subscription_id}
POST /api/v1/subscriptions/{subscription_id}/complete-payment   ← requires Idempotency-Key
```
Response includes `payment_url` — open in WebView.

---

### 3. `subscription_expiry_warning`
**When:** Subscription expires within 30 days (sent by scheduled job).

**Data:**
```json
{
  "type": "subscription_expiry_warning",
  "subscription_id": "1",
  "vehicle_id": "1",
  "days_left": "12"
}
```

**Action:** Show renewal prompt and navigate.
```
GET  /api/v1/subscriptions/{subscription_id}
POST /api/v1/subscriptions/renew   ← requires Idempotency-Key
```

---

### 4. `payment_success`
**When:** Payment confirmed by MyFatoorah gateway.

**Data:**
```json
{
  "type": "payment_success",
  "payment_id": "5",
  "purpose": "subscription",
  "payable_id": "1",
  "payable_type": "UserSubscription"
}
```

**Possible `purpose` values:**
| purpose | meaning |
|---------|---------|
| `subscription` | Subscription payment |
| `renewal` | Subscription renewal |
| `inspection_fee` | Inspection fee |
| `booking_towing` | Towing service fee |
| `rental` | Car rental payment |
| `repair_cost` | Maintenance report payment |

**Routing by `payable_type`:**
| payable_type | Navigate to |
|---|---|
| `UserSubscription` | `GET /api/v1/subscriptions/{payable_id}` |
| `Booking` | `GET /api/v1/bookings/{payable_id}` |
| `CarRental` | `GET /api/v1/bookings/{booking_id}/rental` — fetch booking first |
| `Report` | `GET /api/v1/reports/{payable_id}` |

---

### 5. `payment_failed`
**When:** Payment failed or was cancelled at the gateway.

**Data:**
```json
{
  "type": "payment_failed",
  "payment_id": "5",
  "purpose": "subscription",
  "payable_id": "1",
  "payable_type": "UserSubscription"
}
```

**Action:** Show failure message and offer retry based on `payable_type`:

| payable_type | Retry endpoint |
|---|---|
| `UserSubscription` | `POST /api/v1/subscriptions/{payable_id}/retry-payment` |
| `Booking` | `POST /api/v1/bookings/{payable_id}/retry-towing-payment` |
| `CarRental` | `POST /api/v1/bookings/{booking_id}/rental/return` |
| `Report` | `POST /api/v1/reports/{payable_id}/respond` with `{ "approved": true }` |

All retry endpoints require `Idempotency-Key` header.

---

### 6. `report_sent`
**When:** Admin sends a maintenance report to the user.

**Data:**
```json
{
  "type": "report_sent",
  "report_id": "3",
  "amount": "500.00",
  "has_payment": "1"
}
```

**Action:** Navigate to report details screen.
```
GET /api/v1/reports/{report_id}
```

If `has_payment == "1"`: show approve/reject buttons.
- Approve → `POST /api/v1/reports/{report_id}/respond` with `{ "approved": true }` → response contains `payment_url`
- Reject  → `POST /api/v1/reports/{report_id}/respond` with `{ "approved": false, "rejection_reason": "..." }`

Both require `Idempotency-Key` header.

---

## Flutter Handler Example

```dart
void setupFCMHandlers() {
  // Foreground
  FirebaseMessaging.onMessage.listen(_handleMessage);

  // Background tap
  FirebaseMessaging.onMessageOpenedApp.listen(_handleMessage);

  // App launched from notification
  FirebaseMessaging.instance.getInitialMessage().then((message) {
    if (message != null) _handleMessage(message);
  });
}

void _handleMessage(RemoteMessage message) {
  final data = message.data;
  final type = data['type'];

  switch (type) {
    case 'subscription_activated':
    case 'inspection_completed':
    case 'subscription_expiry_warning':
      navigateTo('/subscriptions/${data['subscription_id']}');
      break;

    case 'payment_success':
    case 'payment_failed':
      _routeByPayable(data['payable_type'], data['payable_id']);
      break;

    case 'report_sent':
      navigateTo('/reports/${data['report_id']}');
      break;
  }
}

void _routeByPayable(String payableType, String payableId) {
  switch (payableType) {
    case 'UserSubscription':
      navigateTo('/subscriptions/$payableId');
      break;
    case 'Booking':
      navigateTo('/bookings/$payableId');
      break;
    case 'CarRental':
      navigateTo('/bookings/$payableId/rental');
      break;
    case 'Report':
      navigateTo('/reports/$payableId');
      break;
  }
}
```

---

## Important Notes

1. **All data values are strings** — cast as needed (`int.parse(data['days_left'])`).
2. **All mutating requests require** `Idempotency-Key: <uuid>` header.
3. **Payment flow:** Always open `payment_url` in a WebView or in-app browser. After the user returns, refresh the relevant screen — the webhook updates state automatically.
4. **FCM token registration:** Send the token after login and whenever it refreshes:
```
PUT /api/v1/fcm-token
Body: { "fcm_token": "..." }
```
