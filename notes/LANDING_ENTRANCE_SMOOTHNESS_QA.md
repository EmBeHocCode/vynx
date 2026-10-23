# Intro Smoothness QA

2026-10-24 06:24 (Asia/Saigon). Local only; not committed or deployed.

## Finding And Change

Source inspection showed the intro animation beginning during parsing while both WebGL engines initialized and ShinyText updated gradient paints underneath it. The intro had no explicit compositor preparation, and its moving wordmark could change metrics if the external webfont arrived late. These are startup contention/layout risks, not a measured attribution of every reported stutter.

- landing-entrance.js: prepare through two requestAnimationFrame callbacks before setting the common WAAPI epoch; no load/fonts-ready gate. Keep existing cue durations and first-visit/input/reduced-motion policy.
- Temporary CSS transform/opacity promotion hints apply only while v2-entrance-active exists, with glyphs/caption in their initial state before the first cue. Hints disappear at cleanup.
- Freeze the wordmark on Segoe UI/sans-serif for this intro if Be Vietnam Pro is not ready, preventing a mid-animation font swap. Loaded-font typography is unchanged.
- VynxEntrance.defer queues decorative startup until finish. Release separate tasks at80/200/320ms after exposing final UI. LetterGlitch and body Particles wait before any DOM/context initialization; original shader/glitch/particle algorithms unchanged.
- ShinyText pauses its RAF during the intro and resumes afterward. GSAP card registration still happens immediately, preserving reveal ownership and avoiding duplicate native reveals.

No Hero layout, content, CTA paths, auth, database, payment, AI, provider or server configuration changes. Existing Pixel Magnet edits retained. Scoped patch mirrored to canonical vynx_v1.1.0 and existing vynx-landing-release checkout; unrelated work preserved.

## Browser Verification

Preview: http://127.0.0.1:8086/

New navigation with the existing session intro flag temporarily cleared for testing:
- While active: synchronized animation times (sample480.1ms), ShinyText paused; both GPU canvases not yet mounted.
- After finish: header visible, body active class cleared, will-change auto; LetterGlitch/Particles/ShinyText running normally.
- Actual active-intro sample:90 requestAnimationFrame intervals, median10ms, p9510.1ms, max20ms. All90 were collected while VynxEntrance.active=true; GPU scene still not mounted.
- This is one local warm-navigation sample, not a pre/post benchmark, cold-cache trace, guaranteed FPS or cross-device claim.
- Desktop Dark and mobile Light (390 CSS px) checked. Mobile had no horizontal overflow.
- Dynamic reduced motion exposes UI; a fresh reduced-motion visit skips intro (claimed=false, active=false, hidden=true).
- Browser error log empty at checked point.

Screenshots in C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/:
- vynx-intro-optimized.png: real running intro at approximately1.2sec, complete VYNX wordmark.
- vynx-intro-live.png: earlier real frame during glyph rise.
- vynx-intro-mobile-live.png: mobile Light visit; intro retains its intentional dark curtain.

Testing used local query parameters only and temporary browser session flag resets. No persistent debug code, replay URL parameter or new public control was added.

## Tests

- node tests/landing-entrance.cjs:6 groups PASS (skip policy, preparation clock, deferred work/cleanup, intent/watchdog/error exit, font fallback, both GPU gates).
- node tests/landing-content-motion.cjs:6 groups PASS, including paused shine with immediate card registration and resume after intro.
- Existing atmosphere/footer/LetterGlitch/MagicBento/Particles/Pixel Magnet regressions PASS; upstream algorithm fingerprints unchanged.
- Release PHP tests/landing-v2.php:28/28 PASS.
- Changed JS syntax and git diff --check PASS.

No broad security tests, production deployment or external integration operations performed.
