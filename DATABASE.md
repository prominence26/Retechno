# Database

PostgreSQL is the application database. Migrations define the schema, relationships, unique keys, and operational indexes. The main record groups are below.

| Domain | Records |
|---|---|
| Identity | Users, profiles, social identities, OTP challenges, sessions, password resets, addresses |
| Hardware | Categories, brands, models, immutable reference versions, reference sources |
| Catalog | Listings, private image metadata, listing status history, favorites, comparisons, search history |
| Impact | One immutable calculation snapshot per listing, with a unique foreign key |
| Orders | Carts, cart items, orders, items, payment, payment events, shipments |
| Wallet | An account per user, append-only transaction records, simulated payment preferences |
| Communication | Conversations, messages, database notifications |
| Governance | Seller reviews, reports, support requests, audit records |

User roles use a constrained column with buyer, seller, and administrator values. Money is stored in whole Indonesian rupiah. Environmental values use decimal columns. Sensitive serials and shipping addresses use Laravel encryption. A keyed device fingerprint supports duplicate checks without making serial data public. Back up the application key with the database. Key rotation requires a fingerprint migration or a stable dedicated fingerprint key to preserve historical deduplication.

Profiles use successive rows, preserving the exact profile used by every listing. The green ledger includes the reference snapshot and formula version. Orders capture price and destination at checkout. Status history captures the transition and actor. Report and review uniqueness keys prevent duplicate submissions. Conversation uniqueness is per buyer and listing.

```sh
php artisan migrate
php artisan migrate:status
php artisan db:seed
```
