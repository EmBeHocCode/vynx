# Landing MagicBento QA

Date: 2026-10-24. Local preview only: http://127.0.0.1:8086/

## Scope

- Canonical source: C:/xampp/htdocs/vynx_v1.1.0
- Matching scoped edits: C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-landing-release
- Adapted the user-supplied ReactBits MagicBento JS/CSS to the existing PHP/DOM application.
- No React/Hugeicons installation, replacement card copy, invented metrics or layout changes.
- Current 14 targets: 3 service cards, 5 benefits, 3 pricing cards and 3 process steps.
- Hero LetterGlitch, Console layout, footer, routes, pricing formulas, authentication and backend remain unchanged.
- Removed the previous diagonal/column hover sheen from floating surfaces and FAQ, including its obsolete CSS variable and hover rule. This is separate from the new restrained radial light/border glow.

## Implementation

- New landing-magic-bento.js/css, loaded only for landing V2 with filemtime cache versions.
- Neighboring border light, local low-opacity radial light, spring tilt (3.5deg), magnet (2.5px), press (0.992), group click-wave, 14 small hover particles.
- Existing GSAP retains entrance/reveal ownership; MagicBento skips cards while pending/running/deferred.
- Charcoal surfaces retained; dark light RGB 199,83,107; light-mode ink RGB 160,41,65.
- One on-demand RAF; lazy 2D canvases, DPR <=1.5 and ~1.2M-pixel budget; star paint <=30Hz.
- No interactions at <=640px, coarse/touch or reduced motion. Content and native links remain available.
- Hidden/offscreen, bfcache, resize, reduced-motion change and explicit destroy cleanup covered.
- ReactBits attribution retained; existing assets/licenses/react-bits-LICENSE.md retained. This is an adaptation, not byte-identical React source.

## Browser Evidence Actually Captured

Saved outside source under:
C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/

| Evidence | Result |
| --- | --- |
| vynx-magic-bento-dark.png | Desktop service cards, hover tilt/light, readable content |
| vynx-magic-bento-light.png | Light-mode benefit Bento cards; separate dark-red palette |
| vynx-magic-bento-pricing.png | Dark pricing hover after removing the column sheen |
| vynx-magic-bento-mobile.png | Mobile pricing surface; interactions disabled, content retained |

Verified with browser/CDP:
- 14 targets / 42 decorative aria-hidden layers; no horizontal overflow at measured CSS widths 1455, 938, 768, 390 and 320.
- Computed border gradient parses (not none), CSS mask uses exclude.
- Hover sets active, hot=1, near=1; sampled tilt 3.040deg.
- Hover canvas 436x545, 50 nontransparent pixels sampled: actual rendering, not a blank canvas.
- Pointer press changes scale; click wave sets a shared nonzero radius/alpha on all three service cards.
- Dynamic reduced motion clears variables, sets all 14 cards static, hides effect layers; mouse movement does not restart them.
- Pricing ::before computes display:none, including hover.
- Enter on native pricing link opens /vps?package=14; page displays the corresponding VPS configuration. No purchase submitted.
- Browser Back restores landing without duplicate layers.
- Explicit browser destroy removes all 14 enhancements / 42 layers and leaves no --mb-* inline variables; reload restores exactly 14 enhancements.
- Browser error log returned no errors at the checked point. No performance benchmark/FPS claim.

## Focused Tests

PASS:
- node tests/landing-magic-bento.cjs: 6 groups (fallback/scoping, springs/glow/wave/settling, native/keyboard/touch, reduced/GSAP/hidden/offscreen, bfcache/destroy/canvas fallback, wiring/palettes/removed sheen).
- node tests/landing-content-motion.cjs: 5 groups.
- node tests/landing-atmosphere.cjs: 4 groups.
- node tests/landing-particles.cjs: 6 groups.
- node tests/landing-footer.cjs: 6 groups.
- C:/xampp/php/php.exe tests/landing-footer.php: 15/15 synthetic checks.
- Release checkout only: C:/xampp/php/php.exe tests/landing-v2.php: 28/28 synthetic checks.
- New JS syntax, header/footer PHP lint and git diff --check.

These are frontend/local checks, not a security audit or production acceptance.
No live CAPTCHA login, payment, provider provisioning, AI or external-integration verification performed.
No configuration, database, SQL exports, dependency manifests, stage, commit, push or deployment changes.

