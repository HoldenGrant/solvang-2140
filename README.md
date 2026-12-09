# Solvang 2140: WordPress theme

`solvang-2140/` is a classic WordPress theme in plain PHP, CSS and JavaScript.
**The server needs no Node.js and no build step.** Upload the folder to
`wp-content/themes/` and activate it.

The original React prototype in `../src` is untouched and still runs with `npm run dev` (port 5175).

## Requirements

- WordPress 6.5+, PHP 8.1+
- **ACF Pro** for WP Admin → Cabin. Without it the site still works and shows the
  built-in content from `inc/cabin-defaults.php`.

## Repository and LocalWP

This repo (github.com/HoldenGrant/solvang-2140) is the `wp-content` folder of the LocalWP site
`solvang` (http://solvang.local): `~/Local Sites/solvang/app/public/wp-content`. `.gitignore`
tracks only Solvang's own code and docs:

- `themes/solvang-2140`: the theme
- `plugins/solvang-booking`: reservations, Stripe deposit, emails
- `docs/brand/logo`: logo concepts, final kit and generator scripts
- `README.md`: this file

WordPress core, uploads, other plugins (ACF) and the database are not in the repo. Move the
database with a migration plugin; on the server, the repo's folders go into `wp-content`.

`~/Documents/mountain-cabin` (the original React prototype) has shortcuts into this folder:
`wordpress/solvang-2140`, `wordpress/solvang-booking`, `wordpress/README.md` and `brand`.

Edit files here; refresh the browser. Nothing to compile.

## Where things are

```
solvang-2140/
├── style.css               theme header
├── functions.php           loads inc/*
├── front-page.php          HOMEPAGE TEMPLATE: the page, section by section
├── page.php                every other Page (About, Booking Terms, Privacy Policy, your own)
├── page-contact.php        the Contact page (details + form)
├── header.php, footer.php  shared top/bottom for page.php and page-contact.php
├── index.php               required fallback → front-page.php
├── template-parts/         one file per section, in page order:
│   ├── preloader.php
│   ├── navbar.php
│   ├── hero.php            room walkthrough (room copy at the top of the file)
│   ├── story.php
│   ├── gallery.php         "A day at 2,140 m" chapters + lightbox
│   ├── floor-plan.php      room data + SVG plan
│   ├── ridge.php           map landmarks + site metrics
│   ├── amenities-seasons.php
│   ├── booking.php         calendar shell + stay ledger
│   ├── footer.php
│   └── checkout-modal.php
├── inc/
│   ├── acf-fields.php      WP Admin → Cabin fields (registered in code)
│   ├── cabin-defaults.php  built-in content, used when a field is empty
│   ├── cabin-data.php      solvang_cabin(): ACF + defaults; nightly-rate pricing
│   ├── assets.php          enqueues CSS/JS, prints window.SOLVANG for the scripts
│   ├── pages.php           creates the info pages once; the [cabin] shortcode
│   ├── page-content/       starting text of those pages (only used when creating them)
│   ├── icons.php           inline SVG icons: solvang_icon('arrow-right', 'h-4 w-4')
│   ├── template-helpers.php  solvang_swap() for JS-toggled classes
│   └── setup.php           theme supports, strips emoji/block CSS
├── assets/
│   ├── css/app.css         precompiled Tailwind (see tools/tailwind/README.md)
│   ├── css/custom.css      your own CSS, loaded last
│   ├── js/core.js          shared helpers, stay state, pricing, smooth scroll
│   ├── js/nav.js, hero.js, sections.js, booking.js, footer.js
│   ├── js/vendor/          GSAP 3.15.1, ScrollTrigger, Lenis 1.3.30 (self-hosted)
│   ├── images/, videos/
└── tools/
    ├── seed-acf.php        copies the built-in content into ACF (WP-CLI)
    └── tailwind/           input.css + how to regenerate app.css

solvang-booking/            the booking plugin
├── solvang-booking.php     constants (48h hold, 30-night max, 12 months ahead)
└── includes/
    ├── reservations.php    the Reservation post type + its fields
    ├── availability.php    which nights are taken
    ├── pricing.php         server-side quote + validation
    ├── settings.php        Reservations → Payments page (keys, mode, deposit %)
    ├── stripe.php          deposit hold/charge/release, webhook, Stripe.js
    ├── rest.php            the public API the calendar calls
    └── admin.php           list columns, Confirm/Decline, edit box
```

## Editing content

**WP Admin → Cabin** has these tabs: Details, Pricing & seasons, Gallery,
Amenities, Add-ons and Guestbook. A season's "Base nightly rate" is what the
calendar charges for those months, plus the weekend and holiday uplifts.

To fill ACF with the built-in content (first install):

```bash
wp eval-file wp-content/themes/solvang-2140/tools/seed-acf.php
```

Hero room copy, floor-plan rooms, ridge landmarks and section headings are
still edited in their template-part files. They're arrays at the top of each file.

## Info pages: About, Contact, Booking Terms, Privacy Policy

They're normal WordPress Pages: edit them in **WP Admin → Pages**. The theme creates them
the first time an admin opens WP Admin (on the live server too), and never overwrites a page
that already exists. Delete or unpublish one and it disappears from the footer.

Inside the text, `[cabin field="…"]` inserts a live value, so the terms always match the
settings: `checkInTime`, `checkOutTime`, `minNights`, `maxGuests`, `elevation`, `deposit`,
`hold_hours`, `cancel_days`, `cleaning`, `tax`, `email_link`, and the business details
`legalName`, `legalAddress`, `vatNumber`, `cinCode`. `[cabin link="contact" text="Send us a message"]`
links to another info page.

**Before launch: fill in WP Admin → Cabin → Business & legal** (legal name, address, VAT
number / Partita IVA, CIN). Until then the Booking Terms and Privacy Policy show a
highlighted reminder where each detail goes. The CIN also appears in the footer once set.
The legal texts are a careful starting point written for this site, not legal advice: have
them checked by an Italian lawyer or accountant.

**Contact form:** messages are saved under **Reservations → Messages** and emailed to the
booking email (Cabin → Details) with Reply-To set to the guest. Saving comes first, so nothing
is lost if email sending isn't set up; the Messages list flags any email that failed.

## Manage Booking (guest status lookup)

`/my-booking/` (page template `page-my-booking.php`, script `assets/js/lookup.js`) lets a
guest check their request with **booking reference + the email they booked with**, and
see the status, dates, price breakdown and deposit state. Both must match, so knowing a code
alone shows nothing; a wrong email and a made-up code give the same "not found" answer, and
lookups are rate-limited (10 per 10 minutes per IP). Phone and notes are never returned.

The wording for each status (awaiting confirmation, confirmed, not available, expired,
not completed) is in `page-my-booking.php`; the intro above the form is the page's own text
in WP Admin → Pages. The guest reaches it from the footer, the confirmation screen and the
"Check status" button on the booking banner. On the device they booked from it fills in
and looks up automatically; `?code=SLV-…` in the link pre-fills the reference.
Endpoint: `POST /wp-json/solvang/v1/lookup` (`includes/lookup.php` in the plugin).

## Media, fonts and colours

**Originals** of every photo and video are kept in `_originals/` (next to the theme, not
deployed). The theme ships encoded copies made from them:

- **Videos** (`assets/videos/`): 1600px H.264 for desktop, 720p in `videos/720/` for phones and
  tablets, no audio track. The scroll-scrubbed entry clip has a keyframe every 0.5 s so scrubbing
  stays smooth. Desktop fetches the entry clip up front (it scrubs); phones only when "Step inside"
  is tapped. 65 MB → 22 MB desktop / 12 MB phone. Re-encode a clip:
  `ffmpeg -i in.mp4 -an -vf scale=1600:-2 -c:v libx264 -preset slow -crf 26 -g 48 -pix_fmt yuv420p -movflags +faststart out.mp4`
  (entry clip: `-g 12 -keyint_min 12 -sc_threshold 0`; phone: `scale=1280:-2 -crf 27`).
- **Photos** (`assets/images/`): each `name.jpg` has `name.webp` and `name-800.webp`
  (`cwebp -q 78 -m 6`, `-resize 800 0`); `solvang_img()` writes `src`/`srcset`/`sizes`.
  Photos uploaded in WP Admin use WordPress's own resized copies, saved as WebP
  (`inc/setup.php`); after uploading many old images, run Tools → Regenerate Thumbnails.
- **Fonts** are self-hosted in `assets/fonts/` (latin, variable, SIL OFL), `@font-face` in
  `tools/tailwind/input.css`; the body and display faces are preloaded.
- **Colours** are named in `@theme` in `tools/tailwind/input.css` (`basalt`, `lichen`, `spruce`,
  `mist`, `ember`, `night`…) and used as `text-basalt`, `bg-spruce/80`; change a colour there and
  rebuild app.css. One-off shades stay written as hex where they're used.

## Logo and favicon

The logo is the "Benchmark" mark: the surveyor's level bar over a broad arrow (2,140 m is a measured altitude). Full kit, usage rules and the generator script live in `docs/brand/logo/kit/` (`GUIDELINES.md`), outside the theme.

- Header and booking modal draw it with `solvang_logo_mark($class)` (`inc/icons.php`). It paints in spruce, or white with an ember bar inside `.dark-surface` (CSS in `tools/tailwind/input.css`).
- Footer closes with the full lockup (mark + name + digits, kit proportions). The letters keep the hover-lift animation (`assets/js/footer.js`), and the mark lights up while the wordmark is hovered.
- The homepage preloader (`template-parts/preloader.php`) builds the stacked lockup: the arrow rises, the level bar draws out, the name settles, all CSS-only within the existing 0.68s before the fade. It's skipped under reduced motion.
- The WP admin login screen is restyled to match the site: stacked lockup linking to the site, stone background, white card, spruce button/focus/links, tinted notices. Styles in `assets/css/login.css`, loaded by `inc/login.php`.
- The admin bar (site + WP admin) shows the mark in place of the house/dashboard icon next to the site name, as a CSS mask so it follows the bar's colours. The WordPress "W" menu is removed (`inc/login.php`).
- WP admin Dashboard: a "Solvang 2140" panel pinned to the top (`inc/dashboard.php`) with the logo, booking requests waiting for a decision, the next 3 arrivals (60 days) and quick links. The Reservations menu uses the mark as its icon (`solvang-booking/includes/reservations.php`).
- Manage Booking: the lookup result is a branded pass with the logo lockup next to the status badge (`page-my-booking.php`). Templates get the split name from `solvang_brand_parts()` (`inc/template-helpers.php`).
- Emails open with `assets/brand/logo-email.png` (2× PNG; most mail apps block SVG), linked to the site, alt text = cabin name. It falls back to plain text if the file is missing; override with the `solvang_booking_email_logo_url` filter.
- Header name: "SOLVANG" in Plus Jakarta Sans, the trailing number in JetBrains Mono. Both come from the Cabin name field, split at the last space.
- Favicons are in `assets/brand/` and printed by `solvang_favicon_tags()` (`inc/assets.php`) on the site, WP admin and login page, only while no Site Icon is set in WP Admin → Appearance → Customize → Site Identity. To use the kit there, upload `docs/brand/logo/kit/web/icon-512.png`.

## How the JS works

Every state a section can be in is rendered by PHP. JS only shows, hides and
toggles it. Elements whose look changes carry `data-on` / `data-off` class lists
(printed by `solvang_swap()`), and `Solvang.swap(el, true|false)` switches
between them. Only the calendar grid and price breakdown are built in JS.

## Booking: the `solvang-booking` plugin

`solvang-booking/` (next to the theme) is a separate plugin that turns the calendar
into real bookings. It is symlinked into LocalWP the same way, into `wp-content/plugins/`.

- **WP Admin → Reservations** lists requests with status, stay, guests, contact and total.
  Hover a row for **Confirm** / **Decline**. "Add reservation or date block" lets you block
  dates yourself (owner stay, phone booking); set the status to *Blocked*.
- A guest's "Request to Book" creates a **pending** reservation that holds the dates for
  48 hours. Confirm it and the dates stay blocked; decline it, or let the hold run out,
  and they open again.
- The server re-prices every request with the theme's `solvang_nightly_rate()` and the
  Cabin fees, so the price a guest sees in the browser can't be tampered with.
- Overlaps are refused under a database lock, so two guests can't book the same night.
- Spam guards: a hidden honeypot field and 5 attempts per IP per 10 minutes.

REST API (`/wp-json/solvang/v1/`): `GET availability`, `POST quote`, `POST reservations`,
`POST reservations/{code}/payment`, `POST reservations/{code}/abandon`, `POST stripe-webhook`.

Without the plugin, the theme falls back to the prototype's demo calendar (fake booked
dates, nothing saved).

### Emails

Sent automatically when a reservation's status changes (`includes/emails.php`):

| When | Guest gets | You get |
|---|---|---|
| Request comes in (card authorised) | "We've received your request" + reply deadline | "New booking request" + Confirm/decline link |
| You confirm | "Your stay is confirmed" (deposit charged, free cancellation date) | |
| You decline a request | "We can't host you on these dates" (hold released) | |
| You decline a *confirmed* booking | "Your booking has been cancelled" | |
| 48 hours pass unanswered | "Your request has expired" | "Request expired unanswered" |
| 48 hours before check-in (confirmed stays) | "Your arrival details": gate PIN, directions, Maps button | |
| 2 days before check-in, 09:00 (confirmed stays) | | "Guests arriving in 2 days": prep sheet (contact, arrival window, add-ons, guest note, balance to collect, arrival-email status) |

The host reminder's lead time is on the Arrival page ("Reminder to you", 0 = off).

**Arrival email: WP Admin → Reservations → Arrival.** Set the gate PIN, the directions and
(optionally) a Google Maps link; without a link the email points Maps at the coordinates
in Cabin → Details. A reservation can have its own "Gate PIN for this stay", which wins over
the default. The email goes out 48 hours before check-in day at the check-in time (site
timezone), or right after you confirm a stay that starts sooner. If no PIN is set it is
**not** sent, and a red notice in WP Admin lists the stays waiting for one. The PIN is never
shown on the Manage Booking page.

These timed emails (arrival, expiry) run on WordPress's hourly cron, which only ticks when
someone visits the site. Before launch, have the host call `wp-cron.php` every 15 minutes
(most hosting panels have a "cron jobs" setting) so they go out on time on quiet days.

Host emails go to the booking email in **Cabin → Details**; guests' replies go there too.
Abandoned card steps and your own date blocks send nothing. Each reservation's edit screen
lists what was sent, and a message is never sent twice for the same reservation.
The wording is in `solvang_booking_email_content()`.

**Before launch:** WordPress hosts often can't send mail reliably on their own, so install an
SMTP plugin (e.g. WP Mail SMTP, or the free Resend/Brevo/Postmark options) and send from an
address on the cabin's domain. A failed email shows in red on the reservation. Also set
**Settings → General → Timezone** to *Rome*: reply deadlines in emails use it.
On LocalWP every email lands in the Mailpit inbox (Local → site → Tools → Mailpit).

### Stripe deposit (30%)

When Stripe keys are set, the guest enters a card in the checkout dialog. The card fields
are Stripe's own (card numbers never touch this site).

1. **Request to Book** → the deposit is *authorised* (held on the card, not charged).
   The request shows as "Awaiting confirmation".
2. **Confirm** → the deposit is charged.
3. **Decline**, or no answer within 48 hours → the hold is released. Nothing is charged.

Abandoned card steps release their dates after 30 minutes. An hourly WordPress cron job
releases the card holds of expired and abandoned requests. Declining a reservation whose
deposit was already charged does **not** refund it automatically: refund it in the Stripe Dashboard.
Each reservation's edit screen links to its payment in Stripe.

**Setup: WP Admin → Reservations → Payments.** Paste the Stripe keys (Stripe Dashboard →
Developers → API keys), pick Test or Live mode, and set the deposit %. The page checks
the keys with Stripe and shows which account they belong to. Secret keys are never shown
again after saving (only their last 4 characters).

Without keys, requests are saved without a card, as before.

Optional, for developers: constants in wp-config.php (`SOLVANG_STRIPE_PUBLISHABLE_KEY`,
`SOLVANG_STRIPE_SECRET_KEY`, `SOLVANG_STRIPE_WEBHOOK_SECRET`) override the settings page,
for hosts that want keys kept out of the database.

**Security notes:** card numbers only ever go into Stripe's own fields. The server
recalculates every price and asks Stripe directly whether a card was authorised. Reservations
(guest contact details, Confirm) are visible to Administrators only. A booking code on its
own reveals nothing: the payment and abandon calls also need a secret that only the guest's
browser holds, stored here only as a hash, and both calls are rate-limited. Still to do before launch: HTTPS,
Cloudflare Turnstile against fake requests jamming the calendar, a guest-data retention rule.

**Test cards** (test mode, any future expiry, any CVC): `4242 4242 4242 4242` works,
`4000 0025 0000 3155` asks for 3-D Secure, `4000 0000 0000 0002` is declined.

**Webhook (optional, recommended before launch):** covers guests who close the tab right
after their bank's 3-D Secure step. In Stripe → Developers → Webhooks add
`https://YOUR-SITE/wp-json/solvang/v1/stripe-webhook` with the event
`payment_intent.amount_capturable_updated`, then paste its signing secret on the
Payments page (the page shows the exact URL to use). Locally: `stripe listen --forward-to http://solvang.local/wp-json/solvang/v1/stripe-webhook`.

**Before going live:** the current test account is registered in the US (USD payouts).
For an Italian business, create the live Stripe account with country Italy (a Stripe
account's country can't be changed later), then paste its `pk_live_` / `sk_live_` keys in the Live row and switch the mode to Live.

Not built yet: collecting the remaining 70%, iCal sync with Airbnb/Booking.com.

Fonts are self-hosted (`assets/fonts`, `@font-face` in `tools/tailwind/input.css`): no visitor data goes to Google.
