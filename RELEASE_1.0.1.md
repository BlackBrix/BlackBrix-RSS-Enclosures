# BlackBrix RSS Enclosures 1.0.1

Maintenance release · `v1.0.1` · 22 December 2026

A Joomla tag elsewhere in an article could prevent the plugin from finding a valid image. For example, a PDF link after a legacy Modal image could leave the RSS item without an enclosure. Version 1.0.1 corrects this for all six supported article-text sources.

- Image selection continues after unknown paired tags, protected content and OpenGraph metadata. Images inside these blocks are skipped.
- Visible slider content remains eligible. Standalone tags before or after an image no longer interrupt selection.
- Matching galleries and duplicate images are handled within the eligible content. The existing source order, image fields and plugin options are unchanged.
- Reader cleanup now handles a slider nested in a tag pair in the same paragraph.

## Upgrade

Back up your test site and install **`plg_system_blackbrixrssenclosures-1.0.1.zip`** directly over 1.0.0. No article edits or additional settings are required. Clear feed caches and check a guest RSS response. Verify that only public files are in the approved directories.

## Verification

954 standalone checks on PHP 8.5.14. Local Joomla 5.4.12 and 6.2.2 tests covered upgrades from 1.0.0, fresh installation, removal, and Category and Featured feeds with and without SEF.

Installer SHA-256 `d2a7609bcb32fbe39e5296c15a933d3f1662f3e702a12f6b0391f64eeb36b98b`

GPL-3.0-or-later. Provided as is, without warranty.
