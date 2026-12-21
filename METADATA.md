# AI-HL-PR machine-readable metadata (version 1.0)

A picture of a label is lost when text is copied, a file is converted or a page is scraped. This document defines a small vocabulary so the same disclosure can travel inside web pages, PDFs, images and repositories, and be read by software.

The namespace is `https://github.com/AI-HL-PR/label/blob/main/METADATA.md#`, prefix `aihlpr`. Each term below has an anchor at that address. The [generator](https://ai-hl-pr.github.io/label/generator/) produces all of the formats here.

## Terms

### label
The fixed phrase `AI uses Human Labour and Planetary Resources`, or in US spelling `AI uses Human Labor and Planetary Resources`. The two are equivalent. Its presence is the claim: AI was used, and AI rests on human labour and planetary resources. Required.

### version
Version of this vocabulary. Currently `1.0`. Required.

### involvement
How AI was involved. One of:

| Value | Meaning | EU icon |
|---|---|---|
| `assisted` | AI helped with parts of the process; people made or decided the rest | Basic "AI" icon |
| `modified` | Existing human-made work was partly altered with AI | "AI modified" |
| `generated` | Made by AI with no human-made elements beyond prompting | "AI generated" |

Required.

### digitalSourceType
The matching [IPTC Digital Source Type](https://cv.iptc.org/newscodes/digitalsourcetype/) URI, which C2PA and many photo tools already understand:

| involvement | IPTC term | IPTC label |
|---|---|---|
| `assisted` | `http://cv.iptc.org/newscodes/digitalsourcetype/composite` | Composite of elements (any of which may or may not be generative AI) |
| `modified` | `http://cv.iptc.org/newscodes/digitalsourcetype/compositeWithTrainedAlgorithmicMedia` | Edited using generative AI |
| `generated` | `http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia` | Created using generative AI |

IPTC has no term for human-made work produced with AI assistance, so `assisted` maps to the broadest honest term, `composite`. C2PA requires a source type on the first ("created") action, so one is always needed there. Optional elsewhere.

### euIcon
When the European Commission's icon is shown beside the label (EU mode), which one: `basic`, `modified` or `generated`. Optional.

### tools
Names of the AI tools or models used. Text or a list of text. Optional.

### tasks
What AI was used for, for example `drafting text`, `translation`, `data analysis`. Text or a list of text. Optional.

### parts
Which parts of the work involved AI, in words. Optional.

### review
What a person did with the AI output: `edited and verified`, `checked` or `none` (the LaTeX package and WordPress plugin write `verified` for the first). Optional.

### acknowledges
The labour and resources named in the statement, for example `data annotators`, `energy`, `water`. A list of text. Optional.

### statement
The full disclosure statement in words. Recommended: it is what a human reader sees.

## Where to put it

### Web pages: JSON-LD

schema.org has no property for AI disclosure, so the AI-HL-PR terms extend a normal `CreativeWork` through a second JSON-LD context. Search engines ignore terms they do not know, so this does not break existing structured data.

```html
<script type="application/ld+json">
{
  "@context": ["https://schema.org",
               {"aihlpr": "https://github.com/AI-HL-PR/label/blob/main/METADATA.md#"}],
  "@type": "CreativeWork",
  "name": "The Hyperscale Landscape",
  "author": {"@type": "Person", "name": "Jamie Cross"},
  "usageInfo": "https://github.com/AI-HL-PR/label",
  "aihlpr:label": "AI uses Human Labour and Planetary Resources",
  "aihlpr:version": "1.0",
  "aihlpr:involvement": "assisted",
  "aihlpr:tools": ["Claude Opus 5.5"],
  "aihlpr:tasks": ["drafting text", "editing"],
  "aihlpr:review": "edited and verified",
  "aihlpr:acknowledges": ["data annotators", "content moderators", "the creators of training data",
                          "energy", "water", "minerals", "land"],
  "aihlpr:statement": "This article was produced with the assistance of AI ..."
}
</script>
```

### Web pages: meta tags

For a quick, crawlable signal in the `<head>`:

```html
<meta name="ai-hl-pr" content="AI uses Human Labour and Planetary Resources">
<meta name="ai-hl-pr:involvement" content="assisted">
<meta name="ai-hl-pr:eu-icon" content="basic">          <!-- EU mode only -->
<meta name="ai-hl-pr:spec" content="https://github.com/AI-HL-PR/label">
```

### Images, video, audio and PDFs: C2PA

[C2PA](https://c2pa.org) Content Credentials are signed into the file itself and survive many edits. An AI-HL-PR manifest has two assertions:

1. the standard `c2pa.actions` assertion, with the IPTC `digitalSourceType` above and the tool as `softwareAgent`;
2. a custom assertion, `io.github.ai-hl-pr.label`, carrying the terms on this page.

A full example is in [`examples/c2pa-manifest.json`](examples/c2pa-manifest.json). Sign it into a file with the open-source [c2patool](https://opensource.contentauthenticity.org/docs/c2patool/):

```sh
c2patool photo.jpg -m examples/c2pa-manifest.json -o photo-labelled.jpg
c2patool photo-labelled.jpg          # read it back
```

Without your own signing certificate, c2patool signs with a test certificate. Readers will show the content but flag the signer as untrusted. For credentials that verify, you need a certificate from a C2PA-recognised issuer.

### PDFs from LaTeX

[`latex/aihlpr.sty`](latex/) writes `AIHLPR`, `AIHLPRInvolvement`, `AIHLPRSpec` and `AIHLPRStatement` into the PDF's document information dictionary.

### Repositories and datasets

Put the badge at the top of the README and the statement in the README or a `NOTICE` file. In `CITATION.cff`, add a line to `abstract` or use `keywords: [ai-hl-pr]`. For datasets on Zenodo or similar, put the statement in the description and add the keyword `ai-hl-pr`, so labelled work can be found and counted.

## Versioning

New optional terms may be added in 1.x versions. Changing or removing a term needs a 2.0. Proposals are welcome as issues.
