# Brand Pink Text Selection

Local source: C:/xampp/htdocs/vynx_v1.1.0. Preview: http://127.0.0.1:8086/.

## Coverage

- All 8 first-party HTML document heads load a shared, filemtime-versioned text-selection.css: landing, app, admin, login, register, forgot-password, reset-password, verify. Other website pages inherit these layouts.
- Native ::selection and separate ::-moz-selection rules use #e11d48 with white text (4.70:1 contrast). Explicit text fill preserves readability of transparent gradient/ShinyText glyphs. Selection-only priority beats vendor/theme defaults without changing focus styling or selection/copy behavior.
- CKEditor 4 iframe documents receive the same CSS via instanceCreated/configLoaded/contentsCss. Existing default/custom stylesheet values are retained and not mutated; duplicate entries are avoided. Vendor files are unchanged.
- Cross-origin Google/CAPTCHA iframe contents, native browser controls/chrome and OS UI remain outside website CSS control.

## Verification

1. node tests/text-selection.cjs: 3 groups PASS (all document heads, CSS/contrast, editor config string/array/empty/absent/idempotency).
2. PHP lint: all 8 changed document heads PASS. node --check frontend/public/assets/js/admin-editor-selection.js PASS.
3. Browser: actual Hero text selected in Dark and Light, including animated ShinyText. Login username selected using temporary nonsensitive text, then cleared; no form submitted. /policies/terms and /home load the CSS and compute the expected pink selection. No console errors captured on /home.
4. Narrow viewport: selected Hero remains visible with white text on pink. Temporary viewport reset; original Dark theme restored. This is desktop browser emulation, not an actual mobile-device test.
5. Authenticated account/admin pages and CKEditor runtime were not visited due local CAPTCHA. Their coverage is verified by source inventory and hook unit tests, not a completed authenticated browser session. Firefox selector is source-tested, not tested in a running Firefox engine.

## Evidence

Saved in C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/:

- vynx-selection-pink-final.png
- vynx-selection-pink-dark.png
- vynx-selection-pink-light.png
- vynx-selection-login.png
- vynx-selection-mobile-light.png

No config/DB/secrets/integration changes; existing work preserved. No stage, commit, push or deployment. Release sparse checkout is unchanged for this task; a future release must carry the full shared-style patch, not just the landing link.
