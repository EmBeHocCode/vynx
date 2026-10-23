# Landing Particles QA

Date: 2026-10-24. Scope: local landing V2 only. No commit, push or deploy.

## Result

- ReactBits Particles WebGL2 runs behind body content from #console-preview onward.
- CSS clip and GPU scissor exclude Hero, sticky header and expanded mobile navigation.
- Latest palette revision: neutral charcoal #161315, #101012, #0d0e10, #151214 with restrained wine edge accents (#6126321a / #54232b1c), replacing the violet version after user feedback. No broad pink/red wash; small particle accents and brand buttons remain unchanged.
- Light mode retains a neutral pale backdrop with darker particle ink.
- Hero LetterGlitch, ShinyText, card motion, layout, links and session-driven header are unchanged.

## Implementation

- Ported the supplied ReactBits Particles source into landing-particles.js without adding React or another dependency.
- Four shaders and five particle/projection/connection functions match upstream SHA256 fingerprints in tests/fixtures/particles-upstream.json.
- Instanced particles and spatial-bucket connections; pointer repel and click bursts; viewport-sized canvas, not document-height backing.
- Desktop: 760 particles, mobile <=640px: 260; render cadence capped at 30Hz, DPR <=2, backing <=4M pixels and GPU renderbuffer limits.
- Pauses offscreen/hidden, static under reduced motion, handles bfcache/context restoration and disposes listeners/observers/GPU resources.
- Existing license: frontend/public/assets/licenses/react-bits-LICENSE.md (MIT + Commons Clause). Review this license before redistribution/commercial reuse.

## Checks Actually Run

1. node tests/landing-particles.cjs: 6 groups PASS, including upstream fingerprints, fallback, clipping, pointer exclusion, lifecycle and cleanup.
2. Focused regressions: landing-content-motion.cjs 5 groups, landing-letter-glitch.cjs 7 groups and landing-atmosphere.cjs 4 groups PASS.
3. PHP regression in release worktree: tests/landing-v2.php 28/28 PASS. The canonical checkout does not contain this PHP test; its initial invocation there could not open the file.
4. Browser dark/light at 1280px desktop, 826px tablet and 390px mobile CSS widths: no horizontal overflow in checked views; mobile renderer uses 260 particles. Expanded nav clip matched nav bottom +6px.
5. Browser GPU samples: alpha above Console clip remained zero; nonblank below-clip samples changed (44,996 then 45,540 pixels, different hashes), gl.getError()=0. Pointer intensity reached 1 below content and decayed to approximately zero over header. Reduced motion time uniform stayed 15.200922966003418 across separate observations, state static. Context loss -> context-lost -> running verified. Browser error log empty after final reload.

## Captured Evidence

Actual PNGs in C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/:

- vynx-particles-charcoal-final.png: latest neutral charcoal body with restrained wine edge accents, checked at 826px CSS width, no overflow or browser error logs. Particles 6 groups and atmosphere 4 groups re-run PASS after palette-only change. Light palette, JS algorithms, Hero and controls unchanged.
- vynx-particles-violet-final.png: previous violet body, superseded.
- vynx-particles-dark-desktop.png: desktop Console boundary.
- vynx-particles-body-light.png: desktop light Console boundary.
- vynx-particles-mobile.png: mobile rendering.

Temporary viewport and media overrides reset; page reloaded after context testing.

## Limits

No FPS benchmark, full accessibility audit, authenticated CAPTCHA login, payment, provider or production verification claimed. Existing data, config, SQL export and unrelated work remain untouched. CSS ambient fallback is retained when WebGL2 is unavailable.
