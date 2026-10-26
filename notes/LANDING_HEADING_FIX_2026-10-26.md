# Landing Split Heading Layout - 2026-10-26

## Cause And Scope

The landing-v2.js reveal setup appends .v2-section-rule to section headings. The service/pricing headings used a single flex row, so the full-width decorative span competed with both text columns. At a1280px production viewport the service title column measured220.2px and the description171.8px, while the rule consumed745px.

Change only landing-v2.css: use bounded grid columns, span the rule across its own row, stack below900px, keep the grid on mobile, and align the pricing link appropriately. Keep content, typography, animations, Hero, particles, cards, links, auth and backend unchanged.

## Verification

- Isolated synthetic landing preview using the exact PHP templates and assets; never loads app config, DB, real session or providers.
- Browser: desktop1280 title column720px, tablet768 column713px, mobile390 column339px; mobile320 column269px. Service heading takes two lines instead of the cramped four/five-line desktop layout.
- Light-mode automated geometry at1024/900/768/390/320: no horizontal overflow; divider below all text for service and pricing headings. Dark-mode desktop/tablet/mobile visually inspected. Preview error log empty.
- Three layout regression tests added; existing content-motion/atmosphere/footer/MagicBento suites pass; PHP landing28/28 pass. CSS retains existing filemtime URL cache invalidation.
- Only frontend/public/assets/css/landing-v2.css is a runtime deployment file. Notes/tests remain on GitHub, not published to webroot.

Commit/deployment result and backup will be recorded after verification. No claim of a complete authenticated/payment/provider test.
