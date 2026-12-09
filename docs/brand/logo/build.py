#!/usr/bin/env python3
"""Builds the three Solvang 2140 logo concepts (symbols + horizontal lockups) as SVG.

Run: python3 build.py   -> writes concept-*.svg next to this file.
Wordmark text is outlined from the theme's own fonts (no live <text>).
"""
import math, os
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.boundsPen import BoundsPen

HERE = os.path.dirname(os.path.abspath(__file__))
FONTS = os.path.join(HERE, '..', '..', '..', 'themes', 'solvang-2140', 'assets', 'fonts')
INK = '#111714'


def f(n):
    return f'{n:.2f}'.rstrip('0').rstrip('.')


def svg(w, h, body):
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {f(w)} {f(h)}">\n{body}\n</svg>\n'


# ---------------------------------------------------------------- symbols

def benchmark(dy=0):
    """A — surveyor's benchmark: a level bar over a broad arrow. The arrow is also the peak."""
    w = 17                                   # stroke weight
    t30 = math.tan(math.radians(30))         # legs 30° off vertical
    hw = (w / 2) / math.cos(math.radians(30))  # horizontal half-width of a leg
    ya, yb = 98 + dy, 210 + dy              # leg centre-line apex, foot (cut level)
    top = ya - hw / t30                      # outer point of the chevron
    inner = ya + hw / t30
    run = (yb - ya) * t30
    bar = f'<rect x="50" y="{f(50 + dy)}" width="156" height="{w}"/>'
    chevron = (f'<path d="M128 {f(top)} L{f(128 + run + hw)} {f(yb)} L{f(128 + run - hw)} {f(yb)} '
               f'L128 {f(inner)} L{f(128 - run + hw)} {f(yb)} L{f(128 - run - hw)} {f(yb)}Z"/>')
    shaft = f'<rect x="{f(128 - w / 2)}" y="{f(ya)}" width="{w}" height="{f(yb - ya)}"/>'
    return f'<g fill="{INK}">{bar}{chevron}{shaft}</g>'


def switchback():
    """B — a road with two hairpins climbing to the top: it is an S."""
    sw = 28                    # road width
    r = 34                     # hairpin radius (centre-line)
    x0, x1 = 82, 170           # straight runs between turn centres
    y_top, y_mid, y_bot = 128 - 2 * r, 128, 128 + 2 * r
    # Drawn as the letter: top run right->left, left hairpin down, middle left->right,
    # right hairpin down, bottom right->left. Terminals cut square.
    d = (f'M{x1 + 18} {y_top} L{x0} {y_top} '
         f'A{r} {r} 0 0 0 {x0} {y_mid} L{x1} {y_mid} '
         f'A{r} {r} 0 0 1 {x1} {y_bot} L{x0 - 18} {y_bot}')
    road = f'<path d="{d}" fill="none" stroke="{INK}" stroke-width="{sw}" stroke-linecap="butt"/>'
    summit = f'<circle cx="{x1 + 18 + 22}" cy="{y_top}" r="13" fill="{INK}"/>'
    return road + summit


def trigpoint():
    """C — the map symbol for a survey pillar on a summit: outline triangle, centre dot."""
    sw = 20
    h = 178
    side = h / math.sin(math.radians(60))
    top = 123 - h / 2                       # bbox centre a touch above centre (optical)
    base = top + h
    cy = top + h * 2 / 3
    # Inner triangle offset by sw: inradius shrinks by sw, so height shrinks by 3*sw.
    ih = h - 3 * sw
    iside = ih / math.sin(math.radians(60))
    itop = cy - ih * 2 / 3
    ibase = itop + ih
    outer = f'M128 {f(top)} L{f(128 + side / 2)} {f(base)} L{f(128 - side / 2)} {f(base)}Z'
    inner = f'M128 {f(itop)} L{f(128 - iside / 2)} {f(ibase)} L{f(128 + iside / 2)} {f(ibase)}Z'
    r = 15
    dot = f'M{f(128 - r)} {f(cy)} A{r} {r} 0 1 0 {f(128 + r)} {f(cy)} A{r} {r} 0 1 0 {f(128 - r)} {f(cy)}Z'
    return f'<path fill="{INK}" fill-rule="evenodd" d="{outer} {inner}"/><path fill="{INK}" d="{dot}"/>'


# ---------------------------------------------------------------- type

_fonts = {}


def font(name, wght):
    key = (name, wght)
    if key not in _fonts:
        tt = TTFont(os.path.join(FONTS, name))
        _fonts[key] = instantiateVariableFont(tt, {'wght': wght}) if 'fvar' in tt else tt
    return _fonts[key]


def outline(text, fontfile, wght, cap_px, x, baseline, tracking=0.0):
    """Outlines text; cap_px = rendered cap height. Returns (path_d, advance_width)."""
    tt = font(fontfile, wght)
    gs = tt.getGlyphSet()
    cmap = tt.getBestCmap()
    cap = tt['OS/2'].sCapHeight or tt['head'].unitsPerEm * 0.7
    s = cap_px / cap
    pen = SVGPathPen(gs)
    cx = x
    names = [cmap[ord(c)] for c in text]
    for i, g in enumerate(names):
        gs[g].draw(TransformPen(pen, (s, 0, 0, -s, cx, baseline)))
        cx += gs[g].width * s
        if i < len(names) - 1:
            cx += tracking * cap_px
    return pen.getCommands(), cx - x


def wordmark(x, cap=58, baseline=None, small=True):
    """SOLVANG in Cormorant Garamond caps + 2140 in JetBrains Mono, sharing a baseline."""
    baseline = baseline if baseline is not None else 128 + cap / 2
    d1, w1 = outline('SOLVANG', 'cormorant-garamond-latin.woff2', 600, cap, x, baseline, tracking=0.22)
    gap = cap * 0.55
    d2, w2 = outline('2140', 'jetbrains-mono-latin.woff2', 500, cap * 0.5, x + w1 + gap, baseline, tracking=0.18)
    return f'<path fill="{INK}" d="{d1}"/><path fill="{INK}" d="{d2}"/>', w1 + gap + w2


def lockup(symbol_body, name):
    gap = 56
    body, tw = wordmark(256 + gap)
    total = 256 + gap + tw + 8
    open(os.path.join(HERE, f'{name}-lockup.svg'), 'w').write(svg(total, 256, symbol_body + body))


if __name__ == '__main__':
    for name, body in [('concept-a', benchmark()), ('concept-b', switchback()), ('concept-c', trigpoint())]:
        open(os.path.join(HERE, f'{name}-symbol.svg'), 'w').write(svg(256, 256, body))
        lockup(body, name)
    print('ok')
