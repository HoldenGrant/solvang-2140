# Solvang 2140 — Logo Guidelines

## 1. The logo
**Idea:** the Benchmark. A surveyor cuts this mark into stone where an altitude has been measured: a level line over a broad arrow. Solvang sits at a measured 2,140 m, and the arrow also reads as the peak.

**Versions**

| File | Use |
|---|---|
| `horizontal.svg` | Primary. Website header, email, documents |
| `stacked.svg` | Square spaces: signage, stationery, social posts |
| `symbol.svg` | Mark on its own, 24 px and up |
| `symbol-small.svg` | Mark at 16 px only (favicon). Heavier strokes so the bar and arrow stay apart |
| `wordmark.svg` | Name without the mark, where the symbol already appears nearby |
| `*-reversed.svg` | On dark backgrounds: white, with the level bar and 2140 in ember |
| `*-white.svg` / `*-black.svg` | One-colour printing, engraving, embossing, stamps |

PNG copies are in `png/` (1200 px). The web icon set is in `web/`. Stripe receipt branding files and upload steps are in `stripe/`.

## 2. Clear space
Use the bar's thickness as the unit **X**. Keep **3X** of empty space on every side of the logo, scaled with it. In the horizontal lockup, the gap between mark and name is fixed; don't change it.

## 3. Minimum size
| Version | Screen | Print |
|---|---|---|
| Horizontal | 120 px wide | 30 mm wide |
| Stacked | 64 px wide | 18 mm wide |
| Symbol | 24 px (16 px: use `symbol-small`) | 6 mm |

## 4. Colour
| Name | HEX | RGB | CMYK (approx.) |
|---|---|---|---|
| Spruce (primary) | #1E3F32 | 30 63 50 | 52 0 21 75 |
| Ember (accent) | #E5A76C | 229 167 108 | 0 27 53 10 |
| Night (dark ground) | #0C110E | 12 17 14 | 29 0 18 93 |
| Stone (light ground) | #EDEFEA | 237 239 234 | 1 0 2 6 |

The CMYK values are conversions. Get a printed proof and a Pantone match from the printer before a print run.

**Approved pairs:** spruce on white or stone · reversed (white + ember) on spruce or night · black on white · white on photos, placed on a calm, dark area.
**Ember is an accent only.** It colours the level bar and "2140" on dark grounds. Never use it for the whole logo, and never on light backgrounds (too little contrast).

## 5. Typography
- **SOLVANG:** Plus Jakarta Sans SemiBold, caps, tracked +220.
- **2140:** JetBrains Mono Medium, caps, tracked +180, half the cap height of SOLVANG, on the same baseline.
- In the logo files, both are converted to outlines. Never retype the logo.
- Both fonts are open-source (SIL Open Font License), so logo use is allowed.

## 6. Don'ts
Don't stretch, squash or rotate the logo. Don't recolour it outside the palette. Don't add shadows, outlines, gradients or effects. Don't move the bar or change its gap to the arrow. Don't resize the parts of a lockup separately. Don't put it on a busy part of a photo. Don't swap in the old line-mountain icon.

## 7. Source
`../kit.py` regenerates every SVG from the geometry and the theme's fonts. Concepts and presentation slides are in `../concepts.png` and `../slides/`. A trademark search has **not** been done; get one before printing signage or registering the mark.
