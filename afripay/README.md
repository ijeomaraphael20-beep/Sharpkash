# AfriPay — Pan-African Fintech Platform

AfriPay is a comprehensive, production-ready fintech platform designed for Africa. It provides a unified wallet, multi-currency support, crypto trading, airtime/data top-up, bill payments, flight booking, and KYC-verified financial services across Nigeria, Ghana, Kenya, South Africa, Uganda, Tanzania, and Rwanda.

---

## Project Structure

```
afripay/
├── backend/                # Laravel 10 REST API (PHP 8.2)
├── frontend/               # React 18 + TypeScript + Vite SPA
├── documentation/          # All project documentation
│   ├── README.md           # Main project readme
│   ├── API.md              # Full API reference
│   ├── DEPLOYMENT.md       # Production deployment guide
│   ├── DEVELOPER_GUIDE.md  # Developer onboarding & architecture
│   ├── ADMIN_GUIDE.md      # Admin panel operations guide
│   └── INTEGRATIONS.md     # Third-party integrations guide
└── deployment/             # Docker & infrastructure configs
    ├── docker-compose.yml
    ├── .env.example
    ├── supervisor.conf
    └── docker/
        ├── nginx/
        │   ├── nginx.conf
        │   └── sites/afripay.conf
        ├── php/Dockerfile
        └── frontend/Dockerfile
```

---

## Quick Start

### Prerequisites
- Docker 24+ and Docker Compose v2
- Node.js 20+ (for local frontend development)
- PHP 8.2+ and Composer (for local backend development)

### Docker (Recommended)
```bash
cd afripay
cp deployment/.env.example deployment/.env
# Edit deployment/.env with your credentials
docker compose -f deployment/docker-compose.yml up -d
# Run migrations
docker compose -f deployment/docker-compose.yml exec php-fpm php artisan migrate --seed
```

App will be available at `http://localhost` (or your configured domain).

### Local Development
See [documentation/README.md](documentation/README.md) for the full local development setup.

---

## Documentation

| Document | Description |
|---|---|
| [README.md](documentation/README.md) | Full project overview, tech stack, architecture |
| [API.md](documentation/API.md) | Complete REST API reference |
| [DEPLOYMENT.md](documentation/DEPLOYMENT.md) | Production deployment guide |
| [DEVELOPER_GUIDE.md](documentation/DEVELOPER_GUIDE.md) | Architecture, adding features, testing |
| [ADMIN_GUIDE.md](documentation/ADMIN_GUIDE.md) | Admin operations and procedures |
| [INTEGRATIONS.md](documentation/INTEGRATIONS.md) | Payment, KYC, and third-party integrations |

---

## Support

- **Email**: support@afripay.com
- **Developer Docs**: https://docs.afripay.com
- **Status Page**: https://status.afripay.com
