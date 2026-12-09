# Regenerating assets/css/app.css

`assets/css/app.css` is a precompiled Tailwind build that contains every class
used in the PHP templates and JS today. The server never builds anything.

**Small tweaks:** put plain CSS in `assets/css/custom.css`. No build needed.

**Using new Tailwind classes** in a template: regenerate `app.css` with the
Tailwind standalone CLI. It's a single executable, with no Node.js needed:

1. Download the binary for your OS from
   https://github.com/tailwindlabs/tailwindcss/releases (v4.x, e.g. `tailwindcss-macos-arm64`),
   rename it `tailwindcss` and `chmod +x` it.
2. From the theme folder:

   ```bash
   ./tailwindcss -i tools/tailwind/input.css -o assets/css/app.css --minify
   ```

**On this Mac** (where the React prototype's `node_modules` exist) there's a shortcut that
gives identical output:

```bash
node tools/tailwind/build-with-node.cjs . assets/css/app.css
```

`input.css` lists where Tailwind looks for classes (`@source` lines: PHP
templates, inc/, assets/js/) and holds the design tokens, base styles and the
small custom rules (preloader, floor plan SVG, glows).

Classes JS switches on and off belong in the PHP markup (`data-on` / `data-off`
attributes via `solvang_swap()`) or as full strings in `assets/js/*.js`.
Never build a class name from pieces (`'bg-' + color`), because Tailwind can't see those.
