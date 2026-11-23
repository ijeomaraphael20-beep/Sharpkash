# AfriPay Admin Operations Guide

## Table of Contents
1. [Admin Panel Access & Roles](#1-admin-panel-access--roles)
2. [User Management Procedures](#2-user-management-procedures)
3. [KYC Review Process](#3-kyc-review-process)
4. [Transaction Dispute Handling](#4-transaction-dispute-handling)
5. [Platform Settings Configuration](#5-platform-settings-configuration)
6. [Monitoring & Reporting](#6-monitoring--reporting)

---

## 1. Admin Panel Access & Roles

### Accessing the Admin Panel
- **Production URL**: `https://afripay.com/admin`
- **API Prefix**: `/api/v1/admin/*`
- **Authentication**: Requires an account with an assigned administrative role, verified email, and strong password. Production admin accounts must enable 2FA and rotate passwords every 90 days.
- **Session Policy**: Admin tokens expire after 4 hours of inactivity. Every write action in the admin panel is logged in `audit_logs` with the admin's user ID, IP address, and justification reason.

### Role-Based Access Control (RBAC) Matrix

| Role | Dashboard | Users (View / Suspend) | KYC Review | Transactions & Disputes | Crypto Approvals | Platform Settings | Audit Logs |
|---|---|---|---|---|---|---|---|
| `super_admin` | Full | Full | Full | Full (incl. reversals) | Full | Full | Full |
| `admin` | Full | Full | Full | View + Escalate | View + Approve (<limit) | Read-only | Full |
| `compliance_officer` | Compliance KPIs | View + Freeze | Full (Approve/Reject) | View + Flag AML | Review Withdrawals | None | Compliance Logs |
| `finance_ops` | Financial KPIs | View Only | View Only | Full Reconciliation & Reversals | Approve/Reject Withdrawals | Fee Config Only | Financial Logs |
| `support_agent` | Support KPIs | View Only | View Status Only | View Only | View Only | None | Ticket Logs |

### Provisioning a New Admin
1. Only a `super_admin` can assign administrative roles.
2. Create the user account or locate the existing staff user under **Admin → Users**.
3. Assign the minimum required role following the principle of least privilege.
4. Confirm the staff member logs in and updates their initial password immediately.
5. Upon offboarding, immediately suspend the staff account (`POST /api/v1/admin/users/{id}/suspend`) and revoke all Sanctum tokens.

---

## 2. User Management Procedures

### Searching & Inspecting Users
Navigate to **Admin → Users** (`GET /api/v1/admin/users`). Filter by email, phone number, country (`NG`, `GH`, `KE`, `ZA`, `UG`, `TZ`, `RW`), KYC level (`0–3`), or account status (`active`, `suspended`).

The user detail view (`GET /api/v1/admin/users/{id}`) displays:
- Personal profile & verification timestamps
- All multi-currency wallets & ledger balances
- Linked bank accounts & verification names
- Complete transaction, crypto order, and flight booking history
- KYC submission status & uploaded documents
- Recent login IPs and audit trail

### Suspending an Account
Use when fraud, chargeback abuse, sanctions match, or account takeover is suspected:
1. Open the user profile and click **Suspend Account** (`POST /api/v1/admin/users/{id}/suspend`).
2. Enter a clear, factual **Reason** (e.g., `"Suspected unauthorized access reported via ticket AFP-TKT-412"`). Reasons are stored permanently in `audit_logs`.
3. Suspension immediately:
   - Revokes all active API tokens (forces logout on all devices).
   - Blocks all withdrawals, transfers, crypto trades, and card/bill payments.
   - Preserves ledger records for investigation.

### Re-activating an Account
1. Confirm resolution with Compliance or Support (e.g., identity re-verified via video call or fresh ID document).
2. Click **Activate Account** (`POST /api/v1/admin/users/{id}/activate`) and record the clearance ticket ID in the audit note.

### Wallet Locking vs. Account Suspension
- Use **Wallet Lock** when a specific currency wallet has an active dispute or lien (e.g., NGN chargeback investigation) while allowing the user to view their account and communicate via support tickets.
- Use **Account Suspension** when the account itself is compromised or prohibited from platform access.

---

## 3. KYC Review Process

AfriPay enforces a 4-tier KYC framework to comply with CBN, BoG, CBK, and FATF AML/CFT guidelines.

| Tier | Verification Requirement | Default Daily Limit (NGN Equiv.) | Capabilities Unlocked |
|---|---|---|---|
| **Level 0** | Email verified only | ₦10,000 | View app, receive deposits, buy airtime/data |
| **Level 1** | BVN / NIN / National ID verified | ₦200,000 | Bank withdrawals, P2P transfers, crypto buy/sell, flights |
| **Level 2** | Government Photo ID + Proof of Address approved | ₦2,000,000 | Higher limits, on-chain crypto withdrawals |
| **Level 3** | Enhanced Due Diligence (EDD) + Source of Funds | Custom / Unlimited | Institutional / high-volume trading |

### Reviewing Pending Applications
Navigate to **Admin → KYC Queue** (`GET /api/v1/admin/kyc?status=pending`). Applications are ordered FIFO (oldest first); SLA target is **< 2 business hours**.

#### Step-by-Step Verification Checklist
1. **Identity Match**: Confirm full name and date of birth on the government ID match the registered user profile and BVN/NIN response. Minor middle-name omissions are acceptable; completely mismatched names must be rejected.
2. **Document Authenticity**:
   - Inspect high-resolution image via the temporary pre-signed viewer.
   - Verify document is not expired (passport, driver's license, national ID).
   - Check for signs of digital tampering, cropped edges, glare obscuring MRZ/photo, or screenshots of screens.
3. **Proof of Address (Level 2)**:
   - Utility bill or bank statement must be dated within the last **90 days**.
   - Name and residential address must match the user's submitted profile.
4. **Sanctions & PEP Check**:
   - Confirm automated screening returned no unresolved PEP/OFAC/UN sanctions hit. Escalate any fuzzy match to the Lead Compliance Officer before taking action.

#### Approving or Rejecting
- **Approve** (`POST /api/v1/admin/kyc/{kyc_id}/approve`): Automatically upgrades `users.kyc_level`, updates transaction limits, logs the decision, and notifies the user via email + in-app notification.
- **Reject** (`POST /api/v1/admin/kyc/{kyc_id}/reject`): Provide a specific, actionable rejection reason so the user knows how to fix it (e.g., `"Passport expired on 2023-11-01. Please upload a valid unexpired ID."`). Avoid vague messages like `"Rejected"`.

---

## 4. Transaction Dispute Handling

### Common Dispute Categories & Resolution SOPs

#### A. Deposit Made, Not Credited to Wallet
1. Obtain the user's payment reference or bank receipt from the support ticket.
2. Search `Admin → Transactions` (`GET /api/v1/admin/transactions?reference=...`) and check `webhook_events` for the provider reference.
3. Cross-check the payment status directly in the **Paystack** or **Flutterwave** merchant dashboard.
4. **If provider shows `success` but AfriPay shows `pending`**:
   - Trigger webhook replay or manual verification via the reconciliation tool.
   - Never manually edit database balances directly; always credit through the idempotent settlement job so double-entry `ledger_entries` remain balanced.
5. **If provider shows `abandoned` or `failed`**:
   - Inform the user with the provider status timestamp; advise them that their bank auto-reverses failed debits within 24–72 hours.

#### B. Bank Withdrawal Stuck in `pending` or Not Received
1. Locate the transaction in `Admin → Transactions` and retrieve the provider transfer reference (`bank_transfers.provider_reference`).
2. Check the disbursement status on the Paystack/Flutterwave Transfers dashboard.
3. **If provider status is `failed` or `reversed`**:
   - Confirm the automatic reversal webhook credited the user's wallet. If the webhook was missed, trigger reconciliation to reverse the escrow hold back to the user's wallet.
4. **If provider status is `success`**:
   - Download the NIP Session ID / transfer receipt from the payment provider and attach it to the support ticket so the user can trace it with their receiving bank.

#### C. Failed Airtime / Data / Bill Payment Debited
1. Check the fulfillment status (`airtime_purchases`, `data_purchases`, or `bill_payments`) and operator reference.
2. For prepaid electricity tokens, retrieve the saved `token` field and resend it to the user if SMS delivery failed.
3. If the VTU/bill provider confirms the vend failed or timed out without delivery, escalate to `finance_ops` to execute an official ledger reversal (`txn.status = reversed`) back to the user's wallet.

#### D. Crypto Withdrawal Review
High-value crypto withdrawals or Level 2 first-time withdrawals pause in `Admin → Crypto → Pending Withdrawals` (`GET /api/v1/admin/crypto/withdrawals/pending`).
1. Verify destination address format matches the requested network (e.g., `T...` for TRC-20, `0x...` for ERC-20, `bc1...` for Bitcoin).
2. Confirm the user has no open fraud flags or recent password/email changes within the last 24 hours.
3. Click **Approve** (`POST /api/v1/admin/crypto/withdrawals/{id}/approve`) to broadcast via the custody provider, or **Reject** (`POST /api/v1/admin/crypto/withdrawals/{id}/reject`) to unlock funds back to the user's crypto balance.

---

## 5. Platform Settings Configuration

Navigate to **Admin → Settings** (`GET /api/v1/admin/settings` and `PUT /api/v1/admin/settings`). Changes take effect immediately via cached `platform_settings` invalidation and are logged in `audit_logs`.

### Configurable Parameters

| Setting | Description | Operational Guidance |
|---|---|---|
| `platform_maintenance_mode` | Puts user API into read-only/maintenance response (`503`) | Enable only during scheduled maintenance windows; notify users 24h in advance |
| `sandbox_mode` | Toggles mock vs. live external adapters | **Must always be `false` in production** |
| `default_currency` | Fallback display currency (`NGN`) | Change only with executive approval |
| `supported_countries` | Enabled signup countries (`NG,GH,KE,ZA,UG,TZ,RW`) | Remove a country temporarily if local rail is down |
| `transfer_fee_flat` / `transfer_fee_percentage` | P2P transfer pricing | Typically `0.00` for promotional growth |
| `withdrawal_fee_flat` / `withdrawal_fee_percentage` | Bank payout fees | Keep aligned with Paystack/Flutterwave transfer tariffs |
| `crypto_buy_fee_percentage` / `crypto_sell_fee_percentage` | Spread/commission on crypto orders | Review weekly against exchange liquidity costs |
| `referral_reward_amount` / `referral_reward_currency` | Bonus paid when referee qualifies | Monitor referral abuse metrics when raising bonus |

### Emergency Circuit Breakers
If a third-party provider experiences an outage or anomalous pricing (e.g., stale crypto rates):
1. Force a crypto rate refresh: `POST /api/v1/admin/crypto/rates/refresh`.
2. Disable the affected rail in `platform_settings` or switch to the fallback provider (e.g., route NGN deposits from Paystack to Flutterwave).
3. Post an incident update on `https://status.afripay.com`.

---

## 6. Monitoring & Reporting

### Daily Operational Routine (Finance & Ops)
1. **08:00 WAT — Dashboard Review (`GET /api/v1/admin/dashboard`)**:
   - Check `pending_kyc`, `pending_withdrawals`, `open_support_tickets`, and `transaction_volume_today`.
   - Investigate any sudden spike in failed transactions (>2% failure rate).
2. **09:00 WAT — Reconciliation Audit**:
   - Review overnight `reconciliation_records` generated by the hourly `ReconcileTransactions` scheduler job.
   - Verify the **Ledger Trial Balance**: total debits must strictly equal total credits across `ledger_entries`.
   - Verify total user wallet liabilities match aggregate balances held in Paystack, Flutterwave, bank settlement accounts, and crypto custody wallets.
3. **14:00 WAT — Queue & Webhook Health**:
   - Check Supervisor worker status and Laravel `failed_jobs` count.
   - Retry any transiently failed webhook jobs after verifying idempotency.
4. **Weekly (Monday 08:00 WAT)**:
   - Review the automated `SendWeeklyReport` email covering 7-day user growth, revenue by vertical (withdrawals, crypto, VTU, bills, flights), KYC turnaround times, and dispute resolution SLA.

### Escalation Matrix

| Severity | Examples | Response SLA | Escalate To |
|---|---|---|---|
| **P1 — Critical** | Ledger imbalance, API down, suspected breach, unauthorized payout | 15 minutes | On-Call Engineer + CTO + Head of Compliance |
| **P2 — High** | Primary payment provider failing, queue backlog >1,000, crypto rate feed stale | 30 minutes | Backend Lead + Finance Ops |
| **P3 — Medium** | Single VTU network down, KYC queue exceeding 4h SLA, flight search errors | 2 hours | Operations Manager |
| **P4 — Low** | Cosmetic admin UI bug, single user receipt inquiry | 1 business day | Support Team |
