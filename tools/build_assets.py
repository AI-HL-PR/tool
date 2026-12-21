#!/usr/bin/env python3
"""Build every derived asset from the original label artwork.

1. US-spelling copies of the original images ('Labor')       -> AI-HL-PR-US-*.png/jpg
2. SVG traces of the originals and the US copies             -> assets/*.svg
3. README badges made from the originals' own lettering      -> assets/badge*.svg
4. PDF versions for the LaTeX package                       -> latex/aihlpr-*.pdf
5. The generator page with the SVGs inlined                 -> generator/index.html
6. Copies of the SVGs inside the WordPress plugin           -> wordpress/ai-hl-pr-label/assets/

Nothing is redrawn or set in a substitute font: every shape comes from the
published PNG/JPG files. Needs: opencv-python-headless, potracer, numpy;
rsvg-convert for the PDFs.

    python3 tools/build_assets.py
"""
import json
import os
import shutil
import subprocess
import sys

import cv2
import numpy as np
import potrace

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.join(HERE, "..")
sys.path.insert(0, HERE)

import make_us            # noqa: E402
import trace_originals    # noqa: E402
from glyphs import analyse  # noqa: E402

ASSETS = os.path.join(ROOT, "assets")
UK = trace_originals.UK
US = trace_originals.US


# ---------------------------------------------------------------- badges ----
def traced_text(src):
    """Trace the white lettering inside the bar of a variant-B image.
    Returns (left_d, left_w, right_d, right_w, height): 'AI uses' and the rest."""
    g, bar, gl = analyse(src, "light-text")
    x0 = min(s[0] for s in gl); x1 = max(s[0] + s[2] for s in gl)
    y0 = min(s[1] for s in gl); y1 = max(s[1] + s[3] for s in gl)
    text = g[y0:y1, x0:x1] >= 128
    split_l = gl[5][0] + gl[5][2] - x0   # right edge of 'uses'
    split_r = gl[6][0] - x0              # left edge of 'Human'

    def trace(mask):
        plist = potrace.Bitmap(~mask).trace(turdsize=4, alphamax=1.0, opticurve=True, opttolerance=0.2)
        return "".join(trace_originals.curve_d(c, 1.0) for c in plist)

    return (trace(text[:, :split_l]), split_l, trace(text[:, split_r:]), text.shape[1] - split_r, text.shape[0])


def icon_reversed_inner():
    """The reversed icon (white cube on black) as a path group, with its size."""
    svg = open(os.path.join(ASSETS, "icon-reversed.svg")).read()
    vb = svg.split('viewBox="0 0 ')[1].split('"')[0].split()
    inner = svg.split("</title>")[1].rsplit("</svg>", 1)[0]
    # keep only the black shape (square with a cube-shaped hole); the badge
    # puts its own white behind it, away from the square's edges
    dark = [p for p in inner.split("<path")[1:] if 'fill="#ffffff"' not in p]
    return "".join("<path" + p for p in dark), float(vb[0]), float(vb[1])


def badge(name, phrase, src, right_bg, right_fg, outline=None):
    ld, lw, rd, rw, th = traced_text(src)
    icon, iw, ih = icon_reversed_inner()
    H = 20.0
    s = 9.6 / th                       # text box (cap to descender) 9.6 px high
    ty = (H - th * s) / 2 + 0.6
    ih_px = H                          # reversed icon fills the left edge
    icon_s = ih_px / ih
    icon_w = iw * icon_s
    lpad, gap, rpad = 5.0, 6.0, 7.0
    left_w = icon_w + lpad + lw * s + gap
    right_w = gap + rw * s + rpad
    W = left_w + right_w
    cid = "c-" + name.split(".")[0]
    body = (
        f'<clipPath id="{cid}"><rect width="{W:.1f}" height="{H:g}" rx="3"/></clipPath>'
        f'<g clip-path="url(#{cid})">'
        f'<rect width="{left_w:.1f}" height="{H:g}" fill="#000000"/>'
        f'<rect x="{left_w:.1f}" width="{right_w:.1f}" height="{H:g}" fill="{right_bg}"/>'
        f'<rect x="{icon_w*0.15:.2f}" y="{H*0.15:.2f}" width="{icon_w*0.7:.2f}" height="{H*0.7:.2f}" fill="#ffffff"/>'
        f'<g transform="scale({icon_s:.5f})">{icon}</g>'
        f'</g>'
        f'<path fill="#ffffff" transform="translate({icon_w + lpad:.2f} {ty:.2f}) scale({s:.5f})" d="{ld}"/>'
        f'<path fill="{right_fg}" transform="translate({left_w + gap:.2f} {ty:.2f}) scale({s:.5f})" d="{rd}"/>'
    )
    if outline:
        body += (f'<rect x="0.5" y="0.5" width="{W-1:.1f}" height="{H-1:g}" rx="2.5" '
                 f'fill="none" stroke="{outline}"/>')
    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W:.1f} {H:g}" '
           f'width="{W:.0f}" height="{H:g}" role="img" aria-label="{phrase}">'
           f'<title>{phrase}</title>{body}</svg>\n')
    with open(os.path.join(ASSETS, name), "w") as fh:
        fh.write(svg)
    print("wrote", name)


def invert_text_badge(name, phrase, src):
    """Light badge: black text on white, so trace from the white-on-black text."""
    badge(name, phrase, src, "#ffffff", "#000000", outline="#000000")


# ------------------------------------------------------------- EU icons ----
EU_NAMES = {"LABEL_AI": "basic", "LABEL_AI GENERATED": "generated", "LABEL_AI MODIFIED": "modified"}


def eu_icon_files():
    """The European Commission's icon files, if they have been added to the
    repository (eu-icons/ or the root), as {(kind, colour): path}."""
    import re
    found = {}
    for folder in (os.path.join(ROOT, "eu-icons"), ROOT):
        if not os.path.isdir(folder):
            continue
        for f in sorted(os.listdir(folder)):
            m = re.match(r"^(LABEL_AI(?: GENERATED| MODIFIED)?)_(black|white)( transparent)?\.(png|svg)$", f)
            if m:
                key = (EU_NAMES[m.group(1)], m.group(2) + (m.group(3) or ""))
                # prefer SVG over PNG when both exist
                if key not in found or f.endswith(".svg"):
                    found[key] = os.path.join(folder, f)
    return found


def eu_icons():
    """Resized copies of the Commission's icons for the generator page, with
    their real proportions (the icons are wide, not square)."""
    import base64, io
    from PIL import Image
    out = {}
    for (kind, colour), path in eu_icon_files().items():
        if path.endswith(".svg"):
            with open(path, "rb") as fh:
                data = fh.read()
            out[f"{kind}|{colour}"] = {"src": "data:image/svg+xml;base64," + base64.b64encode(data).decode(),
                                       "w": None, "h": None}
            continue
        im = Image.open(path).convert("RGBA")
        h = 400
        w = round(im.width * h / im.height)
        im = im.resize((w, h), Image.LANCZOS)
        buf = io.BytesIO()
        im.save(buf, "PNG")
        out[f"{kind}|{colour}"] = {"src": "data:image/png;base64," + base64.b64encode(buf.getvalue()).decode(),
                                   "w": w, "h": h}
    return out


# ------------------------------------------------------------------ main ----
def main():
    os.chdir(ROOT)

    # 1. US images
    for k in "ABCD":
        out_name = make_us.OUT[k]
        _, img, _ = make_us.us_version(k)
        params = [cv2.IMWRITE_JPEG_QUALITY, 95] if out_name.endswith(".jpg") else []
        cv2.imwrite(out_name, img, params)
        print("wrote", out_name)

    # 2. traces
    os.makedirs(ASSETS, exist_ok=True)
    for src, name in trace_originals.JOBS:
        trace_originals.trace(src, name, US if "-us" in name else UK)

    # 3. badges from the originals' lettering
    badge("badge.svg", UK, "AI-HL-PR-B-icon-banner.png", "#444444", "#ffffff")
    badge("badge-us.svg", US, "AI-HL-PR-US-B-icon-banner.png", "#444444", "#ffffff")
    invert_text_badge("badge-light.svg", UK, "AI-HL-PR-B-icon-banner.png")
    invert_text_badge("badge-light-us.svg", US, "AI-HL-PR-US-B-icon-banner.png")

    # 4. PDFs for LaTeX
    latex = os.path.join(ROOT, "latex")
    pdfs = {
        "label-banner": "aihlpr-banner", "label-banner-reversed": "aihlpr-banner-reversed",
        "label-text": "aihlpr-text", "label-strip": "aihlpr-strip",
    }
    for svg, pdf in pdfs.items():
        for sfx in ("", "-us"):
            subprocess.run(["rsvg-convert", "-f", "pdf", "-o",
                            os.path.join(latex, f"{pdf}{sfx}.pdf"),
                            os.path.join(ASSETS, f"{svg}{sfx}.svg")], check=True)
    for svg in ("icon-black", "icon-reversed"):
        subprocess.run(["rsvg-convert", "-f", "pdf", "-o", os.path.join(latex, f"aihlpr-{svg}.pdf"),
                        os.path.join(ASSETS, f"{svg}.svg")], check=True)
    print("wrote latex PDFs")

    # 5. generator
    labels = {}
    for f in sorted(os.listdir(ASSETS)):
        if f.endswith(".svg"):
            with open(os.path.join(ASSETS, f), encoding="utf-8") as fh:
                labels[f[:-4]] = fh.read().strip()
    gen = os.path.join(ROOT, "generator")
    with open(os.path.join(gen, "template.html"), encoding="utf-8") as fh:
        page = fh.read()
    page = page.replace("/*__LABELS__*/", json.dumps(labels).replace("</", "<\\/"))
    eu = eu_icons()
    page = page.replace("/*__EU_ICONS__*/", json.dumps(eu) if eu else "null")
    print("EU icons embedded:", len(eu) if eu else "none found (generator shows a placeholder)")
    with open(os.path.join(gen, "index.html"), "w", encoding="utf-8") as fh:
        fh.write(page)
    print("wrote generator/index.html")

    # 6. WordPress plugin copies
    wp = os.path.join(ROOT, "wordpress", "ai-hl-pr-label", "assets")
    if os.path.isdir(wp):
        shutil.rmtree(wp)
    os.makedirs(wp)
    for f in os.listdir(ASSETS):
        if f.endswith(".svg") and not f.startswith("icon-reversed"):
            shutil.copy(os.path.join(ASSETS, f), os.path.join(wp, f))
    eu_files = eu_icon_files()
    if eu_files:
        os.makedirs(os.path.join(wp, "eu"))
        for (kind, colour), path in eu_files.items():
            ext = os.path.splitext(path)[1]
            dest = os.path.join(wp, "eu", f"eu-ai-{kind}-{colour.replace(' transparent', '-50')}{ext}")
            if ext == ".png":   # web copies: 200 px tall is plenty at label sizes
                from PIL import Image
                im = Image.open(path)
                im.resize((round(im.width * 200 / im.height), 200), Image.LANCZOS).save(dest)
            else:
                shutil.copy(path, dest)
            if colour == "black":   # LaTeX uses the black icons; PNG works in all engines
                shutil.copy(path, os.path.join(ROOT, "latex", f"eu-ai-{kind}{ext}"))
    print("copied assets into wordpress plugin", "(with EU icons)" if eu_files else "")


if __name__ == "__main__":
    main()
