# Landing Footer QA

Date: 2026-10-24. Local-only presentation change. No stage, commit, push or deploy.

## Implemented

- Dedicated footer-v2.php and landing-footer.css avoid inherited legacy mobile footer rules. V1 footer remains unchanged.
- Brand intro and Console entry; three semantic link groups; separate contact strip (phone, Zalo QR, Telegram), community icon buttons (Facebook, Discord, GitHub), copyright and back-to-top.
- Desktop: brand plus three link columns. Tablet: brand row and three columns. Mobile <=640px: two columns, policies full-width with two-column links. Under375px: single-column navigation to avoid narrow wrapping.
- Charcoal surface with restrained wine accent and existing shared particle/network background behind it. No second canvas, external dependency or persistent animation loop.
- Native finite scroll reveal with bounded 65ms stagger, subtle contact/social hover lift, icon tooltips and 44px controls on mobile. Reduced motion and missing JS/animation APIs leave content visible.
- Zalo keyboard correction in existing landing.js: focus dialog close, contain Tab/Shift+Tab, restore focus to opener after closing.
- Very narrow V2 screens also remove the legacy body min-width320px, which exceeded the actual available width when a desktop scrollbar was present.

## Evidence Actually Verified

1. Browser CSS widths1455, 938(default), 855(tablet), 390, 358 and320: footer and page have no horizontal overflow in checked states. At390px link tracks approximately158px; at320px navigation collapses to one column. Contact controls are approximately44px tall (fractional zoom rounding).
2. Guest footer routes checked in browser. Zalo opens with its QR image loaded (naturalWidth520); Shift+Tab from close wraps to Zalo link, Tab wraps back, Escape closes and focuses Zalo opener. External links were inspected, not followed or submitted.
3. Scroll reveal observed running -> complete on all seven groups. GitHub hover tooltip displays with no overflow. Back-to-top sets #landing-main and settles at scrollY0.
4. Light theme keeps the intentional dark footer: link text rgb(176,173,181), contact text rgb(240,239,241). Initial reduced-motion reload: zero active footer animations, zero hidden groups. JavaScript-disabled reload: all seven groups opacity1, eleven navigation links and no footer overflow.
5. Tests: landing-footer.cjs6 groups PASS; synthetic PHP renderer15/15 PASS (guest/member branches, subdirectory URLs, escaping, existing external/Zalo/phone contracts); release landing-v2.php28/28 PASS; content-motion5 groups and particles6 groups PASS. PHP/JS syntax checks PASS in source and release checkouts.

## Actual Screenshots

Directory: C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/

- vynx-footer-desktop-final.png: entire desktop footer with surrounding page context.
- vynx-footer-mobile-top.png: brand and navigation at390px.
- vynx-footer-mobile-contact.png: policies, contact/social and footer bottom at390px.
- vynx-footer-light-mobile.png: dark footer within light-mode page.

Other experimental clip captures are not acceptance evidence.

## Limits And Preservation

- No authenticated login through CAPTCHA, external contact submission or production testing. Member branch verified only with synthetic PHP variables.
- No broad security suite, FPS benchmark or whole-site accessibility audit claimed.
- Existing auth/session logic, payments, provider integrations, customer data, configuration, SQL export and unrelated worktree changes preserved.
- Zalo QR requires JavaScript as before; normal footer links/phone remain native links without JavaScript.
- Browser viewport/media/script-disable overrides reset. Preview remains at http://127.0.0.1:8086/ with footer visible.
