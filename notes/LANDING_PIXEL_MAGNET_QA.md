# Final CTA Pixel Magnet QA

LOCAL IMPLEMENTATION VERIFIED. Not staged, committed, pushed or deployed.
2026-10-24 06:11 (Asia/Saigon).

## Provenance

Public API: https://pro.reactbits.dev/docs/components/pixel-magnet?browse=components&category=Cursor+Effects

No licensed Pro source was present or supplied. Only public documentation was inspected; no protected Code/source was extracted. This is an independently written Canvas 2D equivalent, NOT the original React Bits Pro component or algorithm. Existing PHP/vanilla DOM stack retained; no React/package/build dependency added.

## Implementation And Reuse

Only Final CTA has data-pixel-magnet, before Footer. Canvas is aria-hidden, clipped, transparent, z-index0 and pointer-events:none; content z-index1. Hero/LetterGlitch, Console and Footer engines/layout remain unchanged.

Options in frontend/pages/landing/sections-v2.php:
```json
{"count":50,"flow":"contract","spread":0.5,"follow":6,"decay":1.2,"color":"#852541","hotColor":"#f70052","cursorInteraction":true,"velocityActivation":true,"backgroundColor":"transparent"}
```

Files: frontend/public/assets/js/landing-pixel-magnet.js and css/landing-pixel-magnet.css, wired through existing header/footer asset helpers with filemtime cache versioning.

Reusable API: new window.VynxPixelMagnet(element, options); get(element) returns existing instance; destroy() cleans it. Repeat mount returns the same instance. Declarative JSON auto-mount is supported. Another host needs equivalent positioning/isolation, canvas sizing and content layering because current CSS is deliberately scoped to Final CTA.

Supported local subset: count, contract/expand flow, spread, follow, decay, six-digit hex color/hotColor, cursorInteraction and velocityActivation. Background is intentionally always transparent. Not full Pro API compatibility.

Seeded squares contract toward the cursor with exponential follow, speed-driven heat/activity, phase/edge fading and stop/leave decay. No independent random flight or edge reflection. Light Mode retains requested colors with reduced alpha. Touch/coarse and reduced motion disable it.

Performance budget: default50/max150 squares, DPR<=2, backing area approximately<=1.4M pixels, demand RAF only while active. Hidden/offscreen/scroll/resize reset; bfcache and destroy release resources. Fallback without canvas/observer support leaves native CTA intact.

## Browser Evidence

Local preview: http://127.0.0.1:8086/ (existing Apache/PHP setup).

- Exactly1 canvas, only under landing-final-cta. Destroy removed it; remount restored1; repeat mount returned same instance. Navigation Back also retained1.
- Active Dark sample: 2,834 painted pixels, including16 high-alpha pixels exactly RGB(247,0,82); raster1425x461.
- Pointer tracking worked directly over CTA heading. elementFromPoint hit CTA link, not canvas.
- Dark/Light visually verified. Actual idle reached state=idle, raf=0. Emulated touch and reduced motion: canvas hidden, enabled=false, raf=0; mouse input did not wake reduced mode.
- Measured CSS widths1309 desktop,780 tablet,390/320 mobile: no horizontal overflow. Existing browser zoom makes CSS widths differ from viewport override sizes.
- Native CTA navigation: /home?tab=vps and /register opened. No registration/purchase submitted. Authenticated /customer/history/vps condition and label preserved in source; no real login tested.
- Browser error log empty at final check.
- Local diagnostic100 draw calls took8.5ms total with50 squares. This is CPU draw-call cost only, NOT end-to-end FPS or real-device performance proof.

Screenshots under C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/:
| File | Evidence |
|---|---|
| vynx-pixel-magnet-dark.png | Active swarm behind CTA, Dark Mode |
| vynx-pixel-magnet-light.png | Active swarm, readable Light CTA |
| vynx-pixel-magnet-tablet.png | Tablet layout |
| vynx-pixel-magnet-mobile.png | Touch fallback, intact CTA/Footer boundary |

## Verification

- Pixel Magnet6 focused JS groups PASS: fallback, count/inertia/heat/idle, inward flow/edges/leave, preferences/visibility, resize/bfcache/destroy/remount, wiring/provenance.
- Existing JS: atmosphere4, content-motion5, footer6, letter-glitch7, magic-bento6, particles6 groups PASS.
- Release PHP landing-v2.php28/28; canonical PHP landing-footer.php15/15 PASS.
- New JS syntax, modified PHP header/footer/sections lint and git diff --check PASS.
- Scoped patches mirrored to canonical C:/xampp/htdocs/vynx_v1.1.0 and existing C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-landing-release checkout; pre-existing differences/sql-export retained. LittleCloud untouched.

No config, DB, authentication, payments, AI, external service or production changes. No broad security suite. No real-device FPS benchmark, production readiness claim or staging/deployment evidence implied.
