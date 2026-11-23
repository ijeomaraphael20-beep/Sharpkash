# AfriPay API Reference

**Version**: v1  
**Base URL**: `https://api.afripay.com/api/v1`  
**Content-Type**: `application/json`  
**Authentication**: Bearer Token (`Authorization: Bearer {token}`)

---

## Standard Response Envelope

All responses follow this structure:

```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... },
  "meta": {
    "pagination": { "current_page": 1, "per_page": 15, "total": 100, "last_page": 7 }
  }
}
```

**Error responses**:
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

---

## HTTP Status Codes

| Code | Meaning |
|---|---|
| 200 | OK |
| 201 | Created |
| 204 | No Content (delete success) |
| 400 | Bad Request |
| 401 | Unauthenticated |
| 403 | Forbidden (insufficient permissions) |
| 404 | Not Found |
| 409 | Conflict (duplicate/idempotency) |
| 422 | Unprocessable Entity (validation errors) |
| 429 | Too Many Requests (rate limited) |
| 500 | Internal Server Error |

---

## Rate Limiting

| Endpoint Group | Limit |
|---|---|
| Auth endpoints | 10 requests/minute per IP |
| General API | 60 requests/minute per token |
| Payment endpoints | 20 requests/minute per token |
| Admin endpoints | 120 requests/minute per token |

Exceeded limit returns `429` with header `Retry-After: {seconds}`.

---

## 1. Authentication

### Register

`POST /auth/register`

**Request**:
```json
{
  "first_name": "Amara",
  "last_name": "Okafor",
  "email": "amara@example.com",
  "phone": "+2348012345678",
  "password": "SecureP@ss123",
  "password_confirmation": "SecureP@ss123",
  "country": "NG",
  "referral_code": "FRIEND123"
}
```

**Response** `201`:
```json
{
  "success": true,
  "message": "Registration successful. Please verify your email.",
  "data": {
    "user": {
      "id": "usr_01HXK2M3N4P5Q6R7S8T9U0V1W2",
      "first_name": "Amara",
      "last_name": "Okafor",
      "email": "amara@example.com",
      "phone": "+2348012345678",
      "country": "NG",
      "email_verified_at": null,
      "kyc_level": 0,
      "created_at": "2024-01-15T10:30:00Z"
    },
    "token": "2|AbCdEfGhIjKlMnOpQrStUvWxYz..."
  }
}
```

**Validation Rules**:
- `first_name`, `last_name`: required, string, max 100
- `email`: required, valid email, unique
- `phone`: required, valid E.164 format, unique
- `password`: min 8 chars, must contain uppercase, lowercase, number, symbol
- `country`: required, one of: NG, GH, KE, ZA, UG, TZ, RW
- `referral_code`: optional, must exist if provided

---

### Login

`POST /auth/login`

**Request**:
```json
{
  "email": "amara@example.com",
  "password": "SecureP@ss123",
  "device_name": "iPhone 15 Pro"
}
```

**Response** `200`:
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": "usr_01HXK2M3N4P5Q6R7S8T9U0V1W2",
      "first_name": "Amara",
      "last_name": "Okafor",
      "email": "amara@example.com",
      "phone": "+2348012345678",
      "country": "NG",
      "email_verified_at": "2024-01-15T10:35:00Z",
      "kyc_level": 1,
      "roles": ["user"],
      "created_at": "2024-01-15T10:30:00Z"
    },
    "token": "3|XyZaBcDeFgHiJkLmNoPqRsTuVwX..."
  }
}
```

**Errors**:
- `401`: Invalid credentials
- `403`: Account suspended

---

### Logout

`POST /auth/logout`  
🔒 Requires authentication

**Response** `200`:
```json
{ "success": true, "message": "Logged out successfully" }
```

---

### Send Email Verification

`POST /auth/email/send-verification`  
🔒 Requires authentication

**Response** `200`:
```json
{ "success": true, "message": "Verification email sent" }
```

---

### Verify Email

`POST /auth/email/verify`

**Request**:
```json
{
  "email": "amara@example.com",
  "token": "abc123def456"
}
```

**Response** `200`:
```json
{ "success": true, "message": "Email verified successfully" }
```

---

### Forgot Password

`POST /auth/forgot-password`

**Request**:
```json
{ "email": "amara@example.com" }
```

**Response** `200`:
```json
{ "success": true, "message": "Password reset link sent to your email" }
```

---

### Reset Password

`POST /auth/reset-password`

**Request**:
```json
{
  "email": "amara@example.com",
  "token": "reset-token-from-email",
  "password": "NewSecureP@ss456",
  "password_confirmation": "NewSecureP@ss456"
}
```

**Response** `200`:
```json
{ "success": true, "message": "Password reset successfully" }
```

---

## 2. Profile

### Get Profile

`GET /profile`  
🔒 Requires authentication

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "user": {
      "id": "usr_01HXK2M3N4P5Q6R7S8T9U0V1W2",
      "first_name": "Amara",
      "last_name": "Okafor",
      "email": "amara@example.com",
      "phone": "+2348012345678",
      "country": "NG",
      "email_verified_at": "2024-01-15T10:35:00Z",
      "kyc_level": 1,
      "referral_code": "AMARA789",
      "profile": {
        "date_of_birth": "1990-05-20",
        "address": "14 Lagos Street, Victoria Island",
        "city": "Lagos",
        "state": "Lagos",
        "avatar_url": "https://cdn.afripay.com/avatars/usr_01H.jpg"
      }
    }
  }
}
```

---

### Update Profile

`PUT /profile`  
🔒 Requires authentication

**Request**:
```json
{
  "first_name": "Amara",
  "last_name": "Okafor-Nwosu",
  "phone": "+2348098765432",
  "date_of_birth": "1990-05-20",
  "address": "14 Lagos Street, Victoria Island",
  "city": "Lagos",
  "state": "Lagos"
}
```

**Response** `200`:
```json
{ "success": true, "message": "Profile updated", "data": { "user": { ... } } }
```

---

### Change Password

`POST /profile/change-password`  
🔒 Requires authentication

**Request**:
```json
{
  "current_password": "SecureP@ss123",
  "new_password": "NewSecureP@ss456",
  "new_password_confirmation": "NewSecureP@ss456"
}
```

**Response** `200`:
```json
{ "success": true, "message": "Password changed successfully" }
```

---

## 3. KYC

### Submit KYC

`POST /kyc/submit`  
🔒 Requires authentication, email verified

**Request**:
```json
{
  "id_type": "bvn",
  "id_number": "22234567890",
  "first_name": "Amara",
  "last_name": "Okafor",
  "date_of_birth": "1990-05-20",
  "phone": "+2348012345678"
}
```

**id_type options**: `bvn` (Nigeria), `nin` (Nigeria), `ghana_card` (Ghana), `kenyan_id` (Kenya)

**Response** `200`:
```json
{
  "success": true,
  "message": "KYC submitted successfully",
  "data": {
    "kyc": {
      "id": "kyc_01HY...",
      "status": "pending",
      "level": 0,
      "submitted_at": "2024-01-15T11:00:00Z"
    }
  }
}
```

---

### Get KYC Status

`GET /kyc/status`  
🔒 Requires authentication

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "kyc": {
      "id": "kyc_01HY...",
      "status": "verified",
      "level": 1,
      "id_type": "bvn",
      "verified_at": "2024-01-15T11:05:00Z",
      "limits": {
        "daily_transaction": "200000.00",
        "monthly_transaction": "1000000.00",
        "single_transaction": "50000.00"
      },
      "documents": [
        {
          "id": "doc_01HY...",
          "type": "passport",
          "status": "approved",
          "uploaded_at": "2024-01-15T11:02:00Z"
        }
      ]
    }
  }
}
```

**KYC Levels**:
| Level | Description | Daily Limit |
|---|---|---|
| 0 | Unverified | ₦10,000 |
| 1 | BVN/ID verified | ₦200,000 |
| 2 | Document verified | ₦2,000,000 |
| 3 | Enhanced due diligence | Unlimited |

---

### Upload KYC Document

`POST /kyc/upload-document`  
🔒 Requires authentication  
Content-Type: `multipart/form-data`

**Request**:
```
document_type: passport | utility_bill | bank_statement | drivers_license
document_side: front | back
file: <binary>
```

**Response** `201`:
```json
{
  "success": true,
  "message": "Document uploaded for review",
  "data": {
    "document": {
      "id": "doc_01HY...",
      "type": "passport",
      "side": "front",
      "status": "pending",
      "uploaded_at": "2024-01-15T11:02:00Z"
    }
  }
}
```

**Constraints**: Max 10MB, formats: jpg, png, pdf

---

## 4. Wallets

### Get Wallet Balance

`GET /wallets/balance`  
🔒 Requires authentication, email verified

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "wallets": [
      {
        "id": "wal_01HY...",
        "currency": "NGN",
        "balance": "45000.00",
        "ledger_balance": "45000.00",
        "is_locked": false,
        "account_number": "0012345678",
        "bank_name": "Wema Bank (AfriPay)"
      },
      {
        "id": "wal_02HY...",
        "currency": "USDT",
        "balance": "150.000000",
        "ledger_balance": "150.000000",
        "is_locked": false
      }
    ]
  }
}
```

---

### Fund Wallet

`POST /wallets/fund`  
🔒 Requires authentication, email verified

**Request**:
```json
{
  "currency": "NGN",
  "amount": "5000.00",
  "provider": "paystack",
  "redirect_url": "https://app.afripay.com/wallet/callback"
}
```

**Response** `200`:
```json
{
  "success": true,
  "message": "Payment session created",
  "data": {
    "reference": "txn_01HY...",
    "payment_url": "https://checkout.paystack.com/abc123",
    "access_code": "abc123def456",
    "expires_at": "2024-01-15T11:30:00Z"
  }
}
```

---

### Withdraw to Bank

`POST /wallets/withdraw`  
🔒 Requires authentication, email verified, KYC level 1+

**Request**:
```json
{
  "currency": "NGN",
  "amount": "10000.00",
  "bank_account_id": "bak_01HY...",
  "narration": "Withdrawal to GTBank",
  "idempotency_key": "unique-client-generated-uuid"
}
```

**Response** `200`:
```json
{
  "success": true,
  "message": "Withdrawal initiated",
  "data": {
    "transaction": {
      "id": "txn_01HY...",
      "reference": "AFP-2024011501-001",
      "type": "withdrawal",
      "currency": "NGN",
      "amount": "10000.00",
      "fee": "52.50",
      "net_amount": "9947.50",
      "status": "pending",
      "created_at": "2024-01-15T11:00:00Z",
      "estimated_completion": "2024-01-15T12:00:00Z"
    }
  }
}
```

---

### Transfer to User

`POST /wallets/transfer`  
🔒 Requires authentication, email verified, KYC level 1+

**Request**:
```json
{
  "recipient_identifier": "amaka@example.com",
  "currency": "NGN",
  "amount": "2500.00",
  "narration": "Split bill - lunch",
  "idempotency_key": "unique-client-generated-uuid"
}
```

`recipient_identifier`: email, phone, or username

**Response** `200`:
```json
{
  "success": true,
  "message": "Transfer successful",
  "data": {
    "transaction": {
      "id": "txn_01HY...",
      "type": "transfer",
      "currency": "NGN",
      "amount": "2500.00",
      "fee": "0.00",
      "status": "completed",
      "recipient": {
        "name": "Amaka Eze",
        "identifier": "amaka@example.com"
      },
      "completed_at": "2024-01-15T11:01:00Z"
    }
  }
}
```

---

### Get Transactions

`GET /wallets/transactions`  
🔒 Requires authentication

**Query Params**:
| Param | Type | Description |
|---|---|---|
| currency | string | Filter by currency (NGN, USD, etc.) |
| type | string | Filter: deposit, withdrawal, transfer, airtime, data, bill, flight, crypto |
| status | string | Filter: pending, processing, completed, failed, reversed |
| from | date | Start date (YYYY-MM-DD) |
| to | date | End date (YYYY-MM-DD) |
| per_page | int | Items per page (default: 15, max: 100) |
| page | int | Page number |

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "transactions": [
      {
        "id": "txn_01HY...",
        "reference": "AFP-2024011501-001",
        "type": "withdrawal",
        "currency": "NGN",
        "amount": "10000.00",
        "fee": "52.50",
        "status": "completed",
        "narration": "Withdrawal to GTBank",
        "created_at": "2024-01-15T11:00:00Z",
        "completed_at": "2024-01-15T11:45:00Z"
      }
    ]
  },
  "meta": {
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "total": 48,
      "last_page": 4
    }
  }
}
```

---

## 5. Banks

### List Bank Accounts

`GET /banks`  
🔒 Requires authentication

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "bank_accounts": [
      {
        "id": "bak_01HY...",
        "bank_code": "058",
        "bank_name": "GTBank",
        "account_number": "0123456789",
        "account_name": "AMARA OKAFOR",
        "is_default": true,
        "created_at": "2024-01-10T09:00:00Z"
      }
    ]
  }
}
```

---

### Verify Bank Account

`POST /banks/verify-account`  
🔒 Requires authentication

**Request**:
```json
{
  "bank_code": "058",
  "account_number": "0123456789",
  "country": "NG"
}
```

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "account_name": "AMARA OKAFOR",
    "account_number": "0123456789",
    "bank_code": "058",
    "bank_name": "GTBank"
  }
}
```

---

### Add Bank Account

`POST /banks/add`  
🔒 Requires authentication, KYC level 1+

**Request**:
```json
{
  "bank_code": "058",
  "account_number": "0123456789",
  "country": "NG",
  "is_default": true
}
```

**Response** `201`:
```json
{
  "success": true,
  "message": "Bank account added successfully",
  "data": { "bank_account": { "id": "bak_01HY...", ... } }
}
```

---

## 6. Crypto

### List Crypto Assets

`GET /crypto/assets`  
🔒 Requires authentication

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "assets": [
      {
        "symbol": "BTC",
        "name": "Bitcoin",
        "balance": "0.00234500",
        "usd_value": "98.45",
        "ngn_value": "161890.50",
        "deposit_address": "bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh",
        "network": "Bitcoin"
      },
      {
        "symbol": "ETH",
        "name": "Ethereum",
        "balance": "0.12000000",
        "usd_value": "398.76",
        "ngn_value": "655369.20",
        "deposit_address": "0x742d35Cc6634C0532925a3b844Bc454e4438f44e",
        "network": "ERC-20"
      },
      {
        "symbol": "USDT",
        "name": "Tether USD",
        "balance": "150.000000",
        "usd_value": "150.00",
        "ngn_value": "246750.00",
        "deposit_address": "TXFBqBbqJommqoeiTxBVKFnbQFAEJAoHbs",
        "network": "TRC-20"
      }
    ]
  }
}
```

---

### Get Crypto Rates

`GET /crypto/rates`  
🔒 Requires authentication

**Query Params**: `base_currency=NGN` (default NGN, options: NGN, GHS, KES, USD)

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "rates": {
      "BTC": {
        "buy": "68500000.00",
        "sell": "67800000.00",
        "usd_price": "42034.50",
        "change_24h": "+2.34"
      },
      "ETH": {
        "buy": "3400000.00",
        "sell": "3375000.00",
        "usd_price": "2089.76",
        "change_24h": "-0.87"
      },
      "USDT": {
        "buy": "1645.00",
        "sell": "1643.00",
        "usd_price": "1.00",
        "change_24h": "0.00"
      }
    },
    "base_currency": "NGN",
    "updated_at": "2024-01-15T11:00:00Z"
  }
}
```

---

### Buy Crypto

`POST /crypto/buy`  
🔒 Requires authentication, email verified, KYC level 1+

**Request**:
```json
{
  "symbol": "BTC",
  "amount_type": "fiat",
  "amount": "50000.00",
  "currency": "NGN",
  "idempotency_key": "unique-client-generated-uuid"
}
```

`amount_type`: `fiat` (specify NGN amount) or `crypto` (specify BTC amount)

**Response** `200`:
```json
{
  "success": true,
  "message": "BTC purchase successful",
  "data": {
    "order": {
      "id": "ord_01HY...",
      "type": "buy",
      "symbol": "BTC",
      "crypto_amount": "0.00072993",
      "fiat_amount": "50000.00",
      "fiat_currency": "NGN",
      "rate": "68500000.00",
      "fee": "500.00",
      "status": "completed",
      "created_at": "2024-01-15T11:05:00Z"
    }
  }
}
```

---

### Sell Crypto

`POST /crypto/sell`  
🔒 Requires authentication, email verified, KYC level 1+

**Request**:
```json
{
  "symbol": "USDT",
  "crypto_amount": "100.000000",
  "currency": "NGN",
  "idempotency_key": "unique-client-generated-uuid"
}
```

**Response** `200`:
```json
{
  "success": true,
  "message": "USDT sale successful",
  "data": {
    "order": {
      "id": "ord_02HY...",
      "type": "sell",
      "symbol": "USDT",
      "crypto_amount": "100.000000",
      "fiat_amount": "164300.00",
      "fiat_currency": "NGN",
      "rate": "1643.00",
      "fee": "0.00",
      "status": "completed",
      "created_at": "2024-01-15T11:10:00Z"
    }
  }
}
```

---

### Crypto Deposit Address

`GET /crypto/deposit/{symbol}`  
🔒 Requires authentication, KYC level 1+

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "symbol": "USDT",
    "network": "TRC-20",
    "address": "TXFBqBbqJommqoeiTxBVKFnbQFAEJAoHbs",
    "memo": null,
    "qr_code_url": "https://cdn.afripay.com/qr/TXFBq....png",
    "minimum_deposit": "5.000000",
    "confirmations_required": 20
  }
}
```

---

### Withdraw Crypto

`POST /crypto/withdraw`  
🔒 Requires authentication, email verified, KYC level 2+

**Request**:
```json
{
  "symbol": "USDT",
  "network": "TRC-20",
  "address": "TReceivingAddressHere...",
  "amount": "50.000000",
  "memo": null,
  "idempotency_key": "unique-client-generated-uuid"
}
```

**Response** `200`:
```json
{
  "success": true,
  "message": "Withdrawal submitted",
  "data": {
    "withdrawal": {
      "id": "cwd_01HY...",
      "symbol": "USDT",
      "network": "TRC-20",
      "address": "TReceivingAddress...",
      "amount": "50.000000",
      "fee": "1.000000",
      "net_amount": "49.000000",
      "status": "pending",
      "created_at": "2024-01-15T11:15:00Z"
    }
  }
}
```

---

### Crypto Orders

`GET /crypto/orders`  
🔒 Requires authentication

**Query Params**: `symbol`, `type` (buy/sell), `status`, `from`, `to`, `page`, `per_page`

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "orders": [
      {
        "id": "ord_01HY...",
        "type": "buy",
        "symbol": "BTC",
        "crypto_amount": "0.00072993",
        "fiat_amount": "50000.00",
        "rate": "68500000.00",
        "fee": "500.00",
        "status": "completed",
        "created_at": "2024-01-15T11:05:00Z"
      }
    ]
  },
  "meta": { "pagination": { ... } }
}
```

---

## 7. Flights

### Search Flights

`POST /flights/search`  
🔒 Requires authentication

**Request**:
```json
{
  "trip_type": "one_way",
  "origin": "LOS",
  "destination": "ABV",
  "departure_date": "2024-02-15",
  "return_date": null,
  "passengers": {
    "adults": 2,
    "children": 1,
    "infants": 0
  },
  "cabin_class": "economy",
  "currency": "NGN"
}
```

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "search_id": "srch_01HY...",
    "flights": [
      {
        "id": "flt_01HY...",
        "airline": "Air Peace",
        "flight_number": "P4 101",
        "origin": { "code": "LOS", "name": "Murtala Muhammed International Airport", "city": "Lagos" },
        "destination": { "code": "ABV", "name": "Nnamdi Azikiwe International Airport", "city": "Abuja" },
        "departure_at": "2024-02-15T07:00:00+01:00",
        "arrival_at": "2024-02-15T08:10:00+01:00",
        "duration_minutes": 70,
        "stops": 0,
        "cabin_class": "economy",
        "baggage": { "carry_on": "7kg", "checked": "23kg" },
        "pricing": {
          "adult": "45000.00",
          "child": "40500.00",
          "infant": "4500.00",
          "total": "130500.00",
          "currency": "NGN",
          "taxes_included": true
        },
        "seats_remaining": 12,
        "refundable": false
      }
    ],
    "total_results": 8,
    "search_expires_at": "2024-01-15T11:30:00Z"
  }
}
```

---

### Book Flight

`POST /flights/book`  
🔒 Requires authentication, email verified, KYC level 1+

**Request**:
```json
{
  "flight_id": "flt_01HY...",
  "search_id": "srch_01HY...",
  "passengers": [
    {
      "type": "adult",
      "first_name": "Amara",
      "last_name": "Okafor",
      "gender": "female",
      "date_of_birth": "1990-05-20",
      "passport_number": "A12345678",
      "passport_expiry": "2028-06-01",
      "nationality": "NG",
      "email": "amara@example.com",
      "phone": "+2348012345678"
    },
    {
      "type": "adult",
      "first_name": "Chidi",
      "last_name": "Okafor",
      "gender": "male",
      "date_of_birth": "1988-11-10",
      "passport_number": "A98765432",
      "passport_expiry": "2027-03-15",
      "nationality": "NG"
    },
    {
      "type": "child",
      "first_name": "Zara",
      "last_name": "Okafor",
      "gender": "female",
      "date_of_birth": "2018-07-25",
      "nationality": "NG"
    }
  ],
  "currency": "NGN",
  "idempotency_key": "unique-client-generated-uuid"
}
```

**Response** `201`:
```json
{
  "success": true,
  "message": "Flight booked successfully",
  "data": {
    "booking": {
      "id": "fbk_01HY...",
      "booking_reference": "AFP-FLT-20240115-001",
      "pnr": "ABC123",
      "status": "confirmed",
      "flight": { "airline": "Air Peace", "flight_number": "P4 101", ... },
      "passengers": [ { "first_name": "Amara", "ticket_number": "P4-123456789", ... } ],
      "total_amount": "130500.00",
      "currency": "NGN",
      "e_ticket_url": "https://cdn.afripay.com/tickets/fbk_01HY....pdf",
      "booked_at": "2024-01-15T11:20:00Z"
    }
  }
}
```

---

### Get Booking

`GET /flights/bookings/{booking_id}`  
🔒 Requires authentication

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "booking": {
      "id": "fbk_01HY...",
      "booking_reference": "AFP-FLT-20240115-001",
      "pnr": "ABC123",
      "status": "confirmed",
      "flight": { ... },
      "passengers": [ ... ],
      "total_amount": "130500.00",
      "currency": "NGN",
      "cancellation_policy": "Non-refundable",
      "booked_at": "2024-01-15T11:20:00Z"
    }
  }
}
```

---

### Cancel Booking

`POST /flights/bookings/{booking_id}/cancel`  
🔒 Requires authentication

**Response** `200`:
```json
{
  "success": true,
  "message": "Booking cancelled",
  "data": {
    "refund_amount": "0.00",
    "refund_currency": "NGN",
    "cancellation_policy": "Non-refundable. No refund issued.",
    "cancelled_at": "2024-01-15T14:00:00Z"
  }
}
```

---

## 8. Airtime

### List Airtime Providers

`GET /airtime/providers`  
🔒 Requires authentication

**Query Params**: `country=NG`

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "providers": [
      { "code": "mtn-ng", "name": "MTN Nigeria", "country": "NG", "logo_url": "..." },
      { "code": "airtel-ng", "name": "Airtel Nigeria", "country": "NG", "logo_url": "..." },
      { "code": "glo-ng", "name": "Glo Nigeria", "country": "NG", "logo_url": "..." },
      { "code": "9mobile-ng", "name": "9mobile Nigeria", "country": "NG", "logo_url": "..." }
    ]
  }
}
```

---

### Purchase Airtime

`POST /airtime/purchase`  
🔒 Requires authentication, email verified

**Request**:
```json
{
  "provider_code": "mtn-ng",
  "phone": "+2348012345678",
  "amount": "1000.00",
  "currency": "NGN",
  "idempotency_key": "unique-client-generated-uuid"
}
```

**Response** `200`:
```json
{
  "success": true,
  "message": "Airtime purchase successful",
  "data": {
    "purchase": {
      "id": "atp_01HY...",
      "provider": "MTN Nigeria",
      "phone": "+2348012345678",
      "amount": "1000.00",
      "currency": "NGN",
      "status": "completed",
      "operator_reference": "MTN20240115110000001",
      "created_at": "2024-01-15T11:00:00Z"
    }
  }
}
```

---

## 9. Data

### List Data Providers

`GET /data/providers`  
🔒 Requires authentication

**Query Params**: `country=NG`

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "providers": [
      { "code": "mtn-ng", "name": "MTN Nigeria", "country": "NG", "logo_url": "..." }
    ]
  }
}
```

---

### List Data Packages

`GET /data/packages`  
🔒 Requires authentication

**Query Params**: `provider_code=mtn-ng`

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "packages": [
      {
        "id": "dpk_01",
        "name": "1GB Daily",
        "data_mb": 1024,
        "validity_days": 1,
        "price": "300.00",
        "currency": "NGN",
        "code": "MTN-1GB-DAILY"
      },
      {
        "id": "dpk_02",
        "name": "5GB Monthly",
        "data_mb": 5120,
        "validity_days": 30,
        "price": "1500.00",
        "currency": "NGN",
        "code": "MTN-5GB-MONTHLY"
      }
    ]
  }
}
```

---

### Purchase Data

`POST /data/purchase`  
🔒 Requires authentication, email verified

**Request**:
```json
{
  "provider_code": "mtn-ng",
  "package_id": "dpk_02",
  "phone": "+2348012345678",
  "idempotency_key": "unique-client-generated-uuid"
}
```

**Response** `200`:
```json
{
  "success": true,
  "message": "Data purchase successful",
  "data": {
    "purchase": {
      "id": "dtp_01HY...",
      "provider": "MTN Nigeria",
      "package": "5GB Monthly",
      "phone": "+2348012345678",
      "amount": "1500.00",
      "currency": "NGN",
      "status": "completed",
      "operator_reference": "MTN20240115110100001",
      "created_at": "2024-01-15T11:01:00Z"
    }
  }
}
```

---

## 10. Bills

### List Bill Providers

`GET /bills/providers`  
🔒 Requires authentication

**Query Params**: `category=electricity`, `country=NG`

**Category options**: `electricity`, `cable_tv`, `internet`, `water`, `insurance`

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "providers": [
      { "code": "ekedc", "name": "Eko Electricity (EKEDC)", "category": "electricity", "country": "NG", "logo_url": "..." },
      { "code": "ikedc", "name": "Ikeja Electric (IKEDC)", "category": "electricity", "country": "NG", "logo_url": "..." },
      { "code": "dstv", "name": "DStv", "category": "cable_tv", "country": "NG", "logo_url": "..." },
      { "code": "gotv", "name": "GOtv", "category": "cable_tv", "country": "NG", "logo_url": "..." }
    ]
  }
}
```

---

### Validate Bill Customer

`POST /bills/validate`  
🔒 Requires authentication

**Request**:
```json
{
  "provider_code": "ekedc",
  "meter_number": "0100000012345"
}
```

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "customer": {
      "name": "AMARA OKAFOR",
      "meter_number": "0100000012345",
      "meter_type": "prepaid",
      "address": "14 Lagos Street, Victoria Island",
      "account_number": "123456789",
      "outstanding_balance": "0.00"
    }
  }
}
```

---

### Pay Bill

`POST /bills/pay`  
🔒 Requires authentication, email verified

**Request**:
```json
{
  "provider_code": "ekedc",
  "meter_number": "0100000012345",
  "amount": "5000.00",
  "currency": "NGN",
  "idempotency_key": "unique-client-generated-uuid"
}
```

**Response** `200`:
```json
{
  "success": true,
  "message": "Bill payment successful",
  "data": {
    "payment": {
      "id": "blp_01HY...",
      "provider": "Eko Electricity (EKEDC)",
      "meter_number": "0100000012345",
      "customer_name": "AMARA OKAFOR",
      "amount": "5000.00",
      "currency": "NGN",
      "token": "1234-5678-9012-3456-7890",
      "units": "45.3 kWh",
      "status": "completed",
      "operator_reference": "EKEDC20240115001",
      "created_at": "2024-01-15T11:05:00Z"
    }
  }
}
```

---

## 11. Notifications

### List Notifications

`GET /notifications`  
🔒 Requires authentication

**Query Params**: `unread_only=true`, `page=1`, `per_page=20`

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "notifications": [
      {
        "id": "ntf_01HY...",
        "type": "transaction_completed",
        "title": "Transfer Received",
        "body": "You received ₦2,500.00 from Chidi Okafor",
        "data": {
          "transaction_id": "txn_01HY...",
          "amount": "2500.00",
          "currency": "NGN"
        },
        "read_at": null,
        "created_at": "2024-01-15T11:01:00Z"
      }
    ],
    "unread_count": 3
  },
  "meta": { "pagination": { ... } }
}
```

---

### Mark Notification as Read

`POST /notifications/{notification_id}/read`  
🔒 Requires authentication

**Response** `200`:
```json
{ "success": true, "message": "Notification marked as read" }
```

---

### Mark All as Read

`POST /notifications/read-all`  
🔒 Requires authentication

**Response** `200`:
```json
{ "success": true, "message": "All notifications marked as read" }
```

---

## 12. Referrals

### Referral Dashboard

`GET /referrals/dashboard`  
🔒 Requires authentication

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "referral_code": "AMARA789",
    "referral_url": "https://app.afripay.com/signup?ref=AMARA789",
    "total_referrals": 12,
    "active_referrals": 9,
    "pending_rewards": "1500.00",
    "total_earned": "9000.00",
    "currency": "NGN",
    "reward_per_referral": "1000.00",
    "reward_condition": "Referee completes first transaction of ≥₦1,000"
  }
}
```

---

### Referral History

`GET /referrals/history`  
🔒 Requires authentication

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "referrals": [
      {
        "id": "ref_01HY...",
        "referee_name": "Chidi O.",
        "status": "rewarded",
        "reward_amount": "1000.00",
        "currency": "NGN",
        "referred_at": "2024-01-10T09:00:00Z",
        "qualified_at": "2024-01-11T10:30:00Z"
      }
    ]
  },
  "meta": { "pagination": { ... } }
}
```

---

## 13. Support

### List Support Tickets

`GET /support/tickets`  
🔒 Requires authentication

**Query Params**: `status=open` (open/pending/resolved/closed), `page`, `per_page`

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "tickets": [
      {
        "id": "tkt_01HY...",
        "reference": "AFP-TKT-001",
        "subject": "Withdrawal not received",
        "category": "transactions",
        "status": "pending",
        "priority": "high",
        "created_at": "2024-01-14T16:00:00Z",
        "last_reply_at": "2024-01-14T17:30:00Z",
        "unread_replies": 1
      }
    ]
  },
  "meta": { "pagination": { ... } }
}
```

---

### Create Ticket

`POST /support/tickets`  
🔒 Requires authentication

**Request**:
```json
{
  "subject": "Withdrawal not received",
  "category": "transactions",
  "message": "I initiated a withdrawal of ₦10,000 on Jan 14 (ref: AFP-2024011401-001) but it has not reflected in my bank account.",
  "transaction_id": "txn_01HY...",
  "attachments": []
}
```

**Category options**: `account`, `transactions`, `kyc`, `crypto`, `airtime_data`, `flights`, `bills`, `other`

**Response** `201`:
```json
{
  "success": true,
  "message": "Support ticket created",
  "data": {
    "ticket": {
      "id": "tkt_01HY...",
      "reference": "AFP-TKT-001",
      "subject": "Withdrawal not received",
      "status": "open",
      "priority": "high",
      "created_at": "2024-01-14T16:00:00Z"
    }
  }
}
```

---

### Get Ticket

`GET /support/tickets/{ticket_id}`  
🔒 Requires authentication

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "ticket": {
      "id": "tkt_01HY...",
      "reference": "AFP-TKT-001",
      "subject": "Withdrawal not received",
      "category": "transactions",
      "status": "pending",
      "priority": "high",
      "messages": [
        {
          "id": "tsm_01HY...",
          "sender": "user",
          "sender_name": "Amara Okafor",
          "message": "I initiated a withdrawal...",
          "attachments": [],
          "created_at": "2024-01-14T16:00:00Z"
        },
        {
          "id": "tsm_02HY...",
          "sender": "support",
          "sender_name": "AfriPay Support",
          "message": "Hello Amara, we are investigating your withdrawal. It typically takes up to 2 business hours.",
          "attachments": [],
          "created_at": "2024-01-14T17:30:00Z"
        }
      ]
    }
  }
}
```

---

### Reply to Ticket

`POST /support/tickets/{ticket_id}/reply`  
🔒 Requires authentication

**Request**:
```json
{
  "message": "It has now been 24 hours and I still haven't received the funds."
}
```

**Response** `201`:
```json
{ "success": true, "message": "Reply sent", "data": { "message": { "id": "tsm_03HY...", ... } } }
```

---

### Close Ticket

`POST /support/tickets/{ticket_id}/close`  
🔒 Requires authentication

**Response** `200`:
```json
{ "success": true, "message": "Ticket closed" }
```

---

## 14. Admin Endpoints

> All admin endpoints require `Authorization: Bearer {admin_token}` and the `admin` role.

### Admin Dashboard

`GET /admin/dashboard`

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "stats": {
      "total_users": 15420,
      "new_users_today": 87,
      "active_users_30d": 8900,
      "total_transactions_today": 2341,
      "transaction_volume_today": "45678900.00",
      "pending_kyc": 34,
      "open_support_tickets": 12,
      "pending_withdrawals": 8
    },
    "charts": {
      "daily_signups_7d": [ { "date": "2024-01-09", "count": 65 }, ... ],
      "daily_volume_7d": [ { "date": "2024-01-09", "volume": "38000000.00" }, ... ]
    }
  }
}
```

---

### Admin: List Users

`GET /admin/users`

**Query Params**: `search`, `country`, `kyc_level`, `status` (active/suspended), `page`, `per_page`

**Response** `200`:
```json
{
  "success": true,
  "data": {
    "users": [
      {
        "id": "usr_01HY...",
        "name": "Amara Okafor",
        "email": "amara@example.com",
        "phone": "+2348012345678",
        "country": "NG",
        "kyc_level": 1,
        "status": "active",
        "wallet_balance": "45000.00",
        "created_at": "2024-01-15T10:30:00Z"
      }
    ]
  },
  "meta": { "pagination": { ... } }
}
```

---

### Admin: Get User Detail

`GET /admin/users/{user_id}`

**Response** `200`: Full user profile including transactions, KYC status, wallets, audit log.

---

### Admin: Suspend/Activate User

`POST /admin/users/{user_id}/suspend`  
`POST /admin/users/{user_id}/activate`

**Request**:
```json
{ "reason": "Suspicious activity detected" }
```

**Response** `200`:
```json
{ "success": true, "message": "User suspended" }
```

---

### Admin: List Transactions

`GET /admin/transactions`

**Query Params**: `type`, `status`, `user_id`, `reference`, `from`, `to`, `min_amount`, `max_amount`, `page`, `per_page`

---

### Admin: List KYC Applications

`GET /admin/kyc`

**Query Params**: `status=pending`, `country`, `page`, `per_page`

---

### Admin: Review KYC

`POST /admin/kyc/{kyc_id}/approve`  
`POST /admin/kyc/{kyc_id}/reject`

**Request (reject)**:
```json
{ "reason": "Document appears tampered. Please resubmit." }
```

---

### Admin: Platform Settings

`GET /admin/settings`  
`PUT /admin/settings`

**Request (PUT)**:
```json
{
  "platform_maintenance_mode": false,
  "sandbox_mode": true,
  "default_currency": "NGN",
  "supported_countries": ["NG", "GH", "KE", "ZA"],
  "transfer_fee_flat": "0.00",
  "transfer_fee_percentage": "0.00",
  "withdrawal_fee_flat": "52.50",
  "withdrawal_fee_percentage": "0.00",
  "crypto_buy_fee_percentage": "1.00",
  "crypto_sell_fee_percentage": "0.00",
  "referral_reward_amount": "1000.00",
  "referral_reward_currency": "NGN"
}
```

---

### Admin: Crypto Management

`GET /admin/crypto/orders`  
`POST /admin/crypto/rates/refresh` — Force rate refresh from provider  
`GET /admin/crypto/withdrawals/pending`  
`POST /admin/crypto/withdrawals/{id}/approve`  
`POST /admin/crypto/withdrawals/{id}/reject`

---

### Admin: Flight Bookings

`GET /admin/flights/bookings`

**Query Params**: `status`, `user_id`, `from`, `to`, `page`, `per_page`

---

## Webhooks

AfriPay sends webhooks to configured URLs for the following events:

| Event | Description |
|---|---|
| `payment.completed` | Incoming deposit confirmed |
| `transaction.completed` | Any transaction completed |
| `transaction.failed` | Transaction failed |
| `withdrawal.processed` | Withdrawal sent to bank |
| `kyc.verified` | KYC approved |
| `kyc.rejected` | KYC rejected |
| `crypto.deposit.confirmed` | Crypto deposit confirmed on-chain |

**Webhook Payload**:
```json
{
  "event": "transaction.completed",
  "timestamp": "2024-01-15T11:01:00Z",
  "data": { ... }
}
```

**Verifying Webhooks**: Check the `X-AfriPay-Signature` header:
```
HMAC-SHA256(webhook_secret, raw_request_body)
```
