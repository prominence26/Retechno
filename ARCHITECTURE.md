# Architecture

## Application flow

Laravel serves the Inertia page and session-protected form endpoints. React renders page props and posts through the Inertia router. Eloquent handles PostgreSQL persistence. Policies protect individual listings, conversations, and orders. Controllers validate inputs, call services, and redirect with status or errors. The public REST API uses the same listing scope and response fields as the marketplace.

## Hardware validation and reference data

A seller enters the manufacturer, model, profile-specific serial, battery health, RAM, storage, and chip architecture. The validation service checks actual supported values and approved RAM–storage combinations if the profile defines them. A profile may use a different serial rule for each model. A format match supports verification of submitted specifications. Confirming the physical device requires separate evidence.

An administrator verifies the manufacturer documentation before publishing a profile. Publishing a revision retains its predecessors. CSV imports preview row errors before publishing any profile. There is no bundled production OEM dataset. Demo profiles and simulator use are limited to local and test environments.

`ListingService` validates before writing a listing. It stores the accepted listing, its status audit, and the environmental record in one database transaction. Rejected attempts retain an audit reason without serial values or listing records. Uploaded images are decoded and re-encoded into WebP before serving.

## Green Impact Ledger

- E-waste diversion equals structural material mass multiplied by **0.95**.
- Avoided CO₂e equals the production baseline multiplied by **0.65** and by the battery health proportion.
- Battery degradation equals one minus the battery health proportion.

BCMath performs decimal arithmetic. Each ledger row stores the source, reference values, battery health, and formula constants. The UI displays two decimal places. Verified aggregates require completed platform order items and successful, non-simulated payments. The aggregation counts the first eligible transaction for each keyed device fingerprint. Listing estimates and demo records can be viewed individually. Direct sales have their own total.

## Checkout, fulfillment, and messaging

Checkout locks the cart and the available listing rows in a consistent order, creates a pending payment, and reserves stock for 20 minutes. Payment transitions are transactional. Terminal failure or expiry releases stock. The scheduler processes expired reservations. A successful payment moves stock to sold, after which a seller can record the courier and tracking reference. Buyers confirm receipt per item. Only eligible verified purchases permit seller reviews.

The configurable gateway has an interface for payment initiation, authoritative verification, and webhook authentication. Simulated cardless outcomes and wallet operations require local or test mode. Real deposits, withdrawals, and seller settlement are disabled. Messages are loaded from the database at five-second intervals and have participant-only access, read markers, history pagination, and a separate conversation status.

## Imagery

Generated with the built-in image tool for this workspace.

- [Marketplace hero](public/images/marketplace-hero.jpg) uses a pale periwinkle studio arrangement of a blue-gray smartphone, slim silver laptop, and exposed circuit board on the right, with blank space for the heading.
- [Authentication image](public/images/circuit-auth.jpg) is a portrait macro photo of a cobalt circuit board with teal traces and brass pins.
- [Demo listing photos](public/images/demo) are eight equally lit product photos for a laptop, smartphone, battery, camera module, LCD, back cover, tablet, and printed circuit board on pale gray-blue. These are illustrative photographs for fictional listings.
