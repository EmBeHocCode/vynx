# Cinematic Hero Entrance — 2026-10-23

## Implementation

Repo: `C:\xampp\htdocs\vynx_v1.1.0`. Shared header includes a hidden decorative layer and a small synchronous script before parsing navigation, preventing a header flash on first paint. No content is hidden by default. Scope is landing V2 only.

Reference: [Lenis](https://lenis.dev/), observed in a fresh Edge context with timed screenshots. Observed large scattered glyphs settling and an upward curtain transition into the wordmark/hero. These informed timing and scale, not colors, glyph design or page layout. Vynx uses its current font, graphite, metallic neutral letters and muted red existing lighting texture.

WAAPI cues share `document.timeline` startTime, established by an inline hook immediately after parsed hero markup, independently of later scripts or resource loading. Desktop/mobile both run for 3,600 ms: glyphs 0–1,220 ms; curtain 1,550–2,650 ms; hero stage 1,550–3,350 ms; headline 1,900/2,050–2,950 ms; CTA 2,520–3,220 ms; Console 2,760–3,600 ms. The curtain translates upward and fades while the landing rises 56 px / scales from 1.025 to its resting position. There is no load/DOMContentLoaded/image-decode gate or progress indicator.

Header remains invisible through the full timeline, then fades in for 180 ms. User intent cancels immediately and restores every element without consuming input. Header keeps its layout footprint; main overflow is clipped during stage motion. All natural end transforms reach their resting values before animations are canceled. Startup/run failure bounds are 3,000/4,500 ms, distinct from animation timing.

## Verification

1. PHP lint on shared header/sections; Node syntax on entrance/V2 scripts; `git diff --check`. No new library or generated image dependency.
2. Dedicated `qa-entrance.cjs`: synchronized cue order, fresh/repeat session, same-origin navigation, deep link, wheel/pointer/touch/key/focus skip, reduced motion and live preference change, disabled JS, throwing animation API, unavailable storage, 320/390/768/1440 px, no horizontal overflow, cleanup and simulated page lifecycle restoration. Header hidden during intro and visible after completion/skip.
3. `capture-entrance.cjs`: real-font desktop/mobile snapshots; assert headline white/gray; missing CSS/script, animation failure during hero setup, watchdog without hero setup, and actual history navigation fallback. No permanently hidden layer/content. Controlled visual frames pause WAAPI and extend the watchdog only inside the external QA harness; production code has no replay or QA switch.
4. Existing `qa-vynx.cjs`: menu/Escape/focus/outside click, tabs/keyboard, FAQ, theme, pointer light/reduced motion, pricing escape/margin/DEMO fixtures, account fixture, anchors, responsive screenshots/assets and no-JS fallback all passed. Fixture sound/API/auth/payment behavior is not full application integration.

## Follow-up continuity and network check

`qa-entrance-continuity.cjs` measured desktop 3,606.7 ms and mobile 3,609.9 ms from the shared animation clock. With the later shared script delayed 5,500 ms and Console image delayed 7,000 ms, intro completed at 3,600 ms while document was still `loading` and the image was not complete. Header restored; stage and Console transforms were `none`; no page errors or final overflow. Missing resources can still delay when their own content becomes available, but do not stretch or shorten the animation.

Updated `qa-entrance.cjs` passed all prior intro guards/inputs and widths 320–1440 px, including overflow checks while stage scale is active. Controlled frames at 900/1,450/2,100/2,800 ms show the wordmark hold and overlapping landing entrance. This verifies timing and continuity in Edge; it is not a physical-device frame-rate benchmark.

A separate missing-hook check removed the inline start call from the external fixture response: the 3,000 ms startup watchdog restored the header/content and left the stage transform at `none`.

## Limits and preview

Preview at `http://127.0.0.1:8767/` renders through an external fixture, not a working DB-backed app. Existing MySQL authentication failure remains outside this change. No production deployment or backend changes. Edge emulation is not physical iPhone/Safari testing or a Core Web Vitals measurement.

Artifacts and QA scripts are outside the repository in `C:\Users\Meow\.codex\visualizations\2026\10\23\01a1695a-6ec2-71e3-9847-e7fe20ccd627`. A fresh browsing session at the root URL is needed to see intro; reload/internal routes intentionally skip it. No replay button/query is added to the product.
