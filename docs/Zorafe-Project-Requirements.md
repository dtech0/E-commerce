# Zorafe E-commerce Website: Project Requirements Document

| | |
|---|---|
| **Client** | Zorafe |
| **Project** | Online sneaker and lifestyle store (Bangladesh market) |
| **Reference site** | splayd.com.bd |
| **Document status** | Draft v0.1. Pending client confirmation |
| **Date** | 2026-12-03 |

---

## 1. Project Overview

An online sneaker and lifestyle store for the Bangladesh market. The layout is similar to splayd.com.bd. The look is premium, clean, minimal and black-and-white.

**Goals**
- Sell sneakers, boots, sandals, care products and accessories online.
- Mobile-first experience (most BD traffic is mobile).
- Client manages products, orders, stock, banners and pages without a developer.

**Platform (decided)**
- **Custom build** with **Next.js** for the storefront, the backend (API routes / server actions) and the admin panel, in one codebase.
- The client's original requirement named Shopify, with WooCommerce as an alternative. The developer chose a custom build so the client owns the full source code and can host on their own server.
- Proposed supporting stack: PostgreSQL with Prisma ORM, Tailwind CSS, Docker + Nginx. See [Section 14](#14-open-decisions).

---

## 2. Branding and Design

| Item | Requirement | Status |
|---|---|---|
| Logo | White geometric "Z" mark with "ZORAFE" serif wordmark on black. File provided (JPG). | A transparent PNG or SVG is needed, plus a black-on-white version |
| Style | Premium, clean, minimal, black and white | Confirmed |
| Product page background | White | Confirmed |
| Fonts | **To be confirmed with client before starting** | Pending |
| Colors | **To be confirmed with client before starting** | Pending |

**Proposed options for client approval** (suggestion only, not final)

| Role | Option A | Option B |
|---|---|---|
| Headings (match the wordmark's serif) | Cormorant Garamond | Playfair Display |
| Body, UI, prices | Inter | Plus Jakarta Sans |
| Primary | `#000000` | `#000000` |
| Background | `#FFFFFF` | `#FFFFFF` |
| Surface / cards | `#F5F5F5` | `#F2F2F2` |
| Urgency accent (Stock limited, Deal) | `#C8102E` | `#111111` (no color) |

---

## 3. Homepage

| # | Section | Notes |
|---|---|---|
| 3.1 | Full-width banner / slider | Campaign banners. Client can edit images, text and links. |
| 3.2 | Category blocks | Image tiles linking to the main categories. |
| 3.3 | New Arrivals | Product row or grid. |
| 3.4 | Best Sellers | Product row or grid. |
| 3.5 | Deal of the Day | Highlighted deal products, ideally with a countdown. |
| 3.6 | Video section | Embeds the client's sneaker videos. Source (YouTube, Facebook, Instagram, direct upload) is to be confirmed. |
| 3.7 | Instagram and Facebook feed | Social posts or gallery. |
| 3.8 | Newsletter signup | Email capture. |

---

## 4. Navigation / Menu Categories

1. New Arrivals
2. Sneakers (sub-categories: Men, Women)
3. Boots
4. Sandals
5. Sneacare (cleaning and care products)
6. Accessories
7. Deal of the Day

> **Note:** "Sneacare" is the client's spelling, so it is kept as written. Please confirm it is intentional.

---

## 5. Product Listing Page

| Feature | Requirement |
|---|---|
| Layout | Grid with photo, name and price |
| Badges | **New** and **Stock limited** |
| Filters | Size, Brand, Color, Price |
| Sorting | Best selling, Price low to high, Price high to low, Newest |
| Pagination | **Load More** button (not numbered pages) |

**Badge rules (proposed, to confirm)**
- **New**: product added in the last 30 days, or tagged "new".
- **Stock limited**: total stock at or below 3 pairs (threshold adjustable).

---

## 6. Product Page

- Multiple photos plus a **product video**.
- **Size selector** with a **size guide popup**.
- **Color options.**
- **Stock status** (In stock, Stock limited, Sold out).
- **Product code** (SKU).
- **Add to Cart** and **Buy Now** buttons.
- **Related products.**

---

## 7. Cart and Checkout

| Area | Requirement |
|---|---|
| Accounts | Guest checkout and customer accounts |
| Payments | bKash, Nagad, Cards, Cash on Delivery |
| Delivery charges | Inside Dhaka and Outside Dhaka (rates to be provided) |
| Courier | Pathao, Steadfast or RedX (client to choose) |
| Order confirmation | SMS, email or WhatsApp (client to choose) |

**Dependencies on the client**
- Payment gateway merchant account (for example SSLCommerz, AamarPay, ShurjoPay or bKash/Nagad merchant). This usually needs a trade license, TIN, bank account and NID.
- Courier merchant account and API keys.
- SMS provider account (if SMS is chosen).
- Delivery charge amounts and any free-shipping rules.
- Cash on Delivery policy, for example whether an advance payment is needed for outside-Dhaka orders.

---

## 8. Other Pages

- About Us
- Contact Us
- FAQ
- Size Guide
- Return and Exchange Policy
- Shipping Policy
- Payment Policy
- Privacy Policy
- Terms and Conditions
- Outlets (only if the client has physical stores)

The client supplies the content. The developer can provide templates.

---

## 9. Extras

| Feature | Requirement |
|---|---|
| Mobile-first design | Bottom navigation bar: **Home, Search, Arrival, Cart, Account** |
| Performance | Fast loading. Optimized images, lazy-loaded video. |
| Chat | WhatsApp and Messenger chat buttons |
| Tracking | Facebook Pixel and Google Analytics |
| SEO | Basics: meta titles and descriptions, alt tags, sitemap, clean URLs |
| Wishlist | Save products for later |
| Discount codes | Percentage and fixed amount |

---

## 10. Admin Panel (Client Self-Management)

The client can do the following **without a developer**:
- Add and edit products (photos, video, sizes, colors, SKU, price).
- Manage orders and stock.
- Edit homepage banners and pages.
- Create discount codes.

The developer provides handover training (a short screen-recorded guide).

---

## 11. Non-Functional Requirements

- **Mobile-first**, responsive on Android and iOS browsers.
- **Performance target**: mobile page load under about 3 seconds on 4G.
- **Security**: HTTPS and secure payment handling.
- **Browser support**: current Chrome, Safari, Edge, Firefox.
- **Maintainability**: changes to content do not need code.

---

## 12. Scope Summary

**In scope:** everything in sections 2 to 10.

**Out of scope unless agreed separately:**
- Mobile apps (iOS or Android).
- Product photography and video production.
- Writing legal policy text.
- Ongoing paid subscriptions: hosting or platform fees, premium apps and plugins, SMS or WhatsApp API charges, payment gateway fees.
- Data migration from an existing store.

---

## 13. What Is Needed From the Client

| # | Item | Needed for |
|---|---|---|
| 1 | Final font and color approval | Design start |
| 2 | Logo as SVG or transparent PNG | Design |
| 3 | Domain name (can be connected later) | Launch |
| 4 | Product data sheet: name, SKU, category, brand, sizes, colors, price, stock | Catalog |
| 5 | Product photos and videos | Catalog |
| 6 | Homepage banners and campaign text | Homepage |
| 7 | Size chart (EU / UK / US / cm) | Size guide |
| 8 | Delivery charge rates | Checkout |
| 9 | Payment and courier merchant accounts, API keys | Integrations |
| 10 | Policy and page content | Pages |
| 11 | Facebook Pixel ID, GA4 ID, WhatsApp number, Messenger page link | Extras |
| 12 | Outlet addresses (if any) | Outlets page |
| 13 | Social media account links | Social feed |

---

## 14. Open Decisions

| # | Decision | Options | Notes |
|---|---|---|---|
| 1 | ~~Platform~~ | **Decided: custom Next.js (storefront + backend + admin)** | Replaces Shopify / WooCommerce |
| 2 | Hosting | Client's VPS (needs Node.js and Docker, root access) | To confirm: VPS or cPanel only |
| 2a | Database | PostgreSQL + Prisma (proposed) | To confirm |
| 2b | Media storage | Client's server, S3 or Cloudinary | To confirm |
| 3 | Fonts and colors | Section 2 options | Client approval required |
| 4 | Courier | Pathao, Steadfast or RedX | |
| 5 | Order confirmation channel | SMS, email, WhatsApp | |
| 6 | Payment gateway provider | SSLCommerz, AamarPay, ShurjoPay, bKash/Nagad direct | |
| 7 | Video source | YouTube, Facebook, Instagram, direct upload | Affects page speed |
| 8 | Outlets page | Yes or No | |

### Platform comparison (historical, for client context)

| Factor | Shopify | WooCommerce |
|---|---|---|
| Hosting | Shopify's servers (no own server) | Client's own server or hosting |
| Recurring cost | Monthly USD plan plus paid apps | Hosting only (plugins mostly one-time) |
| Admin ease | Excellent | Good |
| bKash / Nagad / courier plugins | Via third-party apps, fewer options | Many mature BD plugins |
| Theme source code | Theme only (Liquid). Backend is closed. | Full code (open-source) |
| Mobile bottom bar, Load More | Custom code or premium theme | Custom code or theme and plugins |
| Maintenance | Handled by Shopify | Updates and security handled by developer or client |

**Decision:** custom Next.js build. The client gets full source code and no platform subscription. Trade-offs: longer build time, and checkout, orders, stock, accounts, discounts, payments, courier, notifications and the admin panel must all be built and maintained. The developer must agree timeline and budget with the client for this.

---

## 15. Proposed Delivery Phases

| Phase | Work | Output |
|---|---|---|
| 1. Discovery | Confirm platform, fonts and colors, collect assets | Signed-off requirements |
| 2. Design | Homepage, listing and product page mockups (mobile first) | Approved designs |
| 3. Build | Theme, catalog setup, filters, product page features, pages | Staging site |
| 4. Integrations | Payments, shipping, courier, SMS or WhatsApp, Pixel, GA4, chat | Working checkout |
| 5. Testing | Test orders (COD and online payment, Inside and Outside Dhaka), mobile testing, speed check | Test report |
| 6. Launch and handover | Go live, admin training, documentation | Live site |

---

## 16. Acceptance Criteria (Summary)

- All items in sections 3 to 10 work on mobile and desktop.
- A test order can be completed by guest and registered user using each payment method.
- Delivery charges apply correctly for Inside Dhaka and Outside Dhaka.
- Stock decreases after orders, and badges display per the rules.
- Client can add a product, change a banner and edit a page unaided.
- Pixel and GA4 events fire correctly.

---

## Appendix: Reference Notes (splayd.com.bd)

The layout reference is splayd.com.bd. Before design starts, review it together with the client and note which parts to match exactly (header, mega-menu, product card style, footer) and which to change.

> **Source note:** a direct fetch of splayd.com.bd was blocked (HTTP 403), so the points below come from a web search summary. They are **not** a verified page audit. Review the live site with the client to confirm.

**Observed structure (unverified)**
- **Header:** logo, search, account, cart with item count.
- **Hero:** full-width campaign banner with "Shop Now" calls to action.
- **Menu:** New Arrivals, Best Sellers, Accessories, Our Outlets, plus a "Just 4 You" section.
- **Homepage grids:** trending, top-selling and deal-of-the-day products.
- **Categories:** hype sneakers (Air Force, Jordan, SB Dunk, New Balance), boots and slides, SneaCare (foam cleaner, wipes, combos) and accessories. Splayd also sells apparel (shirts, T-shirts, pants, panjabi), which is **not** in Zorafe's requirements.
- **Footer:** categories, About and Contact, outlet locations, policies (shipping, returns, payment), size guide and newsletter.
- Splayd has physical outlets (for example Bashundhara City), so Zorafe's Outlets page follows the same pattern.

