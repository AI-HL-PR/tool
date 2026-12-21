# aihlpr.sty: the AI-HL-PR label for LaTeX

Places the label (the original artwork, traced to vector PDF), prints a disclosure statement, and writes the disclosure into the PDF's document information when `hyperref` is loaded. Works with pdfLaTeX, LuaLaTeX and XeLaTeX. UK spelling by default; `\usepackage[us]{aihlpr}` gives "Human Labor" in the label and the statement.

## Install

Put `aihlpr.sty` and the `aihlpr-*.pdf` files next to your `.tex` file, or together in your local `texmf` tree (`~/Library/texmf/tex/latex/aihlpr/` on macOS). On Overleaf, upload them all to the project.

## Use

```latex
\usepackage{aihlpr}            % or \usepackage[us]{aihlpr}
\usepackage{hyperref}          % optional: adds the PDF metadata
\aihlprsetup{
  kind        = article,       % what to call the work in the statement
  involvement = assisted,      % assisted | modified | generated
  tools       = {Claude Opus 5.5 and GitHub Copilot},
  tasks       = {drafting text and editing},
  parts       = {sections 2 and 3},
  reviewer    = {Jamie Cross},
  review      = verified,      % verified | checked | none
}
```

In the document:

| Command | Output |
|---|---|
| `\aihlprbanner` | Variant B: cube and black bar. `\aihlprbanner[reversed]` for variant C |
| `\aihlprstrip` | Variant D, the web strip. Optional width: `\aihlprstrip[0.6\linewidth]` |
| `\aihlprlabel` | Variant A: cube and words, no bar. Optional width |
| `\aihlpricon[2em]` | The cube alone, sized for running text; `\aihlpriconreversed` for white on black |
| `\aihlprstatement` | The disclosure statement as a paragraph |
| `\aihlprstatementtext` | The statement text alone, for captions or footnotes |

**EU mode.** `\aihlprsetup{eu = generated}` (or `basic`, `modified`) puts the European Commission's icon in front of the banner, strip or label, at the same height. Copy the Commission's black icons next to your document as `eu-ai-basic.png`, `eu-ai-modified.png` and `eu-ai-generated.png` (the build script does this for you once the files are in the repository). Without them, LaTeX prints a warning and the label alone. The PDF metadata gains `AIHLPREUIcon`.

Other keys: `labour = {...}` and `resources = {...}` change what is acknowledged; `statement = {...}` replaces the whole statement with your own wording; `metadata = false` stops the PDF metadata.

With `hyperref`, the PDF gets four extra document information entries, readable with `pdfinfo -custom` or any PDF library:

```
AIHLPR             AI uses Human Labour and Planetary Resources
AIHLPRInvolvement  assisted
AIHLPRSpec         https://github.com/AI-HL-PR/label
AIHLPRStatement    This article was produced with the assistance of AI ...
```

Call `\aihlprsetup` in the preamble: the metadata is fixed at `\begin{document}`.

See `example/example.tex` and `example/example-us.tex`, with their PDFs.

## Adding it to a document class

To offer the label as a class option, for example in `anthropos.cls`:

```latex
\newif\if@anthropos@aihlpr
\DeclareOption{aihlpr}{\@anthropos@aihlprtrue}
% ... after \ProcessOptions:
\if@anthropos@aihlpr
  \RequirePackage{aihlpr}
  % print the banner and statement at the end of the document
  \AtEndDocument{\par\vspace{2\baselineskip}\aihlprbanner\smallskip\aihlprstatement}
\fi
```

An author then writes `\documentclass[aihlpr]{anthropos}` and sets the details with `\aihlprsetup{...}`.
