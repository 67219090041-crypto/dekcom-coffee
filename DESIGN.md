---
name: Dekcom Coffee (เด็กคอมคอฟฟี่)
description: Campus online drink ordering web app and café POS/kitchen queue system in orange-white IBM Plex Sans Thai.
colors:
  brand-coral: "#fc642d"
  brand-orange: "#cc3c0a"
  brand-orange-deep: "#992804"
  brand-tint-soft: "#fff5f0"
  brand-tint-pastel: "#ffe6dc"
  brand-border: "#f5d5c6"
  canvas-neutral: "#faf7f5"
  surface-white: "#ffffff"
  ink-primary: "#1c1715"
  ink-secondary: "#4a413d"
  ink-muted: "#6b5f5a"
  status-ready: "#15803d"
  status-warning: "#b45309"
  status-danger: "#b91c1c"
  thaiqr-navy: "#113566"
  thaiqr-blue: "#003d6b"
  thaiqr-cyan: "#00a6e6"
typography:
  display:
    fontFamily: "'IBM Plex Sans Thai', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif"
    fontSize: "1.55rem"
    fontWeight: 700
    lineHeight: 1.35
    letterSpacing: "-0.015em"
  headline:
    fontFamily: "'IBM Plex Sans Thai', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif"
    fontSize: "1.25rem"
    fontWeight: 700
    lineHeight: 1.44
    letterSpacing: "-0.012em"
  title:
    fontFamily: "'IBM Plex Sans Thai', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.42
    letterSpacing: "-0.01em"
  body:
    fontFamily: "'IBM Plex Sans Thai', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.66
    letterSpacing: "0em"
  label:
    fontFamily: "'IBM Plex Sans Thai', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif"
    fontSize: "0.875rem"
    fontWeight: 600
    lineHeight: 1.5
    letterSpacing: "0em"
rounded:
  sm: "8px"
  md: "10px"
  lg: "14px"
  xl: "16px"
  pill: "999px"
spacing:
  xs: "6px"
  sm: "10px"
  md: "16px"
  lg: "20px"
  xl: "24px"
components:
  button-primary:
    backgroundColor: "{colors.brand-orange}"
    textColor: "{colors.surface-white}"
    rounded: "{rounded.md}"
    padding: "9px 20px"
  button-primary-hover:
    backgroundColor: "{colors.brand-orange-deep}"
    textColor: "{colors.surface-white}"
  button-outline:
    backgroundColor: "{colors.surface-white}"
    textColor: "{colors.brand-orange}"
    rounded: "{rounded.md}"
    padding: "9px 20px"
  card-surface:
    backgroundColor: "{colors.surface-white}"
    rounded: "{rounded.xl}"
    padding: "18px 20px"
  input-field:
    backgroundColor: "{colors.surface-white}"
    textColor: "{colors.ink-primary}"
    rounded: "{rounded.md}"
    padding: "10px 14px 9px"
---

# Design System: Dekcom Coffee (เด็กคอมคอฟฟี่)

<!-- impeccable:design-map -->
Name: Dekcom Coffee (เด็กคอมคอฟฟี่)
Colors: primary: brand-coral #fc642d; secondary: status-ready #15803d; neutral: brand-border #f5d5c6; primary: brand-orange #cc3c0a; primary: brand-orange-deep #992804 (+6 more in the sidecar)
Fonts: IBM Plex Sans Thai (display, headline, title, body, label)
Spacing: xs 6px, sm 10px, md 16px, lg 20px, xl 24px
Radius: sm 8px, md 10px, lg 14px, xl 16px, pill 999px
North Star: "The Fast Campus Counter"
Rules:
- The Contrast-Safe Coral Rule. Keep raw `#fc642d` for brand gradients, focus rings, charts, and non-text UI accents (`>= 3:1`), and pair white text or light-surface text labels with same-hue `#cc3c0a` (`4.98:1`) or `#992804` (`7.90:1`) so all interactive controls meet WCAG AA...
- The Thai Vowel Clearance Rule. Headings carry `line-height >= 1.35` with `1px` vertical padding, and truncated single-line text carries `line-height: 1.62` so Thai upper vowels and tone marks never clip.
Don't:
- Don't place bordered status cards inside bordered hero cards or add kicker labels above headings.
- Don't add one-sided left/top accent border stripes on cards, sidebar links, or headings.
- Don't use numbered step badges (`1`, `2`, `3`) on panel headings when an icon communicates the section cleanly.
Do:
- Do keep `width`, `height`, `decoding="async"`, and WebP `<picture>` fallbacks on all product thumbnails (`86×86px`) and logos (`38×38px` / `40×40px` / `52×52px`) to prevent CLS.
- Do preserve `44×44px` touch targets on menu add buttons and mobile cart stepper controls.
- Do keep tabular numerals on all `฿` prices and `#DCxxxx` queue codes.
Map: pay.php
Map: index.php
Map: track.php
Map: profile.php
Map: assets/tokens.css
Map: assets/common.css
Full: .impeccable/design-full.md (read a section when you need its detail)
