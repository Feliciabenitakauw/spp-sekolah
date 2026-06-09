---
name: Sistem Pembayaran SPP PAUD
colors:
  surface: '#f8f9ff'
  surface-dim: '#cbdbf5'
  surface-bright: '#f8f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eff4ff'
  surface-container: '#e5eeff'
  surface-container-high: '#dce9ff'
  surface-container-highest: '#d3e4fe'
  on-surface: '#0b1c30'
  on-surface-variant: '#434655'
  inverse-surface: '#213145'
  inverse-on-surface: '#eaf1ff'
  outline: '#737686'
  outline-variant: '#c3c6d7'
  surface-tint: '#0053db'
  primary: '#004ac6'
  on-primary: '#ffffff'
  primary-container: '#2563eb'
  on-primary-container: '#eeefff'
  inverse-primary: '#b4c5ff'
  secondary: '#4b41e1'
  on-secondary: '#ffffff'
  secondary-container: '#645efb'
  on-secondary-container: '#fffbff'
  tertiary: '#943700'
  on-tertiary: '#ffffff'
  tertiary-container: '#bc4800'
  on-tertiary-container: '#ffede6'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#dbe1ff'
  primary-fixed-dim: '#b4c5ff'
  on-primary-fixed: '#00174b'
  on-primary-fixed-variant: '#003ea8'
  secondary-fixed: '#e2dfff'
  secondary-fixed-dim: '#c3c0ff'
  on-secondary-fixed: '#0f0069'
  on-secondary-fixed-variant: '#3323cc'
  tertiary-fixed: '#ffdbcd'
  tertiary-fixed-dim: '#ffb596'
  on-tertiary-fixed: '#360f00'
  on-tertiary-fixed-variant: '#7d2d00'
  background: '#f8f9ff'
  on-background: '#0b1c30'
  surface-variant: '#d3e4fe'
typography:
  display-lg:
    fontFamily: Inter
    fontSize: 32px
    fontWeight: '700'
    lineHeight: 40px
    letterSpacing: -0.02em
  display-sm:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '700'
    lineHeight: 32px
    letterSpacing: -0.01em
  headline-md:
    fontFamily: Inter
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
  title-lg:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '600'
    lineHeight: 24px
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  label-md:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
  code:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '500'
    lineHeight: 18px
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  base: 4px
  xs: 4px
  sm: 8px
  md: 16px
  lg: 24px
  xl: 32px
  sidebar-width: 260px
  container-max: 1440px
---

## Brand & Style
The design system is built for a professional, efficient, and trustworthy school management environment. It evolves the classic "AdminLTE" dashboard aesthetic into a modern, refined interface that prioritizes clarity and speed of task completion for school administrators and treasurers.

The style is **Corporate / Modern** with a focus on high information density without visual clutter. It utilizes a structured hierarchy, ample whitespace, and a high-contrast sidebar to distinguish navigation from content. The emotional response should be one of reliability and organized precision, ensuring users feel confident managing financial records and student data.

## Colors
The palette is centered around a trustworthy **Primary Blue** for action-oriented elements and a **Deep Slate** for the high-contrast sidebar. 

- **Primary & Secondary:** Used for main actions, active states, and branding accents.
- **Semantic Palette:** Green, Orange, and Red are strictly reserved for payment statuses (Paid, Pending, Overdue) and system feedback.
- **Neutrals:** A range of cool grays (Slate) provides the foundation for text, borders, and subtle backgrounds.
- **Contrast:** The sidebar uses a dark theme consistently, even in light mode, to provide a clear anchor for navigation.

## Typography
This design system uses **Inter** exclusively to achieve a clean, systematic look. 

- **Headlines:** Use tighter letter spacing and bold weights to establish a strong hierarchy.
- **Body:** Set primarily at 14px for data-heavy views to maximize information density while maintaining legibility.
- **Labels:** Used for table headers and small metadata, often paired with a semi-bold weight for distinction.
- **Scaling:** On mobile, `display-lg` scales down to 24px to prevent horizontal overflow in dashboard headers.

## Layout & Spacing
The system follows a **12-column fluid grid** for the main content area, anchored by a fixed-width sidebar.

- **Grid:** 16px gutters and 24px outer margins.
- **Sidebar:** A persistent 260px left-hand navigation on desktop. On mobile, the sidebar transitions to a hidden drawer.
- **Rhythm:** An 8px base unit drives all spacing decisions.
- **Breakpoints:** 
    - Mobile (< 768px): 1 column, margins reduced to 16px.
    - Tablet (768px - 1024px): 2-4 columns.
    - Desktop (> 1024px): Full 12-column availability.

## Elevation & Depth
Visual hierarchy is managed through **Tonal Layers** and **Ambient Shadows**.

1. **Level 0 (Background):** The default application surface (#f8fafc).
2. **Level 1 (Cards/Containers):** Pure white (#ffffff) with a very soft, diffused shadow (0px 1px 3px rgba(0,0,0,0.1)) and a 1px border (#e2e8f0).
3. **Level 2 (Modals/Popovers):** Higher contrast shadows (0px 10px 15px rgba(0,0,0,0.1)) to indicate focus and physical elevation.

Data tables should remain flat (Level 0 or Level 1) to ensure readability of long lists.

## Shapes
The design system adopts a **Rounded** shape language to soften the corporate aesthetic and make the interface more approachable for school staff.

- **Cards & Modals:** 12px (`rounded-lg`) corner radius.
- **Buttons & Inputs:** 8px (`rounded-md`) corner radius.
- **Badges:** Fully rounded (pill) for status indicators.
- **Selection states:** Use soft rounded corners for hover states in lists and the sidebar.

## Components

### Buttons
- **Primary:** Solid #2563eb with white text. Subtle 2px vertical lift on hover.
- **Secondary:** Light gray ghost buttons with primary color text for less urgent actions.

### Data Tables
- **Striping:** Alternate rows use a very faint background (#f1f5f9) to assist tracking.
- **Headers:** Sticky headers with a 1px bottom border and semi-bold gray text.
- **Padding:** Vertical padding of 12px for rows to ensure touch targets are comfortable.

### Status Badges
- Used for payment tracking (e.g., "Lunas", "Belum Bayar"). 
- Uses a "Subtle" style: light background tints of the semantic color with high-contrast text of the same hue.

### Input Fields
- Default state: 1px border (#cbd5e1). 
- Focus state: 2px border (#2563eb) with a 2px blue ring at 20% opacity.

### Sidebar Navigation
- High contrast: Slate-900 background.
- Active items: Primary Blue background with white text and a 4px left-side accent bar.
- Icons: Clean line icons (e.g., Lucide or Heroicons) paired with each navigation item.

### Financial Cards
- Special "Quick Stats" cards for the dashboard (e.g., Total Income, Active Students) should feature a large icon in a tinted circle on the right side.