---
name: VynxCloud Tech Premium
colors:
  surface: '#111318'
  surface-dim: '#111318'
  surface-bright: '#37393f'
  surface-container-lowest: '#0c0e13'
  surface-container-low: '#1a1b21'
  surface-container: '#1e1f25'
  surface-container-high: '#282a2f'
  surface-container-highest: '#33353a'
  on-surface: '#e2e2e9'
  on-surface-variant: '#e6bcc2'
  inverse-surface: '#e2e2e9'
  inverse-on-surface: '#2e3036'
  outline: '#ad878d'
  outline-variant: '#5d3f44'
  surface-tint: '#ffb2bf'
  primary: '#ffb2bf'
  on-primary: '#660028'
  primary-container: '#ff4d80'
  on-primary-container: '#5a0022'
  inverse-primary: '#bc004f'
  secondary: '#73e930'
  on-secondary: '#133800'
  secondary-container: '#58cc02'
  on-secondary-container: '#1e5000'
  tertiary: '#3cd7ff'
  on-tertiary: '#003642'
  tertiary-container: '#009ebe'
  on-tertiary-container: '#002e3a'
  error: '#ffb4ab'
  on-error: '#690005'
  error-container: '#93000a'
  on-error-container: '#ffdad6'
  primary-fixed: '#ffd9de'
  primary-fixed-dim: '#ffb2bf'
  on-primary-fixed: '#3f0016'
  on-primary-fixed-variant: '#90003b'
  secondary-fixed: '#87fe45'
  secondary-fixed-dim: '#6be026'
  on-secondary-fixed: '#082100'
  on-secondary-fixed-variant: '#1f5100'
  tertiary-fixed: '#b4ebff'
  tertiary-fixed-dim: '#3cd7ff'
  on-tertiary-fixed: '#001f27'
  on-tertiary-fixed-variant: '#004e5f'
  background: '#111318'
  on-background: '#e2e2e9'
  surface-variant: '#33353a'
typography:
  display:
    fontFamily: Inter
    fontSize: clamp(2.5rem, 5vw, 4rem)
    fontWeight: '800'
    lineHeight: '1.1'
    letterSpacing: -0.04em
  headline-lg:
    fontFamily: Inter
    fontSize: clamp(1.75rem, 3vw, 2.5rem)
    fontWeight: '700'
    lineHeight: '1.2'
    letterSpacing: -0.02em
  headline-md:
    fontFamily: Inter
    fontSize: 1.5rem
    fontWeight: '600'
    lineHeight: '1.4'
    letterSpacing: -0.01em
  body-lg:
    fontFamily: Inter
    fontSize: 1.125rem
    fontWeight: '400'
    lineHeight: '1.6'
  body-md:
    fontFamily: Inter
    fontSize: 1rem
    fontWeight: '400'
    lineHeight: '1.5'
  label-mono:
    fontFamily: JetBrains Mono
    fontSize: 0.875rem
    fontWeight: '500'
    lineHeight: '1.5'
    letterSpacing: 0.05em
rounded:
  sm: 0.125rem
  DEFAULT: 0.25rem
  md: 0.375rem
  lg: 0.5rem
  xl: 0.75rem
  full: 9999px
spacing:
  unit: 4px
  container-max: 1440px
  gutter: 24px
  margin-mobile: 16px
  margin-desktop: 48px
---

## Brand & Style
The design system embodies a "Dark Tech Premium" aesthetic, blending the precision of developer tools with the high-energy vibrancy of cybernetic futures. It is designed for high-performance Cloud VPS environments where speed, reliability, and technical sophistication are paramount.

The style is a hybrid of **Glassmorphism** and **Corporate Modern**, utilizing deep layers of translucency, sharp geometric boundaries, and intense neon accents to create a sense of depth and technical superiority. The emotional response is one of controlled power—an interface that feels like a high-end cockpit for digital infrastructure.

## Colors
The palette is rooted in a deep midnight foundation to reduce eye strain and emphasize focus. **Electric Pink** serves as the primary action color, signaling energy and priority. **Vibrant Green** is reserved for status indicators, successful deployments, and "Up" states, ensuring instant visual confirmation of system health.

**Cyan** provides technical highlights and data visualization accents. Surfaces use **Glass Gray** with varying opacities to create a layered hierarchy, while **Slate White** ensures maximum legibility for critical technical data.

## Typography
The system uses **Inter** for its systematic, utilitarian clarity and exceptional legibility in dark modes. For technical data, IP addresses, and terminal outputs, **JetBrains Mono** is employed to provide a professional, developer-centric feel.

Fluid typography is implemented via `clamp()` to ensure headlines remain impactful on large desktop monitors while remaining readable on mobile devices. All labels are set in uppercase monospaced type to evoke a "machine-read" aesthetic common in high-tech instrumentation.

## Layout & Spacing
The layout follows a **Fluid Grid** model. Use a 12-column system for desktop and a 4-column system for mobile.

Spacing is governed by a 4px base unit, favoring generous white space (or "dark space") to let complex technical components breathe. Backgrounds should feature a subtle **dot mesh grid** (opacity 0.05) to provide a structural rhythm to the infinite canvas. Components should utilize CSS `auto-fit` and `minmax` patterns to ensure dashboard cards reflow intelligently without media query bloat.

## Elevation & Depth
Elevation is expressed through **Glassmorphism** rather than traditional shadows.
- **Tier 1 (Base):** Deep Midnight (#0a0c11) with mesh grid.
- **Tier 2 (Cards/Nav):** Glass Gray (#111827) at 70% opacity with a 12px backdrop-blur.
- **Tier 3 (Modals/Popovers):** Glass Gray at 90% opacity with a 20px backdrop-blur and a 1px solid border in Border Muted (#263241).

Apply a subtle inner glow (1px top-left highlight) to elevated cards to simulate a 3D light source from the top-center.

## Shapes
The shape language is "Soft" yet precise. A 0.25rem (4px) base radius is applied to standard UI elements like inputs and small buttons, maintaining a sharp, professional edge. Larger containers and cards use 0.75rem (12px) to feel more modern and approachable. Avoid fully rounded pill shapes except for status tags/chips to maintain the geometric, technical character of the brand.

## Components
### Buttons
- **Primary:** Electric Pink background with white text. On hover, apply a `box-shadow: 0 0 20px rgba(255, 0, 110, 0.4)`.
- **Secondary:** Transparent with a 1px border of Slate White.
- **Ghost:** No border, Cyan text. Use for low-priority terminal actions.

### Cards & Glass Elements
All cards must use `backdrop-filter: blur(12px)`. Borders should be 1px solid #263241. For "Active" or "Selected" states, change the border color to Cyan or Electric Pink with a subtle outer glow.

### Input Fields
Inputs are dark-filled (#0a0c11) with a 1px border. Focus states should trigger a Cyan border transition and a soft Cyan outer glow. Use monospaced font for inputs containing code, SSH keys, or IP addresses.

### Dashboards & Terminals
The terminal component uses a JetBrains Mono font, a black background, and Electric Pink/Cyan syntax highlighting. Dashboards should utilize floating 3D-like mockups for server visualizations, using CSS transforms to create slight perspective shifts on mouse-move.

### Navigation
The top navigation bar should be sticky with a heavy backdrop-blur and a bottom border. Use minimalist line icons with a 1.5px stroke weight for all menu items.
