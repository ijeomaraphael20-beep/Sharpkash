# AfriPay — Project Documentation

## Table of Contents
1. [Project Overview](#1-project-overview)
2. [Tech Stack](#2-tech-stack)
3. [Architecture Diagram](#3-architecture-diagram)
4. [Quick Start Guide](#4-quick-start-guide)
5. [Environment Setup](#5-environment-setup)
6. [Running Locally](#6-running-locally)
7. [Running Tests](#7-running-tests)
8. [API Documentation](#8-api-documentation)
9. [Contributing Guidelines](#9-contributing-guidelines)

---

## 1. Project Overview

**AfriPay** is a full-stack African fintech platform that enables users across seven African countries (Nigeria, Ghana, Kenya, South Africa, Uganda, Tanzania, Rwanda) to:

- Create and manage multi-currency wallets (NGN, GHS, KES, ZAR, UGX, TZS, RWF, USD)
- Buy, sell, and hold crypto assets (BTC, ETH, USDT)
- Purchase airtime and data bundles from local telecoms
- Pay utility bills (electricity, cable TV, internet)
- Book domestic and international flights
- Complete KYC verification (BVN, NIN, document upload)
- Send and receive money (peer-to-peer transfers, bank withdrawals)
- Earn and redeem referral rewards
- Raise support tickets

The platform is built for **production scale** with a double-entry accounting ledger, idempotent transactions, role-based access control, audit logging, and sandbox mode for all third-party integrations.

---

## 2. Tech Stack

### Backend
| Layer | Technology |
|---|---|
| Framework | Laravel 10 (PHP 8.2) |
| Database | MySQL 8.0 |
| Cache / Queue | Redis 7 |
| Authentication | Laravel Sanctum (token-based) |
| Authorization | Spatie Laravel Permission |
| Payments | Paystack, Flutterwave |
| Crypto | Exchange API adapter (mock/live) |
| KYC | BVN/NIN stub + document provider |
| Flights | Duffel / Travu adapter |
| Airtime/Data | VTU.ng / Reloadly adapter |
| Email | SMTP / Mailgun / SES |
| SMS | Termii / Africa's Talking adapter |
| File Storage | S3-compatible (AWS / MinIO) |
| Search | MySQL Full-Text (optional Meilisearch) |
| Scheduler | Laravel Scheduler + Supervisor |
| Testing | PHPUnit + Pest |

### Frontend
| Layer | Technology |
|---|---|
| Framework | React 18 + TypeScript |
| Bundler | Vite 5 |
| State Management | Zustand + React Query |
| Routing | React Router 6 |
| UI | shadcn/ui + Tailwind CSS 3 |
| Forms | React Hook Form + Zod |
| Charts | Recharts |
| HTTP | Axios |
| Testing | Vitest + React Testing Library |

### Infrastructure
| Component | Technology |
|---|---|
| Web Server | Nginx |
| Containerisation | Docker + Docker Compose |
| Process Manager | Supervisor |
| SSL | Let's Encrypt / Certbot |
| Monitoring | Laravel Telescope (dev) + Sentry |
| CI/CD | GitHub Actions |

---

## 3. Architecture Diagram

```
                        ┌──────────────────────────────────────────────┐
                        │                   INTERNET                    │
                        └──────────────────┬───────────────────────────┘
                                           │ HTTPS :443
                        ┌──────────────────▼───────────────────────────┐
                        │              NGINX (Reverse Proxy)            │
                        │   • SSL Termination  • Rate Limiting          │
                        │   • Security Headers • Gzip Compression       │
                        └────────┬─────────────────────┬───────────────┘
                                 │                     │
                   /api/v1/*     │                     │  /* (SPA)
           ┌───────────▼─────────┐          ┌──────────▼──────────┐
           │   Laravel 10 API    │          │  React 18 SPA Build  │
           │   (PHP-FPM 8.2)     │          │   (Static Files)     │
           └──┬──────────────────┘          └─────────────────────┘
              │
    ┌─────────┼──────────────────────────────┐
    │         │                              │
    ▼         ▼                              ▼
┌───────┐  ┌───────────────┐         ┌─────────────────┐
│MySQL 8│  │ Redis 7       │         │  Queue Workers  │
│       │  │ • Cache       │         │  (Supervisor)   │
│ Main  │  │ • Sessions    │         │  • Notifications│
│  DB   │  │ • Queues      │         │  • Webhooks     │
│       │  │ • Rate Limit  │         │  • Settlements  │
└───────┘  └───────────────┘         └────────┬────────┘
                                              │
                              ┌───────────────┼────────────────┐
                              │               │                │
                              ▼               ▼                ▼
                       ┌──────────┐   ┌──────────────┐  ┌──────────┐
                       │ Paystack │   │ Flutterwave  │  │   VTU/   │
                       │ Payment  │   │  Payment     │  │ Reloadly │
                       └──────────┘   └──────────────┘  └──────────┘
                              │               │
                              ▼               ▼
                       ┌──────────┐   ┌──────────────┐
                       │  Duffel  │   │ KYC Provider │
                       │ Flights  │   │ BVN/NIN/Docs │
                       └──────────┘   └──────────────┘

Double-Entry Ledger Model:
─────────────────────────
  Every financial operation creates paired ledger_entries:
  DEBIT user_wallet_account  ←→  CREDIT platform_liability_account
  Ensures zero-sum accounting and full auditability.
```

---

## 4. Quick Start Guide

### Docker (fastest)

```bash
# 1. Clone
git clone https://github.com/your-org/afripay.git
cd afripay

# 2. Configure environment
cp deployment/.env.example deployment/.env
# Fill in at minimum: DB passwords, APP_KEY, Paystack/Flutterwave keys

# 3. Start all services
docker compose -f deployment/docker-compose.yml up -d

# 4. Generate app key & run migrations
docker compose -f deployment/docker-compose.yml exec php-fpm php artisan key:generate
docker compose -f deployment/docker-compose.yml exec php-fpm php artisan migrate --seed

# 5. Build frontend assets (already done in Docker build, but for dev)
docker compose -f deployment/docker-compose.yml exec frontend npm run build
```

Open http://localhost in your browser.

Admin credentials (from seeder):
- Email: `admin@afripay.com`
- Password: `Admin@1234` *(change immediately)*

---

## 5. Environment Setup

### macOS (local development)

```bash
# Install Homebrew dependencies
brew install php@8.2 composer mysql@8.0 redis node@20

# Link PHP 8.2
brew link php@8.2 --force

# Start MySQL and Redis
brew services start mysql@8.0
brew services start redis

# Configure MySQL
mysql -u root -e "CREATE DATABASE afripay; CREATE USER 'afripay'@'localhost' IDENTIFIED BY 'secret'; GRANT ALL ON afripay.* TO 'afripay'@'localhost';"
```

### Ubuntu 22.04

```bash
# PHP 8.2
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.2 php8.2-fpm php8.2-mysql php8.2-redis php8.2-gd \
    php8.2-zip php8.2-bcmath php8.2-intl php8.2-xml php8.2-curl php8.2-mbstring

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Node 20
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs

# MySQL 8
sudo apt install -y mysql-server
sudo mysql_secure_installation

# Redis
sudo apt install -y redis-server
```

---

## 6. Running Locally

### Backend

```bash
cd afripay/backend

# Install dependencies
composer install

# Copy and configure environment
cp ../.env.example .env
# Edit .env: set DB_HOST=127.0.0.1, DB_DATABASE=afripay, DB_USERNAME=afripay, DB_PASSWORD=secret

# Generate application key
php artisan key:generate

# Run migrations and seed
php artisan migrate --seed

# Generate IDE helpers (optional)
php artisan ide-helper:generate

# Start development server
php artisan serve --port=8000

# In a separate terminal: start queue worker
php artisan queue:work --queue=notifications,transactions,default

# In a separate terminal: start scheduler (runs every minute)
php artisan schedule:work
```

Backend API available at: `http://localhost:8000/api/v1`

### Frontend

```bash
cd afripay/frontend

# Install dependencies
npm install

# Configure API endpoint
cp .env.example .env.local
# Set VITE_API_URL=http://localhost:8000

# Start dev server
npm run dev
```

Frontend available at: `http://localhost:5173`

---

## 7. Running Tests

### Backend (PHPUnit / Pest)

```bash
cd afripay/backend

# Create test database
mysql -u root -e "CREATE DATABASE afripay_test;"

# Run all tests
php artisan test

# Run with coverage
php artisan test --coverage --min=80

# Run specific test suite
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit

# Run specific test file
php artisan test tests/Feature/Auth/AuthTest.php

# Run specific test method
php artisan test --filter=test_user_can_register
```

### Frontend (Vitest)

```bash
cd afripay/frontend

# Run all tests
npm test

# Run with coverage
npm run test:coverage

# Run in watch mode
npm run test:watch

# Run E2E tests (Playwright)
npm run test:e2e
```

### Code Quality

```bash
# Backend: Laravel Pint (code style)
./vendor/bin/pint

# Backend: PHPStan (static analysis)
./vendor/bin/phpstan analyse

# Frontend: ESLint
npm run lint

# Frontend: TypeScript check
npm run type-check
```

---

## 8. API Documentation

The full API reference is available in [API.md](API.md).

**Base URL**: `https://api.afripay.com/api/v1` (production)  
**Base URL (staging)**: `https://staging-api.afripay.com/api/v1`

Interactive docs (Swagger UI): `https://api.afripay.com/docs` *(generated from OpenAPI spec)*

Authentication: Bearer token via `Authorization: Bearer {token}` header.

---

## 9. Contributing Guidelines

### Git Workflow

```
main          ← production-ready code only, tagged releases
develop       ← integration branch, PRs merge here
feature/*     ← feature branches (from develop)
fix/*         ← bug fix branches
hotfix/*      ← critical production fixes (from main)
```

### Branch Naming
- `feature/wallet-p2p-transfer`
- `fix/kyc-document-upload-500`
- `hotfix/transaction-duplication-prod`

### Commit Messages (Conventional Commits)
```
feat(wallet): add P2P transfer between users
fix(kyc): handle document upload >5MB gracefully
chore(deps): upgrade laravel/sanctum to 3.3
docs(api): add crypto endpoints to API.md
test(auth): add email verification flow tests
refactor(ledger): extract balance calculation to LedgerService
```

### Pull Request Checklist
- [ ] Code follows PSR-12 (backend) / ESLint config (frontend)
- [ ] All existing tests pass
- [ ] New feature has tests (aim for ≥80% coverage on new code)
- [ ] `CHANGELOG.md` updated
- [ ] `API.md` updated if endpoints changed
- [ ] Database migrations are reversible (`down()` method implemented)
- [ ] No secrets or credentials committed
- [ ] `.env.example` updated if new env vars added
- [ ] PR description explains the change and links to issue

### Code Style
- **PHP**: Follow PSR-12. Run `./vendor/bin/pint` before committing.
- **TypeScript**: Follow project ESLint + Prettier config. Run `npm run lint:fix`.
- **SQL**: Migrations use descriptive names. Never modify existing migrations; create new ones.
- **API**: Follow RESTful conventions. All responses use the standard envelope format.

### Review Process
1. Open a PR against `develop`
2. At least one reviewer approval required
3. CI must pass (tests, lint, type-check)
4. Squash merge preferred for feature branches

### Reporting Security Issues
**Do not open public issues for security vulnerabilities.** Email `security@afripay.com` with details. We follow responsible disclosure and respond within 48 hours.
