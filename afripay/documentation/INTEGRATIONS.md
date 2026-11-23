# AfriPay Third-Party Integrations Guide

This document covers setup, authentication, webhook configuration, sandbox testing, and go-live checklists for every external provider integrated into AfriPay.

> **Sandbox Mode Note**: Setting `PLATFORM_SANDBOX_MODE=true` or individual `*_PROVIDER=mock` / `*_SANDBOX=true` variables switches adapters to deterministic sandbox/mock behavior so the entire platform can run safely without live funds.

---

## Table of Contents
1. [Paystack (Payments & Transfers — Nigeria, Ghana, Kenya, South Africa)](#1-paystack)
2. [Flutterwave (Pan-African Payments, Mobile Money & Payouts)](#2-flutterwave)
3. [VTU.ng (Nigeria Airtime, Data & Utility Bills)](#3-vtung)
4. [Reloadly (International Airtime & Data Across Africa)](#4-reloadly)
5. [Flight APIs (Duffel & Travu)](#5-flight-apis-duffel--travu)
6. [KYC & Identity Verification Providers (BVN, NIN & Document Verification)](#6-kyc--identity-verification-providers)
7. [Crypto Custody & Exchange Liquidity](#7-crypto-custody--exchange-liquidity)

---

## 1. Paystack

Paystack is AfriPay's primary fiat collection, virtual account (DVA), bank verification, and payout rail in Nigeria (NGN), with additional support for Ghana (GHS), Kenya (KES), and South Africa (ZAR).

### Required Environment Variables
```env
PAYSTACK_SECRET_KEY=<your_paystack_secret_key>
PAYSTACK_PUBLIC_KEY=<your_paystack_public_key>
PAYSTACK_SANDBOX=false
PAYSTACK_BASE_URL=https://api.paystack.co
```

### Setup & Nigeria Specifics
1. Create a registered business account at [dashboard.paystack.com](https://dashboard.paystack.com) and complete CAC/compliance verification to enable **Live Mode** and **Transfers**.
2. **Dedicated Virtual Accounts (DVA)**: Request DVA activation via Paystack Support (Wema Bank / Titan Trust Bank) so every KYC Level 1+ Nigerian user automatically receives a static NUBAN account number for instant bank-transfer wallet funding.
3. **Transfer OTP**: In **Settings → Preferences**, disable "Confirm transfers before sending" (OTP) for automated API payouts, and configure IP whitelisting for your production server IP.
4. **Bank Account Resolution**: AfriPay calls `GET /bank/resolve?account_number=...&bank_code=...` for `POST /api/v1/banks/verify-account`.

### Webhook Configuration
1. Go to **Settings → API Keys & Webhooks** in the Paystack Dashboard.
2. Set **Live Webhook URL** to:
   ```
   https://api.afripay.com/api/v1/webhooks/paystack
   ```
3. Set **Callback URL** to:
   ```
   https://afripay.com/wallet/callback
   ```
4. **Events Handled**: `charge.success`, `transfer.success`, `transfer.failed`, `transfer.reversed`, `dedicatedaccount.assign.success`.
5. **Signature Verification**: AfriPay validates the `x-paystack-signature` header using `HMAC-SHA512(PAYSTACK_SECRET_KEY, raw_body)` and whitelists Paystack's official webhook IPs (`52.31.139.75`, `52.49.173.169`, `52.214.14.220`).

### Test Credentials & Sandbox Mode
- Obtain `sk_test_...` and `pk_test_...` from **Dashboard → Settings → API Keys & Webhooks (Test Mode)**.
- Set `PAYSTACK_SANDBOX=true`.
- Paystack test card (success): `4084 0840 8408 4081`, any future expiry, any 3-digit CVV.
- Test bank verification account: `0001234567` with bank code `058` (GTBank).

### Go-Live Checklist
- [ ] Business compliance approved by Paystack (Live Mode active)
- [ ] `PAYSTACK_SECRET_KEY` and `PAYSTACK_PUBLIC_KEY` switched from `*_test_*` to `*_live_*`
- [ ] `PAYSTACK_SANDBOX=false`
- [ ] Live Webhook URL configured and verified with a ₦100 real deposit
- [ ] Production server outbound IP whitelisted for Transfers API
- [ ] Transfer balance funded for outbound user withdrawals

---

## 2. Flutterwave

Flutterwave powers AfriPay's pan-African coverage across **NG, GH, KE, ZA, UG, TZ, RW**, including Mobile Money (M-Pesa, MTN MoMo, Airtel Money), card collections, and cross-border payouts.

### Required Environment Variables
```env
FLUTTERWAVE_SECRET_KEY=<your_flutterwave_secret_key>
FLUTTERWAVE_PUBLIC_KEY=<your_flutterwave_public_key>
FLUTTERWAVE_ENCRYPTION_KEY=<your_flutterwave_encryption_key>
FLUTTERWAVE_WEBHOOK_HASH=<your_strong_secret_hash_value>
FLUTTERWAVE_SANDBOX=false
FLUTTERWAVE_BASE_URL=https://api.flutterwave.com/v3
```

### Setup & African Coverage
1. Register at [app.flutterwave.com](https://app.flutterwave.com) and complete merchant KYC per operating country.
2. Enable payment methods under **Settings → Account Settings**: Cards, Bank Transfers, USSD (NG), M-Pesa (KE), Mobile Money (GH, UG, TZ, RW).
3. Request activation of **Payouts / Transfers** per currency wallet (NGN, GHS, KES, ZAR, UGX, TZS, RWF).

### Webhook Configuration
1. Go to **Settings → Webhooks** in the Flutterwave Dashboard.
2. Set **URL** to:
   ```
   https://api.afripay.com/api/v1/webhooks/flutterwave
   ```
3. Set **Secret Hash** to a randomly generated 32-character string and save the same value in `FLUTTERWAVE_WEBHOOK_HASH`.
4. Enable checkboxes: *Receive webhook response in JSON format*, *Enable webhook retries*, *Enable V3 webhooks*.
5. **Signature Verification**: AfriPay validates `hash_equals(config('services.flutterwave.webhook_hash'), $request->header('verif-hash'))` and re-verifies every transaction against `GET /v3/transactions/{id}/verify` before crediting a wallet.

### Test Credentials & Sandbox Mode
- Obtain `FLWSECK_TEST-...` and `FLWPUBK_TEST-...` from **Dashboard → Settings → API Keys (Test Mode)**.
- Set `FLUTTERWAVE_SANDBOX=true`.
- Use Flutterwave's documented test cards (e.g., `5531886652642950`, OTP `12345`) and test mobile money numbers (`054709929220`).

### Go-Live Checklist
- [ ] Live keys (`FLWSECK-...`, `FLWPUBK-...`) configured; `FLUTTERWAVE_SANDBOX=false`
- [ ] Live webhook URL and `FLUTTERWAVE_WEBHOOK_HASH` configured
- [ ] Multi-currency payout wallets enabled and pre-funded
- [ ] Verified one live deposit and one live transfer per active country rail

---

## 3. VTU.ng

VTU.ng provides low-latency Nigerian telecom airtime, SME/corporate data bundles, electricity tokens (EKEDC, IKEDC, AEDC, IBEDC, etc.), and cable TV subscriptions (DStv, GOtv, Startimes).

### Required Environment Variables
```env
VTU_PROVIDER=vtung
VTU_API_KEY=your_vtung_jwt_or_api_key
VTU_API_URL=https://vtu.ng/wp-json/api/v2
VTU_USERNAME=your_vtung_username
VTU_PASSWORD=your_vtung_password
```

### API Endpoints Used
| Operation | VTU.ng Endpoint | AfriPay Feature |
|---|---|---|
| Authenticate (JWT) | `POST /jwt-auth/v1/token` | Token refresh (cached in Redis) |
| Check Wallet Balance | `GET /api/v2/balance` | Admin low-balance monitoring alert |
| Buy Airtime | `POST /api/v2/airtime` | `POST /api/v1/airtime/purchase` |
| Buy Data Bundle | `POST /api/v2/data` | `POST /api/v1/data/purchase` |
| Verify Meter / Smartcard | `POST /api/v2/verify-customer` | `POST /api/v1/bills/validate` |
| Pay Electricity / Cable | `POST /api/v2/electricity`, `POST /api/v2/tv` | `POST /api/v1/bills/pay` |

### Webhook / Callback Setup
VTU.ng v2 supports asynchronous order status webhooks for delayed telecom vends:
1. Configure your webhook endpoint in the VTU.ng API portal:
   ```
   https://api.afripay.com/api/v1/webhooks/vtung
   ```
2. AfriPay maps `request_id` to `airtime_purchases.reference` / `data_purchases.reference` / `bill_payments.reference` and automatically reverses user funds if an order transitions to `refunded`.

### Test Mode
- Set `VTU_PROVIDER=mock` in staging/local environments to use `MockVtuAdapter` (instant deterministic responses, sample electricity token `1234-5678-9012-3456-7890`).
- For live API integration testing with VTU.ng, use a dedicated low-balance merchant wallet and test with ₦50 airtime vends.

### Go-Live Checklist
- [ ] VTU.ng Reseller/API account upgraded for API v2 access
- [ ] `VTU_PROVIDER=vtung` and live credentials configured
- [ ] `data_packages` table synced with current VTU.ng `variation_id` codes
- [ ] Float balance alert configured (Slack/email alert when VTU.ng wallet drops below ₦100,000)

---

## 4. Reloadly

Reloadly provides international airtime and data top-up across **Ghana, Kenya, South Africa, Uganda, Tanzania, Rwanda**, and 140+ countries globally.

### Required Environment Variables
```env
VTU_PROVIDER=reloadly
RELOADLY_CLIENT_ID=your_client_id
RELOADLY_CLIENT_SECRET=your_client_secret
RELOADLY_SANDBOX=false
RELOADLY_AUTH_URL=https://auth.reloadly.com/oauth/token
RELOADLY_API_URL=https://topups.reloadly.com
```

### Authentication Flow
1. AfriPay exchanges `RELOADLY_CLIENT_ID` and `RELOADLY_CLIENT_SECRET` via OAuth2 `client_credentials` grant against `https://auth.reloadly.com/oauth/token` with audience `https://topups.reloadly.com` (or `https://topups-sandbox.reloadly.com` in sandbox).
2. The bearer token (valid ~60 days) is cached in Redis and automatically refreshed 24 hours before expiry.
3. Operator catalogs (`GET /operators/countries/{iso}`) are synced daily into `telecom_providers`.

### Webhook Setup
1. In the Reloadly Dashboard, navigate to **Developers → Webhooks**.
2. Add webhook URL:
   ```
   https://api.afripay.com/api/v1/webhooks/reloadly
   ```
3. Subscribe to `airtime_transaction.status` events and copy the signing secret into `RELOADLY_WEBHOOK_SECRET`.

### Test Credentials & Sandbox Mode
- Obtain Sandbox `Client ID` and `Client Secret` from **Reloadly Dashboard → Developers → API Settings (Toggle Sandbox ON)**.
- Set `RELOADLY_SANDBOX=true` and `RELOADLY_API_URL=https://topups-sandbox.reloadly.com`.
- Reloadly provides free sandbox test balance and simulated operator responses.

### Go-Live Checklist
- [ ] Reloadly KYC completed and production balance funded (USD/EUR)
- [ ] `RELOADLY_SANDBOX=false` and production `Client ID` / `Secret` set
- [ ] `telecom_providers.provider_mapping` verified for all 7 supported countries
- [ ] FX markup configured in `platform_settings` to protect against USD/local currency slippage

---

## 5. Flight APIs (Duffel & Travu)

AfriPay uses `FlightProviderInterface` to support **Duffel** (global + major African international carriers) and **Travu** (Nigerian & West African domestic carriers such as Air Peace, Ibom Air, Arik Air, ValueJet).

### Required Environment Variables
```env
FLIGHT_PROVIDER=duffel        # options: mock | duffel | travu
FLIGHT_API_KEY=duffel_live_xxxxxxxxxxxxxxxxxxxx
FLIGHT_API_URL=https://api.duffel.com
FLIGHT_WEBHOOK_SECRET=whsec_xxxxxxxxxxxx

# Optional Travu configuration for domestic Nigerian inventory
TRAVU_API_KEY=your_travu_api_key
TRAVU_API_URL=https://api.travu.africa/v1
```

### Booking Flow Architecture
1. **Search (`POST /api/v1/flights/search`)**:
   - Duffel: `POST /air/offer_requests` → caches offer IDs in `flight_searches` (valid 15–30 minutes).
   - Returns normalized flight segments, baggage allowance, and local currency pricing (`exchange_rates` + AfriPay service markup).
2. **Price Re-validation & Hold**:
   - Before debiting the user wallet, `FlightService` re-fetches the selected offer (`GET /air/offers/{id}`) to confirm seat availability and unchanged fare.
3. **Atomic Settlement & Ticketing (`POST /api/v1/flights/book`)**:
   - Debits user wallet into the `flight_escrow` ledger account.
   - Calls `POST /air/orders` (Duffel) with passenger passport details and `type: "balance"`.
   - On confirmation: stores PNR & ticket numbers in `flight_bookings` / `flight_passengers`, settles escrow to `flight_provider_payable`, generates e-ticket PDF, and emails the user.
   - On provider rejection/timeout: automatically reverses escrow funds back to the user's wallet.
4. **Cancellation (`POST /api/v1/flights/bookings/{id}/cancel`)**:
   - Calls `POST /air/order_cancellations` → confirms refund quote → credits refundable portion back to the user's wallet.

### Webhook Configuration (Duffel)
1. In the Duffel Dashboard, go to **Developers → Webhooks → Create Webhook**.
2. Set URL to `https://api.afripay.com/api/v1/webhooks/flights`.
3. Subscribe to `order.airline_initiated_change_detected`, `order.creation_failed`, and `air.airline_credit.created`.
4. Copy the signing secret to `FLIGHT_WEBHOOK_SECRET`.

### Sandbox Testing
- Duffel provides instant sandbox tokens (`duffel_test_...`) with a virtual test airline (`Duffel Airways`, code `ZZ`) that never charges real money.
- Set `FLIGHT_PROVIDER=mock` to run offline without any external API key using `MockFlightAdapter`.

### Go-Live Checklist
- [ ] Duffel / Travu live contract signed and Duffel Balance funded
- [ ] `FLIGHT_API_KEY` switched from `duffel_test_*` to `duffel_live_*`
- [ ] `FLIGHT_PROVIDER` set to `duffel` or `travu` (not `mock`)
- [ ] Webhook active for airline schedule changes
- [ ] E-ticket PDF generation and email delivery verified on a refundable test booking

---

## 6. KYC & Identity Verification Providers

AfriPay supports automated identity lookup (Nigerian **BVN** & **NIN**, Ghana Card, Kenyan National ID) and government photo ID / liveness checks via providers such as **Dojah**, **Smile ID**, or **Prembly (Identitypass)**.

### Required Environment Variables
```env
KYC_PROVIDER=dojah            # options: mock | dojah | smileid | prembly
KYC_API_KEY=your_kyc_private_key
KYC_APP_ID=your_kyc_app_id
KYC_WEBHOOK_SECRET=your_kyc_webhook_secret
BVN_VERIFICATION_KEY=your_bvn_key
NIN_VERIFICATION_KEY=your_nin_key
```

### Verification Flows
1. **Tier 1 — BVN / NIN Lookup (`POST /api/v1/kyc/submit`)**:
   - Sends encrypted ID number to provider's BVN/NIN endpoint.
   - Compares returned `first_name`, `last_name`, `date_of_birth`, and `phone` against the user's profile using fuzzy matching (≥85% name match + exact DOB match).
   - If matched automatically: marks `kyc_verifications.status = 'verified'`, promotes user to `kyc_level = 1`, and triggers virtual bank account provisioning.
   - If partial match: sets `status = 'pending'` for manual Compliance review in the Admin Panel.
2. **Tier 2 — Document & Liveness Verification (`POST /api/v1/kyc/upload-document`)**:
   - Stores uploaded document privately in S3 (`user_documents`).
   - Optionally submits to Smile ID / Dojah OCR & facial match API; webhook updates verification confidence score for admin sign-off.

### Webhook Configuration
1. Register webhook URL in your KYC provider dashboard:
   ```
   https://api.afripay.com/api/v1/webhooks/kyc
   ```
2. Configure HMAC secret in `KYC_WEBHOOK_SECRET`.

### Test Credentials & Sandbox Mode
- Set `KYC_PROVIDER=mock` to use built-in BVN/NIN stubs (`22234567890` auto-verifies; `00000000000` simulates mismatch).
- Provider sandboxes (Dojah / Smile ID) provide sandbox API keys and documented synthetic BVN/NIN test numbers inside their developer portals.

### Go-Live Checklist
- [ ] Data Protection (NDPR / GDPR) compliance consent screen active before BVN/NIN submission
- [ ] Provider live keys configured and `KYC_PROVIDER` switched from `mock`
- [ ] BVN/NIN verification wallet funded with provider
- [ ] Encryption at rest verified on `kyc_verifications` database columns
- [ ] Private S3 bucket ACL confirmed (no public read access on `user_documents`)

---

## 7. Crypto Custody & Exchange Liquidity

AfriPay abstracts crypto pricing, deposit address generation, liquidity execution, and on-chain withdrawals behind `CryptoCustodyInterface` (compatible with **Quidax**, **Yellow Card**, **Fireblocks**, or **Binance Institutional / Broker API**).

### Required Environment Variables
```env
CRYPTO_PROVIDER=quidax        # options: mock | quidax | fireblocks | binance
CRYPTO_API_KEY=your_exchange_api_key
CRYPTO_API_SECRET=your_exchange_api_secret
CRYPTO_WEBHOOK_SECRET=your_crypto_webhook_secret
CRYPTO_BASE_URL=https://www.quidax.com/api/v1
```

### Integration Pattern
1. **Market Rates (`CryptoRateService`)**:
   - Scheduled job `SyncCryptoRates` runs every 5 minutes, pulling spot prices for `BTC`, `ETH`, and `USDT` in USD and local African fiat pairs.
   - Applies configured buy/sell spreads from `platform_settings` and writes snapshots to `crypto_rates` (cached in Redis for fast `GET /api/v1/crypto/rates` reads).
2. **Instant Buy / Sell (`POST /api/v1/crypto/buy`, `/sell`)**:
   - Locks the user's fiat and crypto ledger accounts inside a DB transaction.
   - Debits fiat wallet and credits internal crypto wallet (and vice versa on sell), recording the order in `crypto_orders`.
   - Asynchronously hedges net exposure on the liquidity exchange via queued job so user execution is sub-second while platform inventory remains market-neutral.
3. **On-Chain Deposits (`GET /api/v1/crypto/deposit/{symbol}`)**:
   - Requests a dedicated deposit address per user + network (`Bitcoin`, `ERC-20`, `TRC-20`) from the custody provider and stores it on the user's crypto wallet.
   - Custody webhook (`deposit.confirmed`) notifies AfriPay once required block confirmations are met (e.g., 2 confirmations BTC, 12 ETH, 20 TRC-20), records `blockchain_transactions`, and credits the user's crypto ledger account.
4. **On-Chain Withdrawals (`POST /api/v1/crypto/withdraw`)**:
   - Requires KYC Level 2+.
   - Moves crypto balance to `crypto_withdrawal_escrow`.
   - Withdrawals above the auto-approve threshold enter the Admin approval queue; upon approval, AfriPay signs and submits the transfer to the custody API and tracks the `tx_hash` via webhook until confirmed.

### Webhook Configuration
1. Register webhook URL in your custody/exchange dashboard:
   ```
   https://api.afripay.com/api/v1/webhooks/crypto
   ```
2. Verify HMAC signature using `CRYPTO_WEBHOOK_SECRET` and deduplicate by `tx_hash` + `vout` in `blockchain_transactions`.

### Test Credentials & Sandbox Mode
- Set `CRYPTO_PROVIDER=mock` to run with deterministic simulated market prices, synthetic deposit addresses, and instant mock order settlement.
- For blockchain testnet testing, use Fireblocks Sandbox / Quidax Sandbox with Bitcoin Testnet, Sepolia (ETH), and Nile Testnet (TRC-20 USDT).

### Go-Live Checklist
- [ ] `CRYPTO_PROVIDER` switched from `mock` to live custody provider
- [ ] API key restricted to production server IP allowlist (withdrawal permissions scoped strictly)
- [ ] Hot wallet / cold wallet sweep thresholds configured at custody provider
- [ ] `SyncCryptoRates` scheduler verified updating every 5 minutes
- [ ] Admin withdrawal approval threshold set in `platform_settings`
- [ ] Small end-to-end test completed (USDT TRC-20 deposit → sell to NGN → buy USDT → withdraw)
