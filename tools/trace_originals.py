#!/usr/bin/env python3
"""Trace the original label artwork (PNG/JPG) into SVG.

The vectors are traced from the published images, so the cube, the bar and
the lettering are the originals' own shapes: no font is substituted. Colours
are sampled from each image. US-spelling images come from tools/make_us.py.

    python3 tools/make_us.py && python3 tools/trace_originals.py
"""
import os
import cv2
import numpy as np
import potrace

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
OUT = os.path.join(ROOT, "assets")

# source image -> (svg name, alt/title)
JOBS = [
    ("AI-HL-PR-A-icon-text.png", "label-text.svg"),
    ("AI-HL-PR-B-icon-banner.png", "label-banner.svg"),
    ("AI-HL-PR-C-reversed-banner.png", "label-banner-reversed.svg"),
    ("AI-HL-PR-D-web-strip.jpg", "label-strip.svg"),
    ("AI-HL-PR-US-A-icon-text.png", "label-text-us.svg"),
    ("AI-HL-PR-US-B-icon-banner.png", "label-banner-us.svg"),
    ("AI-HL-PR-US-C-reversed-banner.png", "label-banner-reversed-us.svg"),
    ("AI-HL-PR-US-D-web-strip.jpg", "label-strip-us.svg"),
    ("AI-HL-PR-icon-black.png", "icon-black.svg"),
    ("AI-HL-PR-icon-reversed.png", "icon-reversed.svg"),
]
UK = "AI uses Human Labour and Planetary Resources"
US = "AI uses Human Labor and Planetary Resources"


def hexcol(v):
    v = int(round(v))
    return f"#{v:02x}{v:02x}{v:02x}"


def curve_d(curve, k):
    f = lambda p: f"{p.x*k:.1f} {p.y*k:.1f}"
    d = ["M" + f(curve.start_point)]
    for s in curve.segments:
        if s.is_corner:
            d.append("L" + f(s.c) + "L" + f(s.end_point))
        else:
            d.append("C" + f(s.c1) + " " + f(s.c2) + " " + f(s.end_point))
    return "".join(d) + "Z"


def trace(src, name, title):
    img = cv2.imread(os.path.join(ROOT, src), cv2.IMREAD_GRAYSCALE)
    if src.endswith(".jpg"):
        img = cv2.GaussianBlur(img, (3, 3), 0)
    H, W = img.shape
    dark = img < 128
    ys, xs = np.nonzero(dark)
    pad = int(H * 0.02)
    x0, x1 = max(xs.min() - pad, 0), min(xs.max() + pad + 1, W)
    y0, y1 = max(ys.min() - pad, 0), min(ys.max() + pad + 1, H)
    crop = dark[y0:y1, x0:x1]
    gimg = img[y0:y1, x0:x1]

    # Separate the cube block (left) from the bar or text (right) by the
    # widest empty column gap, so each takes its own sampled colour.
    cols = crop.any(axis=0)
    runs, start = [], None
    for i, c in enumerate(list(cols) + [True]):
        if not c and start is None:
            start = i
        elif c and start is not None:
            runs.append((i - start, start, i)); start = None
    split = max(runs)[1] if runs and max(runs)[0] > crop.shape[1] * 0.01 else crop.shape[1]

    groups = {"cube": [], "rest": []}
    plist = potrace.Bitmap(~crop).trace(turdsize=8, alphamax=1.0, opticurve=True, opttolerance=0.2)
    for curve in plist:
        x = min(p.x for p in [curve.start_point] + [s.end_point for s in curve.segments])
        groups["cube" if x < split else "rest"].append(curve)

    k = 1.0
    w, h = crop.shape[1], crop.shape[0]
    body = []
    # White underlay: the filled outline of every dark shape, so the white
    # lettering, cube edges and reversed cube stay white on any background.
    # Not for the plain-text variant, which sits on the page like type.
    if not name.startswith("label-text"):
        # close the thin white edge lines first, so the cube's faces join up
        P = 40
        padded = cv2.copyMakeBorder(crop.astype(np.uint8), P, P, P, P, cv2.BORDER_CONSTANT, value=0)
        joined = cv2.morphologyEx(padded, cv2.MORPH_CLOSE, np.ones((21, 21), np.uint8))[P:-P, P:-P]
        cnts, _ = cv2.findContours(joined, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_NONE)
        solid = np.zeros_like(crop, dtype=np.uint8)
        cv2.drawContours(solid, cnts, -1, 1, thickness=cv2.FILLED)
        solid = cv2.erode(solid, np.ones((7, 7), np.uint8))  # keep inside the dark edge
        under = potrace.Bitmap(solid == 0).trace(turdsize=8, alphamax=1.0, opticurve=True, opttolerance=0.2)
        body.append('<path fill="#ffffff" d="' + "".join(curve_d(c, k) for c in under) + '"/>')
    for key, region in (("cube", (slice(None), slice(0, split))), ("rest", (slice(None), slice(split, None)))):
        if not groups[key]:
            continue
        r = gimg[region]; m = crop[region]
        colour = hexcol(np.median(r[m])) if m.any() else "#111111"
        d = "".join(curve_d(c, k) for c in groups[key])
        body.append(f'<path fill="{colour}" fill-rule="evenodd" d="{d}"/>')
    disp_h = 120 if h > 300 else 80
    disp_w = round(w * disp_h / h)
    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" '
           f'width="{disp_w}" height="{disp_h}" role="img" aria-label="{title}">'
           f'<title>{title}</title>' + "".join(body) + "</svg>\n")
    with open(os.path.join(OUT, name), "w") as fh:
        fh.write(svg)
    print(f"{name:32s} {w}x{h}  {len(svg)//1024} KB  split@{split}")


if __name__ == "__main__":
    os.makedirs(OUT, exist_ok=True)
    for src, name in JOBS:
        trace(src, name, US if "-us" in name else UK)
