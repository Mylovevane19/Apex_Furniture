---
name: "Apex Atelier"
description: "Warm architectural operations design system for Apex Custom Furniture & Commercial Interiors Ltd, pairing kiln terracotta and warm olive accents with linen surfaces."
---

## Overview

Apex Atelier is the design language for Apex Custom Furniture & Commercial Interiors Ltd's centralized Order & Production Management System and Client Portal. Designed for operations managers, sales agents, workshop craftsmen, designers, accountants, and corporate clients, it balances tactile warmth with operational clarity. The aesthetic draws from **Soft Craft** and **Architectural Minimalism**: warm linen surfaces, kiln-terracotta primary actions, warm olive secondary highlights, generous whitespace, and crisp tabular numbers for schedules, material stock, and invoicing.

## Colors

The palette is anchored in kiln terracotta (`#862D19` / `#A6442E`) and warm olive (`#52643D`) over soft linen surfaces (`#FBF9F6`). Status colors carry strict operational meaning: forest-olive for completed/ready stages, warm amber for active production or pending review, and deep crimson for stockout or overdue alerts.

```yaml
colors:
  success: "#006C4E"
  on-success: "#FFFFFF"
  success-container: "#86F8CA"
  on-success-container: "#002115"
  warning: "#7B5800"
  on-warning: "#FFFFFF"
  warning-container: "#FFDEA6"
  on-warning-container: "#271900"
  primary: "#862D19"
  on-primary: "#FFFFFF"
  primary-container: "#A6442E"
  on-primary-container: "#FFD7CE"
  secondary: "#52643D"
  on-secondary: "#FFFFFF"
  secondary-container: "#D1E7B6"
  on-secondary-container: "#566841"
  tertiary: "#00545A"
  on-tertiary: "#FFFFFF"
  tertiary-container: "#006E76"
  on-tertiary-container: "#9BEDF6"
  error: "#BA1A1A"
  on-error: "#FFFFFF"
  error-container: "#FFDAD5"
  on-error-container: "#930009"
  background: "#FBF9F6"
  on-background: "#1B1C1A"
  surface: "#FBF9F6"
  surface-dim: "#DBDAD7"
  surface-bright: "#FBF9F6"
  surface-container-lowest: "#FFFFFF"
  surface-container-low: "#F5F3F0"
  surface-container: "#EFEEEB"
  surface-container-high: "#EAE8E5"
  surface-container-highest: "#E4E2DF"
  on-surface: "#1B1C1A"
  surface-variant: "#FADCD5"
  on-surface-variant: "#56423E"
  outline: "#8A726C"
  outline-variant: "#DDC0BA"
  inverse-surface: "#30312F"
  inverse-on-surface: "#F2F0ED"
  inverse-primary: "#FFB4A3"
```

## Typography

**Manrope** gives headlines geometric precision and architectural authority. **Instrument Sans** handles UI controls, tables, and body copy with clean legibility across desktop dashboards and mobile client views. **Red Hat Mono** formats order IDs, SKU codes, blueprint dimensions, and currency figures with `tabular-nums`.

Icons: Font Awesome

```yaml
typography:
  display-lg:
    fontFamily: "Manrope"
    fontSize: 40px
    fontWeight: 700
    lineHeight: 48px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Manrope"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Manrope"
    fontSize: 34px
    fontWeight: 700
    lineHeight: 42px
    letterSpacing: -0.4px
  headline-lg-mobile:
    fontFamily: "Manrope"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 32px
    letterSpacing: -0.2px
  headline-md:
    fontFamily: "Manrope"
    fontSize: 24px
    fontWeight: 600
    lineHeight: 32px
    letterSpacing: -0.2px
  headline-sm:
    fontFamily: "Manrope"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: -0.1px
  title-lg:
    fontFamily: "Manrope"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  title-md:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Instrument Sans"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0.1px
  label-lg:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Instrument Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "Instrument Sans"
    fontSize: 11px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 0.3px
  mono-md:
    fontFamily: "Red Hat Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

Desktop screens use a persistent 240px left navigation rail paired with a fluid 12-column main workspace and an optional right-hand inspector panel (360px). Mobile screens (`390px`) stack into a single-column flow with 16px page margins and a sticky bottom or top bar. Spacing follows a strict 4px/8px grid with generous 24px–32px section rhythm.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 32px
  page-margin: 24px
```

## Elevation & Depth

Hierarchy relies on **tonal surface layering** (`surface` → `surface-container-lowest` → `surface-container-low`) paired with crisp `1px` `outline-variant` borders rather than heavy drop shadows. Active or elevated cards use a subtle diffused warm shadow (`0 4px 16px rgba(35, 25, 23, 0.06)`). Never nest cards more than two levels deep.

## Shapes

**Soft Craft** geometry softens operational density without losing precision: cards use `12px`–`16px` (`md`–`lg`) corners, buttons and inputs use `12px` (`md`), and status badges and stage chips use `full` pill radii.

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Interactions feel immediate and tactile—like sliding a joinery tenon into place. State transitions settle in `120ms`, drawers and panels enter in `220ms` with smooth deceleration, and nothing loops or bounces decoratively.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone:** Calm, exact, and workshop-fluent. Speak in concrete furniture and production terms (*joinery*, *kiln-dried walnut*, *blueprint rev. 3*, *capacity slot*) rather than generic SaaS buzzwords.
- **Capitalisation:** Sentence case for headings, labels, and navigation items; title case only for proper client and product-line names.
- **Action Labels:** Always use specific verb + object phrases (*Allocate Schedule*, *Verify Material Stock*, *Update Stage*, *Download Spec PDF*).
- **Numbers & Dates:** Currency in `$XX,XXX` with `tabular-nums`, order IDs in `APX-YYYY-NNN` monospace, and dates as `Dec 4, 2026`.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
