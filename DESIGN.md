---
name: Office System
description: Precision equipment management for staff and administrators.
colors:
  primary: "#2563eb"
  primary-dark: "#1e40af"
  primary-light: "#eff6ff"
  digital-cyan: "#00d9ff"
  neutral-bg: "#f8fafc"
  space-bg: "#0a0e27"
  panel-white: "#ffffff"
  panel-navy: "#161b33"
  text-main: "#0f172a"
  text-muted: "#475569"
  success: "#10b981"
  danger: "#ef4444"
  warning: "#f59e0b"
typography:
  display:
    fontFamily: "Sarabun, sans-serif"
    fontSize: "clamp(2rem, 5vw, 3rem)"
    fontWeight: 700
    lineHeight: 1.2
  body:
    fontFamily: "Sarabun, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.7
rounded:
  sm: "8px"
  md: "12px"
  lg: "24px"
spacing:
  xs: "8px"
  sm: "16px"
  md: "24px"
  lg: "48px"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.panel-white}"
    rounded: "{rounded.md}"
    padding: "12px 24px"
  card:
    backgroundColor: "{colors.panel-white}"
    rounded: "{rounded.lg}"
    padding: "24px"
---

# Design System: Office System

## 1. Overview

**Creative North Star: "The Precision Lab"**

The Office System design language is built for accuracy, efficiency, and clarity. It treats equipment management with the precision of a laboratory environment, where every status is unmistakable and every action is purposeful. The interface balances high information density with a clean, structured hierarchy to ensure users can borrow, return, and track items without friction.

**Key Characteristics:**
- **High Contrast**: Critical data and status indicators are always legible.
- **Technical Rigor**: Consistent spacing and alignment reinforce the feeling of an organized system.
- **Dual Personality**: A clean, "Core Blue" Light mode for daytime efficiency and a vibrant "Digital Cyan" Space mode for focused management.

## 2. Colors

The palette is anchored by deep blues and vibrant cyans, signifying trust and technical modernity.

### Primary
- **Core Blue** (#2563eb): The primary action color in Light mode. Used for main buttons and active states.
- **Digital Cyan** (#00d9ff): The high-vibrancy accent for Space mode. Used for critical data and status markers.

### Neutral
- **Clean Slate** (#f8fafc): The foundation for the Light mode background.
- **Deep Space** (#0a0e27): The immersive background for the Space (Dark) mode.
- **Ink Blue** (#0f172a): High-contrast text for maximum readability.

### Named Rules
**The Status Clarity Rule.** Status indicators (Available, Borrowed) must never use muted tones. They use saturated Success and Danger tokens to ensure zero ambiguity at a glance.

## 3. Typography

**Display Font:** Sarabun (sans-serif)
**Body Font:** Sarabun (sans-serif)

**Character:** Modern, clean, and highly readable Thai-compatible typography. It feels professional and neutral, allowing the data to take center stage.

### Hierarchy
- **Display** (700, clamp(2rem, 5vw, 3rem), 1.2): Main page headers and box titles.
- **Headline** (600, 24px, 1.3): Section titles and modal headers.
- **Body** (400, 16px, 1.7): General information, descriptions, and labels.
- **Label** (600, 14px, 1.0): Small metadata, table headers, and status badges.

## 4. Elevation

The system uses depth sparingly to maintain its "Precision Lab" feel. Depth is used to distinguish interactive panels from the background.

### Shadow Vocabulary
- **Ambient Low** (0 1px 2px 0 rgba(0, 0, 0, 0.05)): Subtle separation for cards at rest.
- **Focus Lift** (0 10px 15px -3px rgba(0, 0, 0, 0.1)): Elevation for active modals or focused cards.

### Named Rules
**The Flat-Surface Rule.** All inputs and secondary containers remain flat (1px border) to avoid over-stimulating the user. Shadows are reserved for primary task-oriented cards.

## 5. Components

### Buttons
- **Shape:** Rounded-medium (12px) for a modern yet precise feel.
- **Primary:** Core Blue background with white text. High-contrast and easily identifiable.
- **Outline:** Transparent background with a 1px Slate border. Used for secondary actions.

### Cards
- **Corner Style:** Rounded-large (24px) for main containers; 12px for internal items.
- **Background:** Panel White (Light) or Panel Navy (Space).
- **Shadow Strategy:** Ambient Low at rest, shifting to Focus Lift on hover for interactive items.

### Status Badges
- **Available**: Saturated Emerald Green (#10b981) background with deep green text.
- **Borrowed/Danger**: Saturated Red (#ef4444) background with deep red text.

## 6. Do's and Don'ts

### Do:
- **Do** use `var(--primary)` for all main call-to-actions to ensure theme compatibility.
- **Do** maintain at least 24px of padding in main cards to keep the "Precision Lab" structure.
- **Do** pair Thai text with the Sarabun font-family for consistent rendering.

### Don't:
- **Don't** use low-contrast gray text for body copy; always use `var(--text-main)` or `var(--text-muted)`.
- **Don't** use small click targets; buttons should have a minimum height of 44px.
- **Don't** mix multiple font families; stick to the Sarabun hierarchy.
