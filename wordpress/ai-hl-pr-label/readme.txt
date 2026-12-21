=== AI uses Human Labour and Planetary Resources (AI-HL-PR) label ===
Contributors: jamiejcross
Tags: ai, disclosure, attribution, transparency, label
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add the AI-HL-PR attribution label, a disclosure statement and machine-readable metadata to posts and pages made with AI.

== Description ==

The AI-HL-PR label acknowledges that work made with AI draws on human labour (data annotators, content moderators, the creators of training data) and planetary resources (energy, water, minerals, land). It moves attribution from the artefact to the supply chain, and is designed to sit beside the European Commission's AI icons, not replace them.

This plugin:

* adds an "AI use" panel to posts and pages. Tick it, say how AI was involved, and the label and statement appear before or after the content;
* provides the `[aihlpr]` shortcode for placing the label anywhere;
* writes `<meta>` tags and schema.org JSON-LD with the AI-HL-PR terms into the page head, so the disclosure stays machine-readable;
* sends nothing anywhere and loads no outside scripts. The label images are bundled SVGs.

The label does not show compliance with Article 50 of the EU AI Act. If you have obligations under it, use the Commission's icons as well.

= Shortcode =

`[aihlpr involvement="assisted" variant="banner" tools="Claude Opus 5.5; Copilot" tasks="drafting and editing" parts="section 2" review="verified" statement="yes"]`

* involvement: assisted, modified or generated
* variant: banner, banner-reversed, text, strip, badge, badge-light or icon
* spelling: uk (Human Labour) or us (Human Labor); the site default is set under Settings
* eu: yes to put the European Commission's icon first (EU mode, Article 50); the icon follows involvement: assisted gives the basic "AI" icon, modified "AI modified", generated "AI generated"
* eu_colour: black, white, black-50 or white-50
* review: verified, checked or none
* statement: yes or no (show the written statement under the label)
* reviewer: defaults to the post author's display name
* kind, labour, resources: override the site defaults

== Installation ==

1. Copy the `ai-hl-pr-label` folder to `wp-content/plugins/`, or zip it and use Plugins > Add New > Upload.
2. Activate the plugin.
3. Set defaults under Settings > AI-HL-PR label.
4. In the post editor, open the "AI use (AI-HL-PR label)" panel and tick "Add the AI-HL-PR label".

== Frequently Asked Questions ==

= Does this measure the energy or labour used? =

No. The label names the inputs AI relies on; it does not quantify them for a particular piece of work.

= Who made the label? =

Jamie Cross, University of Glasgow. The artwork is CC BY 4.0. See https://github.com/AI-HL-PR/label

== Changelog ==

= 1.2.0 =
* EU mode: the Commission's icon beside the label, as a setting, a per-post option and a shortcode attribute. Needs the Commission's icon files in assets/eu/.

= 1.1.0 =
* Label files traced from the original artwork.
* US spelling (Human Labor) as a site setting and a shortcode option.
* Web strip variant.

= 1.0.0 =
* First release.
