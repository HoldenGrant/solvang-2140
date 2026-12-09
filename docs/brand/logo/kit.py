#!/usr/bin/env python3
"""Final Solvang 2140 logo kit — direction A (Benchmark).

Run: python3 kit.py   -> writes kit/*.svg
Masters are filled paths only (no strokes, no live text). Colours come from the theme tokens.
"""
import math, os
from build import outline, f  # font outlining helpers from the concept build

HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(HERE, 'kit')
os.makedirs(OUT, exist_ok=True)

SPRUCE = '#1E3F32'   # --color-spruce
EMBER = '#E5A76C'    # --color-ember
NIGHT = '#0C110E'    # --color-night
STONE = '#EDEFEA'    # --color-stone-bg
BLACK = '#000000'
WHITE = '#FFFFFF'

T30 = math.tan(math.radians(30))
C30 = math.cos(math.radians(30))


def benchmark(w, bar, gap, top, foot, bar_l, bar_r, bar_fill, arrow_fill, cx=128):
    """Level bar over a broad arrow (legs 30° off vertical). Returns (svg_body, ink_bbox)."""
    hw = (w / 2) / C30
    apex = top + bar + gap                  # outer tip of the chevron
    ya = apex + hw / T30                    # centre-line apex
    inner = ya + hw / T30
    run = (foot - ya) * T30
    bar_el = f'<path fill="{bar_fill}" d="M{f(bar_l)} {f(top)}H{f(bar_r)}V{f(top + bar)}H{f(bar_l)}Z"/>'
    # Chevron + shaft as one outline: the shaft fills the chevron's inner notch down to the point
    # where it separates from the legs.
    xs = cx - w / 2
    xe = cx + w / 2
    y_sep = ya + (hw + w / 2) / T30         # where shaft edge meets leg inner edge
    arrow = (f'M{f(cx)} {f(apex)}'
             f'L{f(cx + run + hw)} {f(foot)}H{f(cx + run - hw)}'
             f'L{f(xe)} {f(y_sep)}V{f(foot)}H{f(xs)}V{f(y_sep)}'
             f'L{f(cx - run + hw)} {f(foot)}H{f(cx - run - hw)}Z')
    arrow_el = f'<path fill="{arrow_fill}" d="{arrow}"/>'
    bbox = (min(bar_l, cx - run - hw), top, max(bar_r, cx + run + hw), foot)
    return bar_el + arrow_el, bbox


# Regular (≥ 48 px): light, carved feel.
REG = dict(w=17, bar=16, gap=15, top=48, foot=208, bar_l=50, bar_r=206)
# Reversed (light on dark): optically thinned ~6 %.
REV = dict(w=16, bar=15, gap=16, top=48, foot=208, bar_l=50, bar_r=206)
# Small cut (≤ 32 px): heavier strokes, wider gaps, so the bar and legs stay apart at 16 px.
SMALL = dict(w=28, bar=26, gap=26, top=38, foot=216, bar_l=38, bar_r=218)


def doc(vb, body, title='Solvang 2140'):
    x, y, w, h = vb
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{f(x)} {f(y)} {f(w)} {f(h)}">'
            f'<title>{title}</title>\n{body}\n</svg>\n')


def write(name, vb, body):
    open(os.path.join(OUT, name), 'w').write(doc(vb, body))


def symbol(spec, bar_fill, arrow_fill):
    body, _ = benchmark(**spec, bar_fill=bar_fill, arrow_fill=arrow_fill)
    return body


def wordmark_parts(x, baseline, cap, ink, num_ink):
    d1, w1 = outline('SOLVANG', 'plus-jakarta-sans-latin.woff2', 600, cap, x, baseline, tracking=0.22)
    gap = cap * 0.55
    d2, w2 = outline('2140', 'jetbrains-mono-latin.woff2', 500, cap * 0.5, x + w1 + gap, baseline, tracking=0.18)
    return f'<path fill="{ink}" d="{d1}"/><path fill="{num_ink}" d="{d2}"/>', w1 + gap + w2


def horizontal(spec, bar_fill, arrow_fill, ink, num_ink):
    sym, (x0, y0, x1, y1) = benchmark(**spec, bar_fill=bar_fill, arrow_fill=arrow_fill)
    cap = 58
    tx = x1 + 60                               # gap ≈ one bar-length / 2.6
    baseline = (y0 + y1) / 2 + cap / 2 + 2      # caps centred on the symbol's ink
    words, tw = wordmark_parts(tx, baseline, cap, ink, num_ink)
    pad = 16
    return (x0 - pad, y0 - pad, tx + tw - x0 + 2 * pad, y1 - y0 + 2 * pad), sym + words


def stacked(spec, bar_fill, arrow_fill, ink, num_ink):
    sym, (x0, y0, x1, y1) = benchmark(**spec, bar_fill=bar_fill, arrow_fill=arrow_fill)
    cap = 44
    d1, w1 = outline('SOLVANG', 'plus-jakarta-sans-latin.woff2', 600, cap, 0, 0, tracking=0.22)
    d2, w2 = outline('2140', 'jetbrains-mono-latin.woff2', 500, cap * 0.5, 0, 0, tracking=0.32)
    # Tracking adds trailing space after the last letter only when counted; outline() doesn't, so centre on width.
    b1 = y1 + 52 + cap
    b2 = b1 + 20 + cap * 0.5
    words = (f'<path fill="{ink}" transform="translate({f(128 - w1 / 2)} {f(b1)})" d="{d1}"/>'
             f'<path fill="{num_ink}" transform="translate({f(128 - w2 / 2)} {f(b2)})" d="{d2}"/>')
    left = min(x0, 128 - w1 / 2)
    right = max(x1, 128 + w1 / 2)
    pad = 16
    return (left - pad, y0 - pad, right - left + 2 * pad, b2 - y0 + 2 * pad), sym + words


def wordmark_only(ink, num_ink):
    words, tw = wordmark_parts(0, 58, 58, ink, num_ink)
    return (-8, -8, tw + 16, 74), words


if __name__ == '__main__':
    # Symbol masters
    write('symbol.svg', (0, 0, 256, 256), symbol(REG, SPRUCE, SPRUCE))
    write('symbol-black.svg', (0, 0, 256, 256), symbol(REG, BLACK, BLACK))
    write('symbol-reversed.svg', (0, 0, 256, 256), symbol(REV, EMBER, WHITE))
    write('symbol-white.svg', (0, 0, 256, 256), symbol(REV, WHITE, WHITE))
    write('symbol-small.svg', (0, 0, 256, 256), symbol(SMALL, SPRUCE, SPRUCE))
    write('symbol-small-black.svg', (0, 0, 256, 256), symbol(SMALL, BLACK, BLACK))

    # Lockups: primary (spruce on light), black, reversed (white + ember bar on dark), white
    for suffix, spec, bar, arrow, ink, num in [
        ('', REG, SPRUCE, SPRUCE, SPRUCE, SPRUCE),
        ('-black', REG, BLACK, BLACK, BLACK, BLACK),
        ('-reversed', REV, EMBER, WHITE, WHITE, EMBER),
        ('-white', REV, WHITE, WHITE, WHITE, WHITE),
    ]:
        vb, body = horizontal(spec, bar, arrow, ink, num)
        write(f'horizontal{suffix}.svg', vb, body)
        vb, body = stacked(spec, bar, arrow, ink, num)
        write(f'stacked{suffix}.svg', vb, body)
    vb, body = wordmark_only(SPRUCE, SPRUCE)
    write('wordmark.svg', vb, body)
    vb, body = wordmark_only(WHITE, EMBER)
    write('wordmark-reversed.svg', vb, body)
    print('ok')
