# HomeMart: WooCommerce home & kitchen store

A custom WooCommerce store for a Sri Lankan home and kitchen shop. It has a Storefront child theme and a custom plugin, and I built it to learn how a real online shop works end to end: delivery zones, cash on delivery, AJAX cart and search, and a setup that works on cheap shared hosting.

**Live demo:** https://homemartshop.infinityfree.io (demo mode: orders are blocked, so you can try checkout without buying anything)

![HomeMart on desktop and mobile](docs/preview.jpg)

## What's in this repo

| Folder | What it is |
| --- | --- |
| `theme/` | **HomeMart** Storefront child theme (v1.2.0). It changes Storefront only through hooks; no parent templates are copied. |
| `plugin/` | **HomeMart Store Tools** plugin (v1.3.0). It holds all the shop logic, so the store keeps working if the theme changes. |

## Features

**Sri Lanka checkout**
- All 25 districts as a required "District" dropdown; postcode optional; prices shown in "Rs".
- Delivery zones: Colombo & Gampaha Rs 350, rest of the island Rs 550, free above a set amount.
- A free-delivery progress bar in the cart, mini cart and checkout ("Add Rs 2,400 more for free delivery").
- Cash on delivery hidden above a maximum order value, with a notice explaining why.
- A "Delivery instructions" field saved on the order (HPOS-compatible), shown in admin and in order emails.

**Shopping experience**
- Side cart drawer: opens on add to cart, with −/+ quantity buttons over a custom `wc_ajax` endpoint, and focus trapped while open.
- Live product search: REST endpoint `homemart/v1/search` with a 10-minute transient cache, and an accessible ARIA combobox on the front end.
- AJAX shop filters (category, price, in stock, on sale). They work without JavaScript too, and keep the URL in sync with `pushState`/`popstate`.
- "Material & care" product tab and an "Ask about this on WhatsApp" button.

**Store owner tools**
- Settings page under WooCommerce → Settings → Products → HomeMart.
- Newsletter sign-up with nonce, honeypot and rate limiting. Subscribers are saved as a private post type, with CSV export protected against formula injection.
- One-click demo setup (Tools → HomeMart setup). It runs in small steps so it finishes within free-hosting time limits: settings, zones, pages and 12 products with photos.
- Demo mode that blocks real orders.

**Theme**
- Self-hosted fonts, Storefront's Google Font and emoji script removed.
- Custom homepage sections, About page template, 4-column footer, Customizer options.
- Mobile 2-column product grid, full-width shop layout.

## Tech

WordPress 6.4+ · WooCommerce · PHP 7.4+ · Storefront · vanilla JavaScript (no jQuery in my own scripts) · REST API · AJAX

## Install

1. Install and activate **WooCommerce** and the **Storefront** theme.
2. Zip the `theme` folder and upload it in Appearance → Themes → Add New → Upload. Activate **HomeMart**.
3. Zip the `plugin` folder and upload it in Plugins → Add New → Upload. Activate **HomeMart Store Tools**.
4. Optional: go to Tools → HomeMart setup to import the demo products, zones and pages.

> To take real orders, turn off demo mode in WooCommerce → Settings → Products → HomeMart, and set up an SMTP plugin so order emails are delivered.

## Author

**Rukshana Roshan**, IT undergraduate at the University of Moratuwa
[Portfolio](https://rukshana-roshan.github.io/portfolio-rukshana/) · [GitHub](https://github.com/rukshana-roshan)

Product photos are for demonstration only.
