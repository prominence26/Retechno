# Retecho

Retecho is a marketplace for second-hand electronics, refurbished devices, and repair parts. It combines seller-submitted hardware checks with a reproducible environmental ledger. The Laravel 11 monolith uses React, TypeScript, Inertia, Tailwind, shadcn/ui components, and PostgreSQL.

## Local preview

When the workspace preview is running, open [Retecho](http://127.0.0.1:8000). The default development setup serves a clean catalog. The optional demonstration seeder creates clearly labeled fictional listings, a conversation, and a completed simulated order.

| Demo role | Username | Password |
|---|---|---|
| Buyer | demo_buyer | Retecho-demo-only-2026 |
| Seller | demo_seller | Retecho-demo-only-2026 |
| Parts seller | demo_parts | Retecho-demo-only-2026 |

The same account can purchase after enrolling as a seller. Administrators are provisioned through the server console. See [installation](INSTALLATION.md).

## Project guide

- [Installation](INSTALLATION.md)
- [Database](DATABASE.md)
- [Architecture](ARCHITECTURE.md)
- [REST API](API_DOCUMENTATION.md)
- [Testing](TESTING.md)
- [Deployment](DEPLOYMENT.md)

The generated image prompts are documented in [Architecture](ARCHITECTURE.md#imagery).
