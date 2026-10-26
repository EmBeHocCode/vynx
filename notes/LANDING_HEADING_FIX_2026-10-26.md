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

## Deployment Result

- Runtime e60da876d6787cceff6724a1d8689ff727c451bb pushed fast-forward to origin/main. Only the CSS file deployed;687 protected PHP/CSS/JS/config/router files unchanged.
- First deployment detected a path-normalization bug in the protected-file checker, incorrectly including the target CSS, and automatically restored the original CSS. No success was claimed for that attempt. Corrected checker uses GetFullPath; separate local success/failure rehearsals passed before retry. Original backup preserved.
- Successful retry: HEADING_DEPLOY_PASS; installed and public CSS SHA256 DA71B4421B27A25405289225547D6B60624F3762613279F20179AAC3B59452EE.
- Verified backup outside webroot: C:/Sites/VynxCloud-secrets/heading-e60da876-retry1, ACL restricted to SYSTEM/Administrators. Rollback when authorized: verify current installed hash against manifest, atomically restore landing-v2.css from this backup and verify baseline hash, then check root and the versioned CSS. Do not restore DB or reset source.
- Actual production browser: Dark1280/1024/768/390/320 and Light1280/768/390/320 geometry checks show no horizontal overflow. Desktop service title column720px instead of220.2px; mobile390 column339px. Captured error log empty. Restored original Dark theme and cleared temporary viewport overrides.
- Evidence directory: C:/Users/Meow/.codex/visualizations/2026/10/26/heading-e60da876 (manifest, deployment scripts, public CSS, browser-qa.json, production-services-dark.png and production-services-mobile.png).

No claim of a complete authenticated/payment/provider test. Separate financial/migration-dependent P1 work remains held in the stabilization workspace.
