"""Locate the bar and the letters in the original label PNGs."""
import cv2, numpy as np

ORIGINALS = {
    "A": ("AI-HL-PR-A-icon-text.png", "dark-text"),
    "B": ("AI-HL-PR-B-icon-banner.png", "light-text"),
    "C": ("AI-HL-PR-C-reversed-banner.png", "light-text"),
    "D": ("AI-HL-PR-D-web-strip.jpg", "light-text"),
}
LETTERS = "AIusesHumanLabourandPlanetaryResources"

def load(path):
    img = cv2.imread(path, cv2.IMREAD_COLOR)
    return img, cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)

def analyse(path, mode):
    img, g = load(path)
    H, W = g.shape
    dark = (g < 128).astype(np.uint8)
    n, lab, st, _ = cv2.connectedComponentsWithStats(dark, 8)
    comps = sorted([st[i] for i in range(1, n)], key=lambda s: -s[4])
    bar = None
    if mode == "light-text":
        # bar: biggest dark component whose left edge is past the first quarter
        bar = next(s for s in comps if s[0] > W * 0.1 and s[2] > W * 0.5)
        x, y, w, h = bar[:4]
        inner = (g[y:y+h, x:x+w] >= 128).astype(np.uint8)
        n2, lab2, st2, _ = cv2.connectedComponentsWithStats(inner, 8)
        glyphs = [(s[0]+x, s[1]+y, s[2], s[3], s[4]) for s in st2[1:] if s[4] > 60]
    else:
        cube = comps[0]
        glyphs = [tuple(s) for s in comps[1:] if s[4] > 60 and s[0] > cube[0] + cube[2]]
    glyphs.sort(key=lambda s: s[0])
    return g, bar, glyphs

if __name__ == "__main__":
    import os
    os.chdir(os.path.join(os.path.dirname(__file__), ".."))
    for k, (f, mode) in ORIGINALS.items():
        g, bar, gl = analyse(f, mode)
        print(k, f, "bar", None if bar is None else list(bar[:4]), "glyphs", len(gl), "expected", len(LETTERS))
        o, u, r = gl[14], gl[15], gl[16]
        print("   o", o[:4], " u", u[:4], " r", r[:4])
