"""Make US-spelling ('Labor') copies of the original label images.

Removes the columns from the left edge of the 'u' in 'Labour' to the left edge
of the 'r', so the 'r' takes the 'u's place with the same spacing. Everything
else, letters, cube and bar, is the original artwork, pixel for pixel.
"""
import os, cv2, numpy as np
from glyphs import ORIGINALS, analyse

OUT = {"A": "AI-HL-PR-US-A-icon-text.png", "B": "AI-HL-PR-US-B-icon-banner.png",
       "C": "AI-HL-PR-US-C-reversed-banner.png", "D": "AI-HL-PR-US-D-web-strip.jpg"}

def us_version(key):
    f, mode = ORIGINALS[key]
    g, bar, gl = analyse(f, mode)
    u, r = gl[15], gl[16]
    a, b = int(u[0]), int(r[0])
    img = cv2.imread(f, cv2.IMREAD_UNCHANGED)
    # the cut must not touch anything but the 'u'
    others = [s for i, s in enumerate(gl) if i != 15 and s[0] < b and s[0] + s[2] > a]
    assert not others, others
    out = np.concatenate([img[:, :a], img[:, b:]], axis=1)
    return f, out, (a, b)

if __name__ == "__main__":
    os.chdir(os.path.join(os.path.dirname(os.path.abspath(__file__)), ".."))
    for k in "ABCD":
        src, out, cut = us_version(k)
        params = [cv2.IMWRITE_JPEG_QUALITY, 95] if OUT[k].endswith(".jpg") else []
        cv2.imwrite(OUT[k], out, params)
        print(OUT[k], "from", src, "cut columns", cut, "->", out.shape[1], "x", out.shape[0])
